<?php

namespace Tests\Feature\Qa;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\SchoolWorld;
use Tests\TestCase;

/**
 * Recorre todas las pantallas con datos reales: cada una debe abrir sin error
 * y corresponder a un componente de Vue que exista en el repositorio.
 */
class PagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    private SchoolWorld $world;

    protected function setUp(): void
    {
        parent::setUp();

        $this->world = SchoolWorld::make('centro');
    }

    /** @return array<string, array{0: string, 1: string, 2?: string}> */
    public static function pages(): array
    {
        $admin = 'school-admin';

        return [
            // Panel por rol
            'panel dirección' => [$admin, '/s/centro/dashboard/admin'],
            'panel docente' => ['teacher', '/s/centro/dashboard/teacher'],
            'panel caja' => ['cashier', '/s/centro/dashboard/cashier'],
            'panel coordinación' => ['coordinator', '/s/centro/dashboard/coordinator'],
            'panel secretaría' => ['secretary', '/s/centro/dashboard/secretary'],
            'panel prefectura' => ['prefect', '/s/centro/dashboard/prefect'],
            'panel orientación' => ['counselor', '/s/centro/dashboard/counselor'],

            // Ciclos, alumnos, docentes, materias y grupos
            'ciclos' => [$admin, '/s/centro/school-years'],
            'ciclo nuevo' => [$admin, '/s/centro/school-years/create'],
            'ciclo detalle' => [$admin, '/s/centro/school-years/{year}'],
            'alumnos' => [$admin, '/s/centro/students'],
            'alumnos con filtros' => [$admin, '/s/centro/students?search=a&status=active&level=primaria&grade=1'],
            'alumno nuevo' => [$admin, '/s/centro/students/create'],
            'alumno detalle' => [$admin, '/s/centro/students/{student}'],
            'alumno editar' => [$admin, '/s/centro/students/{student}/edit'],
            'docentes' => [$admin, '/s/centro/teachers'],
            'docente nuevo' => [$admin, '/s/centro/teachers/create'],
            'docente detalle' => [$admin, '/s/centro/teachers/{teacher}'],
            'docente editar' => [$admin, '/s/centro/teachers/{teacher}/edit'],
            'materias' => [$admin, '/s/centro/subjects'],
            'materia nueva' => [$admin, '/s/centro/subjects/create'],
            'materia detalle' => [$admin, '/s/centro/subjects/{subject}'],
            'materia editar' => [$admin, '/s/centro/subjects/{subject}/edit'],
            'grupos' => [$admin, '/s/centro/groups'],
            'grupo nuevo' => [$admin, '/s/centro/groups/create'],
            'grupo detalle' => [$admin, '/s/centro/groups/{group}'],
            'grupo editar' => [$admin, '/s/centro/groups/{group}/edit'],

            // Calificaciones y asistencia
            'calificaciones' => ['teacher', '/s/centro/grades'],
            'calificaciones por grupo' => ['teacher', '/s/centro/grades?group_id={group}'],
            'captura de calificaciones' => ['teacher', '/s/centro/grades/edit?group_subject_id={groupSubject}&period_id={period}'],
            'boleta en pantalla' => [$admin, '/s/centro/grades/report-card/{student}'],
            'asistencia' => ['prefect', '/s/centro/attendance'],
            'asistencia por grupo' => ['prefect', '/s/centro/attendance?group_id={group}'],
            'pase de lista' => ['teacher', '/s/centro/attendance/edit?group_subject_id={groupSubject}'],
            'reporte de asistencia' => ['prefect', '/s/centro/attendance/report/{student}'],

            // Comunicados
            'comunicados' => [$admin, '/s/centro/announcements'],
            'comunicado nuevo' => [$admin, '/s/centro/announcements/create'],
            'comunicado detalle' => [$admin, '/s/centro/announcements/{announcement}'],
            'comunicado editar' => [$admin, '/s/centro/announcements/{announcement}/edit'],

            // Reportes, cobranza y configuración
            'conceptos de cobro' => ['cashier', '/s/centro/finance/concepts'],
            'cuenta del alumno' => ['cashier', '/s/centro/finance/students/{student}'],
            'ingresos' => ['cashier', '/s/centro/finance/reports/income'],
            'configuración' => [$admin, '/s/centro/settings'],

            // Portal del alumno
            'alumno: inicio' => ['student', '/student/dashboard'],
            'alumno: calificaciones' => ['student', '/student/grades'],
            'alumno: asistencia' => ['student', '/student/attendance'],
            'alumno: horario' => ['student', '/student/schedule'],
            'alumno: pagos' => ['student', '/student/finance'],
            'alumno: comunicados' => ['student', '/student/announcements'],
            'alumno: mensajes' => ['student', '/student/messages'],
            'alumno: perfil' => ['student', '/student/profile'],

            // Portal del tutor
            'tutor: inicio' => ['guardian', '/parent/dashboard'],
            'tutor: calificaciones' => ['guardian', '/parent/students/{student}/grades'],
            'tutor: asistencia' => ['guardian', '/parent/students/{student}/attendance'],
            'tutor: pagos' => ['guardian', '/parent/students/{student}/finance'],
            'tutor: comunicados' => ['guardian', '/parent/announcements'],

            // Superadministración
            'super: inicio' => ['super-admin', '/admin/dashboard'],
            'super: escuelas' => ['super-admin', '/admin/schools'],
            'super: escuelas con filtros' => ['super-admin', '/admin/schools?search=a&plan=basic&status=1&level=primaria'],
            'super: escuela nueva' => ['super-admin', '/admin/schools/create'],
            'super: escuela detalle' => ['super-admin', '/admin/schools/centro'],
            'super: escuela editar' => ['super-admin', '/admin/schools/centro/edit'],
            'super: usuarios' => ['super-admin', '/admin/users'],
            'super: reportes' => ['super-admin', '/admin/reports'],
            'super: ajustes' => ['super-admin', '/admin/settings'],

            // Cuenta
            'perfil' => [$admin, '/user/profile'],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_opens(string $role, string $uri): void
    {
        $user = $role === 'super-admin' ? SchoolWorld::superAdmin() : $this->world->user($role);

        $this->actingAs($user)
            ->get($this->resolve($uri))
            ->assertOk()
            ->assertInertia(function (AssertableInertia $page): void {
                $component = $page->toArray()['component'];

                $this->assertFileExists(
                    resource_path("js/Pages/{$component}.vue"),
                    "La pantalla {$component} no existe en resources/js/Pages."
                );
            });
    }

    /** @return array<string, array{0: string}> */
    public static function publicPages(): array
    {
        return [
            'portada' => ['/'],
            'entrar' => ['/login'],
            'registro' => ['/register'],
            'olvidé mi contraseña' => ['/forgot-password'],
            'estado del servicio' => ['/up'],
        ];
    }

    #[DataProvider('publicPages')]
    public function test_public_page_opens(string $uri): void
    {
        $this->get($uri)->assertOk();
    }

    private function resolve(string $uri): string
    {
        return preg_replace_callback(
            '/\{(\w+)\}/',
            fn (array $m): string => (string) $this->world->{$m[1]}->getRouteKey(),
            $uri
        );
    }

    /** Vite une a veces el archivo de una página con otro y deja de listarlo. */
    public function test_a_page_opens_when_vite_merged_its_file_into_another(): void
    {
        $public = sys_get_temp_dir().'/sice-'.uniqid();
        File::ensureDirectoryExists("{$public}/build");
        File::put("{$public}/build/manifest.json", json_encode([
            'resources/js/app.js' => ['file' => 'assets/app.js', 'src' => 'resources/js/app.js', 'isEntry' => true],
        ]));

        $this->app->usePublicPath($public);
        $this->withVite();

        try {
            $this->get('/login')->assertOk()->assertSee('assets/app.js');
        } finally {
            File::deleteDirectory($public);
        }
    }
}
