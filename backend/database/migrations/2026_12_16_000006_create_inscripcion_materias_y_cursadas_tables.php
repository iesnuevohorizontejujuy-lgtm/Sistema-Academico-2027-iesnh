<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periodos_inscripcion_materias', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 255);
            $table->unsignedSmallInteger('ciclo_lectivo');
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin');
            $table->decimal('monto', 10, 2)->default(0);
            $table->string('modo_cobro', 30)->default('fijo_periodo');
            $table->boolean('exime_si_matricula_externa')->default(false);
            $table->boolean('activo')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['activo', 'fecha_inicio', 'fecha_fin'], 'periodos_insc_mat_activo_fechas_idx');
        });

        Schema::create('ordenes_inscripcion_materias', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_token')->unique();
            $table->foreignId('alumno_id')->constrained('alumnos');
            $table->foreignId('carrera_id')->constrained('carreras');
            $table->foreignId('plan_estudio_id')->constrained('planes_estudio');
            $table->foreignId('periodo_inscripcion_id')->constrained('periodos_inscripcion_materias');
            $table->unsignedSmallInteger('ciclo_lectivo');
            $table->decimal('monto', 10, 2);
            $table->char('currency_id', 3)->default('ARS');
            $table->string('status', 30)->default('draft');
            $table->boolean('exenta_pago')->default(false);
            $table->string('origen_exencion', 50)->nullable();
            $table->string('preference_id', 120)->nullable();
            $table->text('checkout_url')->nullable();
            $table->string('payment_id', 80)->nullable();
            $table->string('payment_status_detail', 120)->nullable();
            $table->char('request_fingerprint', 64)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('last_webhook_at')->nullable();
            $table->foreignId('alta_administrativa_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('motivo_alta_administrativa')->nullable();
            $table->timestamps();

            $table->index(['alumno_id', 'periodo_inscripcion_id', 'status'], 'ordenes_insc_mat_alumno_per_status_idx');
            $table->index('request_fingerprint');
        });

        Schema::create('cursadas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos');
            $table->foreignId('clase_id')->constrained('clases');
            $table->foreignId('orden_inscripcion_id')->nullable()->constrained('ordenes_inscripcion_materias')->nullOnDelete();
            $table->unsignedSmallInteger('ciclo_lectivo');
            $table->string('modalidad', 20)->default('regular');
            $table->boolean('es_recursada')->default(false);
            $table->string('tipo_inscripcion', 40)->default('cursada');
            $table->string('estado', 30)->default('cursando');
            $table->decimal('nota_final', 4, 2)->nullable();
            $table->date('fecha_nota_final')->nullable();
            $table->date('vencimiento_regularidad')->nullable();
            $table->string('motivo_cierre', 255)->nullable();
            $table->foreignId('cerrada_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cerrada_at')->nullable();
            $table->timestamps();

            $table->unique(['alumno_id', 'clase_id', 'ciclo_lectivo'], 'cursadas_alumno_clase_ciclo_uq');
            $table->index(['alumno_id', 'estado']);
        });

        Schema::create('orden_inscripcion_materia_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes_inscripcion_materias')->cascadeOnDelete();
            $table->foreignId('materia_id')->constrained('materias');
            $table->foreignId('clase_id')->constrained('clases');
            $table->boolean('es_recursada')->default(false);
            $table->string('tipo_inscripcion', 40)->default('cursada');
            $table->foreignId('cursada_id')->nullable()->constrained('cursadas')->nullOnDelete();
            $table->timestamps();

            $table->unique(['orden_id', 'materia_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orden_inscripcion_materia_items');
        Schema::dropIfExists('cursadas');
        Schema::dropIfExists('ordenes_inscripcion_materias');
        Schema::dropIfExists('periodos_inscripcion_materias');
    }
};
