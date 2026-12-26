# Estado actual del Sistema de Gestión Académica 2027

- **Institución:** IES Nuevo Horizonte
- **Fecha de revisión:** 25 de diciembre de 2026
- **Rama revisada:** `conexion`
- **Último commit local:** `680751c` - «Estado Actual del Sistema»
- **Referencia de comparación:** `4ea01b8` - «Updated: Version 1.0»

## 1. Alcance de este informe

Este documento resume el código disponible en el repositorio local, incluidos los commits posteriores a `4ea01b8` y los cambios de trabajo que todavía no están confirmados en Git. Estos últimos abarcan inscripción y cambio de curso, integración ODIJ y programación diaria, entre otras mejoras. Su presencia local no significa que estén subidos ni desplegados.

La rama local está asociada a `origin/conexion` y registra un commit por delante de la referencia remota almacenada localmente, además de modificaciones sin confirmar. No se consultó nuevamente el servidor Git remoto durante esta revisión, por lo que su estado actual puede diferir.

**Estado de verificación:** análisis de código y pruebas controladas de la recuperación ODIJ con SQLite en memoria y respuestas simuladas; no se ejecutó una importación real ni un despliegue. Pest no pudo iniciar porque PHPUnit informó que no podía abrir `vendor/autoload.php`. Una funcionalidad implementada no está necesariamente desplegada ni verificada con datos reales.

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
- El cliente consulta páginas de forma secuencial, con pausa y reintentos configurables. `dni`, `nombre`, `search` e `inscripcion_fecha` se envían a la API; el período, la carrera y el turno se aplican en el SGA sobre las respuestas recibidas.
- La API incorpora `cuil`, `telefono` y `fecha_nacimiento`. Al importar, el sistema guarda los valores válidos y completa esos campos en alumnos existentes solo cuando están vacíos; no reemplaza los datos locales ya cargados.
- El parámetro `inscripcion_fecha` consulta una fecha de inscripción concreta, no un intervalo. En una importación manual, si ODIJ devuelve otras inscripciones del mismo alumno, se procesan según los demás filtros aplicados. La segunda etapa automática, en cambio, procesa únicamente las inscripciones cuya `fecha` coincide con el día consultado.
- La tarea diaria comienza a las **00:00 de Argentina** y consulta todas las páginas de alumnos sin filtro de fecha. La primera etapa solo actualiza matrícula, práctica profesional y cuotas en inscripciones existentes identificadas por el ID de ODIJ y el DNI del alumno; no crea alumnos, cursos ni inscripciones. Los campos no informados se conservan y las cuotas informadas se combinan con las existentes. Se registra como `automatica_diaria` en el monitor.
- Si la primera etapa termina correctamente, se encola una segunda ejecución `automatica_inscripciones` para la primera fecha pendiente, hasta completar el día anterior a la ejecución programada. Importa alumnos y crea o actualiza sus carreras, cursos e inscripciones; solo procesa las inscripciones cuya fecha coincide con la fecha consultada, aun cuando la API devuelva otras. Si la etapa de pagos falla, no se inicia automáticamente la segunda etapa.
- El monitor administrativo permite programar una sincronización y consultar su progreso y eventos.
- La resolución de carreras puede requerir una equivalencia ODIJ, especialmente cuando el nombre externo difiere del nombre o plan interno.

Ejemplo de simulación desde `backend/`:

```powershell
php artisan sga:import-odij --periodo-desde=2024 --periodo-hasta=2027 --dry-run
```

Para realizar la importación se omite `--dry-run`. En ambos casos se utilizan las credenciales configuradas en el entorno; no deben colocarse en este documento.

Ejemplos adicionales:

```powershell
# Simular una fecha de inscripción concreta
php artisan sga:import-odij --inscripcion-fecha=2026-12-22 --dry-run

# Simular alumnos del ciclo lectivo 2026
php artisan sga:import-odij --periodo-desde=2026 --periodo-hasta=2026 --dry-run
```

