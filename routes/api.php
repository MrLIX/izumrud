<?php

use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:bookings');
Route::get('/reviews', [ReviewController::class, 'index'])->middleware('throttle:public-read');
Route::post('/reviews', [ReviewController::class, 'store'])->middleware('throttle:reviews');
Route::get('/gallery', [ContentController::class, 'gallery'])->middleware('throttle:public-read');
Route::get('/board-games', [ContentController::class, 'boardGames'])->middleware('throttle:public-read');
Route::get('/social/instagram', [ContentController::class, 'instagram'])->middleware('throttle:public-read');
Route::post('/telegram/webhook', TelegramWebhookController::class)->middleware('throttle:telegram');
