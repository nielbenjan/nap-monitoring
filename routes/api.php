<?php

use App\Http\Controllers\SubscriberApplicationController;
use Illuminate\Support\Facades\Route;

Route::post('/subscriber-applications', [SubscriberApplicationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('subscriber-applications.store');

Route::post('/subscriber-applications/email-availability', [SubscriberApplicationController::class, 'checkEmailAvailability'])
    ->middleware('throttle:30,1')
    ->name('subscriber-applications.email-availability');
