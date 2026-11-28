<?php

namespace App\Services;

class ValidadorTarea
{
    // Validar los estados permitidos
    public function estadoValido(string $estado): bool
    {
        return in_array($estado, [
            'pendiente',
            'en_progreso',
            'completada'
        ]);
    }

    // Validar que la fecha final no sea anterior a la inicial
    public function fechasValidas(string $inicio, string $fin): bool
    {
        return $fin >= $inicio;
    }

    // Validar que el nombre de la tarea no esté vacío
    
    public function nombreValido(string $nombre): bool
    {
        return trim($nombre) !== '';
    }
    // Validar duración de una tarea

    public function duracionValida(int $duracion): bool
    {
        return $duracion > 0;
    }
    public function categoriaPerteneceUsuario(
        int $usuarioCategoria,
        int $usuarioActual
    ): bool {
        return $usuarioCategoria === $usuarioActual;
    }
    public function descripcionValida(?string $descripcion): bool
    {
        return $descripcion === null || is_string($descripcion);
    }
    public function tareaEnRango(
        string $inicioTarea,
        string $finTarea,
        string $inicioRango,
        string $finRango
    ): bool {
    return $inicioTarea <= $finRango
        && $finTarea >= $inicioRango;
    }
}