La sincronización diaria necesita que estén activos el programador y el trabajador de la cola. El sistema conserva la próxima fecha pendiente y, tras la siguiente actualización de pagos exitosa, recupera los días pendientes en orden. Si hay inscripciones omitidas, la fecha queda en `requiere_revision` y se intentará nuevamente después de una próxima ejecución de pagos exitosa; no se avanza a fechas posteriores hasta resolver el problema. El monitor muestra la fecha pendiente, progreso, duración, alumnos y omisiones.

El monitor ofrece **Reintentar** en las sincronizaciones automáticas fallidas o que requieren revisión. Se conserva el registro anterior y se crea una nueva ejecución con la misma fecha y los mismos filtros, identificada por el usuario que la solicitó. El reintento empieza desde la primera página; una fecha de inscripciones solo puede reintentarse si sigue siendo la fecha pendiente. El sistema impide iniciar el reintento cuando ya hay una sincronización automática pendiente o en curso. La tarea diaria también evita encolar otra ejecución automática en esa situación; la recuperación posterior retoma desde la fecha guardada.

La primera vez que se ejecuta el programador se inicia la recuperación desde el día anterior, salvo que se configure previamente `ASOCODIJ_INSCRIPCIONES_DESDE=AAAA-MM-DD`. Esta variable solo fija el inicio al crear el registro de recuperación; cambiarla después no modifica el avance guardado. Hay que ejecutar la nueva migración antes de activar la tarea. La recuperación no garantiza detectar inscripciones cargadas con fecha retroactiva una vez procesado ese día.

La tarea usa un bloqueo de planificador para evitar su lanzamiento simultáneo entre instancias que compartan un almacén de caché compatible; el bloqueo de la tarea programada no representa un bloqueo global de todas las importaciones manuales y en cola. La etapa de pagos tiene un límite de 50 minutos y un solo intento; las actualizaciones previas a un fallo permanecen guardadas. La importación posterior usa el límite y los reintentos de importación existentes (30 minutos y tres intentos). Para la cola de base de datos se configura `DB_QUEUE_RETRY_AFTER=3060`, mayor que el límite de la etapa de pagos.

#### Primera carga de alumnos en producción

El objetivo previsto es importar las inscripciones de los ciclos lectivos **2024 a 2027** y, a continuación, activar la sincronización diaria. Los filtros indican el **ciclo lectivo** de la inscripción, no un rango de fechas de registro. La carga depende de lo que devuelva ODIJ y de las equivalencias de carrera, plan y curso configuradas; no se debe asumir que todas las inscripciones se importaron sin revisar el resultado.

1. **Preparar el entorno.** Desplegar la versión correspondiente, configurar la base de datos y las credenciales ODIJ, y ejecutar las migraciones pendientes. Antes de la primera inicialización del programador, definir `ASOCODIJ_INSCRIPCIONES_DESDE` con la fecha argentina en que comienza la importación inicial. Mantener el programador detenido hasta terminar la carga y revisar sus resultados.
2. **Simular la carga.** Desde `backend/`, consultar sin guardar datos:

   ```powershell
   php artisan sga:import-odij --periodo-desde=2024 --periodo-hasta=2027 --dry-run
   ```

3. **Importar y revisar.** Cuando se decida ejecutar la carga real, quitar `--dry-run`:

   ```powershell
   php artisan sga:import-odij --periodo-desde=2024 --periodo-hasta=2027
   ```

   Revisar el resumen y las advertencias, especialmente inscripciones omitidas y carreras o planes sin equivalencia. El comando consulta las páginas secuencialmente; el filtro de ciclo se aplica en el SGA, por lo que la operación puede tardar.
4. **Activar el seguimiento.** Iniciar el trabajador de cola y el programador. La primera ejecución diaria actualizará pagos y después recuperará las inscripciones pendientes desde la fecha configurada, una fecha por vez.

Por ejemplo, si la carga inicial comienza el **25 de diciembre de 2026** y la primera ejecución automática será el 26 o después:

