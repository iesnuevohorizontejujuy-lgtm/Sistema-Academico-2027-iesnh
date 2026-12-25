# IESNH — Sistema de Diseño (SGA 2027)

Autoridad visual del frontend Next.js (`frontend/`) para el Sistema de Gestión Académica del **IES Nuevo Horizonte**.

- **Modo de superficie:** `Operate` (precisión, escaneabilidad, consistencia entre Portal Alumno y Portal Docente).
- **Fuente única de tokens:** [`frontend/src/app/globals.css`](frontend/src/app/globals.css).
- **Soporte de tema:** Claro (`:root`) y Oscuro (`.dark`) gestionados con `next-themes`.

## Paleta Semántica y Contraste (WCAG AA/AAA)

| Token | Claro | Oscuro | Uso |
|---|---|---|---|
| `--background` | `#F9F9FD` | `#111416` | Lienzo principal |
| `--card` | `#FFFFFF` | `#1A1C1F` | Superficie de tarjetas y tablas |
| `--muted` | `#F3F3F7` | `#1E2023` | Fondos secundarios y celdas suaves |
| `--foreground` | `#1A1C1F` | `#E2E2E6` | Texto principal |
| `--muted-foreground` | `#42474E` | `#C2C7CF` | Texto secundario y metadatos |
| `--primary` | `#002C4B` | `#9ECBFA` | Acciones primarias e identidad institucional |
| `--primary-container` | `#0B436B` | `#0B436B` | Banner resumen móvil |
| `--on-primary-container` | `#E8F1FF` | `#E8F1FF` | Texto sobre `--primary-container` |
| `--secondary` | `#006492` | `#8CCEFF` | Enlaces, acentos, iconos activos y ring |
| `--secondary-container` | `#33B5FE` | `#00A2E9` | Fondos suaves de estado/selección (con opacidad) |
| `--success` / `--success-container` | `#146C2E` / `#D3F4D8` | `#7CE396` / `#0E3F1C` | Estados aprobados, inscriptas y cerrados |
| `--warning` / `--warning-container` | `#8C5000` / `#FFE8C8` | `#FDB879` / `#4B2800` | Alertas, pendientes, recursadas y cooldown |
| `--destructive` / `--error-container` | `#BA1A1A` / `#FFDAD6` | `#FFB4AB` / `#93000A` | Errores, aplazados y acciones destructivas |
| `--border` | `#D9DDE4` | `#2E3238` | Divisores decorativos y contorno de tarjetas |
| `--border-strong` | `#8A9099` | `#646B75` | Bordes de controles activos (`≥ 3:1` SC 1.4.11) |
| `--input` | `#767C86` | `#767D88` | Bordes de campos de formulario (`≥ 3:1` SC 1.4.11) |

> **Regla:** Prohibido usar colores crudos de Tailwind (`amber-*`, `emerald-*`, `red-*`, `blue-*`, `slate-*`, `text-white`) en vistas o componentes de dominio; usar siempre tokens semánticos o variantes de `<Badge>` (`success`, `warning`, `destructive`, `info`, `status`, `soft`).

## Tipografía (`next/font/google`)

Las tres familias se cargan auto-hospedadas desde `next/font/google` en [`frontend/src/app/layout.tsx`](frontend/src/app/layout.tsx) con `display: "swap"`:

- **Encabezados (`font-display` / `--font-heading`):** `Alata` (`400`) — aplicada en `h1`, `h2` y marca `IESNH`.
- **Cuerpo e interfaz (`font-sans`):** `Instrument Sans` (`400`, `500`, `600`, `700`).
- **Datos numéricos, DNI, códigos y fechas (`font-mono tabular-nums`):** `Red Hat Mono` (`400`, `500`, `600`).

## Geometría y Componentes

- **Tarjetas y contenedores principales:** `rounded-[20px] border border-border bg-card shadow-2xs`.
- **Botones (`Button`) y etiquetas (`Badge`):** `rounded-full` — nunca sobreescribir botones con `rounded-xl` en pantallas de dominio.
- **Inputs y selects:** `h-10 rounded-[10px] border border-input bg-card`.
- **Cajas internas / chips / paneles:** `rounded-xl`.
- **Estados de carga:** `loading.tsx` estructurado con `<Skeleton>` en ambos portales (`(student)/loading.tsx` y `docente/loading.tsx`).

## Accesibilidad, Áreas Táctiles y Movimiento

- **Skip link:** Toda ruta debe exponer `<main id="contenido-principal" tabIndex={-1}>` para el enlace *"Saltar al contenido principal"*.
- **Etiquetas en formularios y tablas:** Todo `<input>` / `<Input>` / `<select>` dentro de celdas tabulares o barras de búsqueda debe incluir `<label>` o `aria-label` con contexto del alumno/campo.
- **Objetivos táctiles:** Controles de icono interactivos con mínimo `size-9` (`36px` desktop) y nunca menores a `24×24px` (WCAG SC 2.5.8).
- **Transiciones:** Prohibido `transition-all`. Usar propiedades explícitas (`transition-colors`, `transition-[width]`, `transition-[color,background-color,box-shadow]`) de `150–200ms` con `motion-reduce:transition-none`.
