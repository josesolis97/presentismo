<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('elementos_objetivo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('objetivo_id')
                  ->constrained('objetivos')
                  ->cascadeOnDelete();
            $table->string('nombre', 255);
            $table->string('descripcion', 500)->nullable();
            $table->unsignedInteger('cantidad')->default(1);
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('elementos_objetivo');
    }
};