```env
ASOCODIJ_INSCRIPCIONES_DESDE=2026-12-25
DB_QUEUE_RETRY_AFTER=3060
```

La fecha inicial se solapa con el día de la carga para volver a consultar las inscripciones registradas mientras esa carga estaba en marcha. La fecha configurada debe ser válida y **no posterior al día anterior** en el momento en que se inicializa la tarea. Si el seguimiento ya fue inicializado, cambiar la variable no cambia su fecha guardada.

Reprocesar el día de inicio reduce el riesgo de omitir inscripciones durante la primera carga, pero **no garantiza una instantánea completa** si los datos cambian mientras se recorren páginas o si se registran inscripciones con fecha retroactiva. Ante una carga prolongada, cambios de paginación u omisiones, revisar el monitor y los resultados; las inscripciones omitidas por falta de equivalencia requieren corrección y una nueva ejecución.

### 3.2. Alumnos y cursos

La ficha de alumnos presenta las siguientes relaciones:

| Pestaña | Información |
|---|---|
| Legajo documental | Documentos, estado de verificación y archivos. |
| Cursos inscriptos | Carrera, año, división, turno, ciclo e información de pagos disponible. |
| Historia académica | Cursadas del alumno: materia, curso, ciclo, modalidad, estado y fechas. |
| Analítico | Resultados finales registrados por materia, con condición, nota, fecha, libro y folio. |

En el recurso **Cursos** se incorporó una relación con los alumnos inscriptos. La tabla incluye datos de inscripción, estado de matrícula y resumen de cuotas; una acción permite consultar el detalle de pagos recibido de ODIJ.

- **Inscripción a materias desde Historia académica:** la acción administrativa permite elegir período y una o varias comisiones activas, requiere motivo y genera una orden aprobada sin cobro. Preselecciona la carrera cuando solo hay una carrera activa con plan asignado. Es una excepción administrativa: no aplica todas las reglas del portal, como correlativas o matrícula.
- **Comisiones automáticas:** al crear un curso mediante Eloquent se genera una comisión activa por cada materia activa de su carrera y módulo, sin docente ni horario. Esto también alcanza a cursos nuevos creados por la importación ODIJ. No completa cursos ya existentes ni genera retroactivamente comisiones cuando se agregan materias después.
- **Cambio de curso:** la acción individual y la selección múltiple están disponibles en Alumnos inscriptos del curso. Admite un destino activo de la misma carrera, módulo y ciclo lectivo; conserva el registro de matrícula y pagos y mueve las cursadas e ítems de las órdenes alcanzadas a las comisiones equivalentes. Solicita motivo y registra auditoría. Detiene la operación si existen duplicados, comisiones faltantes, falta de cupo o cursadas cerradas/con nota final. La sincronización conserva el curso cuando reconoce una inscripción con un cambio registrado en auditoría; actualiza los pagos que ODIJ informe y conserva los valores existentes cuando no los informe. Si faltan identificadores y existe ambigüedad, omite el registro y genera una advertencia.
- **Búsqueda:** el listado de cursos permite buscar por el nombre del módulo/año; el selector de cambio muestra año, división, turno y ciclo lectivo.
- **Docentes:** el campo Usuario de acceso se oculta al crear un docente; la cuenta se genera o vincula mediante el DNI. El campo continúa disponible en edición.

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

### 3.5. Docker y procesos en segundo plano

En `backend/` se incorporaron o ajustaron `Dockerfile`, `.dockerignore`, `compose.yaml` y el punto de entrada del contenedor.

La imagen del backend utiliza **Supervisor** para iniciar y supervisar Nginx, PHP-FPM, el worker de cola y el scheduler. En una aplicación individual de Dockploy, los cuatro procesos se ejecutan por defecto dentro del mismo contenedor; Supervisor intenta reiniciarlos si se detienen. Si se ejecuta la imagen con un comando explícito, el punto de entrada ejecuta ese comando en lugar de iniciar Supervisor.

