<?php

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Rutas públicas
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('home');

Route::get('/dashboard', function () {
    // La redirección real vive en RedirectBasedOnRole para evitar inconsistencias.
    return redirect()->route('home');
})->middleware(['auth', 'verified', 'redirect.role'])->name('dashboard');

/*
|--------------------------------------------------------------------------
| Rutas Super Admin  →  /admin/*
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'verified', 'role:super-admin'])
    ->group(base_path('routes/admin.php'));

/*
|--------------------------------------------------------------------------
| Rutas por escuela  →  /s/{school}/*
|--------------------------------------------------------------------------
*/
Route::prefix('s/{school}')
    ->name('school.')
    ->middleware(['auth', 'verified', 'school', 'school.auth'])
    ->group(base_path('routes/school.php'));

/*
|--------------------------------------------------------------------------
| Portal Padre / Tutor  →  /parent/*
|--------------------------------------------------------------------------
*/
Route::prefix('parent')
    ->name('parent.')
    ->middleware(['auth', 'verified', 'role:guardian|parent'])
    ->group(base_path('routes/parent.php'));

/*
|--------------------------------------------------------------------------
| Portal Alumno  →  /student/*
|--------------------------------------------------------------------------
*/
Route::prefix('student')
    ->name('student.')
    ->middleware(['auth', 'verified', 'role:student'])
    ->group(base_path('routes/student.php'));
