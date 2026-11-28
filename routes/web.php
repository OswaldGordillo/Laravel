<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\TareaController;

//rutas que no nesecitan de inicio de sesion

//registro
Route::get('/registro', [AuthController::class, 'mostrarRegistro'])
    ->name('registro');

Route::post('/registro', [AuthController::class, 'registrar'])
    ->name('registrar.usuario');

//inicio de sesion
Route::get('/login', [AuthController::class, 'mostrarLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'iniciarSesion'])
    ->name('iniciar.sesion');

//recuperar la contraseña
Route::get('/recuperar-contraseña', [
    AuthController::class,
    'mostrarRecuperacionContraseña'
])->name('recuperacion.contraseña');

Route::post('/recuperar-contraseña', [
    AuthController::class,
    'enviarRecuperacionContraseña'
])->name('enviarRecuperacion');

//restablecer la contraseña
Route::get('/restablecer-contraseña/{token}', [
    AuthController::class,
    'mostrarFormularioRestablecerContraseña'
])->name('password.reset');

Route::post('/restablecer-contraseña', [
    AuthController::class,
    'procesarRestablecimientoContraseña'
])->name('password.update');

//rutas que requieren inicio de sesion

Route::middleware('auth')->group(function () {

    // Gestión de categorías
Route::apiResource('categorias', CategoriaController::class)
    ->only(['index', 'store', 'update', 'destroy']);

// Gestión de tareas
Route::apiResource('tareas', TareaController::class);

    // Actualización del perfil desde el planificador
    Route::put('/perfil', [AuthController::class, 'actualizarPerfil'])->name('perfil.actualizar');

    //cerrar sesion
    Route::post('/logout', [AuthController::class, 'cerrarSesion'])
        ->name('cerrar.sesion');

    //pagina de inicio
    Route::get('/inicio', [AuthController::class, 'inicio'])
        ->name('inicio');

    //planificador
    Route::get('/planificador', function () {
        return view('planificador');
    })->name('planificador');

});
