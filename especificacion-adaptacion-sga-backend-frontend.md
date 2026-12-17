# Especificación de Integración y Adaptación: Backend SGA 2027 ↔ Portal Next.js ↔ Acta Volante Oficial

**Fecha de análisis:** 2026-12-16  
**Alcance analizado:**
- **Backend v2 (`backend/`):** Laravel 13 + Filament v5 + Sanctum + Spatie Permission + Spatie Media Library + DomPDF + Maatwebsite Excel + Mercado Pago Checkout Pro (Slices 1–6 implementados).
- **Portal Web (`frontend/`):** Next.js 16.3.3 (App Router, `src/proxy.ts`, React 19, TypeScript, Server Actions) proveniente del SGA v1, incluyendo tests E2E Playwright (`frontend/e2e/`).
- **Ejemplo de Exportación (`ejemplo-acta-volante/`):** `ACTA VOLANTE EDI I.pdf` / `.docx`, `acta-volante.blade.php` y `ActaVolante_Higiene_y_seguridad_en_contexto_reales_DE_TRABAJO_III_REGULAR_07-05-2026.pdf`.

---

## 1. Resumen Ejecutivo y Estrategia Recomendada

El frontend en `frontend/` fue construido originalmente contra un backend SGA v1 cuyos endpoints, formatos de respuesta (arrays/objetos JSON planos sin `{ data: ... }`), flujos de inscripción unitaria y alcance del módulo docente difieren de la arquitectura v2 implementada en `backend/`.

**Principio rector recomendado:**
1. **Conservar el diseño de dominio v2 en `backend/`** (fuente única ODIJ, doble carrera en contraturno, carritos multi-materia/multi-mesa con Checkout Pro e idempotencia HMAC, trámites académicos unificados, Libro Matriz y Actas Volantes versionadas).
2. **Adaptar `frontend/` a los contratos y flujos v2 del backend**, aprovechando el cambio para corregir bugs detectados en Next.js (`src/proxy.ts`, `PUT + FormData`, comparaciones *case-sensitive*, N+1 en dashboard docente y falta de `carrera_id` en flujos multi-carrera).
3. **Incorporar en `backend/` únicamente las mejoras de negocio reales faltantes** detectadas en los archivos agregados:
   - Formato institucional oficial del **Acta Volante** (corrigiendo los 3 bugs de la plantilla previa).
   - Endpoint de **Agenda semanal del estudiante** (`GET /api/alumno/agenda`).
   - Endpoint `DELETE /api/notificaciones/{id}` (si se mantiene la acción de descartar notificaciones).
   - Endpoints para que el **tribunal docente cargue notas y cierre mesas de examen** (reutilizando `RegistrarNotaInscripcionMesaAction` y `CerrarMesaExamenAction`), o bien un Slice 7 completo si se decide mantener asistencia/parciales/TPs en el sistema académico.
   - Opcionales de perfil: soporte de `foto_perfil` y regla de bloqueo de edición cada **21 días** si Dirección lo requiere.

---

## 2. Parte 1 — Especificación de Adaptación del Acta Volante (`ejemplo-acta-volante/` vs `backend/`)

### 2.1 Comparativa entre el ejemplo institucional y el backend actual

| Aspecto | `ACTA VOLANTE EDI I.pdf` (Formato oficial) | `ejemplo-acta-volante/acta-volante.blade.php` + PDF real | `backend/resources/views/pdf/acta-volante.blade.php` actual |
|---|---|---|---|
| **Membrete** | Logo IESNH + dirección (`Manuel Castellano 3323 – 47 Hectáreas B° Alto Comedero`), mail (`iesnhorizonte181@gmail.com`) y tel. `(0388) 8465742` | Imagen superior `public_path('EncPermisoExamen.png')` | Encabezado texto plano `IES Nuevo Horizonte — Acta Volante de Examen (vX)` |
| **Metadatos cabecera** | `ACTA VOLANTES DE EXAMENES`, `N°`, `Fecha` | `ACTA VOLANTE DE EXÁMENES`, `N°`, `FECHA` | `UUID`, `Emitida`, `Llamado`, `Libro`, `Folio`, `Turno` |
| **Datos de la mesa** | `CARRERA`, `CONDICIÓN` (`REGULAR` / `LIBRE` en hojas distintas), `AÑO` (`SEGUNDO`), `DIVISIÓN` (`PRIMERA`), `ASIGNATURA` | `TECNICATURA / CARRERA`, `CONDICIÓN`, `AÑO` (ciclo lectivo), `LLAMADO`, `ASIGNATURA` | `Carrera`, `Materia (X° Año)`, `Llamado`, `Fecha Examen`, `Turno`, `Condición`, `Libro / Folio` |
| **Columnas de la tabla** | `N° DE ORDEN` (20 filas fijas), `N° DE DOCUMENTO` (con puntos), `APELLIDO Y NOMBRE`, **`CALIFICACIÓN: ESCRITO \| ORAL \| PROMEDIO`** | `N°` (20 filas fijas), `N° DE DOCUMENTO` (con puntos), `APELLIDO Y NOMBRE`, **`CALIFICACIÓN: ESCRITO \| ORAL \| PROMEDIO`** | `#`, `DNI` (sin puntos), `Apellido y Nombres`, `Condición`, `Nota`, `Estado` |
| **Pie y resumen** | `Presidente / Vocal / Vocal`, `San Salvador de Jujuy...`, checkboxes `Original / Duplicado / Triplicado`, resumen `Aprobados / Aplazados / Ausentes / Total de Alumnos` | Mismo layout de tribunal, checkboxes de copia y resumen estadístico con `Total de Alumnos` | Línea simple `Total incluidos` y dos líneas de firma |
| **Trazabilidad** | Ninguna | Ninguna | `uuid`, `version`, `content_hash`, `pdf_sha256`, reemisión/anulación (`EmitirActaVolanteAction`) |

