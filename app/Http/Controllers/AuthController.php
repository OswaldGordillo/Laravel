<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{

    //registro

    //formulario de registro
    public function mostrarRegistro()
    {
        return view('registro');
    }

    //registrar usuario
    public function registrar(Request $request)
    {
        //normalizar correo
        $request->merge([
            'email' => mb_strtolower(trim($request->input('email', ''))),
        ]);

        //validar información
        $datos = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',

            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/[A-Z]/',
                'regex:/[a-z]/',
                'regex:/[0-9]/',
                'confirmed',
            ],
        ]);

        //crear usuario y cifrar contraseña
        $usuario = User::create([
            'name' => $datos['name'],
            'email' => $datos['email'],
            'password' => Hash::make($datos['password']),
        ]);

        //iniciar sesion automaticamente
        Auth::login($usuario);

        //regenerar sesion
        $request->session()->regenerate();

        return redirect()->route('planificador')
            ->with('success', '¡Registro exitoso!');
    }

    //inicio de sesion

    //formulario de inicio de sesion
    public function mostrarLogin()
    {
        return view('login');
    }
    //iniciar sesion
    public function iniciarSesion(Request $request)
    {
        //normalizar correo
        $request->merge([
            'email' => mb_strtolower(trim($request->input('email', ''))),
        ]);

        //validar datos
        $credenciales = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        //crear id de usuario e ip
        $clave = Str::transliterate(
            Str::lower($request->input('email')) . '|' . $request->ip()
        );
        $claveBloqueo = $clave . '|bloqueo';
        //comprobar bloqueo de intentos para la contraseña
        if (RateLimiter::tooManyAttempts($claveBloqueo, 1)) {

            $segundos = RateLimiter::availableIn($claveBloqueo);

            return back()->withErrors([
                'email' => "Demasiados intentos. Intenta nuevamente en {$segundos} segundos."
            ])->onlyInput('email');
        }

        //comprobar credenciales
        if (Auth::attempt($credenciales)) {

            //limpiar intentos fallidos
            RateLimiter::clear($clave);
            RateLimiter::clear($claveBloqueo);

            //regenerar sesion
            $request->session()->regenerate();

            return redirect()->intended(route('planificador'));
        }

        //registrar intento fallido
        RateLimiter::hit($clave, 60);

        //comprobar si se llego a cinco intentos
        if (RateLimiter::tooManyAttempts($clave, 5)) {

            //limpiar contador
            RateLimiter::clear($clave);

            //bloquear durante 60 segundos
            RateLimiter::hit($claveBloqueo, 60);

            $segundos = RateLimiter::availableIn($claveBloqueo);

            return back()->withErrors([
                'email' => "Demasiados intentos. Intenta nuevamente en {$segundos} segundos."
            ])->onlyInput('email');
        }

        //credenciales incorrectas
        return back()
            ->withErrors([
                'email' => 'El correo o la contraseña son incorrectos.',
            ])
            ->onlyInput('email');
    }

    // Actualizar los datos básicos del perfil
    public function actualizarPerfil(Request $request)
    {
        $request->merge([
            'email' => mb_strtolower(trim($request->input('email', ''))),
        ]);

        $datos = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . Auth::id(),
        ]);

        $usuario = Auth::user();
        $usuario->name = $datos['name'];
        $usuario->email = mb_strtolower(trim($datos['email']));
        $usuario->save();

        return response()->json([
            'mensaje' => 'Perfil actualizado correctamente.',
            'usuario' => $usuario->only(['id', 'name', 'email']),
        ]);
    }

    //cerrar sesion

    public function cerrarSesion(Request $request)
    {
        Auth::logout();

        //invalidar sesion anterior
        $request->session()->invalidate();

        //generar nuevo token CSRF
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    //pagina de inicio

    public function inicio()
    {
        return view('inicio');
    }

    //recuperar contraseña

    //mostrar formulario de recuperación
    public function mostrarRecuperacionContraseña()
    {
        return view('recuperar-contraseña');
    }

    //enlace de recuperación
    public function enviarRecuperacionContraseña(Request $request)
    {
        //normalizar correo
        $request->merge([
            'email' => mb_strtolower(trim($request->input('email', ''))),
        ]);
        //validar correo
        $request->validate([
            'email' => 'required|email',
        ]);
        //solicitar envio de enlace
        Password::sendResetLink(
            $request->only('email')
        );
        //mensaje que no revela si el correo esta o no registrado
        return back()->with(
            'estado',
            'Si el correo está registrado, recibirás un enlace para recuperar tu contraseña.'
        );
    }

    //restablecer contraseña

    //formulario de contraseña nueva
    public function mostrarFormularioRestablecerContraseña(
        Request $request,
        $token
    ) {
        return view('restablecer-contraseña', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    //procesar cambio de contraseña
    public function procesarRestablecimientoContraseña(Request $request)
    {
        //normalizar correo
        $request->merge([
            'email' => mb_strtolower(trim($request->input('email', ''))),
        ]);

        //validacion de informacion
        $datos = $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/[A-Z]/',
                'regex:/[a-z]/',
                'regex:/[0-9]/',
                'confirmed',
            ],
        ]);
        //comprobar token y restablecer contraseña
        $estado = Password::reset(
            [
                'email' => $datos['email'],
                'password' => $datos['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $datos['token'],
            ],
            function ($usuario, $password) {
                //cifrar nueva contraseña
                $usuario->password = Hash::make($password);
                //guardar cambios
                $usuario->save();
            }
        );
        //comprobar contraseña restablecida
        if ($estado === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('estado', 'Contraseña actualizada correctamente.');
        }
        return back()->withErrors([
            'email' => 'No fue posible restablecer la contraseña. Comprueba el correo y el enlace.',
        ]);
    }
}
