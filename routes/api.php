<?php

use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\DonationController;
use App\Http\Controllers\Api\V1\FooterController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function (): void {
    Route::post('/donations', [DonationController::class, 'store']);
    Route::post('/contact-messages', [ContactMessageController::class, 'store']);
});

Route::get('/v1/footer', [FooterController::class, 'index']);
