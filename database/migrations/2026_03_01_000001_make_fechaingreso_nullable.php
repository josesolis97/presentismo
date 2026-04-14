<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->date('fechaIngreso')->nullable()->change();
        });
    }

    public function down(): void
    {
        // No revertir: puede haber registros con fechaIngreso null
    }
};
