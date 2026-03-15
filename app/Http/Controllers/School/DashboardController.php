<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    /**
     * Dashboard genérico de escuela - redirige al dashboard específico según el rol.
     */
    public function __invoke(School $school, Request $request)
    {
        $user = $request->user();
        $schoolYear = SchoolYear::current()->first();
        
        // Mapeo de roles a dashboards específicos
        $roleDashboards = [
            'school-admin' => 'school.dashboard.admin',
            'teacher' => 'school.dashboard.teacher',
            'cashier' => 'school.dashboard.cashier',
            'coordinator' => 'school.dashboard.coordinator',
            'secretary' => 'school.dashboard.secretary',
            'prefect' => 'school.dashboard.prefect',
            'counselor' => 'school.dashboard.counselor',
        ];

        // Encontrar el rol del usuario y redirigir al dashboard específico
        foreach ($roleDashboards as $role => $dashboard) {
            if ($user->hasRole($role)) {
                if (Route::has($dashboard)) {
                    return redirect()->route($dashboard, $school->slug);
                }
            }
        }

        // Fallback: redirigir al dashboard de school-admin por defecto
        if (Route::has('school.dashboard.admin')) {
            return redirect()->route('school.dashboard.admin', $school->slug);
        }

        return back()->with('error', 'No tienes un rol asignado en esta escuela.');
    }
}