Las variables `RUN_WORKER` y `RUN_SCHEDULER` aceptan `true` o `false` y controlan el inicio automático de esos procesos dentro del contenedor; sus valores por defecto en la imagen son `true`. Para realizar la carga inicial antes de iniciar el seguimiento, configurar temporalmente `RUN_SCHEDULER=false` y activarlo después de ejecutar las migraciones y revisar la importación. Los cambios de variables requieren recrear o redesplegar el servicio. En un contenedor en marcha, `supervisorctl status` permite consultar los procesos.

El archivo Compose declara:

| Servicio | Responsabilidad |
|---|---|
| `backend` | Laravel, PHP-FPM y Nginx; Compose desactiva aquí el worker y scheduler integrados para no duplicar los servicios separados. |
| `worker` | Procesamiento de trabajos de la cola Laravel. |
| `scheduler` | Ejecuta el programador Laravel, que encola la sincronización diaria de ODIJ. |
| `mysql` | MySQL 8.4 con volumen persistente y control de salud. |

El almacenamiento del backend y la base de datos utilizan volúmenes. Las variables se cargan desde `backend/.env`, pero Compose sobrescribe las variables de conexión a MySQL para apuntar al servicio `mysql`. Se requieren `DB_PASSWORD` y `MYSQL_ROOT_PASSWORD` para iniciar la configuración descrita.

Las migraciones **no se ejecutan automáticamente por defecto**: el punto de entrada solo las ejecuta si `RUN_MIGRATIONS=true`. El archivo Compose revisado no define un servicio para el frontend. En una primera instalación con Compose, con las variables configuradas y el programador aún detenido, se puede preparar el backend desde `backend/`:

```powershell
docker compose up -d --build mysql backend
docker compose exec backend php artisan migrate --force
```

Luego de completar la carga inicial y revisar sus resultados, iniciar la cola y el programador:

```powershell
docker compose up -d worker scheduler
docker compose ps
```

Para ejecutar los comandos de simulación o importación dentro del contenedor, reemplazar `php artisan` por `docker compose exec backend php artisan`. En un despliegue existente, coordinar la actualización con los procesos activos y verificar que `scheduler` no inicialice la recuperación antes de definir la fecha. El funcionamiento depende de la configuración del entorno, la base de datos, la cola y el almacén de caché compartido cuando existan varias instancias. Agregar el servicio al archivo no significa que esté iniciado en un despliegue existente.

