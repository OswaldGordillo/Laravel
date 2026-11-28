
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tareas', function (Blueprint $table) {
            $table->renameColumn('titulo', 'nombre');
            $table->renameColumn('fecha', 'fecha_inicio');
        });

        Schema::table('tareas', function (Blueprint $table) {
            $table->date('fecha_fin');
        });
    }

    public function down(): void
    {
        Schema::table('tareas', function (Blueprint $table) {
            $table->dropColumn('fecha_fin');
        });

        Schema::table('tareas', function (Blueprint $table) {
            $table->renameColumn('nombre', 'titulo');
            $table->renameColumn('fecha_inicio', 'fecha');
        });
    }
};
