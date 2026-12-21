# Estado actual del Sistema de Gestión Académica 2027

**Institución:** IES Nuevo Horizonte  
**Fecha de revisión:** 21 de diciembre de 2026  
**Rama revisada:** `conexion`  
**Último commit local:** `e10bf40` — «Retazo de Tomy»  
**Referencia de comparación:** `4ea01b8` — «Updated: Version 1.0»

## 1. Alcance de este informe

Este documento resume el código disponible en el repositorio local y los cambios incorporados después del commit `4ea01b8`. El análisis incluye los commits `151ca09` y `e10bf40`: 59 archivos modificados, agregados o eliminados en conjunto.

La rama local aparece asociada a `origin/conexion`, sin diferencias indicadas por la referencia remota almacenada localmente. No se consultó nuevamente el servidor Git remoto durante esta revisión, por lo que no se afirma que no existan cambios remotos posteriores.

**Estado de verificación:** análisis estático de código y configuración. No se ejecutaron pruebas, migraciones, importaciones, compilaciones ni despliegues durante la elaboración de este informe. Una funcionalidad descrita como implementada existe en el código revisado; eso no garantiza por sí solo que esté desplegada, configurada o funcionando con datos reales.

## 2. Descripción general

El SGA administra la información académica del IES Nuevo Horizonte y ofrece:

- Un panel administrativo desarrollado con Filament.
- Un portal web para alumnos y docentes.
- Integración con ODIJ para consultar e importar alumnos e inscripciones.
- Procesos académicos para cursadas, inscripción a materias, mesas y analíticos.
- Integración con Mercado Pago para los procesos que requieren pago.

La solución está organizada como monorepositorio:

| Carpeta | Función |
|---|---|
| `backend/` | API, lógica académica, panel Filament, documentos y procesos en cola. |
| `frontend/` | Portal web de alumnos y docentes. |
| `ejemplo-acta-volante/` | Material de referencia para el acta volante. |

### Tecnologías principales

- **Backend:** Laravel 13, PHP 8.4 en el Dockerfile, Filament 5, Sanctum y Spatie Permission.
- **Documentos:** DomPDF, generación de archivos Word y Laravel Excel.
- **Frontend:** Next.js `^16.5.3` declarado en `package.json`, React 19, TypeScript y Tailwind CSS 4. La versión efectivamente instalada debe comprobarse con el archivo de bloqueo y la instalación del entorno.
- **Base de datos:** MySQL 8.4 en Docker Compose; la configuración de ejemplo también admite SQLite.
- **Pagos:** Mercado Pago Checkout Pro y webhook.

## 3. Cambios recientes destacados

### 3.1. Integración y búsqueda de alumnos en ODIJ

- El listado de alumnos incorpora la opción **Buscar en ODIJ**, protegida por permisos.
- La pantalla usa el parámetro de búsqueda general `search`; muestra DNI, nombre, inscripciones recibidas y si el alumno ya tiene una ficha local.
- Al ingresar se consulta la primera página. Los resultados admiten paginación sin importar ni modificar alumnos.
- Si una búsqueda con varias palabras no devuelve resultados en la primera consulta, se intenta nuevamente con la última palabra. Este mecanismo puede devolver coincidencias más amplias y debe interpretarse como búsqueda aproximada.
- La pantalla incorpora un botón de búsqueda por voz; su disponibilidad depende de la compatibilidad y los permisos del navegador.
- La búsqueda tiene presentación para modo claro y oscuro.

La importación desde ODIJ es una operación separada de la búsqueda:

- Admite filtros por DNI, nombre, búsqueda general, carrera, período y turno, además de `--dry-run`.
- El comando muestra una barra de progreso por páginas, tiempo transcurrido y conteos de alumnos encontrados en 2024, 2025 y 2026.
- Los conteos por año identifican alumnos por DNI y pueden incluir inscripciones encontradas que después no se puedan importar por falta de equivalencia.
- El cliente consulta páginas de forma secuencial, con pausa y reintentos configurables. Solo `dni`, `nombre` y `search` se envían como filtros a la API; el período, la carrera y el turno se aplican en el SGA sobre las respuestas recibidas.
- El monitor administrativo permite programar una sincronización y consultar su progreso y eventos.
- La resolución de carreras puede requerir una equivalencia ODIJ, especialmente cuando el nombre externo difiere del nombre o plan interno.

Ejemplo de simulación desde `backend/`:

```powershell
php artisan sga:import-odij --periodo-desde=2024 --periodo-hasta=2027 --dry-run
```

Para realizar la importación se omite `--dry-run`. En ambos casos se utilizan las credenciales configuradas en el entorno; no deben colocarse en este documento.

