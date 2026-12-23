<?php

use App\Http\Controllers\School\AnnouncementController;
use App\Http\Controllers\School\AttendanceController;
use App\Http\Controllers\School\DashboardController;
use App\Http\Controllers\School\FinanceController;
use App\Http\Controllers\School\GradeController;
use App\Http\Controllers\School\GroupController;
use App\Http\Controllers\School\ReportController;
use App\Http\Controllers\School\RoleDashboardController;
use App\Http\Controllers\School\SchoolYearController;
use App\Http\Controllers\School\SettingsController;
use App\Http\Controllers\School\StudentController;
use App\Http\Controllers\School\SubjectController;
use App\Http\Controllers\School\TeacherController;
use App\Support\SchoolRoles;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas de la escuela  →  /s/{school}/*
|--------------------------------------------------------------------------
| Todas exigen pertenecer a la escuela (school.auth, ver routes/web.php) y,
| además, un rol de App\Support\SchoolRoles. Los alumnos y tutores no entran
| aquí: tienen sus propios portales.
|
| En cada módulo las rutas de escritura van primero para que "create" no se
| confunda con el identificador de un registro.
*/

// ── Paneles por rol ───────────────────────────────────
Route::get('/dashboard', DashboardController::class)
    ->middleware(SchoolRoles::only(SchoolRoles::STAFF))
    ->name('dashboard');

Route::prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('admin', [RoleDashboardController::class, 'schoolAdmin'])
        ->middleware('role:school-admin|super-admin')->name('admin');
    Route::get('teacher', [RoleDashboardController::class, 'teacher'])
        ->middleware('role:teacher')->name('teacher');
    Route::get('cashier', [RoleDashboardController::class, 'cashier'])
        ->middleware('role:cashier')->name('cashier');
    Route::get('coordinator', [RoleDashboardController::class, 'coordinator'])
        ->middleware('role:coordinator')->name('coordinator');
    Route::get('secretary', [RoleDashboardController::class, 'secretary'])
        ->middleware('role:secretary')->name('secretary');
    Route::get('prefect', [RoleDashboardController::class, 'prefect'])
        ->middleware('role:prefect')->name('prefect');
    Route::get('counselor', [RoleDashboardController::class, 'counselor'])
        ->middleware('role:counselor')->name('counselor');
});

// ── Planeación: ciclos, materias y cierre de periodos ─
Route::middleware(SchoolRoles::only(SchoolRoles::PLANNING))->group(function () {
    Route::resource('school-years', SchoolYearController::class)
        ->except(['index', 'show'])
        ->parameters(['school-years' => 'school_year']);
    Route::patch('school-years/{school_year}/activate', [SchoolYearController::class, 'activate'])
        ->name('school-years.activate');
    Route::patch('school-years/{school_year}/close', [SchoolYearController::class, 'close'])
        ->name('school-years.close');
    Route::post('school-years/{school_year}/clone', [SchoolYearController::class, 'clone'])
        ->name('school-years.clone');

    Route::resource('subjects', SubjectController::class)->except(['index', 'show']);

    Route::patch('grades/lock-period/{period}', [GradeController::class, 'toggleLock'])
        ->name('grades.lock-period');
});

// ── Control escolar: altas, cambios y bajas ───────────
Route::middleware(SchoolRoles::only(SchoolRoles::ENROLLMENT))->group(function () {
    Route::resource('students', StudentController::class)->except(['index', 'show']);
    Route::patch('students/{student}/toggle', [StudentController::class, 'toggle'])
        ->name('students.toggle');
    Route::post('students/{student}/guardians', [StudentController::class, 'attachGuardian'])
        ->name('students.guardians.store');
    Route::delete('students/{student}/guardians/{guardian}', [StudentController::class, 'destroyGuardian'])
        ->name('students.guardians.destroy');
    Route::get('students/{student}/documents/{document}', [StudentController::class, 'document'])
        ->name('students.documents.show');

    Route::resource('teachers', TeacherController::class)->except(['index', 'show']);
    Route::resource('groups', GroupController::class)->except(['index', 'show']);

    Route::resource('announcements', AnnouncementController::class)->except(['index', 'show']);
    Route::patch('announcements/{announcement}/toggle-pin', [AnnouncementController::class, 'togglePin'])
        ->name('announcements.toggle-pin');
});

// ── Consulta para todo el personal ────────────────────
Route::middleware(SchoolRoles::only(SchoolRoles::STAFF))->group(function () {
    Route::resource('school-years', SchoolYearController::class)
        ->only(['index', 'show'])
        ->parameters(['school-years' => 'school_year']);
    Route::resource('students', StudentController::class)->only(['index', 'show']);
    Route::resource('teachers', TeacherController::class)->only(['index', 'show']);
    Route::resource('subjects', SubjectController::class)->only(['index', 'show']);
    Route::resource('groups', GroupController::class)->only(['index', 'show']);
    Route::resource('announcements', AnnouncementController::class)->only(['index', 'show']);
});

