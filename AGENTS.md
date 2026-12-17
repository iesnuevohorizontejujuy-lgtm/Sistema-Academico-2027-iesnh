# SGA IES Nuevo Horizonte — Guía para Agentes LLM

Monorepo del Sistema de Gestión Académica (SGA) del IES Nuevo Horizonte (`2027`):

- **`backend/`**: Laravel 13 + PHP 8.4 + Filament v5 + Sanctum + Spatie Permission + Spatie Media Library + DomPDF.
- **`frontend/`**: Next.js 16.3.3 (App Router, Turbopack, `src/proxy.ts`) + React 19 + TypeScript strict + Tailwind CSS v4.
- **Documentación detallada**:
  - Especificación y decisiones de adaptación: [especificacion-adaptacion-sga-backend-frontend.md](./especificacion-adaptacion-sga-backend-frontend.md)
  - Guías específicas del backend: [backend/AGENTS.md](./backend/AGENTS.md)
  - Guías específicas del frontend: [frontend/AGENTS.md](./frontend/AGENTS.md)

## Decisiones de Dominio Confirmadas

- **Fuente única de alumnos y carreras:** API externa de ODIJ (Asocodij). Un alumno puede cursar más de una carrera simultáneamente en contraturno.
- **Inscripción y pagos:** Mercado Pago Checkout Pro con confirmación por webhook HMAC; las prácticas profesionales permiten inscripción y luego exigen pago acreditado para habilitar carga de nota.
- **Portal Docente (Opción A):** gestiona **cursadas / carga de notas finales y cierre** (`/api/docente/mis-cursos`, `/api/docente/curso/{clase}/*`) y **tribunales de mesas de examen** (`/api/docente/mis-mesas`, `/api/docente/mesas/{mesa}/*`). No hay asistencia diaria, parciales, TPs ni legajo docente en v2.
- **Perfil y cooldown:** edición de datos personales limitada a cada **21 días** (`PerfilCooldownService`), exceptuando la subida de `foto_perfil`.
- **Actas Volantes PDF:** diseño institucional oficial (`backend/resources/views/pdf/acta-volante.blade.php`) con paginación `chunk(20)`, columnas `Escrito | Oral | Promedio` y cabecera oficial.

## Entorno Local, Seeders y Cuentas SGA

- **Alineación de URLs en local:**
  - `backend/.env`: `APP_URL=http://localhost:8000`, `APP_FRONTEND_URL=http://localhost:3000`.
  - `frontend/.env.local` (ignorado por Git; plantilla en `frontend/.env.example`): `BACKEND_URL=http://127.0.0.1:8000/api`, `NEXT_PUBLIC_API_URL=http://127.0.0.1:8000/api`.
- **Orden de sembrado (`DatabaseSeeder`):**
  1. `BackendAccessSeeder` (roles `superadmin`, `preceptor`, `docente`, `alumno` y permisos)
  2. `CarrerasOdijSeeder` (19 carreras ODIJ + `Plan Vigente` + módulos `1°/2°/3° Año`)
  3. `MateriasCarrerasSeeder` (449 materias, 662 correlativas y 52 prácticas desde `backend/database/seeders/data/materias_carreras_iesnh.json`)
  4. `TiposTramiteSeeder`
  5. `ConfiguracionAcademicaSeeder`
- **Cuentas SGA:** No existe auto-registro en Next.js. Las cuentas se crean automáticamente vía sync ODIJ (`SincronizarAlumnoExternoAction`) o al crear alumnos/docentes desde Filament (`AprovisionarCuentaSgaAction`), con `userName = dni`, clave inicial `= dni` y `must_change_password = true` (forzado a `/sga/cambiar-clave` en el primer ingreso). Para regularizar registros previos sin cuenta: `php artisan sga:aprovisionar-cuentas`.

## Verificación Estándar

- **Backend (en `backend/`, en Windows usar PHP de Herd `C:\Users\jv176\.config\herd\bin\php84\php.exe`):**
  - `php vendor/bin/pint --dirty --format agent`
  - `php -d memory_limit=512M vendor/bin/pest`
- **Frontend (en `frontend/`):**
  - `npx tsc --noEmit`
  - `npm run build`
  - E2E Playwright (en Windows): `$env:E2E_PHP_BINARY='C:\Users\jv176\.config\herd\bin\php84\php.exe'; npm run test:e2e`
