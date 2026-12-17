<?php

use App\Http\Controllers\Api\AlumnoDocumentoController;
use App\Http\Controllers\Api\AlumnoPerfilController;
use App\Http\Controllers\Api\AnaliticoAlumnoController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DocenteController;
use App\Http\Controllers\Api\InscripcionMateriaController;
use App\Http\Controllers\Api\InscripcionMesaController;
use App\Http\Controllers\Api\LocalidadController;
use App\Http\Controllers\Api\MercadoPagoWebhookController;
use App\Http\Controllers\Api\NotificacionController;
use App\Http\Controllers\Api\TramiteAlumnoController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
Route::post('/webhooks/mercadopago', MercadoPagoWebhookController::class);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/auth/password', [AuthController::class, 'updatePassword'])->middleware('throttle:10,1');

    Route::middleware('password.changed')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/localidades', [LocalidadController::class, 'index']);

        Route::prefix('notificaciones')->group(function (): void {
            Route::get('/', [NotificacionController::class, 'index']);
            Route::post('/leer-todas', [NotificacionController::class, 'marcarTodasLeidas']);
            Route::post('/{id}/leer', [NotificacionController::class, 'marcarLeida']);
            Route::delete('/{id}', [NotificacionController::class, 'destroy']);
        });

        Route::prefix('alumno')->middleware('alumno')->group(function (): void {
            Route::get('/ping', fn (): JsonResponse => response()->json(['role' => 'alumno']));

            Route::get('/perfil', [AlumnoPerfilController::class, 'show']);
            Route::put('/perfil', [AlumnoPerfilController::class, 'update']);
            Route::post('/perfil', [AlumnoPerfilController::class, 'update']);
            Route::get('/agenda', [AlumnoPerfilController::class, 'agenda']);

            Route::get('/documentos', [AlumnoDocumentoController::class, 'index']);
            Route::post('/documentos', [AlumnoDocumentoController::class, 'store']);
            Route::get('/documentos/{documento}/archivo', [AlumnoDocumentoController::class, 'download']);

            Route::get('/tramites/tipos', [TramiteAlumnoController::class, 'tipos']);
            Route::get('/tramites', [TramiteAlumnoController::class, 'index']);
            Route::post('/tramites', [TramiteAlumnoController::class, 'store']);
            Route::get('/tramites/{publicToken}', [TramiteAlumnoController::class, 'show']);
            Route::patch('/tramites/{publicToken}/subsanar', [TramiteAlumnoController::class, 'subsanar']);
            Route::get('/tramites/{publicToken}/pdf', [TramiteAlumnoController::class, 'descargarPdf']);

            Route::get('/situacion-academica', [AnaliticoAlumnoController::class, 'situacionAcademica']);
            Route::get('/analitico/descargar', [AnaliticoAlumnoController::class, 'descargarAnalitico']);

            Route::get('/materias-disponibles', [InscripcionMateriaController::class, 'materiasDisponibles']);
            Route::get('/inscripciones-materias', [InscripcionMateriaController::class, 'index']);
            Route::post('/inscripciones-materias/checkout', [InscripcionMateriaController::class, 'checkout']);
            Route::get('/inscripciones-materias/ordenes/{publicToken}', [InscripcionMateriaController::class, 'showOrden']);
            Route::get('/inscripciones-materias/ordenes/{publicToken}/comprobante', [InscripcionMateriaController::class, 'descargarComprobante']);

            Route::get('/mesas-disponibles', [InscripcionMesaController::class, 'mesasDisponibles']);
            Route::post('/mesas/checkout', [InscripcionMesaController::class, 'checkout']);
            Route::get('/mesas/inscripciones', [InscripcionMesaController::class, 'inscripciones']);
            Route::get('/mesas/permisos/{publicToken}', [InscripcionMesaController::class, 'showPermiso']);
            Route::get('/mesas/permisos/{publicToken}/comprobante', [InscripcionMesaController::class, 'descargarComprobante']);
        });

        Route::prefix('docente')->middleware('docente')->group(function (): void {
            Route::get('/ping', fn (): JsonResponse => response()->json(['role' => 'docente']));
            Route::get('/perfil', [DocenteController::class, 'perfil']);
            Route::put('/perfil', [DocenteController::class, 'updatePerfil']);
            Route::post('/perfil', [DocenteController::class, 'updatePerfil']);
            Route::get('/mis-cursos', [DocenteController::class, 'misCursos']);
            Route::get('/curso/{clase}', [DocenteController::class, 'showCurso']);
            Route::post('/curso/{clase}/notas-finales', [DocenteController::class, 'guardarNotasFinales']);
            Route::get('/mis-mesas', [DocenteController::class, 'misMesas']);
            Route::get('/mesas/{mesa}', [DocenteController::class, 'showMesa']);
            Route::post('/mesas/{mesa}/notas', [DocenteController::class, 'guardarNotaMesa']);
            Route::post('/mesas/{mesa}/cerrar', [DocenteController::class, 'cerrarMesa']);
        });
    });
});
