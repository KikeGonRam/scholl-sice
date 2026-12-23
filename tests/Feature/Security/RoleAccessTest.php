<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\Support\SchoolWorld;
use Tests\TestCase;

/**
 * Matriz de permisos: qué rol puede entrar a cada zona de la escuela.
 * Es la misma tabla que se documenta en docs/seguridad.md.
 */
class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private const STAFF = ['super-admin', 'school-admin', 'coordinator', 'cashier', 'teacher', 'secretary', 'counselor', 'prefect'];

    private const ALL = [...self::STAFF, 'student', 'guardian', 'sin rol'];

    private SchoolWorld $world;

    protected function setUp(): void
    {
        parent::setUp();

        $this->world = SchoolWorld::make('centro');
    }

    /** @return array<string, array{0: string, 1: string, 2: list<string>}> */
    public static function matrix(): array
    {
        $enrolls = ['super-admin', 'school-admin', 'coordinator', 'secretary'];
        $plans = ['super-admin', 'school-admin', 'coordinator'];
        $grades = ['super-admin', 'school-admin', 'coordinator', 'secretary', 'counselor', 'teacher'];
        $attendance = ['super-admin', 'school-admin', 'coordinator', 'secretary', 'counselor', 'teacher', 'prefect'];
        $money = ['super-admin', 'school-admin', 'cashier'];

        return [
            'consultar alumnos' => ['get', 'students', self::STAFF],
            'consultar docentes' => ['get', 'teachers', self::STAFF],
            'consultar materias' => ['get', 'subjects', self::STAFF],
            'consultar grupos' => ['get', 'groups', self::STAFF],
            'consultar ciclos' => ['get', 'school-years', self::STAFF],
            'consultar comunicados' => ['get', 'announcements', self::STAFF],

            'alta de alumno' => ['get', 'students/create', $enrolls],
            'alta de docente' => ['get', 'teachers/create', $enrolls],
            'alta de materia' => ['get', 'subjects/create', $plans],
            'alta de grupo' => ['get', 'groups/create', $enrolls],
            'alta de ciclo' => ['get', 'school-years/create', $plans],
            'alta de comunicado' => ['get', 'announcements/create', $enrolls],

            'borrar alumno' => ['delete', 'students/999', $enrolls],
            'borrar docente' => ['delete', 'teachers/999', $enrolls],
            'borrar materia' => ['delete', 'subjects/999', $plans],
            'borrar grupo' => ['delete', 'groups/999', $enrolls],
            'borrar ciclo' => ['delete', 'school-years/999', $plans],
            'cerrar ciclo' => ['patch', 'school-years/999/close', $plans],
            'borrar comunicado' => ['delete', 'announcements/999', $enrolls],

            'consultar calificaciones' => ['get', 'grades', $grades],
            'guardar calificaciones' => ['put', 'grades', ['super-admin', 'school-admin', 'coordinator', 'teacher']],
            'cerrar periodo' => ['patch', 'grades/lock-period/999', $plans],
            'consultar asistencia' => ['get', 'attendance', $attendance],
            'guardar asistencia' => ['put', 'attendance', ['super-admin', 'school-admin', 'coordinator', 'secretary', 'teacher', 'prefect']],

            'conceptos de cobro' => ['get', 'finance/concepts', $money],
            'reporte de ingresos' => ['get', 'finance/reports/income', $money],
            'registrar pago' => ['post', 'finance/invoices/999/payment', $money],
            'cancelar cargo' => ['patch', 'finance/invoices/999/cancel', $money],
            'generar cargos' => ['post', 'finance/generate-charges', $money],

            'configuración' => ['get', 'settings', ['school-admin']],
            'crear usuario' => ['post', 'settings/users', ['school-admin']],
        ];
    }

    /** @param list<string> $allowed */
    #[DataProvider('matrix')]
    public function test_only_allowed_roles_enter(string $method, string $path, array $allowed): void
    {
        foreach (self::ALL as $role) {
            $status = $this->actingAs($this->userFor($role))->{$method}("/s/centro/{$path}")->status();

            if (in_array($role, $allowed, true)) {
                // 404 y 302 significan que el permiso pasó (registro inexistente o validación).
                $this->assertContains($status, [200, 302, 404], "{$role} debería poder: {$method} {$path} ({$status}).");
            } else {
                $this->assertSame(403, $status, "{$role} NO debería poder: {$method} {$path} ({$status}).");
            }
        }
    }

    /** @return array<string, array{0: string, 1: list<string>}> */
    public static function areas(): array
    {
        return [
            'superadministración' => ['/admin/dashboard', ['super-admin']],
            'portal del tutor' => ['/parent/dashboard', ['guardian']],
            'portal del alumno' => ['/student/dashboard', ['student']],
        ];
    }

    /** @param list<string> $allowed */
    #[DataProvider('areas')]
    public function test_each_area_is_exclusive(string $uri, array $allowed): void
    {
        foreach (self::ALL as $role) {
            $this->actingAs($this->userFor($role))->get($uri)
                ->assertStatus(in_array($role, $allowed, true) ? 200 : 403);
        }
    }

    public function test_guests_are_sent_to_login(): void
    {
        foreach (['/dashboard', '/admin/dashboard', '/s/centro/students', '/parent/dashboard', '/student/dashboard'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }

    public function test_school_admin_cannot_grant_super_admin(): void
    {
        $teacher = $this->world->user('teacher');

        $this->actingAs($this->world->user('school-admin'))
            ->patch("/s/centro/settings/users/{$teacher->id}/role", ['role' => 'super-admin'])
            ->assertSessionHasErrors('role');

        $this->assertFalse($teacher->fresh()->hasRole('super-admin'));
    }

    private function userFor(string $role): User
    {
        return match ($role) {
            'super-admin' => SchoolWorld::superAdmin(),
            'sin rol' => User::factory()->create(['school_id' => $this->world->school->id]),
            default => $this->world->user($role),
        };
    }

    public function test_the_mcp_server_requires_a_session(): void
    {
        $this->postJson('/sice', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'])->assertUnauthorized();
    }

    public function test_every_private_area_route_requires_a_role(): void
    {
        $open = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => preg_match('#^(s/|admin|student|parent)#', $route->uri()))
            ->reject(fn ($route) => collect(Route::gatherRouteMiddleware($route))
                ->contains(fn ($m) => is_string($m) && str_starts_with($m, RoleMiddleware::class)))
            ->map(fn ($route) => implode('|', $route->methods()).' '.$route->uri());

        $this->assertSame([], $open->values()->all());
        $this->assertFalse(Route::has('storage.local'));
    }
}
