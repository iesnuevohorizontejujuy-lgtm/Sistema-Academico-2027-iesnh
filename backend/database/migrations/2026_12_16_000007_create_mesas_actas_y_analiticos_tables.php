<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('convocatorias_examen', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 255);
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin');
            $table->decimal('monto', 10, 2)->default(0);
            $table->string('modo_cobro', 30)->default('fijo_ficha');
            $table->unsignedTinyInteger('cantidad_llamados')->default(2);
            $table->boolean('permite_multiples_llamados_misma_materia')->default(true);
            $table->boolean('permite_libre_sin_cursada')->default(false);
            $table->unsignedTinyInteger('max_materias_por_ficha')->default(8);
            $table->boolean('habilitado')->default(false);
            $table->text('mensaje')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mesas_examenes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('convocatoria_id')->constrained('convocatorias_examen');
            $table->foreignId('materia_id')->constrained('materias');
            $table->date('fecha');
            $table->time('hora')->nullable();
            $table->dateTime('fecha_limite_inscripcion')->nullable();
            $table->string('llamado', 30)->default('primer_llamado');
            $table->string('turno', 30)->nullable();
            $table->unsignedSmallInteger('ciclo_lectivo');
            $table->string('aula', 80)->nullable();
            $table->foreignId('presidente_id')->nullable()->constrained('docentes')->nullOnDelete();
            $table->foreignId('vocal1_id')->nullable()->constrained('docentes')->nullOnDelete();
            $table->foreignId('vocal2_id')->nullable()->constrained('docentes')->nullOnDelete();
            $table->string('estado', 20)->default('abierta');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['convocatoria_id', 'materia_id', 'fecha'], 'mesas_conv_mat_fecha_idx');
            $table->index(['estado', 'fecha_limite_inscripcion'], 'mesas_estado_limite_idx');
        });

        Schema::create('fichas_permiso_examen', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_token')->unique();
            $table->foreignId('alumno_id')->constrained('alumnos');
            $table->foreignId('carrera_id')->constrained('carreras');
            $table->foreignId('plan_estudio_id')->constrained('planes_estudio');
            $table->foreignId('convocatoria_id')->constrained('convocatorias_examen');
            $table->string('turno', 30);
            $table->string('llamado', 30)->nullable();
            $table->string('apellido', 150);
            $table->string('nombres', 150);
            $table->string('dni', 20);
            $table->string('telefono', 60)->nullable();
            $table->date('fecha');
            $table->json('materias');
            $table->decimal('monto', 10, 2);
            $table->char('currency_id', 3)->default('ARS');
            $table->string('status', 30)->default('draft');
            $table->string('preference_id', 120)->nullable();
            $table->text('checkout_url')->nullable();
            $table->string('payment_id', 80)->nullable();
            $table->string('payment_status_detail', 120)->nullable();
            $table->char('request_fingerprint', 64)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('last_webhook_at')->nullable();
            $table->foreignId('alta_administrativa_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('motivo_alta_administrativa')->nullable();
            $table->timestamp('alta_administrativa_at')->nullable();
            $table->timestamps();

            $table->index(['alumno_id', 'convocatoria_id', 'status'], 'fichas_permiso_al_conv_st_idx');
            $table->index('request_fingerprint');
        });

        Schema::create('inscripciones_mesa', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mesa_examen_id')->constrained('mesas_examenes');
            $table->foreignId('alumno_id')->constrained('alumnos');
            $table->foreignId('cursada_id')->nullable()->constrained('cursadas')->nullOnDelete();
            $table->foreignId('ficha_permiso_examen_id')->nullable()->constrained('fichas_permiso_examen')->nullOnDelete();
            $table->string('condicion_inscripcion', 20);
            $table->decimal('nota', 4, 2)->nullable();
            $table->string('estado', 20)->default('inscripto');
            $table->string('libro', 50)->nullable();
            $table->string('folio', 50)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->unique(['mesa_examen_id', 'alumno_id']);
        });

        Schema::create('ficha_permiso_examen_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ficha_id')->constrained('fichas_permiso_examen')->cascadeOnDelete();
            $table->foreignId('mesa_examen_id')->constrained('mesas_examenes');
            $table->foreignId('materia_id')->constrained('materias');
            $table->foreignId('cursada_id')->nullable()->constrained('cursadas')->nullOnDelete();
            $table->string('condicion', 20);
            $table->string('llamado', 30);
            $table->date('fecha_examen');
            $table->foreignId('inscripcion_mesa_id')->nullable()->constrained('inscripciones_mesa')->nullOnDelete();
            $table->timestamps();

            $table->unique(['ficha_id', 'mesa_examen_id']);
        });

        Schema::create('actas_volantes', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->char('selection_hash', 64);
            $table->char('active_draft_key', 64)->nullable()->unique();
            $table->char('content_hash', 64)->nullable()->unique();
            $table->unsignedSmallInteger('version')->default(1);
            $table->foreignId('reemplaza_acta_volante_id')->nullable()->constrained('actas_volantes')->nullOnDelete();
            $table->foreignId('mesa_examen_id')->nullable()->constrained('mesas_examenes')->nullOnDelete();
            $table->foreignId('convocatoria_id')->nullable()->constrained('convocatorias_examen')->nullOnDelete();
            $table->foreignId('carrera_id')->nullable()->constrained('carreras')->nullOnDelete();
            $table->foreignId('materia_id')->nullable()->constrained('materias')->nullOnDelete();
            $table->string('carrera_nombre', 255);
            $table->string('materia_nombre', 255);
            $table->unsignedTinyInteger('materia_anio')->nullable();
            $table->string('turno', 30)->nullable();
            $table->string('condicion', 20);
            $table->string('llamado', 30);
            $table->date('fecha_examen');
            $table->unsignedSmallInteger('ciclo_lectivo');
            $table->string('libro', 50)->nullable();
            $table->string('folio', 50)->nullable();
            $table->string('estado', 20)->default('borrador');
            $table->unsignedInteger('cantidad_total')->default(0);
            $table->unsignedInteger('cantidad_incluidos')->default(0);
            $table->unsignedInteger('cantidad_excluidos')->default(0);
            $table->string('pdf_disk', 50)->nullable();
            $table->string('pdf_path', 255)->nullable();
            $table->char('pdf_sha256', 64)->nullable();
            $table->unsignedBigInteger('pdf_size')->nullable();
            $table->timestamp('emitida_at')->nullable();
            $table->timestamp('cerrada_at')->nullable();
            $table->timestamp('anulada_at')->nullable();
            $table->text('motivo_anulacion')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('emitida_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cerrada_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('anulada_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['selection_hash', 'version']);
        });

        Schema::create('acta_volante_inscriptos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('acta_volante_id')->constrained('actas_volantes')->cascadeOnDelete();
            $table->char('identity_key', 64);
            $table->foreignId('alumno_id')->nullable()->constrained('alumnos')->nullOnDelete();
            $table->text('dni')->nullable();
            $table->text('apellido');
            $table->text('nombres');
            $table->string('condicion', 20);
            $table->string('origen_resuelto', 30);
            $table->string('estado_academico', 30)->nullable();
            $table->decimal('nota_snapshot', 4, 2)->nullable();
            $table->string('estado_nomina', 20)->default('incluido');
            $table->unsignedInteger('orden')->default(0);
            $table->text('motivo_exclusion')->nullable();
            $table->foreignId('excluido_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('excluido_at')->nullable();
            $table->timestamps();

            $table->unique(['acta_volante_id', 'identity_key']);
        });

        Schema::create('acta_volante_inscripto_fuentes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('acta_volante_inscripto_id')->constrained('acta_volante_inscriptos')->cascadeOnDelete();
            $table->string('sistema', 40);
            $table->char('source_key', 64);
            $table->foreignId('inscripcion_mesa_id')->nullable()->constrained('inscripciones_mesa')->nullOnDelete();
            $table->foreignId('ficha_permiso_examen_id')->nullable()->constrained('fichas_permiso_examen')->nullOnDelete();
            $table->string('external_reference', 100)->nullable();
            $table->json('snapshot');
            $table->timestamps();
        });

        Schema::create('acta_volante_eventos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('acta_volante_id')->constrained('actas_volantes')->cascadeOnDelete();
            $table->string('evento', 60);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_nombre', 150)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('analiticos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos');
            $table->foreignId('carrera_id')->constrained('carreras');
            $table->foreignId('plan_estudio_id')->nullable()->constrained('planes_estudio')->nullOnDelete();
            $table->foreignId('materia_id')->constrained('materias');
            $table->foreignId('cursada_id')->nullable()->constrained('cursadas')->nullOnDelete();
            $table->foreignId('inscripcion_mesa_id')->nullable()->constrained('inscripciones_mesa')->nullOnDelete();
            $table->foreignId('acta_volante_id')->nullable()->constrained('actas_volantes')->nullOnDelete();
            $table->string('condicion_final', 30);
            $table->decimal('nota_final', 4, 2)->nullable();
            $table->date('fecha_nota_final')->nullable();
            $table->string('libro', 50)->nullable();
            $table->string('folio', 50)->nullable();
            $table->timestamps();

            $table->unique(['alumno_id', 'materia_id']);
            $table->index(['alumno_id', 'carrera_id', 'plan_estudio_id'], 'analiticos_al_carr_plan_idx');
        });

        Schema::create('nota_auditorias', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos');
            $table->foreignId('materia_id')->constrained('materias');
            $table->string('origen', 30);
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->string('condicion_anterior', 40)->nullable();
            $table->decimal('nota_anterior', 4, 2)->nullable();
            $table->string('condicion_nueva', 40)->nullable();
            $table->decimal('nota_nueva', 4, 2)->nullable();
            $table->string('libro', 50)->nullable();
            $table->string('folio', 50)->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('motivo')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['alumno_id', 'materia_id', 'created_at'], 'nota_auditorias_al_mat_fecha_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nota_auditorias');
        Schema::dropIfExists('analiticos');
        Schema::dropIfExists('acta_volante_eventos');
        Schema::dropIfExists('acta_volante_inscripto_fuentes');
        Schema::dropIfExists('acta_volante_inscriptos');
        Schema::dropIfExists('actas_volantes');
        Schema::dropIfExists('ficha_permiso_examen_items');
        Schema::dropIfExists('inscripciones_mesa');
        Schema::dropIfExists('fichas_permiso_examen');
        Schema::dropIfExists('mesas_examenes');
        Schema::dropIfExists('convocatorias_examen');
    }
};
