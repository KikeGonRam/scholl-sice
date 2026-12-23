# SICE — Convenciones del proyecto

## Stack
- Laravel 12 + PHP 8.4
- Inertia.js v2 + Vue 3 + TypeScript + Tailwind CSS v3
- Jetstream (Inertia) para autenticación y perfil
- Spatie Laravel Permission para roles y permisos
- Multi-tenancy por school_id (shared database)

## Estructura de carpetas
- Lógica de negocio en app/Domain/{Módulo}/
- Cada módulo tiene: Models/, Services/, Actions/
- Controllers en app/Http/Controllers/{Rol}/
- Páginas Vue en resources/js/Pages/{Rol}/
- Componentes reutilizables en resources/js/Components/

## Convenciones de código
- Todos los modelos de negocio tienen scope global por school_id
- Usar Form Requests para validar altas y cambios
- Validar cada id recibido con App\Support\InSchool::exists()
- Usar Actions para operaciones de escritura (no lógica en controllers)
- Los controllers solo orquestan: validan → llaman Action → retornan Inertia
- Nombrar migraciones en snake_case descriptivo en inglés, como las existentes
- Nombrar rutas con prefijo de zona y módulo: school.grades.index
- Textos en español; en Vue usar $label(), $money() y $date()

## Multi-tenancy
- Middleware SetActiveSchool resuelve el slug de la URL y guarda la escuela
  activa en la sesión y en un singleton del contenedor
- Todos los modelos de negocio usan el trait BelongsToSchool que aplica
  un GlobalScope filtrando por school_id automáticamente
- NUNCA hacer queries sin el scope de escuela activa
- Los permisos por rol viven solo en App\Support\SchoolRoles (ver docs/seguridad.md)
- Documentos y recibos van al disco `local` (privado), nunca a `public`

## Roles disponibles (Spatie)
- super-admin     : acceso global, no está ligado a ninguna escuela
- school-admin    : administrador de una escuela específica
- coordinator     : coordinador académico
- cashier         : cajero/cobranza
- teacher         : docente
- secretary       : secretaria escolar
- counselor       : orientador
- prefect         : prefecto (solo asistencias)
- student         : alumno (portal propio)
- guardian        : padre/tutor (portal externo)

## Rutas
- Super admin : /admin/*
- Por escuela : /s/{school:slug}/{módulo}/*
- Portal padre: /parent/*
- Portal alumno: /student/*