### 2.2 Tres bugs detectados en `ejemplo-acta-volante/acta-volante.blade.php` que deben corregirse

1. **Pérdida silenciosa de alumnos a partir del #21:**  
   La plantilla itera `@for ($i = 0; $i < 20; $i++)` fijo. Si una mesa tiene 21 o más inscriptos, los excedentes nunca aparecen en el PDF aunque `$total` muestre el número real.  
   - **Corrección obligatoria:** Paginar `$incluidos->chunk(20)`. En cada página repetir cabecera institucional y datos de mesa, mantener numeración continua (`01..20`, `21..40`), rellenar con filas vacías hasta completar 20 filas por hoja (para escritura manuscrita en mesa) y agregar `page-break-after: always` entre páginas (sin salto tras la última). Mostrar el bloque de Tribunal/Resumen en la última página (o en todas si corresponde al formato impreso por hoja).
2. **`strtoupper()` corrompe tildes en UTF-8:**  
   Visible en el PDF real adjunto (`FLORES KAREN AYELéN`).  
   - **Corrección obligatoria:** Reemplazar `strtoupper(...)` por `mb_strtoupper(..., 'UTF-8')` en condición, asignatura y nombres/apellidos.
3. **Asset `public_path('EncPermisoExamen.png')` ausente en `backend/`:**  
   En `backend/public/` aún no existe la imagen referenciada, lo cual rompe DomPDF si la ruta no existe.  
   - **Corrección obligatoria:** Incorporar el banner institucional en `backend/public/images/encabezado-acta-volante.png` y verificar con `file_exists()` en Blade (con fallback tipográfico elegante con datos del instituto si no estuviera presente).

### 2.3 Adaptaciones requeridas en `backend/` para Actas Volantes y Fichas Permiso

- **Vista [`backend/resources/views/pdf/acta-volante.blade.php`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/backend/resources/views/pdf/acta-volante.blade.php):**
  - Adoptar el diseño visual de `ejemplo-acta-volante/acta-volante.blade.php` (columnas `ESCRITO`, `ORAL`, `PROMEDIO`, DNI formateado con `.` mediante `number_format((int) preg_replace('/\D/', '', $item->dni), 0, '', '.')`, firmas `Presidente`, `Vocal`, `Vocal` pre-etiquetando los nombres cargados en `MesaExamen` cuando existan, checkboxes `Original / Duplicado / Triplicado`, y bloque `Aprobados / Aplazados / Ausentes / Total de Alumnos`).
  - Mantener visible en el pie o cabecera técnica la trazabilidad v2 del modelo `ActaVolante` (`v{{ $acta->version }}`, `UUID`, `Libro` / `Folio`), y si el acta se emite luego de cargadas notas, prellenar o dejar disponible la nota snapshot.
- **Acción / Esquema (`ActaVolante`, `EmitirActaVolanteAction`, `ActasVolantesPage`):**
  - Evaluar agregar campos opcionales `numero_acta` (nullable string/int) y `division` (ej. `PRIMERA` / año en texto `SEGUNDO`) en `actas_volantes` o derivarlos de la mesa/año de la materia (`1º` → `PRIMERO`, `2º` → `SEGUNDO`, `3º` → `TERCERO`).
  - En [`ActasVolantesPage.php`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/backend/app/Filament/Pages/ActasVolantesPage.php), `ActaVolante` ya separa por `condicion` (`regular` vs `libre`), igual que `ACTA VOLANTE EDI I.pdf` (hoja 1 Regular, hoja 2 Libre). Conviene sumar una acción rápida **"Emitir Regular y Libre"** para mesas mixtas.
- **Nombre de descarga en `InscripcionMesaController::descargarComprobante`:**  
  Actualmente devuelve `filename="permiso-examen-{$ficha->public_token}.pdf"`. Los tests E2E de `frontend/e2e/sga-alumno.spec.ts` verifican `/^FichaPermiso_.+\.pdf$/i`; conviene alinear el `Content-Disposition` a `FichaPermiso_{$ficha->dni}_{$ficha->public_token}.pdf` (o actualizar el regex del E2E).

---

## 3. Parte 2 — Core Next.js: Autenticación, `src/proxy.ts` y Notificaciones

### 3.1 Autenticación y Sesión (`src/app/sga/actions.ts`, `src/lib/auth.ts`, `src/app/sga/cambiar-clave/page.tsx`)

| Aspecto | Frontend actual (`frontend/`) | Backend actual (`AuthController.php`, `LoginRequest.php`, `ChangePasswordRequest.php`) | Adaptación requerida |
|---|---|---|---|
| **Login request** | `POST /api/login` con `{ login, password }` | Valida `identifier \| userName \| email` + `password` (`device_name` opcional). **No acepta clave `login`** | **Frontend:** enviar `{ identifier: login, password, device_name: 'sga-portal' }` (opcional: aceptar `login` como fallback en `LoginRequest`) |
| **Login response** | Espera `{ access_token, role, user: { name }, must_change_password, redirect? }` | Devuelve `{ token, token_type: "Bearer", must_change_password, roles: string[], user: { id, name, userName, email, must_change_password } }` | **Frontend:** leer `data.token` (en lugar de `access_token`) y resolver `role` desde `data.roles` (priorizando `'docente'` / `'alumno'`, rechazando en portal SGA si solo tiene roles administrativos) |
| **Cambio de clave** | `PUT /api/auth/password`, payload `{ current_password, password, password_confirmation }`, mínimo cliente `>= 10` | `PUT /api/auth/password`, payload idéntico, mínimo backend `min:8`, `different:current_password`, `password !== userName` | **Frontend:** alinear validación cliente con backend (`min: 8`, distinta de actual y usuario) y mostrar `422 errors` exactamente |
| **Logout** | `POST /api/logout` con Bearer | `POST /api/logout` revoca token actual | Compatible sin cambios |
| **Perfil base** | `dashboard/page.tsx` llama `GET /user` mientras `layout.tsx`, `proxy.ts`, `perfil`, `materias`, `mesas` llaman `GET /alumno/perfil` | Backend expone `GET /api/me` (usuario + roles + `alumno_id`/`docente_id`) y `GET /api/alumno/perfil` (`{ data: ... }`) | **Frontend:** eliminar llamada a `/user`; usar `/me` si solo se requiere usuario/rol o `/alumno/perfil` para perfil completo |

