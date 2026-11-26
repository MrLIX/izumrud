<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $page = Review::published()
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate((int) config('izumrud.reviews.per_page'));

        return response()->json([
            'data' => collect($page->items())->map->toPublicArray()->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function store(StoreReviewRequest $request, ReviewService $service): JsonResponse
    {
        [$review, $created] = $service->submit($request->reviewData());

        return response()->json([
            'id' => $review->id,
            'message' => __('site.reviews.success'),
        ], $created ? 201 : 200);
    }
}
