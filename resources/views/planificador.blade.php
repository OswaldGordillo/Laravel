<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <title>Planificador semanal</title>

  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg%20xmlns='http://www.w3.org/2000/svg'%20viewBox='0%200%2048%2048'%3E%3Crect%20width='48'%20height='48'%20rx='13'%20fill='%2347e0a0'/%3E%3Crect%20x='9'%20y='12'%20width='30'%20height='27'%20rx='6'%20fill='%231c2250'/%3E%3Cpath%20d='M17%2030l5%205%209%2010'%20stroke='%2347e0a0'%20stroke-width='3.5'%20fill='none'%20stroke-linecap='round'%20stroke-linejoin='round'/%3E%3C/svg%3E">

  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Figtree:wght@400;500;600&display=swap">

  <link rel="stylesheet" href="{{ asset('css/planificador.css') }}">

  <script>
    window.PLANIFICADOR_USER = @json(auth()->user()->only(['id', 'name', 'email']));
  </script>

  <script src="{{ asset('js/planificador.js') }}" defer></script>
</head>

<body>

  <div class="app">

    <div class="brand">
      <svg class="logo" viewBox="0 0 48 48" width="44" height="44" role="img" aria-label="Logo de liveNote">
        <rect width="48" height="48" rx="13" fill="#47e0a0"/>
        <rect x="9" y="12" width="30" height="27" rx="6" fill="#1c2250"/>
        <path d="M9 18a6 6 0 0 1 6-6h18a6 6 0 0 1 6 6v3H9z" fill="#ffbe3d"/>
        <rect x="16" y="8" width="4" height="9" rx="2" fill="#ffffff"/>
        <rect x="28" y="8" width="4" height="9" rx="2" fill="#ffffff"/>
        <path d="M17 30l5 5 9-10" fill="none" stroke="#47e0a0" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>

      <div class="bt">
        <b>LiveNote</b>
        <span id="mesAnio"></span>
      </div>
    </div>

    <header class="top">
      <div class="today" id="hoy"></div>

      <div class="pf">
        <button class="avatar" id="pfBtn" aria-haspopup="true" aria-expanded="false">Perfil</button>

        <div class="menu" id="pfMenu" hidden>
          <div class="who">
            <small id="uSmall">Sesión iniciada</small>
            <b id="uName">{{ auth()->user()->name }}</b>
            <span class="sm" id="uMail">{{ auth()->user()->email }}</span>
          </div>

          <div id="menuItems"></div>
        </div>
      </div>
    </header>

    <aside class="side">

      <div class="calnav">
        <button id="prev" aria-label="Mes anterior">&lt;</button>
        <span id="calTitle"></span>
        <button id="next" aria-label="Mes siguiente">&gt;</button>
      </div>

      <div class="grid" id="cal"></div>

      <h1>🎒 Mis categorías</h1>

      <div class="cats" id="cats"></div>

      <button class="btn" id="addCat" type="button">
        <i>+</i>Añadir categoría
      </button>

      <div class="xp" aria-live="polite">
        <div>
          ⚔️ Nivel <b id="lvl">1</b> · <span id="xpTxt"></span>
        </div>

        <div class="bar">
          <div class="fill" id="xpFill"></div>
        </div>
      </div>

      <div class="mascot">
        <svg width="64" height="64" viewBox="0 0 64 64" role="img" aria-label="Foxy, la mascota zorro">
          <ellipse cx="32" cy="60" rx="19" ry="3" fill="#000" opacity=".25"/>
          <path d="M44 57c11 0 17-9 14-21-3 7-8 10-14 11z" fill="#ff9a3c"/>
          <path d="M58 36c0 5-2 9-6 12 6-1 10-6 10-11z" fill="#fff4e6"/>
          <path d="M17 59c0-10 6-16 15-16s15 6 15 16z" fill="#ff9a3c"/>
          <path d="M26 59c0-6 3-10 6-10s6 4 6 10z" fill="#fff4e6"/>
          <path d="M11 29L8 6l16 8z" fill="#ff9a3c"/>
          <path d="M53 29L56 6 40 14z" fill="#ff9a3c"/>
          <path d="M13 22l-2-10 8 4z" fill="#1c2250"/>
          <path d="M51 22l2-10-8 4z" fill="#1c2250"/>
          <path d="M10 32c0-12 9-18 22-18s22 6 22 18c0 9-8 15-22 15S10 41 10 32z" fill="#ff9a3c"/>
          <path d="M11 35c6 4 12 5 21 5s15-1 21-5c-2 9-10 12-21 12S13 44 11 35z" fill="#fff4e6"/>
          <ellipse cx="24" cy="30" rx="3" ry="3.6" fill="#1c2250"/>
          <ellipse cx="40" cy="30" rx="3" ry="3.6" fill="#1c2250"/>
          <circle cx="25" cy="28.8" r="1.2" fill="#fff"/>
          <circle cx="41" cy="28.8" r="1.2" fill="#fff"/>
          <ellipse cx="16" cy="38" rx="3" ry="2" fill="#ff7a8a" opacity=".6"/>
          <ellipse cx="48" cy="38" rx="3" ry="2" fill="#ff7a8a" opacity=".6"/>
          <ellipse cx="32" cy="37.5" rx="3" ry="2.2" fill="#1c2250"/>
          <path d="M29 41.5q3 2.6 6 0" stroke="#1c2250" stroke-width="1.8" fill="none" stroke-linecap="round"/>
        </svg>

        <div class="bubble" id="bubble"></div>
      </div>

    </aside>

    <main class="main">
      <h2>⭐ Mis tareas del día</h2>
      <p class="sub" id="selLabel"></p>

      <ul class="tasks" id="tasks"></ul>

      <button class="btn" id="addTask" type="button">
        <i>+</i>Agregar nuevo evento ✨
      </button>
    </main>

    <section class="view">
      <h3>🗺️ Vista del día</h3>
      <ol class="tl" id="tl"></ol>
    </section>

  </div>

  <div id="toasts" aria-live="polite" popover="manual"></div>

  <dialog id="dTask">
    <form method="dialog" id="fTask" novalidate>
      <h2 id="dTitle">Nuevo evento</h2>

      <label>Título
        <input id="fTitulo" required maxlength="120">
      </label>

      <label>Descripción
        <textarea id="fDesc" required maxlength="500" rows="3"></textarea>
      </label>

      <div class="two">
        <label>Categoría
          <select id="fCat"></select>
        </label>

        <label>Estado
          <select id="fEstado" required>
            <option value="pendiente">Pendiente</option>
            <option value="progreso">En progreso</option>
            <option value="completada">Completada</option>
          </select>
        </label>
      </div>

      <div class="two">
        <label>Fecha de inicio
          <input id="fFecha" type="date" required>
        </label>

        <label>Hora de inicio
          <input id="fHora" type="time" required value="09:00">
        </label>
      </div>

      <div class="two">
        <label>Fecha de finalización
          <input id="fFin" type="date" required>
        </label>

        <label id="lHoraFin" hidden>Hora límite
          <input id="fHoraFin" type="time">
        </label>
      </div>

      <p class="sm">La actividad aparece cada día hasta la fecha de finalización, que será la fecha límite. Si es el mismo día de inicio, es un evento de un solo día.</p>

      <p class="err-msg" id="fErr" role="alert"></p>

      <div class="acts">
        <button type="button" class="ghost" id="cTask">Cancelar</button>
        <button type="button" class="ghost" id="delTask" hidden>Eliminar</button>
        <button class="btn" value="ok">Guardar</button>
      </div>
    </form>
  </dialog>

  <dialog id="dView">
    <form method="dialog" id="fView">
      <h2 id="vTitle"></h2>
      <dl class="det" id="vBody"></dl>

      <div class="acts">
        <button type="button" class="ghost" id="vClose">Cerrar</button>
        <button type="button" class="ghost" id="vDel">Eliminar</button>
        <button type="button" class="btn" id="vEdit">Editar</button>
      </div>
    </form>
  </dialog>

  <dialog id="dDelT">
    <form method="dialog" id="fDelT">
      <h2>Eliminar evento</h2>
      <p id="delTMsg"></p>

      <div class="acts">
        <button type="button" class="ghost" id="cDelT">Cancelar</button>
        <button class="btn" style="background:var(--coral);color:#3a0b14">Eliminar</button>
      </div>
    </form>
  </dialog>

  <dialog id="dCat">
    <form method="dialog" id="fCatForm" novalidate>
      <h2>Nueva categoría</h2>

      <label>Nombre
        <input id="cName" required maxlength="24">
      </label>

      <label>Color
        <input id="cColor" type="color" value="#a78bfa">
      </label>

      <label>Emoji
        <select id="cEmoji">
          <option value="🏷️">🏷️ General</option>
          <option value="📚">📚 Estudio</option>
          <option value="🎮">🎮 Juegos</option>
          <option value="🏃">🏃 Deporte</option>
          <option value="🍳">🍳 Cocina</option>
          <option value="🎵">🎵 Música</option>
          <option value="🛒">🛒 Compras</option>
          <option value="💡">💡 Ideas</option>
          <option value="🏥">🏥 Salud</option>
          <option value="✈️">✈️ Viajes</option>
          <option value="🐾">🐾 Mascotas</option>
          <option value="🎨">🎨 Arte</option>
          <option value="🌱">🌱 Plantas</option>
          <option value="⚔️">⚔️ Misiones</option>
        </select>
      </label>

      <p class="err-msg" id="cErr" role="alert"></p>

      <div class="acts">
        <button type="button" class="ghost" id="cCat">Cancelar</button>
        <button class="btn">Guardar</button>
      </div>
    </form>
  </dialog>

  <dialog id="dDel">
    <form method="dialog" id="fDel">
      <h2>Eliminar categoría</h2>
      <p id="delMsg"></p>

      <div class="acts">
        <button type="button" class="ghost" id="cDel">Cancelar</button>
        <button class="btn" style="background:var(--coral);color:#3a0b14">Eliminar</button>
      </div>
    </form>
  </dialog>

  <dialog id="dAuth">
    <form method="dialog" id="fAuth" novalidate>
      <h2 id="aTitle">Iniciar sesión</h2>

      <label id="lName" hidden>Nombre
        <input id="aName" maxlength="40" autocomplete="name">
      </label>

      <label>Correo
        <input id="aMail" type="email" autocomplete="email">
      </label>

      <label>Contraseña
        <input id="aPass" type="password" autocomplete="current-password">
      </label>

      <label id="lPass2" hidden>Repetir contraseña
        <input id="aPass2" type="password" autocomplete="new-password">
      </label>

      <p class="err-msg" id="aErr" role="alert"></p>

      <div class="acts">
        <button type="button" class="ghost" id="aCancel">Cancelar</button>
        <button class="btn" id="aGo">Entrar</button>
      </div>

      <button type="button" class="ghost" id="aSwap"></button>
    </form>
  </dialog>

  <dialog id="dAcc">
    <form method="dialog" id="fAcc" novalidate>
      <h2>Cambiar cuenta</h2>
      <div class="accs" id="accList"></div>

      <div class="acts">
        <button type="button" class="ghost" id="accClose">Cerrar</button>
        <button type="button" class="btn" id="accAdd">Agregar otra cuenta</button>
      </div>
    </form>
  </dialog>

  <dialog id="dSet" class="wide">
    <form method="dialog" id="fSet" novalidate>
      <h2>Configuración</h2>

      <div class="sec">
        <h3>Cambiar datos personales</h3>
        <p class="sm" id="setHint"></p>

        <button type="button" class="btn" id="sLogin" hidden>Iniciar sesión</button>

        <div id="dataFields" style="display:flex;flex-direction:column;gap:10px">
          <label>Nombre
            <input id="sName" maxlength="40">
          </label>

          <label>Correo
            <input id="sMail" type="email">
          </label>

          <p class="err-msg" id="sErr" role="alert"></p>

          <div class="acts"></div>

          <button type="button" class="btn" id="sSave">Guardar datos</button>
        </div>
      </div>

      <div class="sec">
        <h3>Modo claro/oscuro</h3>

        <div class="seg" id="segTheme">
          <button type="button" data-v="system">Automático</button>
          <button type="button" data-v="light">Claro</button>
          <button type="button" data-v="dark">Oscuro</button>
        </div>
      </div>

      <div class="sec">
        <h3>Tamaño de letra</h3>

        <div class="seg" id="segFs">
          <button type="button" data-v="sm">Pequeño</button>
          <button type="button" data-v="md">Normal</button>
          <button type="button" data-v="lg">Grande</button>
        </div>
      </div>

      <div class="sec" id="secFoto">
        <h3>Cambiar foto de perfil</h3>
        <input id="sPhoto" type="file" accept="image/*">

        <div class="acts" style="justify-content:flex-start">
          <button type="button" class="ghost" id="sPhotoDel">Quitar foto</button>
        </div>
      </div>

      <div class="acts">
        <button type="button" class="btn" id="sClose">Listo</button>
      </div>
    </form>
  </dialog>

</body>
</html>
