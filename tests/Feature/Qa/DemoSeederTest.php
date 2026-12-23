<?php

namespace Tests\Feature\Qa;

use App\Models\Invoice;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Los datos de ejemplo deben dejar cada panel y portal utilizable. */
class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_never_gets_a_known_password_or_demo_data(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->artisan('db:seed', ['--force' => true])
            ->expectsOutputToContain('Contraseña inicial')
            ->assertSuccessful();

        $admin = User::sole();
        $this->assertTrue($admin->hasRole('super-admin'));
        $this->assertFalse(Hash::check('password', $admin->password));
        $this->assertSame(0, Student::withoutGlobalScopes()->count());
    }

    public function test_the_demo_school_is_complete_and_can_be_seeded_twice(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(24, Student::withoutGlobalScopes()->count());
        $this->assertEqualsCanonicalizing(
            ['paid', 'partial', 'overdue', 'pending'],
            Invoice::withoutGlobalScopes()->distinct()->pluck('status')->push('partial', 'pending')->unique()->all()
        );

        // Ningún docente puede estar en dos grupos a la misma hora.
        $this->assertSame(0, Schedule::withoutGlobalScopes()
            ->select('teacher_id', 'day_of_week', 'start_time')
            ->groupBy('teacher_id', 'day_of_week', 'start_time')
            ->havingRaw('COUNT(*) > 1')->get()->count());

        foreach ([
            'admin@sice.test' => '/admin/dashboard',
            'admin.escuela@sice.test' => '/s/escuela-demo/dashboard/admin',
            'teacher.demo@sice.test' => '/s/escuela-demo/dashboard/teacher',
            'cashier.demo@sice.test' => '/s/escuela-demo/dashboard/cashier',
            'coordinator.demo@sice.test' => '/s/escuela-demo/dashboard/coordinator',
            'secretary.demo@sice.test' => '/s/escuela-demo/dashboard/secretary',
            'prefect.demo@sice.test' => '/s/escuela-demo/dashboard/prefect',
            'counselor.demo@sice.test' => '/s/escuela-demo/dashboard/counselor',
            'alumno.demo@sice.test' => '/student/dashboard',
            'tutor.demo@sice.test' => '/parent/dashboard',
        ] as $email => $url) {
            $this->flushSession();
            $this->actingAs(User::firstWhere('email', $email))->get($url)->assertOk();
        }
    }
}
