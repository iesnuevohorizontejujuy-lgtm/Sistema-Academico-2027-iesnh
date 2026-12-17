<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('localidades', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 150);
            $table->string('departamento', 150)->nullable();
            $table->string('provincia', 100)->default('JUJUY');
            $table->string('codigo_postal', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('docentes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('dni', 20)->unique();
            $table->string('cuil', 20)->nullable();
            $table->string('apellido', 150);
            $table->string('nombre', 150);
            $table->string('email', 255)->nullable()->unique();
            $table->string('telefono', 60)->nullable();
            $table->string('estado', 20)->default('activo');
            $table->timestamps();
        });

        Schema::create('clases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $table->foreignId('materia_id')->constrained('materias');
            $table->foreignId('docente_id')->nullable()->constrained('docentes')->nullOnDelete();
            $table->unsignedSmallInteger('cupo_maximo')->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();

            $table->unique(['curso_id', 'materia_id']);
        });

        Schema::create('horarios', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clase_id')->constrained('clases')->cascadeOnDelete();
            $table->string('dia_semana', 20);
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->string('aula', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('alumnos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('odij_id')->nullable()->unique();
            $table->string('dni', 20)->unique();
            $table->string('cuil', 20)->nullable();
            $table->string('apellido', 150);
            $table->string('nombre', 150);
            $table->string('email', 255)->nullable()->unique();
            $table->string('telefono', 60)->nullable();
            $table->string('telefono_alternativo', 60)->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('sexo', 30)->nullable();
            $table->string('estado_civil', 40)->nullable();
            $table->string('nacionalidad', 80)->nullable();
            $table->unsignedSmallInteger('anio_egreso')->nullable();
            $table->string('domicilio', 255)->nullable();
            $table->json('domicilio_detalle')->nullable();
            $table->foreignId('localidad_id')->nullable()->constrained('localidades')->nullOnDelete();
            $table->string('estado', 20)->default('activo');
            $table->timestamp('datos_personales_actualizados_at')->nullable();
            $table->timestamps();

            $table->index(['apellido', 'nombre']);
        });

        Schema::create('alumno_carrera', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos')->cascadeOnDelete();
            $table->foreignId('carrera_id')->constrained('carreras');
            $table->foreignId('plan_estudio_id')->nullable()->constrained('planes_estudio')->nullOnDelete();
            $table->unsignedSmallInteger('cohorte');
            $table->string('estado', 30)->default('activo');
            $table->string('origen_alta', 30)->default('api_odij');
            $table->timestamps();

            $table->unique(['alumno_id', 'carrera_id']);
            $table->index(['alumno_id', 'estado']);
        });

        Schema::create('alumno_carrera_cambios', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos');
            $table->foreignId('carrera_origen_id')->constrained('carreras');
            $table->foreignId('plan_origen_id')->nullable()->constrained('planes_estudio')->nullOnDelete();
            $table->foreignId('carrera_destino_id')->constrained('carreras');
            $table->foreignId('plan_destino_id')->constrained('planes_estudio');
            $table->json('cursadas_cerradas')->nullable();
            $table->json('equivalencias_generadas')->nullable();
            $table->text('motivo');
            $table->foreignId('realizado_por_id')->constrained('users');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('alumno_curso', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos')->cascadeOnDelete();
            $table->foreignId('alumno_carrera_id')->nullable()->constrained('alumno_carrera')->nullOnDelete();
            $table->foreignId('curso_id')->constrained('cursos');
            $table->unsignedSmallInteger('ciclo_lectivo');
            $table->unsignedBigInteger('odij_inscripcion_id')->nullable()->unique();
            $table->unsignedInteger('nro_ficha')->nullable();
            $table->date('fecha_inscripcion')->nullable();
            $table->string('estado_odij', 30)->default('activo');
            $table->boolean('matricula_pagada')->default(false);
            $table->boolean('practica_profesional_pagada')->default(false);
            $table->json('cuotas_odij')->nullable();
            $table->foreignId('excepcion_matricula_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('motivo_excepcion')->nullable();
            $table->string('origen', 30)->default('api_odij');
            $table->timestamps();

            $table->unique(['alumno_id', 'curso_id']);
            $table->index(['alumno_id', 'ciclo_lectivo', 'matricula_pagada'], 'alumno_curso_matricula_idx');
        });

        Schema::create('alumno_documentos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('alumno_id')->constrained('alumnos')->cascadeOnDelete();
            $table->string('tipo_documento', 40);
            $table->string('estado', 30)->default('pendiente');
            $table->boolean('presentado_fisico')->default(false);
            $table->text('observaciones')->nullable();
            $table->foreignId('verificado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verificado_at')->nullable();
            $table->timestamps();

            $table->unique(['alumno_id', 'tipo_documento']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumno_documentos');
        Schema::dropIfExists('alumno_curso');
        Schema::dropIfExists('alumno_carrera_cambios');
        Schema::dropIfExists('alumno_carrera');
        Schema::dropIfExists('alumnos');
        Schema::dropIfExists('horarios');
        Schema::dropIfExists('clases');
        Schema::dropIfExists('docentes');
        Schema::dropIfExists('localidades');
    }
};
