<?php

namespace App\Http\Controllers\School;

use App\Domain\Academic\Actions\UpdateGradingConfigAction;
use App\Domain\School\Actions\UpdateSchoolGeneralAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGradingConfigRequest;
use App\Http\Requests\UpdateSchoolGeneralRequest;
use App\Http\Resources\SchoolResource;
use App\Models\GradeRubric;
use App\Models\GradingConfig;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolNotificationSetting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class SettingsController extends Controller implements HasMiddleware
{
    private const ALLOWED_SCHOOL_ROLES = [
        'school-admin',
        'coordinator',
        'cashier',
        'teacher',
        'secretary',
        'counselor',
        'prefect',
    ];

    public static function middleware(): array
    {
        return [
            new Middleware('role:school-admin'),
        ];
    }

    // ── Vista principal de configuración ─────────────

    public function index(School $school): Response
    {
        $config = GradingConfig::forCurrentSchool();
        $rubrics = GradeRubric::active()->get();
        $notifications = SchoolNotificationSetting::forCurrentSchool();

        $users = User::with('roles')
            ->where('school_id', $school->id)
            ->orderBy('name')
            ->paginate(20);

        $roles = Role::whereIn('name', self::ALLOWED_SCHOOL_ROLES)
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('School/Settings/Index', [
            'school' => new SchoolResource($school),
            'config' => $config,
            'rubrics' => $rubrics,
            'notifications' => $notifications,
            'users' => $users,
            'roles' => $roles,
        ]);
    }

    // ── Actualizar datos generales ────────────────────

    public function updateGeneral(
        UpdateSchoolGeneralRequest $request,
        School $school,
        UpdateSchoolGeneralAction $action
    ): RedirectResponse {
        $action->execute($request, $school);

        return back()->with('success',
            'Datos generales de la escuela actualizados.'
        );
    }

    // ── Actualizar configuración de calificaciones ────

    public function updateGrading(
        UpdateGradingConfigRequest $request,
        School $school,
        UpdateGradingConfigAction $action
    ): RedirectResponse {
        $config = GradingConfig::forCurrentSchool();

        try {
            $action->execute($request, $config);

            return back()->with('success',
                'Configuración de calificaciones actualizada.'
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors([
                'rubrics' => $e->getMessage(),
            ]);
        }
    }

    // ── Actualizar notificaciones ─────────────────────

    public function updateNotifications(
        Request $request,
        School $school
    ): RedirectResponse {
        $data = $request->validate([
            'notify_payment_received' => ['boolean'],
            'notify_payment_overdue' => ['boolean'],
            'notify_new_announcement' => ['boolean'],
            'notify_student_absence' => ['boolean'],
            'notify_grade_published' => ['boolean'],
            'parent_notify_grades' => ['boolean'],
            'parent_notify_absences' => ['boolean'],
            'parent_notify_payments' => ['boolean'],
            'parent_notify_announcements' => ['boolean'],
            'admin_email' => ['nullable', 'email'],
        ]);

        foreach ([
            'notify_payment_received',
            'notify_payment_overdue',
            'notify_new_announcement',
            'notify_student_absence',
            'notify_grade_published',
            'parent_notify_grades',
            'parent_notify_absences',
            'parent_notify_payments',
            'parent_notify_announcements',
        ] as $booleanField) {
            $data[$booleanField] = $request->boolean($booleanField);
        }

        SchoolNotificationSetting::forCurrentSchool()->update($data);

        return back()->with('success',
            'Configuración de notificaciones actualizada.'
        );
    }

    // ── Gestión de usuarios ───────────────────────────

    public function storeUser(
        Request $request,
        School $school
    ): RedirectResponse {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email',
                Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', Rule::in(self::ALLOWED_SCHOOL_ROLES)],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make(
                $data['password']
            ),
            'school_id' => $school->id,
            'active' => true,
            'email_verified_at' => now(),
        ]);

        $user->assignRole($data['role']);
        $this->linkProfile($user);

        return back()->with('success',
            "Usuario \"{$user->name}\" creado correctamente."
        );
    }

    /**
     * Une la cuenta con el expediente que ya tiene ese correo, para que el
     * docente, alumno o tutor vea sus propios datos al entrar.
     */
    private function linkProfile(User $user): void
    {
        $profile = match (true) {
            $user->hasRole('teacher') => Teacher::query(),
            $user->hasRole('student') => Student::query(),
            $user->hasAnyRole(['guardian', 'parent']) => Guardian::query()->where('has_portal_access', true),
            default => null,
        };

        $profile?->where('school_id', $user->school_id)
            ->where('email', $user->email)
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);
    }

    public function updateUserRole(
        Request $request,
        School $school,
        User $user
    ): RedirectResponse {
        abort_unless(
            $user->school_id === $school->id, 403
        );

        $request->validate([
            'role' => ['required', 'string', Rule::in(self::ALLOWED_SCHOOL_ROLES)],
        ]);

        abort_if($user->hasRole('super-admin'), 403);

        $user->syncRoles([$request->role]);

        return back()->with('success',
            "Rol de \"{$user->name}\" actualizado."
        );
    }

    public function toggleUser(
        Request $request,
        School $school,
        User $user
    ): RedirectResponse {
        abort_unless(
            $user->school_id === $school->id, 403
        );
        abort_if(
            $user->hasRole('super-admin'), 403
        );
        abort_if(
            $request->user()->id === $user->id, 422,
            'No puedes desactivar tu propia cuenta.'
        );

        $user->update(['active' => ! $user->active]);

        $status = $user->fresh()->active
            ? 'activado' : 'desactivado';

        return back()->with('success',
            "Usuario \"{$user->name}\" {$status}."
        );
    }

    public function resetPassword(
        Request $request,
        School $school,
        User $user
    ): RedirectResponse {
        abort_unless(
            $user->school_id === $school->id, 403
        );
        abort_if(
            $request->user()->id === $user->id, 422,
            'No puedes restablecer tu propia contraseña desde este flujo.'
        );

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8',
                'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make(
                $data['password']
            ),
        ]);

        return back()->with('success',
            "Contraseña de \"{$user->name}\" restablecida."
        );
    }

    public function destroyUser(
        School $school,
        User $user
    ): RedirectResponse {
        abort_unless(
            $user->school_id === $school->id, 403
        );
        abort_if(
            $user->hasRole('super-admin'), 403
        );
        abort_if(
            request()->user()->id === $user->id, 422,
            'No puedes eliminar tu propia cuenta.'
        );

        $user->delete();

        return back()->with('success',
            'Usuario eliminado.'
        );
    }
}
