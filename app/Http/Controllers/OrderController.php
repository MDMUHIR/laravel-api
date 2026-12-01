<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\DeliveryCharge;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\CatalogCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public const STATUSES = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'returned', 'refunded'];

    public const PAYMENT_STATUSES = ['pending', 'paid', 'failed', 'refunded'];

    /** Statuses that put the reserved stock back on the shelf. */
    private const STOCK_RELEASING = ['cancelled', 'returned'];

    /** Order from the customer's selected cart items. */
    public function addOrder(Request $request)
    {
        $this->validateCheckout($request);

        $cart = Cart::where('user_id', $request->user()->id)->where('is_selected', true)->get();

        if ($cart->isEmpty()) {
            return $this->error('No items selected for order', 400);
        }

        $lines = $cart->map(fn ($c) => [
            'product_id' => $c->product_id,
            'variant_id' => $c->variant_id,
            'quantity' => $c->quantity,
        ])->all();

        return $this->placeOrder($request, $lines, true);
    }

    /** "Buy now": order items directly without touching the cart. */
    public function directOrder(Request $request)
    {
        $this->validateCheckout($request);

        $items = $request->items;

        if (! $items || ! is_array($items)) {
            $items = [[
                'product_id' => $request->product_id,
                'variant_id' => $request->variant_id,
                'quantity' => $request->quantity,
            ]];
        }

        return $this->placeOrder($request, array_values($items), false);
    }

    public function getOrder(Request $request)
    {
        $orders = Order::with('items', 'statusHistories')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get();

        return $this->success('Orders retrieved successfully', $orders->map(fn ($o) => $this->formatOrder($o)));
    }

    public function getSingleOrder(Request $request, $id)
    {
        $order = Order::with('items', 'statusHistories')
            ->where('user_id', $request->user()->id)
            ->find($id);

        if (! $order) {
            return $this->error('Order not found', 404);
        }

        return $this->success('Order retrieved successfully', $this->formatOrder($order));
    }

    /** Customers may cancel their own order while it is still pending. */
    public function cancelOrder(Request $request, $id)
    {
        $result = DB::transaction(function () use ($request, $id) {
            $order = Order::where('user_id', $request->user()->id)->where('id', $id)->lockForUpdate()->first();

            if (! $order) {
                return [404, 'Order not found'];
            }
            if ($order->status !== 'pending') {
                return [400, 'Only pending orders can be cancelled'];
            }

            $order->status = 'cancelled';
            $order->save();
            $this->restoreStock($order);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => 'cancelled',
                'label' => $this->statusLabel('cancelled'),
                'note' => $request->input('reason'),
                'created_by' => $request->user()->name ?? 'customer',
                'created_at' => now(),
            ]);

            return [200, $order];
        });

        if ($result[0] !== 200) {
            return $this->error($result[1], $result[0]);
        }

        CatalogCache::flush();

        return $this->success('Order cancelled', $this->formatOrder($result[1]->fresh()->load('items', 'statusHistories')));
    }

    public function getAdminOrders(Request $request)
    {
        $orders = Order::with('items', 'statusHistories', 'user')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->get();

        return $this->success('Orders retrieved successfully', $orders->map(fn ($o) => $this->formatOrder($o)));
    }

    public function getAdminOrder(Request $request, $id)
    {
        $order = Order::with('items', 'statusHistories', 'user')->find($id);

        if (! $order) {
            return $this->error('Order not found', 404);
        }

        return $this->success('Order retrieved successfully', $this->formatOrder($order));
    }

    public function updateAdminOrder(Request $request)
    {
        $this->validate($request, [
            'id' => 'required|integer',
            'status' => 'nullable|string|in:'.implode(',', self::STATUSES),
            'payment_status' => 'nullable|string|in:'.implode(',', self::PAYMENT_STATUSES),
            'notes' => 'nullable|string',
            'delivery_charge' => 'nullable|numeric|min:0',
            'shipping_method' => 'nullable|string|max:255',
            'status_note' => 'nullable|string',
            'products' => 'nullable|array',
        ]);

        $result = DB::transaction(function () use ($request) {
            $order = Order::where('id', $request->id)->lockForUpdate()->first();
            if (! $order) {
                return [404, 'Order not found'];
            }

            $oldStatus = $order->status;
            $newStatus = $request->input('status', $oldStatus);

            if ($newStatus !== $oldStatus && in_array($oldStatus, self::STOCK_RELEASING, true)) {
                return [400, 'A '.$oldStatus.' order cannot be re-opened; create a new order instead'];
            }

            foreach (['notes', 'payment_status', 'delivery_charge', 'shipping_method'] as $field) {
                if ($request->has($field)) {
                    $order->{$field} = $request->input($field);
                }
            }
            $order->status = $newStatus;
            $order->save();

            if ($newStatus !== $oldStatus) {
                if (in_array($newStatus, self::STOCK_RELEASING, true)) {
                    $this->restoreStock($order);
                }

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => $newStatus,
                    'label' => $this->statusLabel($newStatus),
                    'note' => $request->status_note,
                    'created_by' => $request->user()?->name ?? 'admin',
                    'created_at' => now(),
                ]);
            }

            if ($request->products && ! in_array($newStatus, self::STOCK_RELEASING, true)) {
                foreach ($request->products as $product) {
                    $newQty = $product['pivot']['quantity'] ?? $product['quantity'] ?? null;
                    $itemId = $product['item_id'] ?? null;
                    if ($newQty === null || ! is_numeric($newQty) || (int) $newQty < 1) {
                        continue;
                    }

                    $query = OrderProduct::where('order_id', $order->id);
                    $itemId ? $query->where('id', $itemId) : $query->where('product_id', $product['id'] ?? 0);
                    $orderProduct = $query->first();
                    if (! $orderProduct) {
                        continue;
                    }

                    $delta = (int) $newQty - (int) $orderProduct->quantity;
                    if ($delta !== 0 && ($orderProduct->stock_snapshot['stock'] ?? null) !== null) {
                        $stockModel = $orderProduct->variant_id
                            ? ProductVariant::where('id', $orderProduct->variant_id)->lockForUpdate()->first()
                            : Product::where('id', $orderProduct->product_id)->lockForUpdate()->first();
                        if ($stockModel) {
                            if ($delta > 0 && $stockModel->stock < $delta) {
                                return [400, 'Insufficient stock to increase quantity of '.$orderProduct->name];
                            }
                            $stockModel->decrement('stock', $delta);
                        }
                    }

                    $orderProduct->quantity = (int) $newQty;
                    $orderProduct->line_total = $orderProduct->quantity * $orderProduct->unit_price;
                    $orderProduct->save();
                }
            }

            $this->updateOrderTotals($order);

            return [200, $order];
        });

        if ($result[0] !== 200) {
            return $this->error($result[1], $result[0]);
        }

        CatalogCache::flush();

        return $this->success('Order updated successfully', $this->formatOrder($result[1]->fresh()->load('items', 'statusHistories', 'user')));
    }

    // ---------------------------------------------------------------------
    // Internals
    // ---------------------------------------------------------------------

    private function validateCheckout(Request $request): void
    {
        $data = $this->checkoutInput($request);

        validator($data, [
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:255',
            'line1' => 'required|string|max:500',
            'city' => 'required|string|max:255',
            'payment_method' => 'required|string|max:50',
        ], [
            'name.required' => 'Customer name is required',
            'phone.required' => 'Customer phone is required',
            'line1.required' => 'Shipping address is required',
            'city.required' => 'City is required',
            'payment_method.required' => 'Payment method is required',
        ])->validate();
    }

    /** Accepts both the nested (customer / shipping_address / pricing) and the flat request format. */
    private function checkoutInput(Request $request): array
    {
        $customer = (array) $request->input('customer', []);
        $address = (array) $request->input('shipping_address', []);
        $pricing = (array) $request->input('pricing', []);
        $shipping = (array) $request->input('shipping', []);

        return [
            'name' => $customer['name'] ?? $request->input('name'),
            'email' => $customer['email'] ?? $request->input('email'),
            'phone' => $customer['phone'] ?? $request->input('phone'),
            'phone_alt' => $customer['phone_alt'] ?? $request->input('phone_alt'),
            'line1' => $address['line1'] ?? $request->input('line1'),
            'line2' => $address['line2'] ?? $request->input('line2'),
            'district' => $address['district'] ?? $request->input('district'),
            'city' => $address['city'] ?? $request->input('city'),
            'country' => $address['country'] ?? $request->input('country'),
            'payment_method' => $request->input('payment_method', $pricing['payment_method'] ?? null),
            'coupon_code' => $pricing['coupon_code'] ?? $request->input('coupon_code') ?? $request->input('coupon'),
            'delivery_charge_id' => $shipping['delivery_charge_id'] ?? $request->input('delivery_charge_id'),
            'requested_delivery_charge' => $pricing['delivery_charge'] ?? $request->input('delivery_charge'),
            'shipping_method' => $shipping['method'] ?? $request->input('shipping_method'),
            'estimated_delivery_days' => $shipping['estimated_delivery_days'] ?? $request->input('estimated_delivery_days'),
            'notes' => $request->input('notes'),
        ];
    }

    /**
     * Core checkout. Prices, stock, coupon and delivery charge are all resolved on the server;
     * nothing monetary from the client is trusted.
     */
    private function placeOrder(Request $request, array $lines, bool $clearSelectedCart)
    {
        if (empty($lines)) {
            return $this->error('No items provided', 400);
        }

        $input = $this->checkoutInput($request);

        try {
            $order = DB::transaction(function () use ($request, $lines, $input, $clearSelectedCart) {
                // Merge duplicate lines (same product + variant).
                $merged = [];
                foreach ($lines as $i => $line) {
                    $label = 'Item '.($i + 1).': ';
                    $productId = $line['product_id'] ?? null;
                    $variantId = $line['variant_id'] ?? null;
                    $qty = $line['quantity'] ?? 1;

                    if (! $productId) {
                        throw new \RuntimeException($label.'Product ID is required');
                    }
                    if (! is_numeric($qty) || (int) $qty < 1) {
                        throw new \RuntimeException($label.'Quantity must be at least 1');
                    }
                    $key = $productId.'-'.($variantId ?: 0);
                    $merged[$key] ??= ['product_id' => (int) $productId, 'variant_id' => $variantId ? (int) $variantId : null, 'quantity' => 0, 'label' => $label];
                    $merged[$key]['quantity'] += (int) $qty;
                }

                $order = $this->createOrderShell($request, $input);
                $subtotal = 0.0;

                // Lock in a stable order to avoid deadlocks between concurrent checkouts.
                ksort($merged);

                foreach ($merged as $line) {
                    $product = Product::with('images')->where('id', $line['product_id'])->lockForUpdate()->first();
                    if (! $product || $product->status !== 'active') {
                        throw new \RuntimeException($line['label'].'Product is not available');
                    }

                    $variant = null;
                    if ($line['variant_id']) {
                        $variant = ProductVariant::with('attributes')
                            ->where('id', $line['variant_id'])
                            ->where('product_id', $product->id)
                            ->lockForUpdate()
                            ->first();
                        if (! $variant) {
                            throw new \RuntimeException($line['label'].'Variant not found');
                        }
                    } elseif ($product->variants()->exists()) {
                        throw new \RuntimeException($line['label'].'Please select a variant');
                    }

                    $stockHolder = $variant ?? $product;
                    $available = $stockHolder->stock;

                    if ($available !== null && $line['quantity'] > $available) {
                        $name = $product->name.($variant ? ' ('.$variant->sku.')' : '');
                        throw new \RuntimeException('Insufficient stock for product: '.$name);
                    }

                    $unitPrice = $variant ? $variant->unitPrice() : $product->unitPrice();
                    $this->createOrderItem($order->id, $product, $variant, $line['quantity'], $unitPrice);
                    $subtotal += $unitPrice * $line['quantity'];

                    if ($available !== null) {
                        $stockHolder->decrement('stock', $line['quantity']);
                    }
                }

                $subtotal = round($subtotal, 2);

                // Coupon (server-validated).
                if (! empty($input['coupon_code'])) {
                    $coupon = Coupon::where('code', $input['coupon_code'])->lockForUpdate()->first();
                    if (! $coupon) {
                        throw new \RuntimeException('Invalid coupon code');
                    }
                    if ($message = $coupon->validationError($subtotal)) {
                        throw new \RuntimeException($message);
                    }
                    $order->coupon_code = $coupon->code;
                    $order->discount_type = $coupon->type;
                    $order->discount = $coupon->discount;
                    $coupon->increment('times_used');
                } else {
                    $order->coupon_code = null;
                    $order->discount_type = null;
                    $order->discount = 0;
                }

                // Delivery charge (server-resolved).
                $delivery = $this->resolveDeliveryCharge($subtotal, $input);
                $order->delivery_charge = $delivery['charge'];
                $order->shipping_method = $delivery['method'] ?? $input['shipping_method'];
                $order->save();

                $this->updateOrderTotals($order);

                if ($clearSelectedCart) {
                    Cart::where('user_id', $request->user()->id)->where('is_selected', true)->delete();
                }

                return $order;
            });
        } catch (\RuntimeException $e) {
            return $this->error($e->getMessage(), 400);
        }

        CatalogCache::flush(); // stock changed

        return $this->success('Order placed successfully', $this->formatOrder($order->fresh()->load('items', 'statusHistories')));
    }

    /**
     * Pick the delivery charge: an explicit delivery_charge_id, else the active option whose amount
     * matches what the customer saw, else the cheapest active option the subtotal qualifies for.
     */
    private function resolveDeliveryCharge(float $subtotal, array $input): array
    {
        $eligible = DeliveryCharge::where('status', true)
            ->where(fn ($q) => $q->whereNull('minimum_order')->orWhere('minimum_order', '<=', $subtotal))
            ->orderBy('charge')
            ->get();

        if ($eligible->isEmpty()) {
            return ['charge' => 0.0, 'method' => null];
        }

        $chosen = null;
        if (! empty($input['delivery_charge_id'])) {
            $chosen = $eligible->firstWhere('id', (int) $input['delivery_charge_id']);
            if (! $chosen) {
                throw new \RuntimeException('Selected delivery option is not available for this order');
            }
        }

        // The storefront names delivery options after districts ("Dhaka", "Sylhet", ...) with an
        // "Other Districts" fallback, so the shipping district decides the charge.
        if (! $chosen && ! empty($input['district'])) {
            $chosen = $eligible->first(fn ($c) => strcasecmp(trim($c->name), trim($input['district'])) === 0);
        }

        if (! $chosen && $input['requested_delivery_charge'] !== null && is_numeric($input['requested_delivery_charge'])) {
            $chosen = $eligible->first(fn ($c) => abs((float) $c->charge - (float) $input['requested_delivery_charge']) < 0.01);
        }

        $chosen ??= $eligible->first(fn ($c) => strcasecmp(trim($c->name), 'other districts') === 0)
            ?? $eligible->first();

        return ['charge' => (float) $chosen->charge, 'method' => $chosen->name];
    }

    private function createOrderShell(Request $request, array $input): Order
    {
        $order = new Order;
        $order->user_id = $request->user()->id;
        $order->order_number = 'PENDING-'.uniqid();
        $order->status = 'pending';
        $order->payment_method = $input['payment_method'];
        $order->payment_status = 'pending';
        $order->name = $input['name'];
        $order->email = $input['email'] ?: $request->user()->email;
        $order->phone = $input['phone'];
        $order->phone_alt = $input['phone_alt'];
        $order->line1 = $input['line1'];
        $order->line2 = $input['line2'];
        $order->district = $input['district'];
        $order->city = $input['city'];
        $order->country = $input['country'];
        $order->currency = 'BDT';
        $order->estimated_delivery_days = is_numeric($input['estimated_delivery_days']) ? (int) $input['estimated_delivery_days'] : null;
        $order->notes = $input['notes'];
        $order->save();

        // Unique, race-free order number derived from the new primary key.
        $order->order_number = 'ORD-'.now()->format('Ymd').'-'.str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
        $order->save();

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'status' => 'pending',
            'label' => 'Order Placed',
            'note' => null,
            'created_by' => $request->user()->name ?? 'customer',
            'created_at' => now(),
        ]);

        return $order;
    }

    private function createOrderItem($orderId, Product $product, ?ProductVariant $variant, $quantity, $price): void
    {
        $originalPrice = $variant ? (float) $variant->price : (float) $product->price;

        $featuredImage = $product->images->firstWhere('is_featured', true) ?? $product->images->first();
        if ($variant) {
            $variant->loadMissing('images');
            $featuredImage = $variant->images->firstWhere('is_featured', true) ?? $variant->images->first() ?? $featuredImage;
        }

        $attributes = $variant
            ? $variant->attributes->map(fn ($a) => ['attribute' => $a->attribute, 'value' => $a->value])->all()
            : [];

        $stockSnapshot = $variant
            ? ['variant_id' => $variant->id, 'stock' => $variant->stock]
            : ['product_id' => $product->id, 'stock' => $product->stock];

        OrderProduct::create([
            'order_id' => $orderId,
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $variant?->sku,
            'image' => $featuredImage?->url,
            'attributes' => $attributes,
            'original_price' => $originalPrice,
            'unit_price' => $price,
            'discount' => max($originalPrice - $price, 0),
            'quantity' => $quantity,
            'price' => $price,
            'line_total' => $quantity * $price,
            'stock_snapshot' => $stockSnapshot,
        ]);
    }

    /** Put the stock of every line back (once only, guarded by stock_restored). */
    private function restoreStock(Order $order): void
    {
        if ($order->stock_restored) {
            return;
        }

        foreach ($order->items()->get() as $item) {
            // A null snapshot stock means the item had unlimited stock; nothing to restore.
            if (($item->stock_snapshot['stock'] ?? null) === null) {
                continue;
            }
            if ($item->variant_id) {
                ProductVariant::where('id', $item->variant_id)->increment('stock', $item->quantity);
            } else {
                Product::where('id', $item->product_id)->increment('stock', $item->quantity);
            }
        }

        $order->stock_restored = true;
        $order->save();
    }

    private function updateOrderTotals(Order $order): void
    {
        $items = $order->items()->get();
        $subtotal = (float) $items->sum('line_total');

        $order->total_items = $items->count();
        $order->total_quantity = (int) $items->sum('quantity');
        $order->subtotal = $subtotal;

        $discountAmount = 0.0;
        if ($order->discount > 0) {
            $discountAmount = $order->discount_type === 'percentage'
                ? $subtotal * $order->discount / 100
                : (float) $order->discount;
            $discountAmount = min($discountAmount, $subtotal);
        }

        $order->total = round(max($subtotal - $discountAmount, 0) + (float) ($order->delivery_charge ?? 0), 2);
        $order->save();
    }

    private function discountAmount($order): float
    {
        $subtotal = (float) ($order->subtotal ?? 0);
        $discount = (float) ($order->discount ?? 0);
        if ($discount <= 0) {
            return 0.0;
        }
        $amount = $order->discount_type === 'percentage' ? $subtotal * $discount / 100 : $discount;

        return round(min($amount, $subtotal), 2);
    }

    private function formatOrder($order): array
    {
        if (! $order) {
            return [];
        }

        $items = $order->items->map(fn ($item) => [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'variant_id' => $item->variant_id,
            'name' => $item->name,
            'slug' => $item->slug,
            'sku' => $item->sku,
            'image' => $item->image,
            'attributes' => $item->attributes ?? [],
            'original_price' => (float) $item->original_price,
            'unit_price' => (float) $item->unit_price,
            'discount' => (float) $item->discount,
            'quantity' => (int) $item->quantity,
            'line_total' => (float) $item->line_total,
            'stock_snapshot' => $item->stock_snapshot,
        ])->values()->toArray();

        $statusHistory = $order->statusHistories->map(fn ($h) => [
            'status' => $h->status,
            'label' => $h->label ?? $this->statusLabel($h->status),
            'note' => $h->note,
            'created_by' => $h->created_by,
            'created_at' => $h->created_at ? $h->created_at->toIso8601String() : null,
        ])->values()->toArray();

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'customer_id' => $order->user_id,
            'status' => $order->status,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'customer' => [
                'name' => $order->name ?? '',
                'email' => $order->email ?? '',
                'phone' => $order->phone ?? '',
                'phone_alt' => $order->phone_alt ?? '',
            ],
            'shipping_address' => [
                'line1' => $order->line1 ?? '',
                'line2' => $order->line2 ?? '',
                'district' => $order->district ?? '',
                'city' => $order->city ?? '',
                'country' => $order->country ?? '',
            ],
            'pricing' => [
                'currency' => $order->currency ?? 'BDT',
                'subtotal' => (float) ($order->subtotal ?? 0),
                'delivery_charge' => (float) ($order->delivery_charge ?? 0),
                'discount' => (float) ($order->discount ?? 0),
                'discount_type' => $order->discount_type,
                'discount_amount' => $this->discountAmount($order),
                'coupon_code' => $order->coupon_code,
                'total' => (float) ($order->total ?? 0),
            ],
            'shipping' => [
                'method' => $order->shipping_method,
                'estimated_delivery_days' => $order->estimated_delivery_days,
            ],
            'summary' => [
                'total_items' => (int) ($order->total_items ?? 0),
                'total_quantity' => (int) ($order->total_quantity ?? 0),
            ],
            'items' => $items,
            'status_history' => $statusHistory,
            'notes' => $order->notes,
            'created_at' => $order->created_at?->toIso8601String(),
            'updated_at' => $order->updated_at?->toIso8601String(),
        ];
    }

    private function statusLabel($status): string
    {
        return match ($status) {
            'pending' => 'Order Placed',
            'confirmed' => 'Order Confirmed',
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
            'returned' => 'Returned',
            'refunded' => 'Refunded',
            default => ucfirst($status),
        };
    }
}
