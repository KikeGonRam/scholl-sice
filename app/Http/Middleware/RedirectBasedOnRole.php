<?php

namespace App\Http\Middleware;

use App\Models\Guardian;
use App\Models\School;
use App\Models\Student;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class RedirectBasedOnRole
{
    /**
     * Mapeo de roles a sus dashboards específicos.
     * Para roles de escuela, usamos 'school.dashboard' genérico que luego redirige internamente.
     */
    private const ROLE_DASHBOARDS = [
        'super-admin' => 'admin.dashboard',
        'student' => 'student.dashboard',
        'guardian' => 'parent.dashboard',
        'parent' => 'parent.dashboard',
        // Roles de escuela → dashboard genérico que luego redirige según rol
        'school-admin' => 'school.dashboard',
        'teacher' => 'school.dashboard',
        'cashier' => 'school.dashboard',
        'coordinator' => 'school.dashboard',
        'secretary' => 'school.dashboard',
        'prefect' => 'school.dashboard',
        'counselor' => 'school.dashboard',
    ];

    /**
     * Mapeo de roles de escuela a sus dashboards específicos (para redirección interna).
     */
    private const SCHOOL_ROLE_SPECIFIC = [
        'school-admin' => 'school.dashboard.admin',
        'teacher' => 'school.dashboard.teacher',
        'cashier' => 'school.dashboard.cashier',
        'coordinator' => 'school.dashboard.coordinator',
        'secretary' => 'school.dashboard.secretary',
        'prefect' => 'school.dashboard.prefect',
        'counselor' => 'school.dashboard.counselor',
    ];

    /**
     * Roles de escuela que requieren school_id.
     */
    private const SCHOOL_ROLES = [
        'school-admin',
        'coordinator',
        'cashier',
        'teacher',
        'secretary',
        'counselor',
        'prefect',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // Verificar cada rol y redirigir al dashboard correspondiente
        foreach (self::ROLE_DASHBOARDS as $role => $dashboard) {
            if ($user->hasRole($role)) {
                // Roles de escuela requieren validación adicional
                if (in_array($role, self::SCHOOL_ROLES)) {
                    // Redirigir al dashboard genérico de escuela, que luego redirigirá al específico
                    return $this->redirectSchoolUser($user->school_id, 'school.dashboard', $role);
                }

                // Roles que no requieren school_id (super-admin, student, guardian)
                if (Route::has($dashboard)) {
                    return redirect()->route($dashboard);
                }

                return redirect()->route('home')
                    ->with('error', "No existe la ruta del dashboard para el rol '{$role}'.");
            }
        }

        // Fallback por perfil real, útil para usuarios creados sin rol explícito.
        if (Student::where('user_id', $user->id)->exists() && Route::has('student.dashboard')) {
            return redirect()->route('student.dashboard');
        }

        if (Guardian::where('user_id', $user->id)->exists() && Route::has('parent.dashboard')) {
            return redirect()->route('parent.dashboard');
        }

        if ($user->school_id) {
            return $this->redirectSchoolUser($user->school_id, 'school.dashboard');
        }

        return redirect()->route('profile.edit')
            ->with('error', 'Tu usuario no tiene un perfil/rol asignado. Contacta al administrador.');
    }

    private function redirectSchoolUser(?int $schoolId, string $targetDashboard, ?string $currentRole = null): Response
    {
        if (! $schoolId) {
            return redirect()->route('profile.edit')
                ->with('error', 'Tu usuario no tiene una escuela asignada. Contacta al administrador.');
        }

        $school = School::query()
            ->whereKey($schoolId)
            ->where('active', true)
            ->first();

        if (! $school) {
            return redirect()->route('profile.edit')
                ->with('error', 'Tu escuela está inactiva o no fue encontrada.');
        }

        // Las rutas están definidas como: s/{school}/dashboard/{role}
        // El parámetro {school} se resuelve usando el slug (getRouteKeyName)
        // Pasamos el objeto school directamente, Laravel usará el slug automáticamente
        $parameters = $school;
        
        // Si tenemos un rol específico, intentar redirigir al dashboard específico
        if ($currentRole && isset(self::SCHOOL_ROLE_SPECIFIC[$currentRole])) {
            $specificDashboard = self::SCHOOL_ROLE_SPECIFIC[$currentRole];
            if (Route::has($specificDashboard)) {
                return redirect()->route($specificDashboard, $parameters);
            }
        }
        
        // Fallback al dashboard genérico de escuela
        if (Route::has($targetDashboard)) {
            return redirect()->route($targetDashboard, $parameters);
        }

        return redirect()->route('home')
            ->with('error', 'No existe una ruta de dashboard para perfiles de escuela.');
    }
}
