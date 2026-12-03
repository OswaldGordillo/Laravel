<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro — LiveNote</title>
    <link rel="stylesheet" href="{{ asset('css/registro.css') }}">
</head>
<body>
    <main class="register-card">

        <h1>Crear cuenta</h1>

        @if (session('success'))
            <div class="success-box" role="status">
                <p>{{ session('success') }}</p>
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

        <form action="{{ route('registrar.usuario') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="name">Nombre</label>
                <input type="text" id="name" name="name"
                    value="{{ old('name') }}" required autocomplete="name" autofocus>
            </div>

            <div class="form-group">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email"
                    value="{{ old('email') }}" required autocomplete="email">
            </div>

            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password"
                    minlength="8" required autocomplete="new-password">
            </div>

            <div class="form-group">
                <label for="password_confirmation">
                    Confirmar contraseña
                </label>
                <input type="password" id="password_confirmation"
                    name="password_confirmation" minlength="8" required autocomplete="new-password">
            </div>

            <button type="submit" class="btn-submit">Registrarme</button>
        </form>

        <p class="login-footer">
            ¿Ya tienes cuenta?
            <a href="{{ route('login') }}">Inicia sesión</a>
        </p>
    </main>
</body>
</html>