### 3.2 Bugs detectados en `frontend/src/proxy.ts`

1. **Bucle infinito de redirección para docentes con `mustChangePassword === true`:**  
   En `frontend/src/proxy.ts` (líneas 73–88), cuando un docente ingresa por primera vez con `mustChangePassword === true`:
   - Accede a `/sga/cambiar-clave`, supera el check de `mustChangePassword`.
   - Pero luego evalúa `!pathname.startsWith('/sga/docente') && role === 'docente'` y redirige a `/sga/docente/dashboard`, que vuelve a redirigir a `/sga/cambiar-clave`.
   - **Corrección:** si `pathname === '/sga/cambiar-clave'`, no aplicar el guard de prefijo de rol `/sga/docente`.
2. **Guard de egresados incompleto y acoplado a shape plano:**  
   - `proxy.ts` bloquea `['/sga/materias', '/sga/beneficios']` pero **omite `/sga/mesas`** (un egresado puede pedir el HTML de `/sga/mesas` aunque `mesas/page.tsx` luego lo redirija).
   - Al consultar `GET /alumno/perfil`, lee `data?.estado ?? data?.alumno?.estado`, mientras el backend v2 responde `{ data: { estado: ... } }`.
   - **Corrección:** leer `data?.data?.estado ?? data?.estado`, reemplazar `/sga/beneficios` por `/sga/tramites` e incluir `/sga/mesas`.

### 3.3 Notificaciones (`src/features/sga-shell/actions/sga-actions.ts` y `sga-shell.tsx`)

| Operación | Frontend actual | Backend actual (`NotificacionController.php`) | Adaptación requerida |
|---|---|---|---|
| **Listar** | `GET /notificaciones` → espera array plano `SgaNotification[]` con `data: { tipo, titulo, mensaje }` | `GET /api/notificaciones` → `{ unread_count, data: [{ id, type, data: { categoria, mensaje, estado, ... }, read_at, created_at }] }` | **Frontend:** leer `payload.data`, soportar `data.mensaje`, derivar `titulo`/`tipo` desde `data.categoria`/`data.estado` (o añadir `titulo` y `tipo` en las notificaciones del backend) |
| **Marcar leídas** | `POST /notificaciones/read-all` | `POST /api/notificaciones/leer-todas` (y `POST /api/notificaciones/{id}/leer`) | **Frontend:** apuntar a `POST /notificaciones/leer-todas` |
| **Eliminar** | `DELETE /notificaciones/{id}` | **No existe** en `NotificacionController` | **Backend:** agregar `DELETE /api/notificaciones/{id}` (validando pertenencia `$request->user()->notifications()->whereKey($id)->firstOrFail()->delete()`, anti-IDOR `404`) |

---

## 4. Parte 3 — Portal de Alumnos (`frontend/src/app/sga/(student)/`): Matriz de Brechas y Adaptaciones

### 4.1 Tabla Maestra de Endpoints (25 endpoints detectados en Core + Alumnos)

| # | Módulo Frontend | Endpoint en Frontend | Equivalente en Backend v2 | Estado / Brecha |
|---|---|---|---|---|
| 1 | Auth | `POST /login` | `POST /api/login` | **Adaptar request/response** (`identifier`, `token`, `roles[]`) |
| 2 | Auth | `POST /logout` | `POST /api/logout` | Compatible |
| 3 | Auth | `PUT /auth/password` | `PUT /api/auth/password` | Alinear min 8 vs 10 |
| 4 | Dashboard | `GET /user` | `GET /api/alumno/perfil` o `GET /api/me` | **Reemplazar** `/user` por `/alumno/perfil` |
| 5 | Global/Perfil | `GET /alumno/perfil` | `GET /api/alumno/perfil` | **Adaptar wrapper `{ data }`** + agregar flags de inscripción/cooldown |
| 6 | Perfil | `PUT /alumno/perfil` | `PUT /api/alumno/perfil` | **Corregir bug `PUT` + `FormData`**; evaluar `foto_perfil` y cooldown 21d |
| 7 | Perfil | `GET /public/localidades` | `GET /api/localidades` | **Migrar URL** y unwrap `{ data }` |
| 8 | Shell | `GET /notificaciones` | `GET /api/notificaciones` | **Adaptar `{ unread_count, data }`** |
| 9 | Shell | `POST /notificaciones/read-all` | `POST /api/notificaciones/leer-todas` | **Migrar URL** |
| 10 | Shell | `DELETE /notificaciones/{id}` | *(Faltante)* | **Agregar en backend** |
| 11 | Dashboard | `GET /alumno/legajos` | `GET /api/alumno/documentos` | **Adaptar**: lista plana de 5 documentos `{ legajo_completo, data }` |
| 12 | Dashboard | `POST /alumno/subir-documento` | `POST /api/alumno/documentos` | **Adaptar campos**: `tipo_documento` + `archivo` |
| 13 | Dashboard | `<a href={archivo_url}>` | `GET /api/alumno/documentos/{id}/archivo` | **Agregar Route Handler proxy en Next.js** (disco privado `local`) |
| 14 | Materias | `GET /materias-disponibles` | `GET /api/alumno/materias-disponibles` | **Adaptar** shape v2 (habilitación, matrícula, práctica prof., correlativas) |
| 15 | Materias | `GET /inscripciones` | `GET /api/alumno/inscripciones-materias` | **Adaptar** `{ cursadas, ordenes }` |
| 16 | Materias | `POST /inscripciones/generar-pago` | *(Integrado en checkout)* | **Eliminar flujo separado** (ahora es parte de `/checkout`) |
| 17 | Materias | `POST /inscribirse` | `POST /api/alumno/inscripciones-materias/checkout` | **Adaptar a carrito multi-materia** (`carrera_id`, `items[]`) + comprobante PDF |
| 18 | Cursos | `GET /alumno/agenda` | *(Faltante en backend v2)* | **Crear endpoint en backend** (horarios cursadas + próximas mesas) |
| 19 | Mesas | `GET /mesas-disponibles` | `GET /api/alumno/mesas-disponibles` | **Adaptar** shape v2 + filtro `carrera_id` + correlativas |
| 20 | Mesas | `GET /mis-inscripciones-mesa` | `GET /api/alumno/mesas/inscripciones` | **Adaptar** `{ inscripciones, fichas }` |
| 21 | Mesas | `POST /inscribirse-mesa` | `POST /api/alumno/mesas/checkout` | **Adaptar a carrito multi-mesa** (`carrera_id`, `mesa_examen_ids[]`) |
| 22 | Mesas | `GET /inscripciones-mesa/{token}/comprobante` | `GET /api/alumno/mesas/permisos/{publicToken}/comprobante` | **Actualizar Route Handler** `comprobante/[token]/route.ts` |
| 23 | Beneficios | `GET /beneficios` | `GET /api/alumno/tramites/tipos` + `GET /api/alumno/tramites` | **Migrar módulo** `beneficios/` → `tramites/` unificados |
| 24 | Beneficios | `POST /beneficios/{id}/inscribir` y `/pagar` | `POST /api/alumno/tramites` (+ `PATCH /subsanar` + `GET /pdf`) | **Unificar solicitud**, pago Checkout Pro y descarga PDF |
| 25 | Situación Acad. | `GET /alumno/historial` | `GET /api/alumno/situacion-academica` (+ `GET /analitico/descargar`) | **Adaptar** `{ carrera, resumen, modulos }` + descarga PDF Analítico |

