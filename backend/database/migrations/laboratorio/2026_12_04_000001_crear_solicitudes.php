<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Practica 3.4: solo para la conexion SQLite "laboratorio" (la subcarpeta queda fuera de `php artisan migrate`). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('laboratorio')->create('solicitudes', function (Blueprint $table): void {
            $table->id();
            $table->string('asunto', 150);
            $table->string('correlation_id', 100)->unique();
            $table->timestamp('creado_en');
        });

        Schema::connection('laboratorio')->create('auditoria_solicitudes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('solicitud_id')->constrained('solicitudes');
            $table->string('correlation_id', 100)->index();
            $table->string('accion', 50);
            $table->timestamp('registrado_en');
        });
    }

    public function down(): void
    {
        Schema::connection('laboratorio')->dropIfExists('auditoria_solicitudes');
        Schema::connection('laboratorio')->dropIfExists('solicitudes');
    }
};
