<?php

use App\Http\Controllers\School\AnnouncementController;
use App\Http\Controllers\School\AttendanceController;
use App\Http\Controllers\School\DashboardController;
use App\Http\Controllers\School\GradeController;
use App\Http\Controllers\School\GroupController;
use App\Http\Controllers\School\FinanceController;
use App\Http\Controllers\School\ReportController;
use App\Http\Controllers\School\RoleDashboardController;
use App\Http\Controllers\School\SettingsController;
use App\Http\Controllers\School\SchoolYearController;
use App\Http\Controllers\School\StudentController;
use App\Http\Controllers\School\SubjectController;
use App\Http\Controllers\School\TeacherController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Dashboard genérico (redirige según rol)
Route::get('/dashboard', DashboardController::class)->name('dashboard');

// ── Dashboards específicos por rol ──────────────────────────────────
Route::middleware(['auth', 'verified'])->group(function () {
    // School Admin
    Route::get('/dashboard/admin', [RoleDashboardController::class, 'schoolAdmin'])
        ->middleware('role:school-admin')
        ->name('dashboard.admin');

    // Teacher
    Route::get('/dashboard/teacher', [RoleDashboardController::class, 'teacher'])
        ->middleware('role:teacher')
        ->name('dashboard.teacher');

    // Cashier
    Route::get('/dashboard/cashier', [RoleDashboardController::class, 'cashier'])
        ->middleware('role:cashier')
        ->name('dashboard.cashier');

    // Coordinator
    Route::get('/dashboard/coordinator', [RoleDashboardController::class, 'coordinator'])
        ->middleware('role:coordinator')
        ->name('dashboard.coordinator');

    // Secretary
    Route::get('/dashboard/secretary', [RoleDashboardController::class, 'secretary'])
        ->middleware('role:secretary')
        ->name('dashboard.secretary');

    // Prefect
    Route::get('/dashboard/prefect', [RoleDashboardController::class, 'prefect'])
        ->middleware('role:prefect')
        ->name('dashboard.prefect');

    // Counselor
    Route::get('/dashboard/counselor', [RoleDashboardController::class, 'counselor'])
        ->middleware('role:counselor')
        ->name('dashboard.counselor');
});

// ── Ciclos escolares ──────────────────────────────────
Route::resource('school-years', SchoolYearController::class)
    ->parameters(['school-years' => 'school_year']);

Route::patch(
    'school-years/{school_year}/activate',
    [SchoolYearController::class, 'activate']
)->name('school-years.activate');

Route::patch(
    'school-years/{school_year}/close',
    [SchoolYearController::class, 'close']
)->name('school-years.close');

Route::post(
    'school-years/{school_year}/clone',
    [SchoolYearController::class, 'clone']
)->name('school-years.clone');

// ── Alumnos ───────────────────────────────────────────
Route::resource('students', StudentController::class);

Route::patch(
    'students/{student}/toggle',
    [StudentController::class, 'toggle']
)->name('students.toggle');

Route::post(
    'students/{student}/guardians',
    [StudentController::class, 'attachGuardian']
)->name('students.guardians.store');

Route::delete(
    'students/{student}/guardians/{guardian}',
    [StudentController::class, 'destroyGuardian']
)->name('students.guardians.destroy');

// ── Docentes ─────────────────────────────────────────
Route::resource('teachers', TeacherController::class);

// ── Materias ─────────────────────────────────────────
Route::resource('subjects', SubjectController::class);

// ── Grupos ───────────────────────────────────────────
Route::resource('groups', GroupController::class);

// ── Calificaciones ────────────────────────────────────
Route::get('grades', [GradeController::class, 'index'])->name('grades.index');
Route::get('grades/edit', [GradeController::class, 'edit'])->name('grades.edit');
Route::put('grades', [GradeController::class, 'update'])->name('grades.update');
Route::get('grades/report-card/{student}', [GradeController::class, 'reportCard'])->name('grades.report-card');
Route::patch('grades/lock-period/{period}', [GradeController::class, 'toggleLock'])->name('grades.lock-period');

