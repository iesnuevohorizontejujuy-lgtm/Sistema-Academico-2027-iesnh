# Arquitectura del frontend SGA

El frontend se organiza por responsabilidad y dominio:

- `app/`: composición de rutas, layouts y límites Server/Client de Next.js.
- `app/sga/(student)/`: vistas y casos de uso del alumno. El route group no modifica las URLs.
- `app/sga/docente/`: vistas y casos de uso del docente.
- `features/sga-shell/`: navegación, encabezado y acciones transversales del entorno autenticado.
- `features/profile/`: interfaz compartida entre perfiles de alumnos y docentes.
- `components/ui/`: primitivas visuales reutilizables sin lógica académica.
- `hooks/`: hooks transversales de infraestructura.
- `lib/`: acceso HTTP, autenticación y utilidades sin interfaz.

## Dirección de crecimiento

Las rutas deben permanecer delgadas. Cuando un módulo crezca o se reutilice, su lógica se extrae a `features/<dominio>` con subcarpetas `components`, `actions`, `types` y `utils`. Los dominios previstos son `enrollment`, `courses`, `exam-sessions`, `attendance`, `grades`, `academic-record` y `notifications`.

La URL canónica del sistema es `/sga`. Las rutas históricas bajo `/campus` sólo existen como redirecciones temporales de compatibilidad.

## Convenciones

- Las vistas y componentes React usan `.tsx`; acciones, hooks y contratos sin JSX usan `.ts`.
- Cada dominio mantiene sus componentes, acciones y tipos cerca de la ruta que los consume.
- Un componente se mueve a `features/` sólo cuando lo reutilizan varias rutas o roles.
- Las respuestas del backend se reciben inicialmente como `unknown` y se normalizan antes de llegar a componentes cliente.
- Las operaciones independientes del servidor deben iniciarse en paralelo con `Promise.all`.
- No se permite `@ts-nocheck`; TypeScript permanece en modo `strict`.
