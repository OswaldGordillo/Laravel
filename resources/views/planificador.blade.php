
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Planificador semanal</title>
    <!-- Fuentes externas -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Figtree:wght@400;500;600&display=swap">
    <!-- Archivo CSS -->
    <link rel="stylesheet" href="{{ asset('css/planificador.css') }}">
</head>
<body>
    <!-- CONTENEDOR PRINCIPAL -->
    <div class="app">
        <!-- MARCA Y MES ACTUAL -->
        <div class="marca" id="mesAño"></div>
        <!-- ENCABEZADO Y PERFIL -->
        <header class="barra-superior">
            <div class="today" id="hoy"></div>
            <!-- PERFIL DEL USUARIO -->
            <div class="perfil-usuario">
                <button
                    class="avatar"
                    id="pfBtn"
                    aria-haspopup="true"
                    aria-expanded="false">
                    Perfil
                </button>
                <!-- MENÚ DEL PERFIL -->
                <div class="menu-usuario" id="pfMenu" hidden>
                    <div class="informacion-usuario">
                        <small id="uSmall">Sin sesión iniciada</small>
                        <b id="uName">Invitado</b>
                        <span class="texto-secundario" id="uMail"></span>
                    </div>
                    <div id="menuItems"></div>
                </div>
            </div>
        </header>
        <!-- BARRA LATERAL -->
        <aside class="barra-lateral">
            <!-- NAVEGACIÓN DEL CALENDARIO -->
            <div class="navegacion-calendario">
                <button id="prev" aria-label="Mes anterior">‹</button>
                <span id="calTitle"></span>
                <button id="next" aria-label="Mes siguiente">›</button>
            </div>
            <!-- CALENDARIO -->
            <div class="cuadricula-calendario" id="cal"></div>
            <!-- CATEGORÍAS -->
            <h3>Mis categorías</h3>
            <div class="lista-categorias" id="cats"></div>
            <button class="boton-principal" id="addCat">
                <i>+</i>
                Añadir categoría
            </button>
        </aside>
        <!-- CONTENIDO PRINCIPAL -->
        <main class="contenido-principal">
            <h2>Mis tareas del día</h2>
            <p class="sub" id="selLabel"></p>
            <!-- LISTA DE TAREAS -->
            <ul class="lista-tareas" id="tasks"></ul>
            <button class="boton-principal" id="addTask">
                <i>+</i>
                Agregar nuevo evento
            </button>
        </main>
        <!-- VISTA DEL DÍA -->
        <section class="panel-vista-diaria">
            <h3>Vista del día</h3>
            <!-- LÍNEA DE TIEMPO -->
            <ol class="linea-tiempo" id="tl"></ol>
        </section>
    </div>
    <!-- NOTIFICACIONES -->
    <div
        id="toasts"
        aria-live="polite"
        popover="manual"
    ></div>
    <!-- VENTANA PARA CREAR O EDITAR TAREAS -->
    <dialog id="dTask">
        <form method="dialog" id="fTask" novalidate>
            <h2 id="dTitle">Nuevo evento</h2>
            <label>
                Título
                <input id="fTitulo" required maxlength="120">
            </label>
            <label>
                Categoría
                <select id="fCat"></select>
            </label>
            <label>
                Fecha
                <input id="fFecha" type="date" required>
            </label>
            <label>
                Hora
                <input id="fHora" type="time" required value="09:00">
            </label>
            <p class="mensaje-error" id="fErr" role="alert"></p>
            <!-- BOTONES DEL FORMULARIO -->
            <div class="acciones-formulario">
                <button type="button" class="boton-secundario" id="cTask">
                    Cancelar
                </button>
                <button
                    type="button"class="boton-secundario"id="delTask"hidden>
                    Eliminar
                </button>
                <button class="boton-principal" value="ok">
                    Guardar
                </button>
            </div>
        </form>
    </dialog>
    <!-- VENTANA PARA CREAR CATEGORÍAS -->
    <dialog id="dCat">
        <form method="dialog" id="fCatForm" novalidate>
            <h2>Nueva categoría</h2>
            <label>
                Nombre
                <input id="cName" required maxlength="24">
            </label>
            <label>
                Color
                <input id="cColor" type="color" value="#a78bfa">
            </label>
            <p class="mensaje-error" id="cErr" role="alert"></p>
            <!-- BOTONES DEL FORMULARIO -->
            <div class="acciones-formulario">
                <button type="button" class="boton-secundario" id="cCat">
                    Cancelar
                </button>
                <button class="boton-principal">
                    Guardar
                </button>
            </div>
        </form>
    </dialog>
    <!-- VENTANA DE AUTENTICACIÓN -->
    <dialog id="dAuth">
        <form method="dialog" id="fAuth" novalidate>
            <h2 id="aTitle">Iniciar sesión</h2>
            <label id="lName" hidden>
                Nombre
                <input id="aName" maxlength="40" autocomplete="name">
            </label>
            <label>
                Correo
                <input id="aMail" type="email" autocomplete="email">
            </label>
            <label>
                Contraseña
                <input id="aPass" type="password" autocomplete="current-password">
            </label>
            <label id="lPass2" hidden>
                Repetir contraseña
                <input id="aPass2" type="password" autocomplete="new-password">
            </label>
            <p class="mensaje-error" id="aErr" role="alert"></p>
            <!-- BOTONES DEL FORMULARIO -->
            <div class="acciones-formulario">
                <button type="button" class="boton-secundario" id="aCancel">
                    Cancelar
                </button>
                <button class="boton-principal" id="aGo">
                    Entrar
                </button>
            </div>
            <button type="button" class="boton-secundario" id="aSwap"></button>
        </form>
    </dialog>
    <!-- VENTANA PARA CAMBIAR DE CUENTA -->
    <dialog id="dAcc">
        <form method="dialog" id="fAcc" novalidate>
            <h2>Cambiar cuenta</h2>
            <div class="lista-cuentas" id="accList"></div>
            <!-- BOTONES DE CUENTAS -->
            <div class="acciones-formulario">
                <button type="button" class="boton-secundario" id="accClose">
                    Cerrar
                </button>
                <button type="button" class="boton-principal" id="accAdd">
                    Agregar otra cuenta
                </button>
            </div>
        </form>
    </dialog>
    <!-- VENTANA DE CONFIGURACIÓN -->
    <dialog id="dSet" class="dialogo-amplio">
        <form method="dialog" id="fSet" novalidate>
            <h2>Configuración</h2>
            <!-- DATOS PERSONALES -->
            <div class="seccion-configuracion">
                <h3>Cambiar datos personales</h3>
                <p class="texto-secundario" id="setHint"></p>
                <label>
                    Nombre
                    <input id="sName" maxlength="40">
                </label>
                <label>
                    Correo
                    <input id="sMail" type="email">
                </label>
                <p class="mensaje-error" id="sErr" role="alert"></p>
                <div class="acciones-formulario">
                    <button type="button" class="boton-principal" id="sSave">
                        Guardar datos
                    </button>
                </div>
            </div>
            <!-- CONFIGURACIÓN DEL TEMA -->
            <div class="seccion-configuracion">
                <h3>Modo claro/oscuro</h3>
                <div class="selector-opciones" id="segTheme">
                    <button type="button" data-v="system">
                        Automático
                    </button>
                    <button type="button" data-v="light">
                        Claro
                    </button>
                    <button type="button" data-v="dark">
                        Oscuro
                    </button>
                </div>
            </div>
            <!-- CONFIGURACIÓN DEL TAMAÑO DE LETRA -->
            <div class="seccion-configuracion">
                <h3>Tamaño de letra</h3>
                <div class="selector-opciones" id="segFs">
                    <button type="button" data-v="sm">
                        Pequeño
                    </button>
                    <button type="button" data-v="md">
                        Normal
                    </button>
                    <button type="button" data-v="lg">
                        Grande
                    </button>
                </div>
            </div>
            <!-- CONFIGURACIÓN DE LA FOTO DE PERFIL -->
            <div class="seccion-configuracion">
                <h3>Cambiar foto de perfil</h3>
                <input id="sPhoto" type="file" accept="image/*">
                <div class="acciones-formulario" style="justify-content: flex-start">
                    <button type="button" class="boton-secundario" id="sPhotoDel">
                        Quitar foto
                    </button>
                </div>
            </div>
            <!-- CERRAR CONFIGURACIÓN -->
            <div class="acciones-formulario">
                <button type="button" class="boton-principal" id="sClose">
                    Listo
                </button>
            </div>
        </form>
    </dialog>
    <!-- VENTANA DE CONFIRMACIÓN PARA ELIMINAR CATEGORÍAS -->
    <dialog id="dDel">
        <form method="dialog" id="fDel">
            <h2>Eliminar categoría</h2>
            <p id="delMsg"></p>
            <div class="acciones-formulario">
                <button type="button" class="boton-secundario" id="cDel">
                    Cancelar
                </button>
                <button
                    class="boton-principal"
                    style="background: var(--coral); color: #3a0b14">
                    Eliminar
                </button>
            </div>
        </form>
    </dialog>
    <script src="{{ asset('js/planificador.js') }}" defer></script>
</body>
</html>
