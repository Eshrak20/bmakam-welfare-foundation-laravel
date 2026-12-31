<?php

use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\DonationController;
use App\Http\Controllers\Api\V1\AboutUsController;
use App\Http\Controllers\Api\V1\Admin\AboutUsAdminController;
use App\Http\Controllers\Api\V1\Admin\DiseaseTypeController as AdminDiseaseTypeController;
use App\Http\Controllers\Api\V1\Admin\DoctorController as AdminDoctorController;
use App\Http\Controllers\Api\V1\Admin\PatientController as AdminPatientController;
use App\Http\Controllers\Api\V1\Admin\SpeechAdminController;
use App\Http\Controllers\Api\V1\Admin\TreatmentCaseController as AdminTreatmentCaseController;
use App\Http\Controllers\Api\V1\FooterController;
use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\Api\V1\Public\DiseaseTypeController as PublicDiseaseTypeController;
use App\Http\Controllers\Api\V1\Public\DoctorController as PublicDoctorController;
use App\Http\Controllers\Api\V1\Public\TreatmentCaseController as PublicTreatmentCaseController;
use App\Http\Controllers\Api\V1\SectionController;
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
Route::get('/v1/sections', [SectionController::class, 'index']);
Route::get('/v1/sections/{slug}/entries', [SectionController::class, 'entries']);
Route::get('/v1/sections/{sectionSlug}/{entrySlug}', [SectionController::class, 'entry']);
Route::get('/v1/sections/{slug}', [SectionController::class, 'show']);
Route::get('/v1/treatment-cases', [PublicTreatmentCaseController::class, 'index']);
Route::get('/v1/treatment-cases/{case}/pdf', [PublicTreatmentCaseController::class, 'pdf'])->name('public-treatment-cases.pdf');
Route::get('/v1/treatment-cases/{slug}', [PublicTreatmentCaseController::class, 'show']);
Route::get('/v1/treatment-images/{image}', [PublicTreatmentCaseController::class, 'image'])->name('public-treatment-images.show');
Route::get('/v1/treatment-documents/{document}', [PublicTreatmentCaseController::class, 'document'])->name('public-treatment-documents.download');
Route::get('/v1/doctors', [PublicDoctorController::class, 'index']);
Route::get('/v1/doctors/{doctor}/image', [PublicDoctorController::class, 'image'])->name('public-doctors.image');
Route::get('/v1/doctors/{doctorCode}', [PublicDoctorController::class, 'show']);
Route::get('/v1/disease-types', [PublicDiseaseTypeController::class, 'index']);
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
    Route::get('/disease-types', [AdminDiseaseTypeController::class, 'index']);
    Route::prefix('patients')->controller(AdminPatientController::class)->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{patient}/treatment-cases', 'treatmentCases');
        Route::get('/{patient}', 'show');
        Route::put('/{patient}', 'update');
        Route::patch('/{patient}', 'update');
    });

    Route::prefix('doctors')->controller(AdminDoctorController::class)->group(function (): void {
        Route::get('/', 'index');
        Route::get('/{doctor}/patients', 'patients');
        Route::get('/{doctor}/treatment-cases', 'treatmentCases');
        Route::get('/{doctor}', 'show');
    });

    Route::prefix('treatment-cases')->controller(AdminTreatmentCaseController::class)->group(function (): void {
        Route::get('/', 'index');
        Route::get('/{treatmentCase}/pdf', 'downloadPdf')->name('admin.treatment-cases.pdf');
        Route::get('/{treatmentCase}', 'show');
    });
    Route::get('/treatment-documents/{document}', [AdminTreatmentCaseController::class, 'downloadDocument']);

    Route::prefix('about-us')->controller(AboutUsAdminController::class)->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{aboutUs}', 'show');
        Route::put('/{aboutUs}', 'update');
        Route::delete('/{aboutUs}', 'destroy');
        Route::post('/{aboutUs}/publish', 'publish');
        Route::post('/{aboutUs}/unpublish', 'unpublish');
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
