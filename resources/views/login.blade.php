<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
    <main class="login-card">
        <div class="logo-top">
            <svg class="logo" viewBox="0 0 48 48" width="44" height="44" role="img" aria-label="Logo de liveNote">
                <rect width="48" height="48" rx="13" fill="#47e0a0"/>
                <rect x="9" y="12" width="30" height="27" rx="6" fill="#1c2250"/>
                <path d="M9 18a6 6 0 0 1 6-6h18a6 6 0 0 1 6 6v3H9z" fill="#ffbe3d"/>
                <rect x="16" y="8" width="4" height="9" rx="2" fill="#ffffff"/>
                <rect x="28" y="8" width="4" height="9" rx="2" fill="#ffffff"/>
                <path d="M17 30l5 5 9-10" fill="none" stroke="#47e0a0" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>

        <h1>Iniciar sesión</h1>

        @if ($errors->any())
            <ul style="color: red;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form action="{{ route('iniciar.sesion') }}" method="POST">
            @csrf

            <p>
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email"
                    value="{{ old('email') }}" required>
            </p>

            <p>
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password"
                    required>
            </p>

            <button type="submit" class="btn-submit">
                Entrar
            </button>
        </form>

        <a href="{{ route('recuperacion.contraseña') }}">
        ¿Olvidaste tu contraseña?
        </a>

        <p>
            ¿No tienes cuenta?
            <a href="{{ route('registro') }}">Regístrate aquí</a>
        </p>
    </main>
</body>
</html>