// ── Calificaciones ────────────────────────────────────
Route::middleware(SchoolRoles::only(SchoolRoles::GRADES_EDIT))->group(function () {
    Route::get('grades/edit', [GradeController::class, 'edit'])->name('grades.edit');
    Route::put('grades', [GradeController::class, 'update'])->name('grades.update');
});
Route::middleware(SchoolRoles::only(SchoolRoles::GRADES_VIEW))->group(function () {
    Route::get('grades', [GradeController::class, 'index'])->name('grades.index');
    Route::get('grades/report-card/{student}', [GradeController::class, 'reportCard'])->name('grades.report-card');
    Route::get('reports/report-card/{student}', [ReportController::class, 'reportCardPreview'])->name('reports.report-card');
    Route::get('reports/report-card/{student}/pdf', [ReportController::class, 'reportCardPdf'])
        ->middleware('throttle:reports')->name('reports.report-card.pdf');
});

// ── Asistencia ────────────────────────────────────────
Route::middleware(SchoolRoles::only(SchoolRoles::ATTENDANCE_EDIT))->group(function () {
    Route::get('attendance/edit', [AttendanceController::class, 'edit'])->name('attendance.edit');
    Route::put('attendance', [AttendanceController::class, 'update'])->name('attendance.update');
    Route::post('attendance/bulk', [AttendanceController::class, 'storeBulk'])->name('attendance.bulk');
    Route::post('attendance/justify', [AttendanceController::class, 'justify'])->name('attendance.justify');
});
Route::middleware(SchoolRoles::only(SchoolRoles::ATTENDANCE_VIEW))->group(function () {
    Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('attendance/report/{student}', [AttendanceController::class, 'report'])->name('attendance.report');
});

// ── Cobranza ──────────────────────────────────────────
Route::middleware(SchoolRoles::only(SchoolRoles::FINANCE))->group(function () {
    Route::get('finance/concepts', [FinanceController::class, 'concepts'])->name('finance.concepts');
    Route::post('finance/concepts', [FinanceController::class, 'storeConcept'])->name('finance.concepts.store');
    Route::put('finance/concepts/{concept}', [FinanceController::class, 'updateConcept'])->name('finance.concepts.update');
    Route::post('finance/generate-charges', [FinanceController::class, 'generateCharges'])->name('finance.generate');

    Route::get('finance/students/{student}', [FinanceController::class, 'studentAccount'])->name('finance.student');
    Route::post('finance/invoices', [FinanceController::class, 'storeInvoice'])->name('finance.invoices.store');
    Route::post('finance/invoices/{invoice}/payment', [FinanceController::class, 'registerPayment'])->name('finance.invoices.payment');
    Route::patch('finance/invoices/{invoice}/cancel', [FinanceController::class, 'cancelInvoice'])->name('finance.invoices.cancel');
    Route::get('finance/payments/{payment}/receipt', [FinanceController::class, 'receipt'])->name('finance.payments.receipt');

    Route::get('reports/income', [ReportController::class, 'incomeReport'])->name('reports.income');
    Route::get('reports/account-statement/{student}', [ReportController::class, 'accountStatementPreview'])->name('reports.account-statement');

    Route::middleware('throttle:reports')->group(function () {
        Route::get('finance/reports/income', [FinanceController::class, 'incomeReport'])->name('finance.reports.income');
        Route::get('reports/income/pdf', [ReportController::class, 'incomeReportPdf'])->name('reports.income.pdf');
        Route::get('reports/account-statement/{student}/pdf', [ReportController::class, 'accountStatementPdf'])->name('reports.account-statement.pdf');
    });
});

// ── Configuración (solo dirección; ver SettingsController::middleware) ──
Route::prefix('settings')->name('settings.')->group(function () {
    Route::get('/', [SettingsController::class, 'index'])->name('index');
    Route::post('general', [SettingsController::class, 'updateGeneral'])->name('general.update');
    Route::post('grading', [SettingsController::class, 'updateGrading'])->name('grading.update');
    Route::post('notifications', [SettingsController::class, 'updateNotifications'])->name('notifications.update');

    Route::post('users', [SettingsController::class, 'storeUser'])->name('users.store');
    Route::patch('users/{user}/role', [SettingsController::class, 'updateUserRole'])->name('users.role');
    Route::patch('users/{user}/toggle', [SettingsController::class, 'toggleUser'])->name('users.toggle');
    Route::post('users/{user}/password', [SettingsController::class, 'resetPassword'])->name('users.password');
    Route::delete('users/{user}', [SettingsController::class, 'destroyUser'])->name('users.destroy');
});