### 4.2 Adaptaciones detalladas por módulo de Alumno

#### A. Dashboard (`dashboard/`) y Legajo Documental
- **En `frontend/`:**
  - Unificar origen de perfil en `GET /alumno/perfil` (eliminando `GET /user`).
  - En `LegajosCard.tsx` y `DashboardClient.tsx`, reemplazar la estructura agrupada `LegajoAlumno[]` (`GET /alumno/legajos`) por la lista plana devuelta por `GET /api/alumno/documentos` (`{ legajo_completo, data: [{ id, tipo_documento, tipo_documento_label, estado, estado_label, presentado_fisico, observaciones, tiene_archivo, archivo_nombre }] }`).
  - El upload en `subirDocumentoAction` debe enviar `POST /api/alumno/documentos` con `tipo_documento` (`dni_frente`, `dni_dorso`, `titulo_secundario`, `partida_nacimiento`, `foto_carnet`) y `archivo`.
  - Crear Route Handler `/sga/documentos/[id]/archivo/route.ts` en Next.js que reenvíe el Bearer hacia `GET /api/alumno/documentos/{id}/archivo`, evitando exponer storage privado.
  - En `PerfilCard.tsx`, reemplazar el badge fijo `"Alumno regular"` por `estado` real (`activo`, `egresado`, `inactivo`) y mostrar todas las carreras activas (soporte doble carrera en contraturno).
  - En `QuickActionsCard.tsx`, respetar `studentStatus === 'egresado'` y adaptar el enlace de beneficios hacia Trámites.

#### B. Perfil (`perfil/`)
- **Bug crítico en `frontend/src/app/sga/(student)/perfil/actions.ts`:** `actualizarPerfilAction` envía `method: 'PUT'` con cuerpo `FormData` (`multipart/form-data`). PHP no parsea archivos/campos multipart en `PUT` sin `_method=PUT` sobre `POST`.
- **Adaptación:**
  - Si no se sube foto, enviar `PUT /api/alumno/perfil` con `Content-Type: application/json` alineado a `UpdatePerfilAlumnoRequest` (`email`, `cuil`, `telefono`, `telefono_alternativo`, `fecha_nacimiento`, `sexo`, `estado_civil`, `nacionalidad`, `anio_egreso`, `domicilio`, `domicilio_detalle`, `localidad_id`).
  - Migrar `GET /public/localidades` → `GET /api/localidades` leyendo `payload.data`.
  - **Decisión pendiente en `backend/`:**
    1. Si se mantiene cambio de `foto_perfil` desde el alumno (hoy solo existe columna `foto_perfil` en `users`, sin endpoint en `AlumnoPerfilController`), agregar soporte multipart vía `POST /api/alumno/perfil` (`_method=PUT`) + colección media o `Storage` público y exponer `foto_perfil` en `serializar()`.
    2. Si se mantiene la regla de negocio del frontend de **cooldown de 21 días** para modificar datos personales (`puede_editar_datos_personales`, `proxima_edicion_datos_personales`), calcularla en `AlumnoPerfilController` a partir de `datos_personales_actualizados_at` (actualmente `AlumnoPerfilController::update` permite editar siempre y actualiza `datos_personales_actualizados_at`).

