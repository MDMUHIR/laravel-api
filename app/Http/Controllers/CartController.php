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

        return $this->success('Get cart', $cart);
    }

    public function addToCart(Request $request)
    {
        $items = $request->items;

        if (! $items || ! is_array($items)) {
            $this->validate($request, [
                'product_id' => 'required|integer',
                'variant_id' => 'nullable|integer',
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
            $label = 'Item '.($index + 1).': ';
            $productId = $item['product_id'] ?? null;
            $variantId = $item['variant_id'] ?? null;
            $quantity = $item['quantity'] ?? 1;

            if (! $productId) {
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
                continue;
            }

            $variant = null;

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
                $existCart->save();
                $addedItems[] = $existCart;
            } else {
                $cart = new Cart;
                $cart->user_id = $request->user()->id;
                $cart->product_id = $product->id;
                $cart->variant_id = $variant?->id;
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

        $cart = Cart::with(['product', 'variant'])
            ->where('user_id', $request->user()->id)
            ->where('id', $request->cart_id)
            ->first();

        if (! $cart) {
            return $this->error('Cart item not found', 404);
        }

        $stock = $cart->effective_stock;
        if ($stock !== null && $request->quantity > $stock) {
            return $this->error('Requested quantity exceeds available stock', 400);
        }

        $price = round((float) $cart->effective_price, 2);
        $cart->quantity = (int) $request->quantity;
        $cart->price = $price;
        $cart->total = $cart->quantity * $price;
        $cart->save();

        return $this->success('Update cart', $cart);
    }

    public function deleteCart(Request $request, $id)
    {
        $cart = Cart::where('user_id', $request->user()->id)->where('id', $id)->first();

        if (! $cart) {
            return $this->error('Cart item not found', 404);
        }

        $cart->delete();

        return $this->success('Delete cart', null);
    }

    public function toggleSelection(Request $request)
    {
        $this->validate($request, [
            'cart_id' => 'required|integer',
            'is_selected' => 'required|boolean',
        ]);

        $cart = Cart::where('user_id', $request->user()->id)->where('id', $request->cart_id)->first();

        if (! $cart) {
            return $this->error('Cart item not found', 404);
        }

        $cart->is_selected = $request->boolean('is_selected');
        $cart->save();

        return $this->success('Cart selection updated', $cart);
    }

    public function selectAll(Request $request)
    {
        $count = Cart::where('user_id', $request->user()->id)->where('is_selected', false)->update(['is_selected' => true]);

        if ($count === 0) {
            return $this->error('No unselected items in cart', 400);
        }

        return $this->success("Selected $count items for checkout", null);
    }

    public function deselectAll(Request $request)
    {
        $count = Cart::where('user_id', $request->user()->id)->where('is_selected', true)->update(['is_selected' => false]);

        if ($count === 0) {
            return $this->error('No selected items in cart', 400);
        }

        return $this->success("Deselected $count items", null);
    }
}
