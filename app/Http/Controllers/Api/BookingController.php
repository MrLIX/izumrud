<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, BookingService $service): JsonResponse
    {
        [$booking, $created] = $service->create($request->bookingData());

        // Успех возвращается только после фактического сохранения в БД.
        return response()->json([
            'id' => $booking->id,
            'nights' => $booking->nights(),
            'created' => $created,
            'message' => __('site.booking.success'),
        ], $created ? 201 : 200);
    }
}
