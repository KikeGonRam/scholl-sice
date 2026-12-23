<?php

use App\Http\Middleware\EnsureBelongsToSchool;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\InjectStudentProfile;
use App\Http\Middleware\RedirectBasedOnRole;
use App\Http\Middleware\SetActiveSchool;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            EnsureUserIsActive::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // La escuela y el rol se resuelven ANTES de buscar los registros de la
        // dirección. Si no, {student} y compañía se buscarían en todas las
        // escuelas y una podría abrir o borrar datos de otra.
        foreach ([
            SetActiveSchool::class,
            EnsureBelongsToSchool::class,
            RoleMiddleware::class,
        ] as $guard) {
            $middleware->prependToPriorityList(
                before: SubstituteBindings::class,
                prepend: $guard,
            );
        }

        $middleware->alias([
            'school' => SetActiveSchool::class,
            'school.auth' => EnsureBelongsToSchool::class,
            'student.profile' => InjectStudentProfile::class,
            'redirect.role' => RedirectBasedOnRole::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
