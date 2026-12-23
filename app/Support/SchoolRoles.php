<?php

namespace App\Support;

use App\Models\User;

/**
 * Matriz única de permisos dentro de una escuela. La usan las rutas
 * (routes/school.php) y los Form Requests, para que nunca se contradigan.
 *
 * Está documentada en docs/seguridad.md y verificada en RoleAccessTest.
 */
final class SchoolRoles
{
    /** Personal: puede consultar alumnos, docentes, materias, grupos, ciclos y comunicados. */
    public const STAFF = [
        'super-admin', 'school-admin', 'coordinator', 'cashier',
        'teacher', 'secretary', 'counselor', 'prefect',
    ];

    /** Altas, cambios y bajas de alumnos, tutores, docentes, grupos y comunicados. */
    public const ENROLLMENT = ['super-admin', 'school-admin', 'coordinator', 'secretary'];

    /** Ciclos escolares, materias y cierre de periodos. */
    public const PLANNING = ['super-admin', 'school-admin', 'coordinator'];

    public const GRADES_VIEW = ['super-admin', 'school-admin', 'coordinator', 'secretary', 'counselor', 'teacher'];

    public const GRADES_EDIT = ['super-admin', 'school-admin', 'coordinator', 'teacher'];

    public const ATTENDANCE_VIEW = ['super-admin', 'school-admin', 'coordinator', 'secretary', 'counselor', 'teacher', 'prefect'];

    public const ATTENDANCE_EDIT = ['super-admin', 'school-admin', 'coordinator', 'secretary', 'teacher', 'prefect'];

    /** Conceptos, cargos, pagos, recibos y reportes de ingresos. */
    public const FINANCE = ['super-admin', 'school-admin', 'cashier'];

    /** Docente sin otro cargo: solo captura en las materias que imparte. */
    public static function isOnlyTeacher(User $user): bool
    {
        return $user->hasRole('teacher') && ! $user->hasAnyRole(self::PLANNING);
    }

    /**
     * Lo que el usuario puede hacer, para mostrar u ocultar menús y botones.
     *
     * @return array<string, bool>
     */
    public static function abilities(User $user): array
    {
        return [
            'enrollment' => $user->hasAnyRole(self::ENROLLMENT),
            'planning' => $user->hasAnyRole(self::PLANNING),
            'gradesView' => $user->hasAnyRole(self::GRADES_VIEW),
            'gradesEdit' => $user->hasAnyRole(self::GRADES_EDIT),
            'attendanceView' => $user->hasAnyRole(self::ATTENDANCE_VIEW),
            'attendanceEdit' => $user->hasAnyRole(self::ATTENDANCE_EDIT),
            'finance' => $user->hasAnyRole(self::FINANCE),
            'settings' => $user->hasRole('school-admin'),
        ];
    }

    /**
     * Middleware de Spatie que deja pasar solo a los roles indicados.
     *
     * @param  list<string>  $roles
     */
    public static function only(array $roles): string
    {
        return 'role:'.implode('|', $roles);
    }
}