### 3.2. Alumnos y cursos

La ficha de alumnos presenta las siguientes relaciones:

| Pestaña | Información |
|---|---|
| Legajo documental | Documentos, estado de verificación y archivos. |
| Cursos inscriptos | Carrera, año, división, turno, ciclo e información de pagos disponible. |
| Historia académica | Cursadas del alumno: materia, curso, ciclo, modalidad, estado y fechas. |
| Analítico | Resultados finales registrados por materia, con condición, nota, fecha, libro y folio. |

En el recurso **Cursos** se incorporó una relación con los alumnos inscriptos. La tabla incluye datos de inscripción, estado de matrícula y resumen de cuotas; una acción permite consultar el detalle de pagos recibido de ODIJ.

El formulario y listado de alumnos también recibieron ajustes de presentación, acciones y estado. El listado de materias ya no muestra la columna «Práctica Prof.».

### 3.3. Analíticos y Libro Matriz

- El Libro Matriz permite consultar, cargar e importar registros de historia académica, además de rectificaciones sujetas a permisos.
- La ficha del alumno separa las **cursadas** de los **resultados finales del analítico**.
- Desde la pestaña Analítico se puede seleccionar una carrera y descargar el documento en PDF o Word.
- Se incorporaron ajustes a la plantilla PDF y un servicio para generar el documento Word.
- Los resultados finales se almacenan en `analiticos`; las cursadas se almacenan en `cursadas`. Son entidades diferentes.

### 3.4. Panel y navegación

- Se incorporó una marca institucional con logo y el texto «Gestión Académica / IES Nuevo Horizonte».
- El sidebar de escritorio se puede contraer y expandir; en estado contraído conserva los íconos y el logo.
- Se agregaron transiciones, separadores de secciones y etiquetas al pasar el cursor.
- La paleta principal configurada en Filament es **Sky**; se añadieron estilos para temas claro y oscuro.
- Las secciones principales se ordenan como **Estudiantes**, **Académico** y **Mesas y Actas**, seguidas por los demás grupos.
- La ruta raíz del backend muestra una página `welcome` institucional.

### 3.5. Docker para pruebas locales

En `backend/` se incorporaron o ajustaron `Dockerfile`, `.dockerignore`, `compose.yaml` y el punto de entrada del contenedor.

El archivo Compose declara:

| Servicio | Responsabilidad |
|---|---|
| `backend` | Laravel, PHP-FPM y Nginx. |
| `worker` | Procesamiento de trabajos de la cola Laravel. |
| `mysql` | MySQL 8.4 con volumen persistente y control de salud. |

El almacenamiento del backend y la base de datos utilizan volúmenes. Las variables se cargan desde `backend/.env`, pero Compose sobrescribe las variables de conexión a MySQL para apuntar al servicio `mysql`. Se requieren `DB_PASSWORD` y `MYSQL_ROOT_PASSWORD` para iniciar la configuración descrita.

Las migraciones **no se ejecutan automáticamente por defecto**: el punto de entrada solo las ejecuta si `RUN_MIGRATIONS=true`. El archivo Compose revisado no define un servicio para el frontend ni un programador de tareas Laravel.

## 4. Funcionalidades del portal

### Alumnos

El código del portal contempla panel, perfil, cursos/agenda, documentos, inscripción a materias, mesas de examen, trámites y situación académica con descarga de analítico. Los archivos privados se canalizan por rutas autenticadas del backend y/o proxies del frontend.

Para inscribirse a materias, el servicio verifica, entre otras condiciones, que exista un período vigente, que el alumno esté activo, que tenga carrera y plan asignados y que exista una inscripción habilitada a un curso del ciclo correspondiente. La habilitación del curso requiere matrícula pagada o una excepción registrada. Las materias disponibles también dependen de clases activas y correlativas.

### Docentes

El portal docente se centra en las cursadas asignadas, la carga y el cierre de notas finales, y las mesas de examen en las que participa. El alcance v2 documentado no incluye asistencia diaria, parciales, trabajos prácticos ni legajo docente; las rutas antiguas correspondientes redirigen al panel docente.

## 5. Datos iniciales y cuentas

`DatabaseSeeder` ejecuta, en este orden:

1. `BackendAccessSeeder`.
2. `CarrerasOdijSeeder`.
3. `MateriasCarrerasSeeder`.
4. `TiposTramiteSeeder`.
5. `ConfiguracionAcademicaSeeder`.

El catálogo inicial documentado contiene 19 carreras ODIJ y sus planes y módulos. Las materias y correlativas se cargan desde `backend/database/seeders/data/materias_carreras_iesnh.json`.