#### C. Inscripción a Materias (`materias/`) — Cambio de flujo v1 → v2
En v1 el alumno pagaba una matrícula global por separado (`POST /inscripciones/generar-pago`) y luego se inscribía materia por materia (`POST /inscribirse`).  
En v2 (`InscripcionMateriaController.php`), el backend implementa **carrito multi-materia por carrera con Checkout Pro**:
- **Selector de carrera activo obligatorio:** tomar las carreras activas de `/alumno/perfil` (`data.carreras`) y consultar `GET /api/alumno/materias-disponibles?carrera_id={id}` y `GET /api/alumno/inscripciones-materias?carrera_id={id}`.
- **Reglas de negocio v2 a reflejar en UI:**
  - Exención de arancel automática cuando `matricula_pagada === true` (importado desde ODIJ) o `modo_cobro === 'gratuito'`: al confirmar carrito, `POST /api/alumno/inscripciones-materias/checkout` retorna HTTP `200/201` con `already_paid: true` / `status: 'approved'` sin pasar por Mercado Pago.
  - Si corresponde pago, el checkout recibe `{ carrera_id, items: [{ materia_id, clase_id }] }` y devuelve `checkout_url` + `public_token` + advertencias `choques_horarios`.
  - **Prácticas profesionales:** si `practica_profesional_pagada === false`, el alumno **sí puede inscribirse** a la práctica profesional, mostrando un aviso informativo de que deberá abonarla posteriormente para realizar la instancia presencial y recibir nota final.
  - **Comprobantes:** añadir Route Handler proxy en Next.js para `GET /api/alumno/inscripciones-materias/ordenes/{publicToken}/comprobante` y vista de seguimiento `GET /api/alumno/inscripciones-materias/ordenes/{publicToken}` con polling ante retorno `?pago=pending|success`.

#### D. Mis Cursos / Agenda (`cursos/`)
- **Brecha:** `GET /api/alumno/agenda` **no existe** actualmente en `backend/routes/api.php`.
- **Adaptación recomendada en `backend/`:** implementar `GET /api/alumno/agenda` (en un nuevo controller o método de `AlumnoPerfilController` / `InscripcionMateriaController`) devolviendo cursadas con `estado = 'cursando'` del ciclo vigente, agrupadas por `curso`, con sus `horarios` (`dia_semana`, `hora_inicio`, `hora_fin`, `aula`) y próximas fechas de `inscripciones_mesa` abiertas (`examenes`).
- **Correcciones en `frontend/`:**
  - Normalizar claves de `dia_semana` (`Lunes`..`Sábado`, case-insensitive y sin depender de tilde en `CalendarioSemanal.tsx`) para evitar días vacíos si el backend guarda `'miercoles'` / `'sabado'`.
  - Agregar *optional chaining* en `clase.materia?.nombre` y ocultar la pestaña/lista de `TrabajoPractico.tsx` si `tps` viene vacío o si se adopta Opción A del portal docente.

#### E. Mesas de Examen (`mesas/`)
- **Adaptaciones en `frontend/`:**
  - `GET /mesas-disponibles` → `GET /api/alumno/mesas-disponibles?carrera_id={id}` (incluye selector de carrera para doble carrera y materias bloqueadas por correlativas).
  - `GET /mis-inscripciones-mesa` → `GET /api/alumno/mesas/inscripciones` (`{ inscripciones, fichas }`).
  - `POST /inscribirse-mesa` (1 mesa) → **carrito multi-mesa** `POST /api/alumno/mesas/checkout` con `{ carrera_id, mesa_examen_ids: number[] }`, mostrando monto calculado por el backend, redirigiendo a `checkout_url` cuando `status !== 'approved'`, o refrescando si `already_paid === true`.
  - Actualizar `src/app/sga/(student)/mesas/comprobante/[token]/route.ts` para invocar `GET /api/alumno/mesas/permisos/${encodeURIComponent(token)}/comprobante`.
  - Unificar el parámetro de retorno de Mercado Pago (`?payment=` vs `?pago=`) con la URL de retorno configurada en `CarritoMesasCheckoutService`.

#### F. Beneficios → Trámites Académicos Unificados (`beneficios/` → `tramites/`)
- **Brecha conceptual:** `frontend/src/app/sga/(student)/beneficios/` asume un catálogo genérico `/beneficios` sin captura de datos de transporte (`linea_transporte`, `tramo`, `domicilio`), sin constancias académicas ni flujo de observación/subsanación.
- **Adaptación en `frontend/`:**
  - Renombrar/evolucionar `/sga/beneficios` → `/sga/tramites` (manteniendo redirect `/sga/beneficios` → `/sga/tramites` si se desea compatibilidad).
  - Consumir `GET /api/alumno/tramites/tipos` (los 6 tipos sembrados: `begu`, `begup`, `analitico_parcial`, `analitico_completo`, `titulo_en_tramite`, `certificado_regular`) y `GET /api/alumno/tramites`.
  - Formulario dinámico al solicitar (`POST /api/alumno/tramites`): selección de `carrera_id`, campos de transporte cuando `codigo` es `begu`/`begup`, campo `destinatario` para `certificado_regular`, y redirección a `checkout_url` cuando el tipo tiene `requiere_pago === true`.
  - Vista de detalle `GET /api/alumno/tramites/{publicToken}` mostrando línea de tiempo `eventos`, motivo `observaciones_preceptor`, formulario de **subsanación** (`PATCH /api/alumno/tramites/{publicToken}/subsanar`) cuando `estado === 'observado'`, y descarga segura de PDF (`GET /api/alumno/tramites/{publicToken}/pdf` vía Route Handler proxy) cuando `tiene_pdf === true`.

#### G. Situación Académica (`situacion-academica/`)
- **Adaptación en `frontend/`:**
  - Migrar `GET /alumno/historial` → `GET /api/alumno/situacion-academica?carrera_id={id}`.
  - Usar directamente `resumen` (`total_materias`, `aprobadas`, `regulares_vigentes`, `cursando`, `pendientes`, `promedio`, `porcentaje_avance`) y `modulos[].materias[]` del backend en lugar de recalcular en el cliente con comparaciones *case-sensitive* (`'Cursando'`, `'Promoción'`, etc.) que rompían si llegaban en minúsculas.
  - Agregar selector de carrera para alumnos con doble carrera en contraturno.
  - Agregar botón **"Descargar Certificado Analítico PDF"** apuntando a un Route Handler proxy que llame a `GET /api/alumno/analitico/descargar?carrera_id={id}`.

