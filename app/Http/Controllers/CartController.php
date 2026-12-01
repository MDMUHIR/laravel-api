<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function getCart(Request $request)
    {
<<<<<<< HEAD
        $cart = Cart::with(['product.images', 'variant.images', 'variant.attributes'])
            ->where('user_id', $request->user()->id)
            ->get();

        // Keep stored prices in sync with the catalogue so totals shown are what will be charged.
        foreach ($cart as $item) {
            if (! $item->variant && ! $item->product) {
                continue;
            }
            $current = round((float) $item->effective_price, 2);
            if ((float) $item->price !== $current) {
                $item->price = $current;
                $item->total = $current * $item->quantity;
                $item->save();
            }
        }
=======
        $cart = Cart::with([
            'product.images',
            'variant.images',
        ])->where('user_id', $request->user()->id)->get();
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225

        return $this->success('Get cart', $cart);
    }

    public function addToCart(Request $request)
    {
        $items = $request->items;

        if (! $items || ! is_array($items)) {
            $this->validate($request, [
                'product_id' => 'required|integer',
<<<<<<< HEAD
                'variant_id' => 'nullable|integer',
=======
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
                'quantity' => 'required|integer|min:1',
            ]);

            $items = [[
                'product_id' => $request->product_id,
                'variant_id' => $request->variant_id ?? null,
                'quantity' => $request->quantity,
            ]];
        }

        $addedItems = [];
        $errors = [];

        foreach ($items as $index => $item) {
<<<<<<< HEAD
            $label = 'Item '.($index + 1).': ';
=======
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
            $productId = $item['product_id'] ?? null;
            $variantId = $item['variant_id'] ?? null;
            $quantity = $item['quantity'] ?? 1;

            if (! $productId) {
<<<<<<< HEAD
                $errors[] = $label.'Product ID is required';
                continue;
            }

            if (! is_numeric($quantity) || (int) $quantity < 1) {
                $errors[] = $label.'Quantity must be at least 1';
                continue;
            }
            $quantity = (int) $quantity;

            $product = Product::active()->find($productId);
            if (! $product) {
                $errors[] = $label.'Product not found';
=======
                $errors[] = 'Item '.($index + 1).': Product ID is required';

                continue;
            }

            if (! is_numeric($quantity) || $quantity < 1) {
                $errors[] = 'Item '.($index + 1).': Quantity must be at least 1';

                continue;
            }

            $product = Product::find($productId);
            if (! $product) {
                $errors[] = 'Item '.($index + 1).': Product not found';

>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
                continue;
            }

            $variant = null;
<<<<<<< HEAD

            if ($variantId) {
                $variant = ProductVariant::where('id', $variantId)->where('product_id', $product->id)->first();
                if (! $variant) {
                    $errors[] = $label.'Variant not found';
                    continue;
                }
                $price = $variant->unitPrice();
                $stock = $variant->stock;
            } elseif ($product->variants()->exists()) {
                $errors[] = $label.'Please select a variant';
                continue;
            } else {
                $price = $product->unitPrice();
                $stock = $product->stock;
            }

            $existCart = Cart::where('user_id', $request->user()->id)
                ->where('product_id', $product->id)
                ->when($variant, fn ($q) => $q->where('variant_id', $variant->id), fn ($q) => $q->whereNull('variant_id'))
                ->first();

            $newQuantity = $quantity + ($existCart?->quantity ?? 0);

            if ($stock !== null && $newQuantity > $stock) {
                $errors[] = $label.'Requested quantity exceeds available stock';
                continue;
            }

            if ($existCart) {
                $existCart->quantity = $newQuantity;
                $existCart->price = $price;
                $existCart->total = $newQuantity * $price;
=======
            $price = $item['price'] ?? null;

            if ($variantId) {
                $variant = ProductVariant::where('id', $variantId)
                    ->where('product_id', $productId)
                    ->first();

                if (! $variant) {
                    $errors[] = 'Item '.($index + 1).': Variant not found';

                    continue;
                }

                $price = $price ?? ($variant->offer_price ?? $variant->price);

                if ($variant->stock !== null && $quantity > $variant->stock) {
                    $errors[] = 'Item '.($index + 1).': Requested quantity exceeds available stock';

                    continue;
                }
            } elseif ($product->variants()->exists()) {
                $errors[] = 'Item '.($index + 1).': Please select a variant';

                continue;
            } else {
                $price = $price ?? ($product->offer_price ?? $product->price);

                if ($product->stock !== null && $quantity > $product->stock) {
                    $errors[] = 'Item '.($index + 1).': Requested quantity exceeds available stock';

                    continue;
                }
            }

            $query = Cart::where('user_id', $request->user()->id)
                ->where('product_id', $productId);

            if ($variantId) {
                $query->where('variant_id', $variantId);
            } else {
                $query->whereNull('variant_id');
            }

            $existCart = $query->first();

            if ($existCart) {
                $newQuantity = $existCart->quantity + $quantity;

                if ($variant && $variant->stock !== null && $newQuantity > $variant->stock) {
                    $errors[] = 'Item '.($index + 1).': Requested quantity exceeds available stock';

                    continue;
                } elseif (! $variant && $product->stock !== null && $newQuantity > $product->stock) {
                    $errors[] = 'Item '.($index + 1).': Requested quantity exceeds available stock';

                    continue;
                }

                $existCart->quantity = $newQuantity;
                $existCart->total = $existCart->quantity * $existCart->price;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
                $existCart->save();
                $addedItems[] = $existCart;
            } else {
                $cart = new Cart;
                $cart->user_id = $request->user()->id;
<<<<<<< HEAD
                $cart->product_id = $product->id;
                $cart->variant_id = $variant?->id;
=======
                $cart->product_id = $productId;
                $cart->variant_id = $variantId;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
                $cart->quantity = $quantity;
                $cart->price = $price;
                $cart->total = $quantity * $price;
                $cart->save();
                $addedItems[] = $cart;
            }
        }

        if (empty($addedItems) && ! empty($errors)) {
            return $this->error(implode('. ', $errors), 400);
        }

        if (! empty($errors)) {
            return $this->success('Some items added to cart with warnings', [
                'added' => $addedItems,
                'warnings' => $errors,
            ]);
        }

        return $this->success('Added to cart', $addedItems);
    }

    public function updateCart(Request $request)
    {
        $this->validate($request, [
            'cart_id' => 'required|integer',
            'quantity' => 'required|integer|min:1',
        ]);

<<<<<<< HEAD
        $cart = Cart::with(['product', 'variant'])
            ->where('user_id', $request->user()->id)
=======
        $cart = Cart::where('user_id', $request->user()->id)
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
            ->where('id', $request->cart_id)
            ->first();

        if (! $cart) {
            return $this->error('Cart item not found', 404);
        }

<<<<<<< HEAD
        $stock = $cart->effective_stock;
        if ($stock !== null && $request->quantity > $stock) {
            return $this->error('Requested quantity exceeds available stock', 400);
        }

        $price = round((float) $cart->effective_price, 2);
        $cart->quantity = (int) $request->quantity;
        $cart->price = $price;
        $cart->total = $cart->quantity * $price;
=======
        if ($cart->variant) {
            if ($cart->variant->stock !== null && $request->quantity > $cart->variant->stock) {
                return $this->error('Requested quantity exceeds available stock', 400);
            }
        } elseif ($cart->product->stock !== null && $request->quantity > $cart->product->stock) {
            return $this->error('Requested quantity exceeds available stock', 400);
        }

        $cart->quantity = $request->quantity;
        $cart->total = $request->quantity * $cart->price;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
        $cart->save();

        return $this->success('Update cart', $cart);
    }

    public function deleteCart(Request $request, $id)
    {
<<<<<<< HEAD
        $cart = Cart::where('user_id', $request->user()->id)->where('id', $id)->first();
=======
        $cart = Cart::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->first();
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225

        if (! $cart) {
            return $this->error('Cart item not found', 404);
        }

        $cart->delete();

        return $this->success('Delete cart', null);
    }

    public function toggleSelection(Request $request)
    {
<<<<<<< HEAD
        $this->validate($request, [
            'cart_id' => 'required|integer',
            'is_selected' => 'required|boolean',
        ]);

        $cart = Cart::where('user_id', $request->user()->id)->where('id', $request->cart_id)->first();
=======
        $cart = Cart::where('user_id', $request->user()->id)
            ->where('id', $request->cart_id)
            ->first();
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225

        if (! $cart) {
            return $this->error('Cart item not found', 404);
        }

<<<<<<< HEAD
        $cart->is_selected = $request->boolean('is_selected');
=======
        $cart->is_selected = $request->is_selected;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
        $cart->save();

        return $this->success('Cart selection updated', $cart);
    }

    public function selectAll(Request $request)
    {
<<<<<<< HEAD
        $count = Cart::where('user_id', $request->user()->id)->where('is_selected', false)->update(['is_selected' => true]);

        if ($count === 0) {
            return $this->error('No unselected items in cart', 400);
        }

=======
        $cart = Cart::where('user_id', $request->user()->id)
            ->where('is_selected', false)
            ->get();

        if ($cart->isEmpty()) {
            return $this->error('No unselected items in cart', 400);
        }

        $count = $cart->count();
        Cart::where('user_id', $request->user()->id)
            ->where('is_selected', false)
            ->update(['is_selected' => true]);

>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
        return $this->success("Selected $count items for checkout", null);
    }

    public function deselectAll(Request $request)
    {
<<<<<<< HEAD
        $count = Cart::where('user_id', $request->user()->id)->where('is_selected', true)->update(['is_selected' => false]);
=======
        $count = Cart::where('user_id', $request->user()->id)
            ->where('is_selected', true)
            ->count();
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225

        if ($count === 0) {
            return $this->error('No selected items in cart', 400);
        }

<<<<<<< HEAD
=======
        Cart::where('user_id', $request->user()->id)
            ->where('is_selected', true)
            ->update(['is_selected' => false]);

>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
        return $this->success("Deselected $count items", null);
    }
}
