<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('docentes', function (Blueprint $table): void {
            $table->string('domicilio', 255)->nullable()->after('telefono');
            $table->date('fecha_nacimiento')->nullable()->after('domicilio');
            $table->string('titulo_academico', 200)->nullable()->after('fecha_nacimiento');
            $table->timestamp('datos_personales_actualizados_at')->nullable()->after('estado');
        });
    }

    public function down(): void
    {
        Schema::table('docentes', function (Blueprint $table): void {
            $table->dropColumn([
                'domicilio',
                'fecha_nacimiento',
                'titulo_academico',
                'datos_personales_actualizados_at',
            ]);
        });
    }
};
