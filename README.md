# SICE

[![CI](https://github.com/KikeGonRam/scholl-sice/actions/workflows/ci.yml/badge.svg)](https://github.com/KikeGonRam/scholl-sice/actions/workflows/ci.yml)
[![CodeQL](https://github.com/KikeGonRam/scholl-sice/actions/workflows/codeql.yml/badge.svg)](https://github.com/KikeGonRam/scholl-sice/actions/workflows/codeql.yml)
[![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777bb4)](https://www.php.net)
[![Laravel 12](https://img.shields.io/badge/Laravel-12-ff2d20)](https://laravel.com)
[![Vue 3](https://img.shields.io/badge/Vue-3-42b883)](https://vuejs.org)
[![Licencia MIT](https://img.shields.io/badge/licencia-MIT-blue)](LICENSE)

Sistema web de control escolar para varias escuelas en una sola instalación: alumnos, grupos, calificaciones, asistencia, cobranza y comunicados, con un panel distinto para cada puesto y portales para alumnos y tutores.

![Panel de dirección](docs/capturas/panel-direccion.png)

## Qué hace

- **Control escolar:** ciclos, periodos, materias, grupos, horarios, docentes y expediente de cada alumno.
- **Calificaciones:** captura por materia y periodo, rubros con peso, promedios, cierre de periodos y boleta en PDF.
- **Asistencia:** lista diaria por materia o por grupo, retardos, justificantes y reporte por periodo.
- **Cobranza:** conceptos, cargos por alumno o para toda la escuela, becas, pagos parciales, recibos y reporte de ingresos.
- **Comunicación:** comunicados por público, con conteo de lecturas, y mensajes.
- **Varias escuelas:** cada una con su configuración y sus datos separados, administradas desde un panel general.

## Capturas

| Calificaciones | Asistencia |
| --- | --- |
| ![Calificaciones por grupo](docs/capturas/calificaciones.png) | ![Lista de asistencia](docs/capturas/asistencia.png) |
| **Estado de cuenta** | **Reporte de ingresos** |
| ![Estado de cuenta](docs/capturas/estado-de-cuenta.png) | ![Reporte de ingresos](docs/capturas/reporte-ingresos.png) |
| **Alumnos** | **Portal de tutores** |
| ![Listado de alumnos](docs/capturas/alumnos.png) | ![Portal de tutores](docs/capturas/portal-tutor.png) |

El portal del alumno está pensado para el celular:

<p>
  <img src="docs/capturas/alumno-inicio.png" width="24%" alt="Inicio del alumno">
  <img src="docs/capturas/alumno-calificaciones.png" width="24%" alt="Calificaciones del alumno">
  <img src="docs/capturas/alumno-horario.png" width="24%" alt="Horario del alumno">
  <img src="docs/capturas/alumno-pagos.png" width="24%" alt="Pagos del alumno">
</p>

Hay más en [docs/capturas](docs/capturas). Todas las personas que aparecen son inventadas.

## Empezar con Docker

Requiere Docker con Compose v2 y una terminal `sh` (en Windows, Git Bash o WSL).

```bash
git clone https://github.com/KikeGonRam/scholl-sice.git
cd scholl-sice
sh scripts/install.sh
```

El script crea el `.env` si no existe, levanta los contenedores, instala las dependencias y carga una escuela de ejemplo. Al terminar, abre <http://localhost:8080>.

Para instalarlo sin Docker, consulta la [guía de instalación](docs/instalacion.md).

## Cuentas de ejemplo

Solo existen fuera de producción. Todas usan la contraseña `password`.

| Puesto | Correo |
| --- | --- |
| Super-administrador | `admin@sice.test` |
| Dirección | `admin.escuela@sice.test` |
| Coordinación | `coordinator.demo@sice.test` |
| Secretaría | `secretary.demo@sice.test` |
| Caja | `cashier.demo@sice.test` |
| Docente | `teacher.demo@sice.test` |
| Prefectura | `prefect.demo@sice.test` |
| Orientación | `counselor.demo@sice.test` |
| Alumno | `alumno.demo@sice.test` |
| Tutor | `tutor.demo@sice.test` |

## Tecnologías

| Parte | Herramientas |
| --- | --- |
| Servidor | Laravel 12, PHP 8.4, Fortify, Jetstream, Sanctum, Spatie Permission |
| Interfaz | Vue 3 con TypeScript, Inertia 2, Tailwind CSS 3, Reka UI |
| Datos | MySQL 8.4, Redis 7 |
| Calidad | PHPUnit, Playwright, vue-tsc, Pint, CodeQL, GitHub Actions |

## Pruebas

```bash
php artisan test       # permisos, módulos y cobranza (SQLite en memoria)
npm run typecheck      # tipos de Vue y TypeScript
npm run test:e2e       # recorrido de todas las páginas en un navegador
```

En cada cambio, GitHub Actions las repite con MySQL y SQLite, exige al menos 85 % de cobertura y revisa dependencias con vulnerabilidades. El detalle está en [docs/pruebas.md](docs/pruebas.md).

## Documentación

- [Instalación](docs/instalacion.md)
- [Arquitectura](docs/arquitectura.md)
- [Seguridad y permisos por rol](docs/seguridad.md)
- [Pruebas](docs/pruebas.md)
- [Puesta en producción](docs/despliegue.md)
- [Cómo contribuir](CONTRIBUTING.md) · [Reportar una vulnerabilidad](SECURITY.md) · [Cambios](CHANGELOG.md)

## Pendiente

- Los docentes pueden recibir mensajes, pero todavía no tienen pantalla para responderlos.
- No hay pantalla para asignar materias y docentes a un grupo; hoy se hace desde la base de datos.
- El recargo automático por pago tardío se guarda en el concepto, pero aún no se aplica.
- La pestaña **Integraciones** de la configuración está reservada y no hace nada.

## Licencia

[MIT](LICENSE)
