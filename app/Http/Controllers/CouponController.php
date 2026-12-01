<?php

namespace App\Http\Controllers;

<<<<<<< HEAD
use App\Models\Cart;
use App\Models\Coupon;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function verifyCoupon(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'subtotal' => 'nullable|numeric|min:0',
        ]);

        $coupon = Coupon::where('code', $request->code)->first();
        if (! $coupon) {
            return $this->error('Invalid coupon code');
        }

        // Use the client-provided subtotal only if given; otherwise the user's selected cart.
        $subtotal = $request->filled('subtotal')
            ? (float) $request->subtotal
            : (float) Cart::where('user_id', $request->user()->id)->where('is_selected', true)->sum('total');

        if ($message = $coupon->validationError($subtotal)) {
            return $this->error($message);
        }

        return $this->success('Coupon code is valid', $coupon);
    }

    public function getCoupons()
    {
        return $this->success('Coupons retrieved successfully', Coupon::all());
    }

    public function addCoupon(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:coupons,code',
            'type' => 'required|in:fixed,percentage',
            'discount' => 'required|numeric|min:0|'.($request->type === 'percentage' ? 'max:100' : 'max:99999999'),
            'is_active' => 'nullable|boolean',
            'expires_at' => 'nullable|date',
            'usage_limit' => 'nullable|integer|min:1',
            'min_order' => 'nullable|numeric|min:0',
        ]);

        $coupon = Coupon::create($data);

        return $this->success('Coupon created successfully', $coupon->fresh());
    }

    public function updateCoupon(Request $request)
    {
        $coupon = Coupon::find($request->id);
        if (! $coupon) {
            return $this->error('Coupon not found', 404);
        }

        $data = $request->validate([
            'code' => 'required|string|max:50|unique:coupons,code,'.$coupon->id,
            'type' => 'required|in:fixed,percentage',
            'discount' => 'required|numeric|min:0|'.($request->type === 'percentage' ? 'max:100' : 'max:99999999'),
            'is_active' => 'nullable|boolean',
            'expires_at' => 'nullable|date',
            'usage_limit' => 'nullable|integer|min:1',
            'min_order' => 'nullable|numeric|min:0',
        ]);

        $coupon->update($data);

        return $this->success('Coupon updated successfully', $coupon->fresh());
    }

    public function deleteCoupon(Request $request, $id)
    {
        $coupon = Coupon::find($id);
        if (! $coupon) {
            return $this->error('Coupon not found', 404);
        }
        $coupon->delete();

=======
use Illuminate\Http\Request;
use App\Models\Coupon;

class CouponController extends Controller {

    public function verifyCoupon(Request $request) {
        try {
            $request->validate([
                'code' => 'required|string'
            ]);

            $coupon = Coupon::where('code', $request->code)->first();
            if (!$coupon) {
                return $this->error('Invalid coupon code');
            }

            // Check if coupon is active
            if (isset($coupon->is_active) && !$coupon->is_active) {
                return $this->error('This coupon is no longer active');
            }

            // Check expiration if exists
            if (isset($coupon->expires_at) && now()->gt($coupon->expires_at)) {
                return $this->error('This coupon has expired');
            }

            // Check usage limit if exists
            if (isset($coupon->usage_limit) && isset($coupon->times_used) && $coupon->times_used >= $coupon->usage_limit) {
                return $this->error('This coupon has reached its usage limit');
            }

            return $this->success('Coupon code is valid', $coupon);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->error($e->getMessage());
        } catch (\Exception $e) {
            return $this->error('Failed to verify coupon: ' . $e->getMessage());
        }
    }

    public function getCoupons() {
        $coupons = Coupon::all();
        return $this->success('Coupons retrieved successfully', $coupons);
    }

    public function addCoupon(Request $request) {
        $coupon = new Coupon();
        $coupon->code = $request->code;
        $coupon->type = $request->type;
        $coupon->discount = $request->discount;
        $coupon->save();
        return $this->success('Coupon created successfully', $coupon);
    }

    public function updateCoupon(Request $request) {
        try {
            $coupon = Coupon::find($request->id);
            if (!$coupon) {
                return $this->error('Coupon not found');
            }

            $request->validate([
                'code' => 'required|string|unique:coupons,code,' . $coupon->id,
                'type' => 'required|in:fixed,percentage',
                'discount' => 'required|numeric|min:0'
            ]);

            $coupon->code = $request->code;
            $coupon->type = $request->type;
            $coupon->discount = $request->discount;
            $coupon->save();

            return $this->success('Coupon updated successfully', $coupon);
        } catch (\Exception $e) {
            return $this->error('Failed to update coupon: ' . $e->getMessage());
        }
    }

    public function deleteCoupon(Request $request, $id) {
        $coupon = Coupon::find($id);
        $coupon->delete();
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
        return $this->success('Coupon deleted successfully', $coupon);
    }
}
