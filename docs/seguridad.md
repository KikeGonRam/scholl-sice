# Seguridad y permisos

Para reportar una vulnerabilidad, consulta [SECURITY.md](../SECURITY.md).

## Qué puede hacer cada puesto

La fuente única es [`SchoolRoles`](../app/Support/SchoolRoles.php). La usan las rutas, los formularios y los menús.

| | Dirección | Coordinación | Secretaría | Caja | Docente | Prefectura | Orientación |
| --- | :-: | :-: | :-: | :-: | :-: | :-: | :-: |
| Consultar alumnos, docentes, grupos y comunicados | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| Altas y cambios de alumnos, docentes, grupos y comunicados | ✔ | ✔ | ✔ | | | | |
| Ciclos, materias y cierre de periodos | ✔ | ✔ | | | | | |
| Ver calificaciones | ✔ | ✔ | ✔ | | Sus materias | | ✔ |
| Capturar calificaciones | ✔ | ✔ | | | Sus materias | | |
| Ver asistencia | ✔ | ✔ | ✔ | | Sus materias | ✔ | ✔ |
| Capturar asistencia | ✔ | ✔ | ✔ | | Sus materias | ✔ | |
| Cobranza, recibos e ingresos | ✔ | | | ✔ | | | |
| Configuración y cuentas | ✔ | | | | | | |

El super-administrador entra a cualquier escuela, salvo a su configuración. El alumno solo ve lo suyo y el tutor, lo de sus hijos.

## Medidas

- **Otra escuela:** cada consulta se filtra por escuela. Un registro ajeno responde 404, sin revelar que existe.
- **Archivos:** los documentos de alumnos y los recibos están en almacenamiento privado y se descargan por una ruta que revisa el permiso. Las fotos y los logotipos sí son públicos.
- **Cuentas desactivadas:** la sesión se cierra en la siguiente petición.
- **Acceso:** límite de intentos, verificación en dos pasos opcional y contraseñas cifradas.
- **Asignación de roles:** dirección no puede crear super-administradores.
- **Producción:** no se cargan datos de ejemplo y la cuenta inicial recibe una contraseña al azar si no defines una.
- **Servidor MCP:** `/sice` requiere un token de Sanctum.
- **Dependencias:** cada cambio se revisa con `composer audit` y `npm audit`, y Dependabot propone cada mes las actualizaciones compatibles.

Todo esto se comprueba en [`tests/Feature/Security`](../tests/Feature/Security).

## Al agregar una función

1. Pon la ruta dentro del grupo de `routes/school.php` que corresponda al permiso.
2. Valida cada id recibido con `InSchool::exists()`.
3. Devuelve solo los campos que usa la página: todo lo que llega a Inertia se puede leer en el navegador.
4. Agrega un caso a `TenantIsolationTest` y otro a `RoleAccessTest`.

## La clave antigua

Las primeras versiones del repositorio incluían una `APP_KEY` de ejemplo que sigue en el historial de Git. Nunca la uses. Si una instalación la tiene, genera otra con `php artisan key:generate`. Las sesiones se cerrarán y habrá que volver a configurar la verificación en dos pasos.