En Dockploy con un único servicio Dockerfile, reconstruir y redesplegar la imagen para instalar Supervisor y aplicar el nuevo arranque. Comprobar las migraciones y variables de producción correspondientes; no agregar además servicios worker o scheduler separados sin desactivar los integrados, para evitar procesos duplicados. Si se redespliega mientras un job está ejecutándose, el worker dispone de 60 segundos para finalizar antes de que Supervisor lo detenga; los cambios ya guardados permanecen, pero una tarea interrumpida puede requerir revisión.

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
| Zona horaria | `backend/config/app.php` establece actualmente `UTC`; la tarea diaria ODIJ usa explícitamente `America/Argentina/Buenos_Aires`. Revisar por separado las demás fechas de apertura y cierre. |
| ODIJ | `ASOCODIJ_API_BASE_URL`, `ASOCODIJ_API_TOKEN`, tiempos de espera, reintentos, `ASOCODIJ_API_PAGE_DELAY_MS` y `ASOCODIJ_INSCRIPCIONES_DESDE` para inicializar la recuperación. |
| Mercado Pago | `MERCADOPAGO_ACCESS_TOKEN`, `MERCADOPAGO_PUBLIC_KEY`, `MERCADOPAGO_WEBHOOK_SECRET`, `MERCADOPAGO_WEBHOOK_URL` y entorno. |
| Base de datos y cola | `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `QUEUE_CONNECTION` y `DB_QUEUE_RETRY_AFTER`. |
| Docker | `BACKEND_PORT`, `MYSQL_ROOT_PASSWORD`, `RUN_MIGRATIONS`, `RUN_WORKER`, `RUN_SCHEDULER` y variables de base de datos. |

## 7. Pendientes y puntos a verificar

1. **Validación integral:** ejecutar las pruebas de backend, TypeScript, compilación de frontend y E2E en el entorno correspondiente. En una ejecución anterior de esta conversación, PHPUnit informó que no podía abrir `vendor/autoload.php`; la causa no se confirmó en esta revisión.
2. **Docker:** construir e iniciar los servicios, ejecutar las migraciones y comprobar conexión MySQL, archivos persistentes y cola. El repositorio contiene la configuración, pero este informe no verifica que el despliegue funcione.
3. **Sincronización automática:** ejecutar la migración de recuperación y validar las dos etapas encadenadas en el entorno de destino, el worker, la caché compartida y el monitor. Verificar que los pagos finalicen dentro de 50 minutos, que la importación posterior aplique la fecha correcta y que la cola de base de datos tenga `DB_QUEUE_RETRY_AFTER` mayor que 3000 segundos; no hay sincronización cada seis horas implementada.
4. **ODIJ:** verificar en el entorno real la semántica exacta y el contenido de la respuesta de `inscripcion_fecha`, así como el orden garantizado de la paginación. El filtro conocido es por fecha de inscripción, no por fecha de modificación; una corrección posterior podría requerir otra sincronización. No asumir que una página determinada contiene todos los alumnos nuevos o todas las inscripciones de un año.
5. **Equivalencias:** revisar los nombres de carreras y planes que ODIJ devuelve para distintos períodos antes de registrar equivalencias; las inscripciones sin correspondencia se omiten y generan advertencias.
6. **Horarios e idioma:** validar la zona horaria deseada y la disponibilidad de traducciones de Laravel y Filament antes de operar con fechas reales.
7. **Mercado Pago:** comprobar credenciales, URL pública, firma del webhook, estados de pago y comportamiento de los comprobantes en el entorno de destino.
8. **Datos de prueba:** mantener separados de producción los seeders y credenciales de prueba; revisar las variables del entorno antes de ejecutar importaciones reales.
9. **Navegación y accesibilidad:** verificar en navegadores y dispositivos reales el sidebar contraíble, los modos claro/oscuro, las etiquetas y la búsqueda por voz.
10. **Cambios recientes sin validar funcionalmente:** comprobar el alta administrativa de materias, las comisiones automáticas, el cambio de curso y la importación de los nuevos campos. Revisar especialmente conflictos de inscripciones, órdenes pendientes y la protección del curso en posteriores sincronizaciones con ODIJ.

## 8. Archivos principales consultados

- `backend/app/Providers/Filament/AdminPanelProvider.php`.
- `backend/app/Filament/Resources/Alumnos/` y `backend/app/Filament/Resources/Cursos/`.
- `backend/app/Services/External/AsocodijAlumnosClient.php` y `OdijAlumnoImportService.php`.
- `backend/app/Services/External/OdijActualizarPagosService.php` y `OdijRecuperacionInscripcionesService.php`.
- `backend/database/migrations/2026_12_25_000001_create_odij_recuperacion_inscripciones_table.php`.
- `backend/app/Console/Commands/ImportOdijAlumnosCommand.php`.
- `backend/app/Filament/Actions/CambiarCursoAlumnoAction.php` y `backend/app/Services/Inscripcion/CambiarCursoAlumnoService.php`.
- `backend/app/Filament/Pages/MonitorSincronizacionOdij.php`.
- `backend/app/Services/Analiticos/` y `backend/resources/views/pdf/certificado-analitico.blade.php`.
- `backend/compose.yaml`, `backend/Dockerfile` y `backend/docker/entrypoint.sh`.
- `backend/routes/api.php`, `backend/routes/console.php` y `backend/database/seeders/DatabaseSeeder.php`.
- `frontend/package.json` y estructura de `frontend/src/app/sga/`.