// ── Asistencias ───────────────────────────────────────
Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
Route::get('attendance/edit', [AttendanceController::class, 'edit'])->name('attendance.edit');
Route::put('attendance', [AttendanceController::class, 'update'])->name('attendance.update');
Route::post('attendance/bulk', [AttendanceController::class, 'storeBulk'])->name('attendance.bulk');
Route::post('attendance/justify', [AttendanceController::class, 'justify'])->name('attendance.justify');
Route::get('attendance/report/{student}', [AttendanceController::class, 'report'])->name('attendance.report');

// ── Anuncios ──────────────────────────────────────────
Route::resource('announcements', AnnouncementController::class);
Route::patch('announcements/{announcement}/toggle-pin', [AnnouncementController::class, 'togglePin'])->name('announcements.toggle-pin');

// ── Reportes PDF ──────────────────────────────────────
Route::get('reports/report-card/{student}', [ReportController::class, 'reportCardPreview'])->name('reports.report-card');
Route::get('reports/report-card/{student}/pdf', [ReportController::class, 'reportCardPdf'])->name('reports.report-card.pdf');
Route::get('reports/account-statement/{student}', [ReportController::class, 'accountStatementPreview'])->name('reports.account-statement');
Route::get('reports/account-statement/{student}/pdf', [ReportController::class, 'accountStatementPdf'])->name('reports.account-statement.pdf');
Route::get('reports/income', [ReportController::class, 'incomeReport'])->name('reports.income');
Route::get('reports/income/pdf', [ReportController::class, 'incomeReportPdf'])->name('reports.income.pdf');

// ── Cobranza ──────────────────────────────────────────

// Conceptos de pago
Route::get('finance/concepts',
    [FinanceController::class, 'concepts']
)->name('finance.concepts');

Route::post('finance/concepts',
    [FinanceController::class, 'storeConcept']
)->name('finance.concepts.store');

Route::put('finance/concepts/{concept}',
    [FinanceController::class, 'updateConcept']
)->name('finance.concepts.update');

// Generacion de cargos
Route::post('finance/generate-charges',
    [FinanceController::class, 'generateCharges']
)->name('finance.generate');

// Estado de cuenta por alumno
Route::get('finance/students/{student}',
    [FinanceController::class, 'studentAccount']
)->name('finance.student');

// Cargo manual
Route::post('finance/invoices',
    [FinanceController::class, 'storeInvoice']
)->name('finance.invoices.store');

// Registrar pago
Route::post('finance/invoices/{invoice}/payment',
    [FinanceController::class, 'registerPayment']
)->name('finance.invoices.payment');

// Cancelar cargo
Route::patch('finance/invoices/{invoice}/cancel',
    [FinanceController::class, 'cancelInvoice']
)->name('finance.invoices.cancel');

// Reporte de ingresos
Route::get('finance/reports/income',
    [FinanceController::class, 'incomeReport']
)->middleware('throttle:reports')->name('finance.reports.income');

// ── Configuración de escuela ──────────────────────────
Route::get('settings',
    [SettingsController::class, 'index']
)->name('settings.index');

Route::post('settings/general',
    [SettingsController::class, 'updateGeneral']
)->name('settings.general.update');

Route::post('settings/grading',
    [SettingsController::class, 'updateGrading']
)->name('settings.grading.update');

Route::post('settings/notifications',
    [SettingsController::class, 'updateNotifications']
)->name('settings.notifications.update');

// Usuarios de la escuela
Route::post('settings/users',
    [SettingsController::class, 'storeUser']
)->name('settings.users.store');

Route::patch('settings/users/{user}/role',
    [SettingsController::class, 'updateUserRole']
)->name('settings.users.role');

Route::patch('settings/users/{user}/toggle',
    [SettingsController::class, 'toggleUser']
)->name('settings.users.toggle');

Route::post('settings/users/{user}/password',
    [SettingsController::class, 'resetPassword']
)->name('settings.users.password');

Route::delete('settings/users/{user}',
    [SettingsController::class, 'destroyUser']
)->name('settings.users.destroy');
