<?php

namespace App\Http\Middleware;

use App\Models\Student;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InjectStudentProfile
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->hasRole('student')) {
            $student = Student::withoutGlobalScopes()
                ->where('user_id', $request->user()->id)
                ->first();

            if ($student) {
                session(['student_profile' => $student]);
            }
        }

        return $next($request);
    }
}
