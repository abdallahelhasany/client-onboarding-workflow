<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ChecklistItemController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TemplateController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::resource('templates', TemplateController::class)->only(['index', 'create', 'store', 'show']);
    Route::resource('onboardings', OnboardingController::class)->only(['index', 'create', 'store', 'show']);

    Route::patch('stages/{stage}/checklist', [ChecklistItemController::class, 'update'])->name('stages.checklist.update');

    Route::post('onboardings/{onboarding}/payments', [PaymentController::class, 'store'])->name('onboardings.payments.store');
    Route::post('onboardings/{onboarding}/documents', [DocumentController::class, 'store'])->name('onboardings.documents.store');
    Route::get('documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
});
