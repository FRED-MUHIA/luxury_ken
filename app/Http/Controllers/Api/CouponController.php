<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function validateCode(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        $coupon = Coupon::where('code', strtoupper($data['code']))->first();
        $discount = $coupon?->discountFor((float) $data['subtotal']) ?? 0;

        return response()->json([
            'valid' => $discount > 0,
            'discount' => $discount,
            'coupon' => $discount > 0 ? $coupon : null,
        ]);
    }
}
