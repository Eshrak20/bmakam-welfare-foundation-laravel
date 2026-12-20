<?php

use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\DonationController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function (): void {
    Route::post('/donations', [DonationController::class, 'store']);
    Route::post('/contact-messages', [ContactMessageController::class, 'store']);
});
