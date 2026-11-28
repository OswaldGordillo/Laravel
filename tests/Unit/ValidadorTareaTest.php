<?php

namespace Tests\Unit;

use App\Services\ValidadorTarea;
use PHPUnit\Framework\TestCase;

class ValidadorTareaTest extends TestCase
{
    // PU-01: Aceptar estados válidos
    public function test_acepta_estados_validos(): void
    {
        $validador = new ValidadorTarea();

        $this->assertTrue($validador->estadoValido('pendiente'));
        $this->assertTrue($validador->estadoValido('en_progreso'));
        $this->assertTrue($validador->estadoValido('completada'));
    }

    // PU-02: Rechazar estados inválidos
    public function test_rechaza_estados_invalidos(): void
    {
        $validador = new ValidadorTarea();

        $this->assertFalse($validador->estadoValido('cancelada'));
        $this->assertFalse($validador->estadoValido(''));
    }

    // PU-03: Aceptar fechas iguales
    public function test_acepta_fechas_iguales(): void
    {
        $validador = new ValidadorTarea();

        $this->assertTrue(
            $validador->fechasValidas('2026-11-25', '2026-11-25')
        );
    }

    // PU-04: Aceptar fecha final posterior
    public function test_acepta_fecha_final_posterior(): void
    {
        $validador = new ValidadorTarea();

        $this->assertTrue(
            $validador->fechasValidas('2026-11-25', '2026-11-28')
        );
    }

    // PU-05: Rechazar fecha final anterior
    public function test_rechaza_fecha_final_anterior(): void
    {
        $validador = new ValidadorTarea();

        $this->assertFalse(
            $validador->fechasValidas('2026-11-28', '2026-11-25')
        );
    }

    // PU-06: Rechazar nombres vacíos
    public function test_rechaza_nombres_vacios(): void
    {
        $validador = new ValidadorTarea();

        $this->assertFalse($validador->nombreValido(''));
        $this->assertFalse($validador->nombreValido('   '));
    }

    // PU-07: Aceptar nombres con contenido
    public function test_acepta_nombres_validos(): void
    {
        $validador = new ValidadorTarea();

        $this->assertTrue(
            $validador->nombreValido('Estudiar programación')
        );
    }
    // PU-08: Aceptar duración positiva
    public function test_acepta_duracion_positiva(): void
    {
        $validador = new ValidadorTarea();
        $this->assertTrue($validador->duracionValida(30));
    }

    // PU-09: Rechazar duración no positiva
    public function test_rechaza_duracion_no_positiva(): void
    {
        $validador = new ValidadorTarea();
        $this->assertFalse($validador->duracionValida(0));
        $this->assertFalse($validador->duracionValida(-10));
    }
    // PU-10: Aceptar categoría del mismo usuario
    public function test_acepta_categoria_del_mismo_usuario(): void
    {
        $validador = new ValidadorTarea();

        $this->assertTrue(
            $validador->categoriaPerteneceUsuario(1, 1)
        );
    }

    // PU-11: Rechazar categoría de otro usuario
    public function test_rechaza_categoria_de_otro_usuario(): void
    {
        $validador = new ValidadorTarea();

        $this->assertFalse(
            $validador->categoriaPerteneceUsuario(2, 1)
        );
    }
    // PU-12: Aceptar descripción vacía
    public function test_acepta_descripcion_vacia(): void
    {
        $validador = new ValidadorTarea();

        $this->assertTrue($validador->descripcionValida(null));
    }

    // PU-13: Aceptar descripción con contenido
    public function test_acepta_descripcion_con_contenido(): void
    {
        $validador = new ValidadorTarea();

        $this->assertTrue(
            $validador->descripcionValida('Estudiar para el examen')
        );
    }
    // PU-14: Tarea completamente dentro del rango
    public function test_acepta_tarea_dentro_del_rango(): void
    {
        $validador = new ValidadorTarea();
        $this->assertTrue(
            $validador->tareaEnRango(
                '2026-11-25',
                '2026-11-27',
                '2026-11-20',
                '2026-11-30'
            )
        );
    }

    // PU-15: Tarea que se cruza con el inicio del rango
    public function test_acepta_tarea_que_cruza_inicio_del_rango(): void
    {
        $validador = new ValidadorTarea();
        $this->assertTrue(
            $validador->tareaEnRango(
                '2026-11-18',
                '2026-11-22',
                '2026-11-20',
                '2026-11-30'
            )
        );
    }

    // PU-16: Rechazar tarea fuera del rango
    public function test_rechaza_tarea_fuera_del_rango(): void
    {
        $validador = new ValidadorTarea();
        $this->assertFalse(
            $validador->tareaEnRango(
                '2026-11-05',
                '2026-11-10',
                '2026-11-20',
                '2026-11-30'
            )
        );
    }
}