El sistema aprovisiona cuentas de alumnos y docentes con DNI como usuario y clave inicial, y exige cambiar la contraseña en el primer ingreso. Para registros anteriores existe el comando `php artisan sga:aprovisionar-cuentas`.

Existe además `AlumnoSrTestSeeder`, de ejecución explícita y bloqueado en producción. Crea un escenario de prueba para Desarrollo de Software en 2027, siempre que ya estén cargados la carrera, el plan y las materias. No se ejecuta como parte de `DatabaseSeeder`.

## 6. Configuración relevante

Los siguientes nombres son referencias de configuración; los valores sensibles se deben mantener en el entorno correspondiente.

| Área | Variables o configuración |
|---|---|
| Backend y frontend | `APP_URL`, `APP_FRONTEND_URL`, `BACKEND_URL`, `NEXT_PUBLIC_API_URL`. |
| Idioma | `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE`; la plantilla actual usa `en` y `en_US`. Cambiar la variable no garantiza por sí solo que existan todas las traducciones necesarias. |
| Zona horaria | `backend/config/app.php` establece actualmente `UTC`; revisar antes de operar fechas de apertura y cierre en Argentina. |
| ODIJ | `ASOCODIJ_API_BASE_URL`, `ASOCODIJ_API_TOKEN`, tiempos de espera, reintentos y `ASOCODIJ_API_PAGE_DELAY_MS`. |
| Mercado Pago | `MERCADOPAGO_ACCESS_TOKEN`, `MERCADOPAGO_PUBLIC_KEY`, `MERCADOPAGO_WEBHOOK_SECRET`, `MERCADOPAGO_WEBHOOK_URL` y entorno. |
| Base de datos y cola | `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `QUEUE_CONNECTION`. |
| Docker | `BACKEND_PORT`, `MYSQL_ROOT_PASSWORD`, `RUN_MIGRATIONS` y variables de base de datos. |

## 7. Pendientes y puntos a verificar

1. **Validación integral:** ejecutar las pruebas de backend, TypeScript, compilación de frontend y E2E en el entorno correspondiente. En una ejecución anterior de esta conversación, PHPUnit informó que no podía abrir `vendor/autoload.php`; la causa no se confirmó en esta revisión.
2. **Docker:** construir e iniciar los servicios, ejecutar las migraciones y comprobar conexión MySQL, archivos persistentes y cola. El repositorio contiene la configuración, pero este informe no verifica que el despliegue funcione.
3. **Sincronización automática:** no se encontró en `backend/routes/console.php` una tarea programada cada seis horas para ODIJ. El monitor y el job permiten la operación manual; la programación automática y el control de solapamientos deben definirse e implementarse si se requieren.
4. **ODIJ:** confirmar con el proveedor si existen filtros por período o fecha de actualización y cuál es el orden garantizado de la paginación. No asumir que una página determinada contiene todos los alumnos nuevos o todas las inscripciones de un año.
5. **Equivalencias:** revisar los nombres de carreras y planes que ODIJ devuelve para distintos períodos antes de registrar equivalencias; las inscripciones sin correspondencia se omiten y generan advertencias.
6. **Horarios e idioma:** validar la zona horaria deseada y la disponibilidad de traducciones de Laravel y Filament antes de operar con fechas reales.
7. **Mercado Pago:** comprobar credenciales, URL pública, firma del webhook, estados de pago y comportamiento de los comprobantes en el entorno de destino.
8. **Datos de prueba:** mantener separados de producción los seeders y credenciales de prueba; revisar las variables del entorno antes de ejecutar importaciones reales.
9. **Navegación y accesibilidad:** verificar en navegadores y dispositivos reales el sidebar contraíble, los modos claro/oscuro, las etiquetas y la búsqueda por voz.

## 8. Archivos principales consultados

- `backend/app/Providers/Filament/AdminPanelProvider.php`.
- `backend/app/Filament/Resources/Alumnos/` y `backend/app/Filament/Resources/Cursos/`.
- `backend/app/Services/External/AsocodijAlumnosClient.php` y `OdijAlumnoImportService.php`.
- `backend/app/Console/Commands/ImportOdijAlumnosCommand.php`.
- `backend/app/Filament/Pages/MonitorSincronizacionOdij.php`.
- `backend/app/Services/Analiticos/` y `backend/resources/views/pdf/certificado-analitico.blade.php`.
- `backend/compose.yaml`, `backend/Dockerfile` y `backend/docker/entrypoint.sh`.
- `backend/routes/api.php`, `backend/routes/console.php` y `backend/database/seeders/DatabaseSeeder.php`.
- `frontend/package.json` y estructura de `frontend/src/app/sga/`.