---

## 5. Parte 4 — Portal Docente (`frontend/src/app/sga/docente/`): Auditoría de 26 Endpoints y Decisión de Alcance

### 5.1 Comparativa completa Portal Docente (`frontend/` vs `backend/`)

El backend actual (`DocenteController.php` + `CierreCursadaDocenteService.php`) implementa únicamente **5 endpoints** centrados en el perfil docente y el **cierre de cursada / notas finales**. En contraste, `frontend/src/app/sga/docente/` invoca **24 endpoints activos** (más 2 definidos sin uso en `actions.ts`):

| Funcionalidad en `frontend/` | Endpoints en `frontend/` | Estado en `backend/` |
|---|---|---|
| **Perfil docente** | `GET /docente/perfil`, `POST /docente/perfil` (`_method=PUT`, multipart) | **Parcial:** existe `GET/PUT /api/docente/perfil` (JSON simple: `dni`, `cuil`, `apellido`, `nombre`, `email`, `telefono`, `estado`; sin `foto_perfil`, `domicilio`, `fecha_nacimiento`, `titulo_academico`, ni cooldown 21d) |
| **Mis materias / cursos** | `GET /docente/mis-materias` | **Existe equivalente con otro nombre/shape:** `GET /api/docente/mis-cursos` (`{ cursos: [...] }`) |
| **Nómina / Cierre de cursada** | `POST /docente/cerrar-notas` (`{ clase_id }`), *(legacy sin usar `POST /docente/guardar-nota-final`)* | **Existe unificado:** `GET /api/docente/curso/{clase}` + `POST /api/docente/curso/{clase}/notas-finales` (`registros[]`, `cerrar_planilla`, validación de `practica_profesional_pagada`) |
| **Dashboard KPIs y gráficos** | Llama a `GET /docente/planilla-notas/{id}` **N veces (N+1)** por cada materia activa | **No existe** `planilla-notas` ni métricas agregadas de parciales/asistencia/TPs |
| **Criterios de evaluación** | `GET /docente/curso/{claseId}`, `POST /docente/guardar-criterios` *(inconsistencia: GET usa `porcentaje_asistencia_*`, POST usa `porcentaje_*`)* | **No existe** tabla ni lógica de criterios por clase (las condiciones se validan con reglas globales en `ValidadorCalificacionCursada`) |
| **Asistencia diaria** | `GET /docente/planilla-asistencia/{id}`, `POST /docente/asistencia-masiva`, *(sin usar `POST /docente/asistencia`)* | **No existe** tabla `asistencias` ni endpoints de asistencia |
| **Parciales y recuperatorios** | `GET /docente/planilla-notas/{id}`, `POST /docente/crear-parcial`, `POST /docente/actualizar-parcial`, `POST /docente/guardar-nota-parcial` (4 slots posicionales fijos; **N POSTs paralelos** al guardar) | **No existen** tablas de parciales ni notas parciales |
| **Trabajos prácticos** | `GET /docente/tps/{claseId}`, `POST /docente/crear-tp`, `PATCH /docente/tp/{tpId}`, `DELETE /docente/tp/{tpId}`, `POST /docente/toggle-tp` | **No existen** tablas de TPs ni entregas |
| **Legajo docente** | `GET /docente/legajos`, `GET /docente/legajo/{legajoId}`, `POST /docente/subir-documento` | **No existe** entidad `docente_legajos` ni documentos de docentes |
| **Mesas de examen (Tribunal)** | `GET /docente/mis-mesas`, `GET /docente/acta-mesa/{mesaId}`, `POST /docente/guardar-nota-mesa`, `POST /docente/cerrar-mesa` | **Lógica de negocio ya existe en `backend/`** (`MesaExamen` tiene `presidente_id`/`vocal1_id`/`vocal2_id`, `RegistrarNotaInscripcionMesaAction` y `CerrarMesaExamenAction`), pero **faltan los endpoints API** bajo `/api/docente/*` |

### 5.2 Decisión de Arquitectura Confirmada: **Opción A**

> [!NOTE]
> **Decisión confirmada (2026-12-17):** Se adoptó la **Opción A** (cierre de cursadas / notas finales + mesas de examen para tribunal docente), junto con el **bloqueo de 21 días y carga de foto de perfil** (`alumno` y `docente`), y el **reemplazo del Acta Volante** por el diseño institucional.

#### Opción A — Alineada a Arquitectura v2 (Recomendada para puesta en marcha 2027)
Mantener el alcance acordado en la arquitectura v2 del backend: el SGA gestiona **cierre de cursadas (notas finales y condición)** y **tribunales de mesas de examen**, sin replicar un aula virtual/asistencia diaria dentro del SGA.
- **Cambios en `backend/`:**
  - Exponer 4 endpoints en `DocenteController` (reutilizando acciones ya probadas):
    1. `GET /api/docente/mis-mesas` (mesas donde el docente autenticado es `presidente_id`, `vocal1_id` o `vocal2_id`).
    2. `GET /api/docente/mesas/{mesa}` (detalle de mesa + `inscripciones_mesa` + verificación de pertenencia al tribunal).
    3. `POST /api/docente/mesas/{mesa}/notas` (delega en `RegistrarNotaInscripcionMesaAction` verificando tribunal).
    4. `POST /api/docente/mesas/{mesa}/cerrar` (delega en `CerrarMesaExamenAction` verificando presidente/tribunal).
  - Evaluar añadir `foto_perfil` en `User`/`Docente` si el portal mostrará avatar.
