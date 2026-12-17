<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_tramite', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 60)->unique();
            $table->string('nombre', 150);
            $table->text('descripcion')->nullable();
            $table->boolean('requiere_pago')->default(false);
            $table->decimal('monto', 10, 2)->default(0);
            $table->boolean('requiere_legajo_completo')->default(false);
            $table->boolean('requiere_plan_completo')->default(false);
            $table->json('campos_extra_schema')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('tramites_academicos', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo_seguimiento', 40)->unique();
            $table->uuid('public_token')->unique();
            $table->foreignId('alumno_id')->constrained('alumnos');
            $table->foreignId('carrera_id')->constrained('carreras');
            $table->foreignId('plan_estudio_id')->nullable()->constrained('planes_estudio')->nullOnDelete();
            $table->foreignId('tipo_tramite_id')->constrained('tipos_tramite');
            $table->string('estado', 40)->default('solicitado');
            $table->json('datos_solicitud');
            $table->text('observaciones_preceptor')->nullable();
            $table->foreignId('gestionado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('archivo_respuesta_path', 255)->nullable();
            $table->string('pago_status', 30)->nullable();
            $table->string('preference_id', 120)->nullable();
            $table->text('checkout_url')->nullable();
            $table->string('payment_id', 80)->nullable();
            $table->decimal('monto', 10, 2)->default(0);
            $table->timestamp('resuelto_at')->nullable();
            $table->timestamps();

            $table->index(['alumno_id', 'estado']);
            $table->index(['tipo_tramite_id', 'estado']);
        });

        Schema::create('tramite_eventos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tramite_id')->constrained('tramites_academicos')->cascadeOnDelete();
            $table->string('estado_anterior', 40)->nullable();
            $table->string('estado_nuevo', 40);
            $table->text('comentario')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tramite_eventos');
        Schema::dropIfExists('tramites_academicos');
        Schema::dropIfExists('tipos_tramite');
    }
};
