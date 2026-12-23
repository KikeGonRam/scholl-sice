# Cambios

## Sin publicar

### Al actualizar

- Se requiere PHP 8.4, que es lo que ya exigía `composer.lock`.
- Ejecuta `composer install`, `npm ci`, `npm run build` y `php artisan migrate`.
- Pon `APP_LOCALE=es` en el `.env` para ver los mensajes en español.
- Los documentos de alumnos y los recibos ahora son privados. Mueve lo que haya en `storage/app/public/schools/*/students/documents` y `storage/app/public/schools/*/receipts` a la misma ruta dentro de `storage/app/private`.

### Seguridad

- Una escuela ya no puede abrir ni modificar registros de otra mediante la dirección o un formulario.
- Cada puesto entra solo a los módulos que le corresponden. Antes, cualquier persona con cuenta en la escuela podía abrirlos.
- Los docentes ven y capturan solo las materias que imparten.
- Los documentos de alumnos y los recibos dejan de ser públicos.
- Una cuenta desactivada pierde el acceso de inmediato.
- El super-administrador de producción ya no se crea con una contraseña conocida.
- La portada ya no muestra las versiones de Laravel y PHP.
- El servidor MCP exige un token.
- Actualizadas las dependencias con vulnerabilidades conocidas.

### Corregido

- Las pruebas fallaban en una copia recién clonada porque faltaban las carpetas de `storage/framework`.
- La aplicación no compilaba en Linux por mayúsculas en las rutas de los componentes.
- Dar de alta un ciclo escolar siempre terminaba en error.
- Las becas se aplicaban distinto en el cargo manual y en el masivo, y los cargos cancelados sumaban en los saldos.
- Una página podía dar error 500 según cómo Vite agrupara los archivos al compilar.
- El portal del alumno mostraba 0 % de asistencia.
- No se podía elegir el rol al crear un usuario ni la escala de calificación.
- Las migas de pan y los avisos de confirmación no aparecían.
- Menús encimados en el portal de tutores y montos fuera de su tarjeta en el celular.
- `scripts/install.sh` dejaba la configuración en caché, y las pruebas podían borrar la base de datos de desarrollo.

### Agregado

- Boletas, recibos y estados de cuenta en PDF.
- Lectura de comunicados y mensajes entre alumnos y docentes.
- Escuela de ejemplo completa, con una cuenta por puesto.
- Interfaz y mensajes en español.
- Pruebas de permisos, de cada módulo y en navegador.
- Integración continua con MySQL, navegador, CodeQL y revisión de dependencias.
- Documentación con capturas.

### Eliminado

- Archivos sin uso: `pnpm-lock.yaml`, `resources/js/ziggy.js`, `Pages/Dashboard.vue` y `Components/Welcome.vue`.

## 1.0.0

Primera versión.
