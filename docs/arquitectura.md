# Arquitectura

SICE es una sola aplicación Laravel que entrega páginas de Vue mediante Inertia. No hay una API aparte: el controlador devuelve los datos y la página los recibe como propiedades.

```mermaid
flowchart LR
    N[Navegador] --> R[Rutas]
    R --> E[Escuela activa<br>SetActiveSchool]
    E --> P[Permiso del rol<br>SchoolRoles]
    P --> C[Controlador]
    C --> A[Acciones y servicios<br>app/Domain]
    A --> M[(MySQL)]
    C --> V[Página de Vue]
    A --> Q[Cola]
    Q --> D[Recibos en PDF]
```

## Carpetas

| Carpeta | Contenido |
| --- | --- |
| `app/Domain/{Módulo}` | Acciones que escriben datos y servicios con reglas de negocio |
| `app/Http/Controllers` | Un grupo por zona: `School`, `SuperAdmin`, `Student`, `Parent` |
| `app/Models` | Modelos; los de negocio usan `BelongsToSchool` |
| `app/Support/SchoolRoles.php` | Qué puede hacer cada rol |
| `app/Support/InSchool.php` | Validación de que un id pertenece a la escuela activa |
| `resources/js/Pages` | Páginas, con la misma división que los controladores |
| `resources/js/lib` | Fechas, dinero, etiquetas y calificaciones con un solo formato |
| `resources/views/pdf` | Boletas, recibos y estados de cuenta |

## Zonas de la aplicación

| Dirección | Quién entra |
| --- | --- |
| `/admin/*` | Super-administrador |
| `/s/{escuela}/*` | Personal de esa escuela |
| `/student/*` | Alumno |
| `/parent/*` | Tutor |

## Separación entre escuelas

Todas comparten la misma base de datos y cada registro lleva `school_id`. Hay cuatro barreras:

1. `SetActiveSchool` toma la escuela de la dirección y `EnsureBelongsToSchool` comprueba que la persona pertenezca a ella.
2. El trait `BelongsToSchool` filtra todas las consultas por la escuela activa.
3. Los permisos se revisan **antes** de buscar los registros de la dirección (`bootstrap/app.php`). Así, `/s/mi-escuela/students/99` responde 404 si el alumno 99 es de otra escuela.
4. Los formularios validan con `InSchool::exists()` que cada id enviado sea de la escuela.

Al usar `withoutGlobalScopes()` se pierde la segunda barrera, por lo que esa consulta debe filtrar por escuela o por alumno.

## Reglas de cobranza

- Un cargo guarda subtotal, descuento, recargo, total y pagado. El saldo se calcula.
- `Scholarship::discountFor()` decide la beca: gana la del concepto específico sobre la general y nunca supera el subtotal.
- Un cargo que queda en cero por beca nace pagado.
- Los cargos cancelados no cuentan en ningún saldo y se pueden volver a generar.
- `finance:mark-overdue` marca cada noche los cargos vencidos.
- Al registrar un pago, el recibo se genera en la cola.

## Rendimiento

- Índices compuestos para las consultas frecuentes.
- El reporte de ingresos se guarda en caché.
- Límite de 30 reportes y 10 exportaciones por minuto.
- Fuera de producción, Laravel lanza un error si una relación se carga dentro de un ciclo.
