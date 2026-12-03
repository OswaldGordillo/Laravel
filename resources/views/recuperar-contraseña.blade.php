<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña — LiveNote</title>
    <link rel="stylesheet" href="{{ asset('css/recuperar-contrasena.css') }}">
</head>
<body>
    <main class="recover-card">

        <h1>Recuperar contraseña</h1>
        <p class="intro-text">
            Bienvenido a la página de recuperación de contraseñas, por favor ingresa tu correo electrónico.
        </p>

        @if (session('estado'))
            <div class="status-box" role="status">
                <p>{{ session('estado') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="error-box" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('enviarRecuperacion') }}">
            @csrf

            <div class="form-group">
                <label for="correo">Correo electrónico</label>
                <input type="email" id="correo" name="email"
                    value="{{ old('email') }}" required autocomplete="email" autofocus>
            </div>

            <button type="submit" class="btn-submit">Enviar</button>
        </form>

        <p class="back-footer">
            ¿Ya recordaste tu contraseña?
            <a href="{{ route('login') }}">Volver a iniciar sesión</a>
        </p>
    </main>
</body>
</html>