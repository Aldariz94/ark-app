<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nombres', 120);
            $table->string('apellido1', 80);
            $table->string('apellido2', 80)->nullable();
            $table->string('email', 190)->unique();
            $table->string('password');
            $table->string('cargo', 120)->nullable();
            $table->string('perfil', 40);
            $table->json('permisos');
            $table->boolean('activo')->default(true);
            $table->boolean('debe_cambiar_clave')->default(true);
            $table->timestamp('clave_cambiada_at')->nullable();
            $table->timestamp('ultimo_ingreso_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('sessions');
    }
};
