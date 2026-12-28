<?php

use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\DonationController;
use App\Http\Controllers\Api\V1\AboutUsController;
use App\Http\Controllers\Api\V1\Admin\AboutUsAdminController;
use App\Http\Controllers\Api\V1\Admin\SpeechAdminController;
use App\Http\Controllers\Api\V1\FooterController;
use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\Api\V1\SpeechController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function (): void {
    Route::post('/donations', [DonationController::class, 'store']);
    Route::post('/contact-messages', [ContactMessageController::class, 'store']);
});

Route::get('/v1/footer', [FooterController::class, 'index']);
Route::get('/v1/about-us', [AboutUsController::class, 'index']);
Route::get('/v1/speeches', [SpeechController::class, 'index']);
Route::get('/v1/speeches/{speech}', [SpeechController::class, 'show']);
Route::prefix('v1/media')->controller(MediaController::class)->group(function () {
    Route::get('/categories', 'categories');
    Route::get('/categories/{category:slug}', 'category');

    Route::get('/albums', 'albums');
    Route::get('/albums/{album:slug}', 'album');
    Route::get('/albums/{album}/images', 'albumImages');

    Route::get('/videos', 'videos');
    Route::get('/videos/{video:slug}', 'video');
});

Route::middleware('auth:sanctum')->prefix('v1/admin')->group(function (): void {
    Route::prefix('about-us')->controller(AboutUsAdminController::class)->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{aboutUs}', 'show');
        Route::put('/{aboutUs}', 'update');
        Route::delete('/{aboutUs}', 'destroy');
        Route::post('/{aboutUs}/publish', 'publish');
        Route::post('/{aboutUs}/unpublish', 'unpublish');
        Route::post('/{aboutUs}/values', 'storeValue');
        Route::post('/{aboutUs}/statistics', 'storeStatistic');
        Route::post('/{aboutUs}/images', 'storeImage');
        Route::put('/{aboutUs}/values/{value}', 'updateValue');
        Route::delete('/{aboutUs}/values/{value}', 'destroyValue');
        Route::put('/{aboutUs}/statistics/{statistic}', 'updateStatistic');
        Route::delete('/{aboutUs}/statistics/{statistic}', 'destroyStatistic');
        Route::put('/{aboutUs}/images/{image}', 'updateImage');
        Route::delete('/{aboutUs}/images/{image}', 'destroyImage');
    });

    Route::patch('/speeches/reorder', [SpeechAdminController::class, 'reorder']);
    Route::prefix('speeches')->controller(SpeechAdminController::class)->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{speech}', 'show');
        Route::put('/{speech}', 'update');
        Route::delete('/{speech}', 'destroy');
        Route::post('/{speech}/publish', 'publish');
        Route::post('/{speech}/unpublish', 'unpublish');
    });
});
