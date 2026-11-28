
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tareas', function (Blueprint $table) {
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            $table->foreignId('categoria_id')
                  ->nullable()
                  ->constrained('categorias')
                  ->nullOnDelete();

            $table->string('titulo', 150);
            $table->text('descripcion')->nullable();
            $table->date('fecha');
            $table->time('hora_inicio')->nullable();
            $table->unsignedInteger('duracion_minutos')->default(60);
            $table->string('estado', 20)->default('pendiente');
        });
    }

    public function down(): void
    {
        Schema::table('tareas', function (Blueprint $table) {
            $table->dropForeign(['categoria_id']);
            $table->dropForeign(['user_id']);

            $table->dropColumn([
                'user_id',
                'categoria_id',
                'titulo',
                'descripcion',
                'fecha',
                'hora_inicio',
                'duracion_minutos',
                'estado'
            ]);
        });
    }
};
