# Cómo contribuir

1. Abre un issue si el cambio es grande, para acordar el enfoque antes de programar.
2. Crea una rama desde `main`: `git switch -c mejora-boletas`.
3. Instala el proyecto con la [guía](docs/instalacion.md).
4. Haz el cambio con su prueba. Un error corregido necesita una prueba que falle sin la corrección.
5. Antes de subirlo, ejecuta:

```bash
vendor/bin/pint
php artisan test
npm run typecheck
npm run build
```

6. Abre un pull request. Se puede integrar cuando todas las comprobaciones estén en verde.

## Convenciones

- Los textos que ve el usuario van en español. En el código, los nombres van en inglés.
- Los valores guardados en inglés (`paid`, `active`) se muestran con `$label()`; el dinero, con `$money()`; y las fechas, con `$date()`.
- Las escrituras van en acciones de `app/Domain`, no en los controladores.
- Toda ruta nueva de una escuela lleva su permiso de `SchoolRoles`, y todo id recibido se valida con `InSchool`. Lee [Seguridad](docs/seguridad.md#al-agregar-una-función).
- Los mensajes de commit siguen la forma `tipo: qué cambia`, por ejemplo `fix: saldo con cargos cancelados`.
- Nunca subas un `.env`, claves ni datos reales de alumnos.
