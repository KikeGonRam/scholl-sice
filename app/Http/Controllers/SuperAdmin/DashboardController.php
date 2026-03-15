<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $schools = School::withCount('users')->get();

        $stats = [
            'total_schools'    => $schools->count(),
            'active_schools'   => $schools->where('active', true)->count(),
            'inactive_schools' => $schools->where('active', false)->count(),
            'schools_by_plan'  => [
                'basic'        => $schools->where('plan', 'basic')->count(),
                'professional' => $schools->where('plan', 'professional')->count(),
                'enterprise'   => $schools->where('plan', 'enterprise')->count(),
            ],
            'schools_by_level' => $schools
                ->flatMap(fn ($s) => $s->education_levels ?? [])
                ->countBy()
                ->toArray(),
            'recent_schools'   => $schools
                ->sortByDesc('created_at')
                ->take(5)
                ->values(),
        ];

        return Inertia::render('SuperAdmin/Dashboard', compact('stats'));
    }
}
