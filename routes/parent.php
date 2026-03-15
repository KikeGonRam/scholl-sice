<?php

use App\Http\Controllers\Parent\ParentPortalController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [ParentPortalController::class, 'dashboard'])->name('dashboard');

// Calificaciones de un hijo
Route::get('/students/{student}/grades', [ParentPortalController::class, 'grades'])
    ->name('students.grades');

// Asistencias de un hijo
Route::get('/students/{student}/attendance', [ParentPortalController::class, 'attendance'])
    ->name('students.attendance');

// Estado de cuenta de un hijo
Route::get('/students/{student}/finance', [ParentPortalController::class, 'finance'])
    ->name('students.finance');

// Anuncios
Route::get('/announcements', [ParentPortalController::class, 'announcements'])
    ->name('announcements');