- **Cambios en `frontend/`:**
  - Adaptar `docente/dashboard/` para consumir `GET /api/docente/mis-cursos` directamente (eliminando el patrón **N+1** de N requests a `planilla-notas`).
  - Adaptar la vista de curso docente a una planilla de **Carga de Notas Finales y Cierre de Cursada** sobre `GET /api/docente/curso/{clase}` y `POST /api/docente/curso/{clase}/notas-finales` (respetando bloqueo visual cuando `puede_cargar_nota === false` por práctica profesional impaga).
  - Adaptar `docente/mesas/` a los nuevos endpoints de tribunal `/api/docente/mis-mesas` y `/api/docente/mesas/{mesa}/*`.
  - Retirar u ocultar del sidebar `SgaShell` las rutas `asistencia`, `tps`, `configuracion` y `legajo` (o dejarlas para una Fase 2).

#### Opción B — Paridad completa con Portal Docente v1 (Requiere nuevo **Slice 7** en Backend)
Conservar las 7 pantallas docentes existentes en `frontend/`. Implica diseñar e implementar en `backend/` un Slice 7 completo:
- **Nuevas migraciones y modelos en `backend/`:**
  - `clase_criterios` (`clase_id`, `porcentaje_asistencia_promocion`, `porcentaje_asistencia_regular`, `nota_promocion`, `nota_regularidad`).
  - `asistencias` (`cursada_id`, `fecha`, `presente`).
  - `parciales` (`clase_id`, `orden` 1..4 o `nombre`, `fecha`) y `notas_parciales` (`cursada_id`, `parcial_id`, `valor`).
  - `trabajos_practicos` (`clase_id`, `nombre`) y `cursada_trabajo_practico` (`cursada_id`, `trabajo_practico_id`, `aprobado`).
  - `docente_legajos` y `docente_documentos` (con Spatie Media Library).
  - Ampliar tabla `docentes` (`domicilio`, `fecha_nacimiento`, `titulo_academico`, `datos_personales_actualizados_at`).
- **Correcciones obligatorias si se elige Opción B (no copiar bugs de v1):**
  - Crear endpoint dedicado de **estadísticas del dashboard** o incluir agregados en `mis-cursos` (eliminar el N+1 del Server Component).
  - Reemplazar el guardado de parciales en ráfaga (N `POST` en `Promise.all`) por un endpoint **batch** `POST /api/docente/curso/{clase}/notas-parciales`.
  - Unificar nombres de campos en criterios (`porcentaje_asistencia_promocion` y `porcentaje_asistencia_regular` tanto en `GET` como en `POST`).
  - Integrar la verificación de `practica_profesional_pagada` al cerrar notas en `cerrar-notas`.
  - Hacer editable o quitar la referencia engañosa de `NotasInfoDialog.tsx` respecto a la columna `FINAL`.

---

## 6. Parte 5 — Infraestructura Next.js, CORS, Imágenes y Tests E2E

1. **Cliente HTTP (`frontend/src/lib/api.ts`) y manejo de respuestas:**
   - Unificar la resolución de `API_BASE_URL` en un único módulo compartido (actualmente repetida en `api.ts`, `proxy.ts` y `sga/actions.ts`).
   - Considerar crear un helper `apiData<T>()` que desenrolle `{ data: T }` de forma explícita donde el backend v2 use recurso estándar (`perfil`, `localidades`, `documentos`, `tramites`, `notificaciones`).
2. **Imágenes (`frontend/next.config.ts`):**
   - `images.remotePatterns` solo autoriza `127.0.0.1:8000` y `localhost:8000`. En producción debe configurarse dinámicamente desde `BACKEND_URL` / `NEXT_PUBLIC_STORAGE_URL`, o servir archivos sensibles (legajos, PDFs) siempre mediante **Route Handlers proxy autenticados** en Next.js (patrón ya usado en `mesas/comprobante/[token]/route.ts`).
3. **Healthcheck y Suite E2E (`frontend/e2e/`):**
   - `backend/bootstrap/app.php` ya expone `health: '/up'` (compatible con `global-setup.ts`).
   - `frontend/e2e/prepare-backend.mjs` invoca `--class=Database\Seeders\SgaMesasBrowserSimulationSeeder`, seeder que **no existe** en `backend/database/seeders/`. Se debe crear un `E2ePortalSimulationSeeder` en `backend/database/seeders/` que prepare: alumno activo (`40123456`), carreras ODIJ, período y convocatoria vigentes, mesas disponibles/inscriptas y tipos de trámite.
   - Actualizar `frontend/e2e/sga-alumno.spec.ts` para probar los flujos v2 (carrito de materias con `carrera_id`, carrito de mesas y descarga de comprobante PDF, subida de documento de legajo y solicitud de trámite), preservando la aserción estricta de **cero `console.error` y cero `pageerror`** de `e2e/fixtures.ts`.

---

## 7. Parte 6 — Hoja de Ruta Priorizada (Checklist Accionable)

### Fase 1 — Ajustes inmediatos en Backend v2 (**Completada en backend/**)
- [x] Reemplazar [`backend/resources/views/pdf/acta-volante.blade.php`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/backend/resources/views/pdf/acta-volante.blade.php) adoptando el formato oficial de `ejemplo-acta-volante/` con paginación `chunk(20)`, `mb_strtoupper(..., 'UTF-8')`, DNI con puntos, `EncPermisoExamen.png` y fallback seguro.
- [x] Alinear `Content-Disposition` de `InscripcionMesaController::descargarComprobante` (`FichaPermiso_{dni}_{token}.pdf`).
- [x] Agregar `DELETE /api/notificaciones/{id}` en [`NotificacionController.php`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/backend/app/Http/Controllers/Api/NotificacionController.php) (anti-IDOR `404`) y alias `login` en `LoginRequest`.
- [x] Implementar `GET /api/alumno/agenda` (`AgendaAlumnoService` + `AlumnoPerfilController::agenda`).
- [x] Implementar subida de `foto_perfil` y bloqueo de 21 días en perfil de alumno y docente (`PerfilCooldownService` + migración de `docentes`).
- [x] Implementar endpoints de mesas de examen para tribunal docente (`MesaDocenteService` + `DocenteController`: `mis-mesas`, `mesas/{mesa}`, `mesas/{mesa}/notas`, `mesas/{mesa}/cerrar`).

