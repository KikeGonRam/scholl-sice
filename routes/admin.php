<?php

use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\SchoolController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/dashboard', DashboardController::class)->name('dashboard');

Route::resource('schools', SchoolController::class);
Route::patch('schools/{school}/toggle', [SchoolController::class, 'toggle'])
    ->name('schools.toggle');

// Placeholder routes
Route::get('/users', fn () => Inertia::render('SuperAdmin/Users/Index'))->name('users.index');
Route::get('/reports', fn () => Inertia::render('SuperAdmin/Reports/Index'))->name('reports.index');
Route::get('/settings', fn () => Inertia::render('SuperAdmin/Settings/Index'))->name('settings.index');

