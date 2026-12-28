<?php

use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\DonationController;
use App\Http\Controllers\Api\V1\FooterController;
use App\Http\Controllers\Api\V1\MediaController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function (): void {
    Route::post('/donations', [DonationController::class, 'store']);
    Route::post('/contact-messages', [ContactMessageController::class, 'store']);
});

Route::get('/v1/footer', [FooterController::class, 'index']);
Route::prefix('v1/media')->controller(MediaController::class)->group(function () {
    Route::get('/categories', 'categories');
    Route::get('/categories/{category:slug}', 'category');

    Route::get('/albums', 'albums');
    Route::get('/albums/{album:slug}', 'album');
    Route::get('/albums/{album}/images', 'albumImages');

    Route::get('/videos', 'videos');
    Route::get('/videos/{video:slug}', 'video');
});