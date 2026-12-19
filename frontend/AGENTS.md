<!-- BEGIN:nextjs-agent-rules -->

## This is NOT the Next.js you know

This version has breaking changes — APIs, conventions, and file structure may all differ from your training data. Read the relevant guide in `node_modules/next/dist/docs/` (resolved from this file's directory; in monorepos the `next` package may not be visible from the repo root) before writing any code. Heed deprecation notices.

This block is written and re-added by `next dev` — verify at `node_modules/next/dist/server/lib/generate-agent-files.js`. Removing it from a diff only re-creates the uncommitted change; committing it with your work keeps the tree clean.

<!-- END:nextjs-agent-rules -->

## Contexto SGA IESNH (Frontend Next.js 16)

- **Variables de entorno y conexión al backend:**
  - Plantilla versionada: `.env.example` (habilitada con `!.env.example` en `.gitignore`); el archivo local `.env.local` queda ignorado por Git.
  - En desarrollo local, `.env.local` define `BACKEND_URL=http://127.0.0.1:8000/api` y `NEXT_PUBLIC_API_URL=http://127.0.0.1:8000/api` (evita desajustes IPv6 `::1` de Node con `php artisan serve`).
  - `src/lib/api.ts` y `src/proxy.ts` priorizan `BACKEND_URL` sobre `NEXT_PUBLIC_API_URL` y normalizan `.trim().replace(/\/+$/, '')`.
  - `next.config.ts` mantiene `127.0.0.1:8000` y `localhost:8000` para `/storage/**` y agrega un `RemotePattern` dinámico desde `BACKEND_URL` / `NEXT_PUBLIC_API_URL` si apunta a otro host o puerto.
- **Autenticación y Proxy (`src/proxy.ts`):**
  - El portal `/sga` **no tiene auto-registro**; autentica contra `POST /api/login` (`identifier` + `password`) desde `src/app/sga/actions.ts` y guarda el token y metadata en cookies `HttpOnly`.
  - Usuarios con `must_change_password = true` son redirigidos obligatoriamente a `/sga/cambiar-clave` (`PUT /api/auth/password`, mínimo 8 caracteres y distinta al DNI).
  - `src/proxy.ts` **no debe importar `src/lib/api.ts`** porque `api.ts` contiene `import 'server-only'`.
  - Las rutas legacy bajo `/campus` redirigen a `/sga`.
- **Alcance del portal y arquitectura:**
  - **Alumnos (`src/app/sga/(student)/`):** `dashboard` (legajos + proxy `/sga/documentos/[id]/archivo`), `perfil` (POST multipart, cooldown 21 días y foto), `cursos` (`/api/alumno/agenda`), `materias` (carrito + Checkout Pro + comprobante PDF), `mesas` (carrito + permiso PDF), `tramites` (BEGU/BEGUP y certificados + Checkout Pro; `/sga/beneficios` redirige aquí) y `situacion-academica` (+ analítico PDF).
  - **Docentes (`src/app/sga/docente/`, Opción A):** `dashboard` (`GET /api/docente/mis-cursos` sin N+1), `materia/[id]/notas` (notas finales y cierre), `mesas` y `mesas/[id]` (tribunal de mesas de examen) y `perfil`. Las rutas v1 retiradas (`asistencia`, `tps`, `configuracion`, `legajo`) redirigen a `/sga/docente/dashboard`.
  - Toda descarga de PDF/documento privado desde el navegador pasa por **Route Handlers proxy autenticados** en Next.js para no exponer el Bearer token ni requerir sesión Laravel en el cliente.
- **Verificación:**
  - `npx tsc --noEmit` y `npm run build` deben salir con código `0`.
  - E2E con Playwright (`frontend/e2e/`): usa `E2ePortalSimulationSeeder` y en Windows requiere `$env:E2E_PHP_BINARY='C:\Users\jv176\.config\herd\bin\php84\php.exe'` antes de `npm run test:e2e`.


<!-- BEGIN:nextjs-agent-upgrade -->

## Next.js upgrade reminders

Upgrade reminders emitted by this project's installed Next.js CLI during `next dev` or `next build` are part of the `experimental.agentUpgrade` workflow. Follow these reminders' instructions while respecting user instructions declining upgrades.

<!-- END:nextjs-agent-upgrade -->
