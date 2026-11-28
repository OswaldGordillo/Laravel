<?php

namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use Tests\TestCase;

class TareaTest extends TestCase
{
    use RefreshDatabase;
    public function test_usuario_autenticado_puede_crear_una_tarea(): void
{
    $usuario = User::factory()->create();

    $respuesta = $this->actingAs($usuario)->postJson('/tareas', [
        'nombre' => 'Estudiar Laravel',
        'descripcion' => 'Repasar controladores y modelos',
        'fecha_inicio' => '2026-11-26',
        'fecha_fin' => '2026-11-28',
        'estado' => 'pendiente',
    ]);

    $respuesta->assertCreated();

    $this->assertDatabaseHas('tareas', [
        'user_id' => $usuario->id,
        'nombre' => 'Estudiar Laravel',
        'estado' => 'pendiente',
    ]);
}
public function test_no_permite_fecha_final_anterior_a_fecha_inicial(): void
{
    $usuario = User::factory()->create();

    $respuesta = $this->actingAs($usuario)->postJson('/tareas', [
        'nombre' => 'Tarea con fechas incorrectas',
        'descripcion' => 'Prueba de validación',
        'fecha_inicio' => '2026-11-28',
        'fecha_fin' => '2026-11-26',
        'estado' => 'pendiente',
    ]);

    $respuesta->assertUnprocessable();

    $respuesta->assertJsonValidationErrors('fecha_fin');

    $this->assertDatabaseMissing('tareas', [
        'nombre' => 'Tarea con fechas incorrectas',
    ]);
}
public function test_no_permite_crear_tarea_sin_nombre(): void
{
    $usuario = User::factory()->create();

    $respuesta = $this->actingAs($usuario)->postJson('/tareas', [
        'nombre' => '',
        'descripcion' => 'Tarea sin nombre',
        'fecha_inicio' => '2026-11-26',
        'fecha_fin' => '2026-11-28',
        'estado' => 'pendiente',
    ]);

    $respuesta->assertUnprocessable();

    $respuesta->assertJsonValidationErrors('nombre');

    $this->assertDatabaseMissing('tareas', [
        'descripcion' => 'Tarea sin nombre',
    ]);
}
public function test_no_permite_estados_no_validos(): void
{
    $usuario = User::factory()->create();

    $respuesta = $this->actingAs($usuario)->postJson('/tareas', [
        'nombre' => 'Tarea con estado incorrecto',
        'descripcion' => 'Prueba de estado',
        'fecha_inicio' => '2026-11-26',
        'fecha_fin' => '2026-11-28',
        'estado' => 'cancelada',
    ]);

    $respuesta->assertUnprocessable();

    $respuesta->assertJsonValidationErrors('estado');

    $this->assertDatabaseMissing('tareas', [
        'nombre' => 'Tarea con estado incorrecto',
    ]);
}
public function test_usuario_puede_consultar_sus_tareas(): void
{
    $usuario = User::factory()->create();

    $tarea = \App\Models\Tarea::create([
        'user_id' => $usuario->id,
        'nombre' => 'Estudiar PHP',
        'descripcion' => 'Repasar clases y objetos',
        'fecha_inicio' => '2026-11-26',
        'fecha_fin' => '2026-11-28',
        'estado' => 'pendiente',
    ]);

    $respuesta = $this->actingAs($usuario)
        ->getJson('/tareas/' . $tarea->id);

    $respuesta->assertOk();

    $respuesta->assertJsonFragment([
        'nombre' => 'Estudiar PHP',
        'descripcion' => 'Repasar clases y objetos',
        'estado' => 'pendiente',
    ]);
}
public function test_usuario_puede_editar_sus_tareas(): void
{
    $usuario = User::factory()->create();

    $tarea = \App\Models\Tarea::create([
        'user_id' => $usuario->id,
        'nombre' => 'Estudiar PHP',
        'descripcion' => 'Repasar variables',
        'fecha_inicio' => '2026-11-26',
        'fecha_fin' => '2026-11-28',
        'estado' => 'pendiente',
    ]);

    $respuesta = $this->actingAs($usuario)
        ->putJson('/tareas/' . $tarea->id, [
            'nombre' => 'Estudiar Laravel',
            'descripcion' => 'Repasar controladores',
            'fecha_inicio' => '2026-11-27',
            'fecha_fin' => '2026-11-30',
            'estado' => 'en_progreso',
        ]);

    $respuesta->assertOk();

    $this->assertDatabaseHas('tareas', [
        'id' => $tarea->id,
        'nombre' => 'Estudiar Laravel',
        'descripcion' => 'Repasar controladores',
        'estado' => 'en_progreso',
    ]);
}
public function test_usuario_puede_eliminar_sus_tareas(): void
{
    $usuario = User::factory()->create();

    $tarea = \App\Models\Tarea::create([
        'user_id' => $usuario->id,
        'nombre' => 'Tarea para eliminar',
        'descripcion' => 'Prueba de eliminación',
        'fecha_inicio' => '2026-11-26',
        'fecha_fin' => '2026-11-28',
        'estado' => 'pendiente',
    ]);

    $respuesta = $this->actingAs($usuario)
        ->deleteJson('/tareas/' . $tarea->id);

    $respuesta->assertOk();

    $this->assertDatabaseMissing('tareas', [
        'id' => $tarea->id,
    ]);
}
public function test_usuario_no_autenticado_no_puede_consultar_tareas(): void
{
    $respuesta = $this->getJson('/tareas');

    $respuesta->assertUnauthorized();
}
public function test_usuario_no_puede_editar_tareas_de_otros(): void
{
    $propietario = User::factory()->create();
    $otroUsuario = User::factory()->create();

    $tarea = \App\Models\Tarea::create([
        'user_id' => $propietario->id,
        'nombre' => 'Tarea privada',
        'descripcion' => 'Pertenece a otro usuario',
        'fecha_inicio' => '2026-11-26',
        'fecha_fin' => '2026-11-28',
        'estado' => 'pendiente',
    ]);

    $respuesta = $this->actingAs($otroUsuario)
        ->putJson('/tareas/' . $tarea->id, [
            'nombre' => 'Intento de modificación',
            'descripcion' => 'No debería permitirse',
            'fecha_inicio' => '2026-11-26',
            'fecha_fin' => '2026-11-28',
            'estado' => 'completada',
        ]);

    $respuesta->assertNotFound();

    $this->assertDatabaseHas('tareas', [
        'id' => $tarea->id,
        'user_id' => $propietario->id,
        'nombre' => 'Tarea privada',
        'estado' => 'pendiente',
    ]);
}
public function test_consultar_tarea_inexistente_devuelve_404(): void
{
    $usuario = User::factory()->create();

    $respuesta = $this->actingAs($usuario)
        ->getJson('/tareas/999999');

    $respuesta->assertNotFound();
}
public function test_usuario_solo_consulta_sus_propias_tareas(): void
{
    $usuario = User::factory()->create();
    $otroUsuario = User::factory()->create();

    \App\Models\Tarea::create([
        'user_id' => $usuario->id,
        'nombre' => 'Estudiar Laravel',
        'fecha_inicio' => '2026-11-25',
        'fecha_fin' => '2026-11-26',
        'estado' => 'pendiente',
    ]);

    \App\Models\Tarea::create([
        'user_id' => $otroUsuario->id,
        'nombre' => 'Tarea ajena',
        'fecha_inicio' => '2026-11-25',
        'fecha_fin' => '2026-11-26',
        'estado' => 'pendiente',
    ]);

    $respuesta = $this->actingAs($usuario)
        ->getJson('/tareas');

    $respuesta->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment([
            'nombre' => 'Estudiar Laravel',
        ])
        ->assertJsonMissing([
            'nombre' => 'Tarea ajena',
        ]);
}
public function test_usuario_no_puede_eliminar_tareas_de_otros(): void
{
    $propietario = User::factory()->create();
    $otroUsuario = User::factory()->create();

    $tarea = \App\Models\Tarea::create([
        'user_id' => $propietario->id,
        'nombre' => 'Tarea privada',
        'fecha_inicio' => '2026-11-25',
        'fecha_fin' => '2026-11-26',
        'estado' => 'pendiente',
    ]);

    $respuesta = $this->actingAs($otroUsuario)
        ->deleteJson('/tareas/' . $tarea->id);

    $respuesta->assertNotFound();

    $this->assertDatabaseHas('tareas', [
        'id' => $tarea->id,
        'nombre' => 'Tarea privada',
    ]);
}
}