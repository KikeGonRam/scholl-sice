<?php

namespace App\Http\Middleware;

use App\Support\SchoolRoles;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // Fuera de /s/{escuela} (por ejemplo, en el perfil) se usa la escuela del usuario.
        $school = app()->bound('current.school')
            ? app('current.school')
            : $request->user()?->school;

        return array_merge(parent::share($request), [
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
                'route' => $request->route()?->getName(),
            ],
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'profile_photo_url' => $request->user()->profile_photo_url,
                    'roles' => $request->user()->getRoleNames(),
                    'school_id' => $request->user()->school_id,
                ] : null,
            ],
            'flash' => [
                'success' => session('success'),
                'error' => session('error'),
                'warning' => session('warning'),
                'info' => session('info'),
            ],
            'currentSchool' => $school?->only(['id', 'name', 'slug', 'logo_url']),
            // Solo sirve para mostrar u ocultar botones; las rutas son las que protegen.
            'can' => fn () => $school && $request->user()
                ? SchoolRoles::abilities($request->user())
                : null,
            'studentProfile' => session('student_profile')
                ? [
                    'id' => session('student_profile')->id,
                    'full_name' => session('student_profile')->full_name,
                    'enrollment_number' => session('student_profile')->enrollment_number,
                    'photo_url' => session('student_profile')->photo_url,
                    'education_level' => session('student_profile')->education_level,
                    'grade' => session('student_profile')->grade,
                    'group' => session('student_profile')->group,
                    'school_id' => session('student_profile')->school_id,
                ]
                : null,
        ]);
    }
}
