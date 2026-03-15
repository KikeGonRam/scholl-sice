<?php

namespace App\Http\Middleware;

use App\Models\School;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetActiveSchool
{
    public function handle(Request $request, Closure $next): Response
    {
        $schoolParam = $request->route('school');

        if ($schoolParam) {
            $school = $schoolParam instanceof School
                ? $schoolParam
                : School::where('slug', $schoolParam)->firstOrFail();

            if (! $school->active) {
                abort(404);
            }

            app()->instance('current.school', $school);
            session(['current_school_id' => $school->id]);
        }

        return $next($request);
    }
}
