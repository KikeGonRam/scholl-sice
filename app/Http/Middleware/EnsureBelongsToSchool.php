<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBelongsToSchool
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401);
        }

        if ($user->hasRole('super-admin')) {
            return $next($request);
        }

        $school = app('current.school');

        if (! $school || $user->school_id !== $school->id) {
            abort(403, 'No tienes acceso a esta escuela.');
        }

        return $next($request);
    }
}
