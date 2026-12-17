<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carreras', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('odij_id')->nullable()->unique();
            $table->string('nombre', 255);
            $table->string('resolucion', 100)->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('planes_estudio', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('carrera_id')->constrained('carreras');
            $table->string('nombre', 150);
            $table->string('resolucion', 100)->nullable();
            $table->unsignedSmallInteger('cohorte_desde')->nullable();
            $table->unsignedSmallInteger('cohorte_hasta')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['carrera_id', 'activo']);
        });

        Schema::create('modulos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plan_estudio_id')->constrained('planes_estudio')->cascadeOnDelete();
            $table->string('nombre', 100);
            $table->unsignedTinyInteger('orden');
            $table->timestamps();

            $table->unique(['plan_estudio_id', 'orden']);
        });

        Schema::create('materias', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('carrera_id')->constrained('carreras');
            $table->foreignId('modulo_id')->constrained('modulos');
            $table->string('nombre', 255);
            $table->string('codigo', 50)->nullable();
            $table->unsignedTinyInteger('anio');
            $table->unsignedSmallInteger('orden')->default(0);
            $table->string('regimen', 30)->default('anual');
            $table->string('regimen_aprobacion', 30)->default('promocion_examen_final');
            $table->boolean('es_practica_profesional')->default(false);
            $table->unsignedSmallInteger('horas_catedra')->nullable();
            $table->unsignedSmallInteger('horas_totales')->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();

            $table->index(['modulo_id', 'orden']);
            $table->index(['carrera_id', 'anio']);
        });

        Schema::create('materia_correlativas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('materia_id')->constrained('materias')->cascadeOnDelete();
            $table->foreignId('correlativa_id')->constrained('materias')->cascadeOnDelete();
            $table->string('condicion', 20)->default('regular');
            $table->timestamps();

            $table->unique(['materia_id', 'correlativa_id']);
        });

        Schema::create('cursos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('carrera_id')->constrained('carreras');
            $table->foreignId('modulo_id')->constrained('modulos');
            $table->unsignedSmallInteger('ciclo_lectivo');
            $table->string('nombre', 80);
            $table->string('turno', 30)->default('Sin turno');
            $table->string('estado', 20)->default('activo');
            $table->timestamps();

            $table->unique(['carrera_id', 'modulo_id', 'ciclo_lectivo', 'nombre', 'turno'], 'cursos_unique_curso_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cursos');
        Schema::dropIfExists('materia_correlativas');
        Schema::dropIfExists('materias');
        Schema::dropIfExists('modulos');
        Schema::dropIfExists('planes_estudio');
        Schema::dropIfExists('carreras');
    }
};
