# Pruebas

| Comando | Qué comprueba |
| --- | --- |
| `php artisan test` | Reglas de negocio, permisos y páginas |
| `vendor/bin/pint --test` | Estilo del código PHP |
| `npm run typecheck` | Tipos y componentes sin importar |
| `npm run build` | Que la interfaz compile |
| `npm run test:e2e` | Uso real en un navegador |

## Servidor (PHPUnit)

Usan SQLite en memoria, así que no tocan tu base de datos.

| Archivo | Cubre |
| --- | --- |
| `Security/TenantIsolationTest` | Que una escuela no pueda leer ni cambiar datos de otra |
| `Security/RoleAccessTest` | Cada ruta con cada rol |
| `Qa/PagesSmokeTest` | Que cada página abra con su rol |
| `Qa/FinanceTest` | Becas, cargos, pagos, cancelaciones, saldos y PDF |
| `Qa/AcademicFlowTest` | Ciclos, periodos, calificaciones y asistencia |
| `Qa/PortalAndPeopleTest` | Portales, comunicados, mensajes y expedientes |
| `Qa/FormsTest` | Altas y cambios, con sus errores |
| `Qa/DemoSeederTest` | Que los datos de ejemplo sirvan y no lleguen a producción |

`tests/Support/SchoolWorld.php` arma una escuela completa con una persona de cada rol.

```bash
php artisan test --filter=FinanceTest
```

## Navegador (Playwright)

```bash
npx playwright install chromium
php artisan migrate:fresh --seed     # borra la base de datos configurada
npm run build
php artisan serve
npm run test:e2e                     # en otra terminal
```

- `paginas.spec.ts` entra con los diez roles y sigue todos los enlaces. Falla si hay errores del servidor, de JavaScript o de permisos, textos sin traducir o fechas inválidas.
- `flujos.spec.ts` hace tareas completas: cobrar, calificar, pasar lista, publicar un comunicado o crear una cuenta.
- `acceso.spec.ts` prueba entradas, salidas y páginas prohibidas.
- `movil.spec.ts` revisa que nada se salga de la pantalla en un celular.

Si ya tienes Chrome, evita la descarga con `PW_CHANNEL=chrome`. Para otra dirección, usa `E2E_BASE_URL`.

## Capturas de la documentación

Con la aplicación levantada y los datos de ejemplo recién cargados:

```bash
npm run capturas
```

## Integración continua

`.github/workflows/ci.yml` corre en cada cambio:

| Trabajo | Contenido |
| --- | --- |
| Estilo | Pint |
| Pruebas PHP | MySQL 8.4 con 85 % de cobertura mínima, y SQLite |
| Tipos y compilación | `vue-tsc` y Vite |
| Pruebas en navegador | Playwright con MySQL y Redis; si fallan, guarda un reporte |
| Vulnerabilidades conocidas | `composer audit` y `npm audit` |
| Instalación con Docker | Ejecuta `scripts/install.sh` y abre la aplicación |

`codeql.yml` analiza JavaScript y los propios flujos de trabajo en `main`, en cada pull request y cada lunes.