### Fase 2 — Core Auth, Proxy y Portal de Alumnos en Next.js (`frontend/`) (**Completada**)
- [x] Corregir `src/app/sga/actions.ts` (`identifier`, `token`, `roles[]`) y `src/app/sga/cambiar-clave/page.tsx` (regla `min: 8`).
- [x] Corregir en `src/proxy.ts` el bucle infinito de docente en `/sga/cambiar-clave`, incluir `/sga/mesas` y `/sga/cursos` en el guard de egresados, y leer `data?.data?.estado ?? data?.estado`.
- [x] Adaptar `SgaShell` / `sga-actions.ts` a `/api/notificaciones` (`{ unread_count, data }`) y `/api/notificaciones/leer-todas`.
- [x] Adaptar `dashboard/` (`/alumno/perfil`, `/alumno/documentos`, subida por `tipo_documento`, Route Handler `/sga/documentos/[id]/archivo`, quitar hardcode `"Alumno regular"`).
- [x] Adaptar `perfil/` (unwrap `/api/localidades`, corregir bug `PUT` + `FormData` enviando `POST` multipart compatible con PHP).
- [x] Adaptar `materias/` a carrito multi-materia v2 + selector de `carrera_id` + exención ODIJ + aviso de práctica profesional + Route Handler `/sga/materias/comprobante/[token]`.
- [x] Adaptar `mesas/` a carrito multi-mesa v2 + selector de `carrera_id` + nueva ruta de comprobante `/api/alumno/mesas/permisos/{publicToken}/comprobante`.
- [x] Evolucionar `beneficios/` → `tramites/` consumiendo `/api/alumno/tramites/*` (BEGU/BEGUP, analíticos, título en trámite, certificado regular, subsanación y Checkout Pro) + redirect desde `/sga/beneficios`.
- [x] Adaptar `situacion-academica/` a `GET /api/alumno/situacion-academica` + descarga de analítico PDF vía Route Handler `/sga/situacion-academica/analitico`.
- [x] Adaptar `cursos/` a `GET /api/alumno/agenda` con normalización segura de días de la semana.

### Fase 3 — Portal Docente (Opción A) (**Completada**)
- [x] **Opción A:** expuestos los 4 endpoints de mesas de examen para tribunal docente en `DocenteController`, adaptados `docente/dashboard/` (sin N+1), `docente/materia/[id]/notas` (notas finales + cierre + bloqueo práctica impaga) y `docente/mesas/`, y redirigidas las rutas v1 retiradas.

### Fase 4 — Verificación Integral y E2E (**Completada**)
- [x] Creado `E2ePortalSimulationSeeder` en `backend/database/seeders/` y actualizados `frontend/e2e/prepare-backend.mjs` y `frontend/e2e/sga-alumno.spec.ts`.
- [x] Ejecutados `npx tsc --noEmit`, `npm run build`, `php vendor/bin/pint`, `vendor/bin/pest` (62 passed, 713 assertions, sumando `AprovisionarCuentaSgaTest` y `MateriasCarrerasSeederTest`) y `npm run test:e2e` (5 passed en Chromium).

### Fase 5 — Puesta en Marcha Local, Aprovisionamiento de Cuentas SGA y Catálogo de Materias (**Completada**)
- [x] **Conexión local Next.js ↔ Laravel:** creado [`frontend/.env.example`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/frontend/.env.example) (habilitado con `!.env.example` en [`frontend/.gitignore`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/frontend/.gitignore)) y `frontend/.env.local` (`BACKEND_URL=http://127.0.0.1:8000/api`, `NEXT_PUBLIC_API_URL=http://127.0.0.1:8000/api`); normalizadas barras finales en [`src/lib/api.ts`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/frontend/src/lib/api.ts) y [`src/proxy.ts`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/frontend/src/proxy.ts); configurado `images.remotePatterns` dinámico en [`frontend/next.config.ts`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/frontend/next.config.ts).
- [x] **Aprovisionamiento de cuentas SGA (Alumnos y Docentes):** implementado [`AprovisionarCuentaSgaAction`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/backend/app/Actions/Auth/AprovisionarCuentaSgaAction.php) (`paraAlumno`, `paraDocente`, `blanquearClaveAlDni`); alta automática en `CreateAlumno::afterCreate()` y `CreateDocente::afterCreate()`; columna `Cuenta SGA` y acciones **Generar cuenta SGA** / **Blanquear clave al DNI** ([`SgaAccountActions`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/backend/app/Filament/Actions/SgaAccountActions.php)) en `AlumnosTable`, `EditAlumno`, `DocentesTable` y `EditDocente`; comando `php artisan sga:aprovisionar-cuentas` ([`AprovisionarCuentasSgaCommand`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/backend/app/Console/Commands/AprovisionarCuentasSgaCommand.php)); y búsqueda tolerante en [`AuthController::login()`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/backend/app/Http/Controllers/Api/AuthController.php) (email insensible a mayúsculas y DNI con puntos).
- [x] **Seeder del catálogo académico desde producción:** generado dataset versionado [`backend/database/seeders/data/materias_carreras_iesnh.json`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/backend/database/seeders/data/materias_carreras_iesnh.json) e implementado seeder idempotente [`MateriasCarrerasSeeder`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/backend/database/seeders/MateriasCarrerasSeeder.php) (registrado en [`DatabaseSeeder`](file:///c:/Users/jv176/Repositorios-Proyectos/Sistema-Academico-2027-IESNH/backend/database/seeders/DatabaseSeeder.php) tras `CarrerasOdijSeeder`) con **19 carreras ODIJ, 449 materias, 662 correlativas y 52 prácticas profesionales**, colapsando pares `regular+aprobada` a `regular` y reservando `aprobada` para los casos donde producción exige materia aprobada para cursar.
