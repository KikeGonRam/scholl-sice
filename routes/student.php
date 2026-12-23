<?php

use App\Http\Controllers\Student\StudentPortalController;
use Illuminate\Support\Facades\Route;

Route::middleware('student.profile')->group(function () {

    Route::get('/dashboard',
        [StudentPortalController::class, 'dashboard']
    )->name('dashboard');

    Route::get('/grades',
        [StudentPortalController::class, 'grades']
    )->name('grades');

    Route::get('/attendance',
        [StudentPortalController::class, 'attendance']
    )->name('attendance');

    Route::get('/schedule',
        [StudentPortalController::class, 'schedule']
    )->name('schedule');

    Route::get('/finance',
        [StudentPortalController::class, 'finance']
    )->name('finance');

    Route::get('/announcements',
        [StudentPortalController::class, 'announcements']
    )->name('announcements');

    Route::get('/boleta',
        [StudentPortalController::class, 'downloadBoleta']
    )->middleware('throttle:exports')->name('boleta');

    Route::get('/payments/{payment}/receipt',
        [StudentPortalController::class, 'receipt']
    )->middleware('throttle:exports')->name('payments.receipt');

    Route::get('/messages',
        [StudentPortalController::class, 'messages']
    )->name('messages.index');

    Route::post('/messages',
        [StudentPortalController::class, 'sendMessage']
    )->name('messages.send');

    Route::get('/messages/{thread}',
        [StudentPortalController::class, 'showThread']
    )->name('messages.show');

    Route::post('/messages/{thread}/reply',
        [StudentPortalController::class, 'replyMessage']
    )->name('messages.reply');

    Route::get('/profile',
        [StudentPortalController::class, 'profile']
    )->name('profile');

    Route::patch('/profile',
        [StudentPortalController::class, 'updateProfile']
    )->name('profile.update');
});
