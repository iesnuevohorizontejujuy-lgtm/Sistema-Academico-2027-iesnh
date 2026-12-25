<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('odij_recuperacion_inscripciones', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->date('proxima_fecha');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('odij_recuperacion_inscripciones');
    }
};
