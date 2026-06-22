<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['required', 'string', 'max:2000'],
        ]);

        $review = Review::updateOrCreate(
            ['product_id' => $data['product_id'], 'user_id' => $request->user()->id],
            ['rating' => $data['rating'], 'review' => $data['review'], 'approved' => true]
        );
        $wasCreated = $review->wasRecentlyCreated;

        $product = Product::find($data['product_id']);
        $product->update(['average_rating' => $product->reviews()->where('approved', true)->avg('rating') ?: 0]);

        return response()->json($review->load('user:id,name'), $wasCreated ? 201 : 200);
    }

    public function destroy(Request $request, Review $review)
    {
        abort_unless(
            $request->user()->id === $review->user_id || $request->user()->role === 'admin',
            403,
            'You can only delete your own review.'
        );

        $product = $review->product;
        $review->delete();
        $product->update([
            'average_rating' => $product->reviews()->where('approved', true)->avg('rating') ?: 0,
        ]);

        return response()->json(['message' => 'Review deleted.']);
    }
}
