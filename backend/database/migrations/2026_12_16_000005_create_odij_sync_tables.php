<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('odij_carrera_equivalencias', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('carrera_id')->constrained('carreras');
            $table->foreignId('plan_estudio_id')->constrained('planes_estudio');
            $table->string('codigo_externo', 50)->nullable();
            $table->string('nombre_externo', 255);
            $table->string('clave_externa', 190);
            $table->unsignedSmallInteger('periodo_desde');
            $table->unsignedSmallInteger('periodo_hasta');
            $table->boolean('activa')->default(true);
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->unique(['clave_externa', 'periodo_desde', 'periodo_hasta'], 'odij_carr_equiv_clave_periodo_uq');
            $table->index(['codigo_externo', 'periodo_desde', 'periodo_hasta'], 'odij_carr_equiv_cod_periodo_idx');
        });

        Schema::create('odij_curso_equivalencias', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('odij_carrera_equivalencia_id')->constrained('odij_carrera_equivalencias')->cascadeOnDelete();
            $table->foreignId('modulo_id')->constrained('modulos');
            $table->string('nombre_externo', 150);
            $table->string('clave_externa', 190);
            $table->boolean('activa')->default(true);
            $table->timestamps();

            $table->unique(['odij_carrera_equivalencia_id', 'clave_externa'], 'odij_curso_equiv_uq');
        });

        Schema::create('odij_sincronizaciones', function (Blueprint $table): void {
            $table->id();
            $table->string('origen', 30)->default('api_odij');
            $table->string('tipo_operacion', 30);
            $table->string('estado', 20)->default('pendiente');
            $table->json('filtros')->nullable();
            $table->unsignedInteger('progreso_actual')->default(0);
            $table->unsignedInteger('progreso_total')->default(0);
            $table->json('estadisticas')->nullable();
            $table->foreignId('iniciado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('iniciado_at')->nullable();
            $table->timestamp('finalizado_at')->nullable();
            $table->timestamps();
        });

        Schema::create('odij_sincronizacion_eventos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sincronizacion_id')->constrained('odij_sincronizaciones')->cascadeOnDelete();
            $table->string('nivel', 20);
            $table->string('dni', 20)->nullable();
            $table->text('mensaje');
            $table->json('contexto')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('odij_sincronizacion_eventos');
        Schema::dropIfExists('odij_sincronizaciones');
        Schema::dropIfExists('odij_curso_equivalencias');
        Schema::dropIfExists('odij_carrera_equivalencias');
    }
};
