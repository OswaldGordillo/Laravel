<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tareas', function (Blueprint $table) {
            $table->time('hora_fin')->nullable();
        });

        Schema::table('categorias', function (Blueprint $table) {
            $table->string('emoji', 20)->default('🏷️');
        });
    }

    public function down(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            $table->dropColumn('emoji');
        });

        Schema::table('tareas', function (Blueprint $table) {
            $table->dropColumn('hora_fin');
        });
    }
};
