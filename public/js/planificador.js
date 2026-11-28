// ============================================================
// planificador.js  (v2, adaptado al HTML real de LiveNote)
// Guardar como public/js/planificador.js
// ============================================================
'use strict';
 
// ------------------------------------------------------------
// CONFIGURACIÓN: AJUSTA ESTO A TU BACKEND LARAVEL
// ------------------------------------------------------------
const API = {
    tareas: '/tareas',          // GET lista, POST crea, PUT /tareas/{id}, DELETE /tareas/{id}
    categorias: '/categorias',  // GET lista, POST crea, DELETE /categorias/{id}
    perfil: '/perfil',          // PUT {name, email}  (cámbiala o ignora si no existe)
    logout: '/logout'           // POST estándar de Laravel
};
 
// El HTML usa "progreso"; si tu base de datos guarda "en_progreso", se traduce aquí
const ESTADO_A_API = { pendiente: 'pendiente', progreso: 'en_progreso', completada: 'completada' };
const ESTADO_DE_API = { pendiente: 'pendiente', en_progreso: 'progreso', progreso: 'progreso', completada: 'completada' };
const ESTADO_NOMBRE = { pendiente: 'Pendiente', progreso: 'En progreso', completada: 'Completada' };
 
// Cómo se envía una tarea al servidor (cambia los nombres de campo si hace falta)
function aApi(t) {
    return {
        nombre: t.titulo,
        descripcion: t.descripcion || null,
        categoria_id: t.categoria_id,
        estado: ESTADO_A_API[t.estado] ?? 'pendiente',
        fecha_inicio: t.fecha_inicio,
        fecha_fin: t.fecha_fin,
        hora_inicio: t.hora_inicio || null,
        hora_fin: t.hora_fin || null
    };
}
 
// Cómo se lee una tarea que llega del servidor
function normalizarTarea(t) {
    return {
        id: t.id,
        titulo: t.nombre ?? t.titulo ?? '',
        descripcion: t.descripcion ?? '',
        categoria_id: t.categoria_id ?? t.categoria?.id ?? null,
        estado: ESTADO_DE_API[t.estado] ?? 'pendiente',
        fecha_inicio: fecha10(t.fecha_inicio),
        fecha_fin: fecha10(t.fecha_fin ?? t.fecha_inicio),
        hora_inicio: hora5(t.hora_inicio),
        hora_fin: hora5(t.hora_fin)
    };
}
 
function normalizarCategoria(c) {
    return {
        id: c.id,
        nombre: c.nombre ?? c.name ?? `Categoría ${c.id}`,
        color: c.color ?? '#a78bfa',
        emoji: c.emoji ?? '🏷️'
    };
}
 
// ------------------------------------------------------------
// UTILIDADES
// ------------------------------------------------------------
const $ = (id) => document.getElementById(id);
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
 
function capitalizar(texto) {
    return texto.charAt(0).toUpperCase() + texto.slice(1);
}
 
function aISO(fecha) {
    const a = fecha.getFullYear();
    const m = String(fecha.getMonth() + 1).padStart(2, '0');
    const d = String(fecha.getDate()).padStart(2, '0');
    return `${a}-${m}-${d}`;
}
 
function deISO(iso) {
    const [a, m, d] = iso.split('-').map(Number);
    return new Date(a, m - 1, d);
}
 
function fecha10(v) { return String(v ?? '').slice(0, 10); }
function hora5(v) { return v ? String(v).slice(0, 5) : ''; }
 
function fechaLegible(iso) {
    return capitalizar(deISO(iso).toLocaleDateString('es-CO', {
        weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
    }));
}
 
function leerLocal(clave) {
    try { return localStorage.getItem(clave); } catch (e) { return null; }
}
 
function guardarLocal(clave, valor) {
    try {
        if (valor === null) localStorage.removeItem(clave);
        else localStorage.setItem(clave, valor);
    } catch (e) { /* almacenamiento no disponible */ }
}
 
function toast(mensaje) {
    const contenedor = $('toasts');
    if (!contenedor) return;
 
    const aviso = document.createElement('div');
    aviso.className = 'toast';
    aviso.textContent = mensaje;
    contenedor.appendChild(aviso);
 
    // #toasts usa popover="manual": hay que mostrarlo explícitamente
    try {
        if (!contenedor.matches(':popover-open')) contenedor.showPopover();
    } catch (e) { /* navegador sin popover */ }
 
    setTimeout(function () {
        aviso.remove();
        if (!contenedor.children.length) {
            try { contenedor.hidePopover(); } catch (e) { }
        }
    }, 3500);
}
 
async function peticion(url, metodo = 'GET', datos = null) {
    const opciones = {
        method: metodo,
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    };
 
    if (metodo !== 'GET') opciones.headers['X-CSRF-TOKEN'] = csrfToken;
 
    if (datos !== null) {
        opciones.headers['Content-Type'] = 'application/json';
        opciones.body = JSON.stringify(datos);
    }
 
    const respuesta = await fetch(url, opciones);
    const tipo = respuesta.headers.get('content-type') || '';
    const resultado = tipo.includes('application/json') ? await respuesta.json() : null;
 
    if (!respuesta.ok) {
        if (respuesta.status === 401 || respuesta.status === 419) {
            throw new Error('Tu sesión expiró. Recarga la página e inicia sesión de nuevo.');
        }
        if (respuesta.status === 422 && resultado?.errors) {
            throw new Error(Object.values(resultado.errors).flat().join(' '));
        }
        throw new Error(resultado?.mensaje || resultado?.message || `No fue posible completar la operación (${respuesta.status}).`);
    }
 
    // DELETE puede responder 204 sin cuerpo
    return resultado ?? {};
}
 
function extraerLista(resultado) {
    if (Array.isArray(resultado)) return resultado;
    if (Array.isArray(resultado?.data)) return resultado.data;
    return [];
}
 
// ------------------------------------------------------------
// ESTADO
// ------------------------------------------------------------
const hoy = new Date();
let anio = hoy.getFullYear();
let mes = hoy.getMonth();
let fechaElegida = aISO(hoy);
 
let tareas = [];
let categorias = [];
 
let tareaEditando = null;      // tarea abierta en el formulario
let tareaVista = null;         // tarea abierta en el detalle
let tareaPorEliminar = null;
let categoriaPorEliminar = null;
 
const categoriaPorId = (id) => categorias.find((c) => String(c.id) === String(id)) || null;
 
function tareasDelDia(iso) {
    return tareas
        .filter((t) => t.fecha_inicio <= iso && t.fecha_fin >= iso)
        .sort((a, b) => (a.hora_inicio || '99:99').localeCompare(b.hora_inicio || '99:99'));
}
 
// ------------------------------------------------------------
// CABECERA: FECHA Y MENÚ DE PERFIL
// ------------------------------------------------------------
$('hoy').textContent = fechaLegible(aISO(hoy));
 
$('mesAnio').textContent = capitalizar(
    hoy.toLocaleDateString('es-CO', { month: 'long', year: 'numeric' })
);
 
const botonPerfil = $('pfBtn');
const menuPerfil = $('pfMenu');
 
function cerrarMenuPerfil() {
    menuPerfil.hidden = true;
    botonPerfil.setAttribute('aria-expanded', 'false');
}
 
botonPerfil.addEventListener('click', function () {
    const abierto = !menuPerfil.hidden;
    menuPerfil.hidden = abierto;
    botonPerfil.setAttribute('aria-expanded', String(!abierto));
});
 
document.addEventListener('click', function (e) {
    if (!botonPerfil.contains(e.target) && !menuPerfil.contains(e.target)) cerrarMenuPerfil();
});
 
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') cerrarMenuPerfil();
});
 
function cerrarSesion() {
    // Laravel espera un POST con el token CSRF
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = API.logout;
 
    const token = document.createElement('input');
    token.type = 'hidden';
    token.name = '_token';
    token.value = csrfToken;
 
    form.appendChild(token);
    document.body.appendChild(form);
    form.submit();
}
 
function construirMenuPerfil() {
    const cont = $('menuItems');
    cont.replaceChildren();
 
    const items = [
        { texto: 'Configuración', accion: function () { abrirConfiguracion(); } },
        { texto: 'Cerrar sesión', accion: cerrarSesion }
    ];
 
    items.forEach(function (item) {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = item.texto;
        b.addEventListener('click', function () {
            cerrarMenuPerfil();
            item.accion();
        });
        cont.appendChild(b);
    });
}
 
// ------------------------------------------------------------
// CALENDARIO
// ------------------------------------------------------------
function renderizarCalendario() {
    const cal = $('cal');
    cal.replaceChildren();
 
    ['L', 'M', 'X', 'J', 'V', 'S', 'D'].forEach(function (letra) {
        const s = document.createElement('span');
        s.className = 'dow';
        s.textContent = letra;
        cal.appendChild(s);
    });
 
    const primero = new Date(anio, mes, 1);
    const desplazamiento = (primero.getDay() + 6) % 7;      // semana desde lunes
    const diasEnMes = new Date(anio, mes + 1, 0).getDate();
    const total = Math.ceil((desplazamiento + diasEnMes) / 7) * 7;
    const hoyISO = aISO(hoy);
 
    $('calTitle').textContent = capitalizar(
        primero.toLocaleDateString('es-CO', { month: 'long', year: 'numeric' })
    );
 
    for (let i = 0; i < total; i++) {
        const f = new Date(anio, mes, 1 - desplazamiento + i);
        const iso = aISO(f);
        const cantidad = tareasDelDia(iso).length;
 
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'day';
        b.textContent = f.getDate();
 
        if (f.getMonth() !== mes) b.classList.add('out');
        if (iso === hoyISO) b.classList.add('today');
        if (iso === fechaElegida) b.classList.add('sel');
 
        if (cantidad > 0) {
            b.classList.add('has');
            const punto = document.createElement('span');
            punto.className = 'dot';
            punto.setAttribute('aria-hidden', 'true');
            b.appendChild(punto);
        }
 
        b.setAttribute('aria-label', `${fechaLegible(iso)}. ${cantidad} ${cantidad === 1 ? 'evento' : 'eventos'}`);
 
        b.addEventListener('click', function () {
            fechaElegida = iso;
            anio = f.getFullYear();
            mes = f.getMonth();
            renderizarTodo();
        });
 
        cal.appendChild(b);
    }
}
 
$('prev').addEventListener('click', function () {
    mes--;
    if (mes < 0) { mes = 11; anio--; }
    renderizarCalendario();
});
 
$('next').addEventListener('click', function () {
    mes++;
    if (mes > 11) { mes = 0; anio++; }
    renderizarCalendario();
});
 
// ------------------------------------------------------------
// LISTA DE TAREAS DEL DÍA + LÍNEA DE TIEMPO
// ------------------------------------------------------------
function renderizarTareas() {
    const lista = $('tasks');
    lista.replaceChildren();
 
    $('selLabel').textContent = fechaLegible(fechaElegida);
 
    const delDia = tareasDelDia(fechaElegida);
 
    if (delDia.length === 0) {
        const vacio = document.createElement('li');
        vacio.className = 'empty';
        vacio.textContent = 'No tienes eventos para este día.';
        lista.appendChild(vacio);
        return;
    }
 
    delDia.forEach(function (t) {
        const cat = categoriaPorId(t.categoria_id);
 
        const li = document.createElement('li');
        li.className = 'task' + (t.estado === 'completada' ? ' done' : '');
        if (cat) li.style.setProperty('--c', cat.color);
 
        const check = document.createElement('input');
        check.type = 'checkbox';
        check.checked = t.estado === 'completada';
        check.setAttribute('aria-label', 'Marcar como completada');
        check.addEventListener('change', function () {
            alternarCompletada(t, check.checked);
        });
 
        const abrir = document.createElement('button');
        abrir.type = 'button';
        abrir.className = 'task-main';
 
        const titulo = document.createElement('strong');
        titulo.textContent = `${cat ? cat.emoji + ' ' : ''}${t.titulo}`;
 
        const meta = document.createElement('small');
        const partes = [];
        if (t.hora_inicio) partes.push(t.hora_inicio);
        if (t.fecha_fin !== t.fecha_inicio) partes.push(`hasta ${t.fecha_fin}`);
        partes.push(ESTADO_NOMBRE[t.estado]);
        meta.textContent = partes.join(' · ');
 
        abrir.append(titulo, meta);
        abrir.addEventListener('click', function () { abrirDetalle(t); });
 
        li.append(check, abrir);
        lista.appendChild(li);
    });
}
 
function renderizarLineaTiempo() {
    const tl = $('tl');
    tl.replaceChildren();
 
    const delDia = tareasDelDia(fechaElegida);
 
    if (delDia.length === 0) {
        const vacio = document.createElement('li');
        vacio.textContent = 'Sin eventos programados.';
        tl.appendChild(vacio);
        return;
    }
 
    delDia.forEach(function (t) {
        const cat = categoriaPorId(t.categoria_id);
 
        const li = document.createElement('li');
        if (cat) li.style.setProperty('--c', cat.color);
 
        const hora = document.createElement('time');
        hora.textContent = t.hora_inicio || 'Todo el día';
 
        const texto = document.createElement('span');
        texto.textContent = `${cat ? cat.emoji + ' ' : ''}${t.titulo}`;
 
        li.append(hora, texto);
        li.addEventListener('click', function () { abrirDetalle(t); });
        tl.appendChild(li);
    });
}
 
// ------------------------------------------------------------
// XP Y MASCOTA (se calculan con las tareas completadas)
// ------------------------------------------------------------
function renderizarXP() {
    const completadas = tareas.filter((t) => t.estado === 'completada').length;
    const xp = completadas * 10;
    const nivel = Math.floor(xp / 100) + 1;
    const enNivel = xp % 100;
 
    $('lvl').textContent = nivel;
    $('xpTxt').textContent = `${enNivel}/100 XP`;
    $('xpFill').style.width = `${enNivel}%`;
 
    const delDia = tareasDelDia(aISO(hoy));
    const pendientes = delDia.filter((t) => t.estado !== 'completada').length;
 
    let mensaje;
    if (delDia.length === 0) mensaje = '¡Día libre! Agrega algo ✨';
    else if (pendientes === 0) mensaje = '¡Todo listo por hoy! 🎉';
    else mensaje = `Hoy te falta${pendientes === 1 ? '' : 'n'} ${pendientes} por completar 💪`;
 
    $('bubble').textContent = mensaje;
}
 
function renderizarTodo() {
    renderizarCalendario();
    renderizarTareas();
    renderizarLineaTiempo();
    renderizarXP();
}
 
// ------------------------------------------------------------
// CARGA DE DATOS
// ------------------------------------------------------------
async function cargarCategorias() {
    try {
        categorias = extraerLista(await peticion(API.categorias)).map(normalizarCategoria);
    } catch (error) {
        categorias = [];
        toast('No se pudieron cargar las categorías: ' + error.message);
    }
 
    renderizarCategorias();
    llenarSelectCategorias();
}
 
async function cargarTareas() {
    try {
        tareas = extraerLista(await peticion(API.tareas)).map(normalizarTarea);
    } catch (error) {
        tareas = [];
        toast('No se pudieron cargar las tareas: ' + error.message);
    }
 
    renderizarTodo();
}
 
// ------------------------------------------------------------
// CATEGORÍAS
// ------------------------------------------------------------
function renderizarCategorias() {
    const cont = $('cats');
    cont.replaceChildren();
 
    categorias.forEach(function (c) {
        const item = document.createElement('div');
        item.className = 'cat';
        item.style.setProperty('--c', c.color);
 
        const nombre = document.createElement('span');
        nombre.textContent = `${c.emoji} ${c.nombre}`;
 
        const borrar = document.createElement('button');
        borrar.type = 'button';
        borrar.className = 'ghost';
        borrar.textContent = '×';
        borrar.setAttribute('aria-label', `Eliminar categoría ${c.nombre}`);
        borrar.addEventListener('click', function () {
            categoriaPorEliminar = c;
            $('delMsg').textContent = `¿Eliminar la categoría "${c.nombre}"? Los eventos quedarán sin categoría.`;
            $('dDel').showModal();
        });
 
        item.append(nombre, borrar);
        cont.appendChild(item);
    });
}
 
function llenarSelectCategorias(valor = '') {
    const select = $('fCat');
    select.replaceChildren();
 
    const base = document.createElement('option');
    base.value = '';
    base.textContent = 'Sin categoría';
    select.appendChild(base);
 
    categorias.forEach(function (c) {
        const op = document.createElement('option');
        op.value = c.id;
        op.textContent = `${c.emoji} ${c.nombre}`;
        select.appendChild(op);
    });
 
    select.value = valor === null ? '' : String(valor);
}
 
$('addCat').addEventListener('click', function () {
    $('fCatForm').reset();
    $('cErr').textContent = '';
    $('dCat').showModal();
    $('cName').focus();
});
 
$('cCat').addEventListener('click', function () { $('dCat').close(); });
 
$('fCatForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    $('cErr').textContent = '';
 
    const nombre = $('cName').value.trim();
 
    if (!nombre) {
        $('cErr').textContent = 'Escribe un nombre para la categoría.';
        return;
    }
 
    const boton = e.submitter;
    if (boton) boton.disabled = true;
 
    try {
        await peticion(API.categorias, 'POST', {
            nombre: nombre,
            color: $('cColor').value,
            emoji: $('cEmoji').value
        });
 
        $('dCat').close();
        toast('Categoría creada.');
        await cargarCategorias();
        renderizarTodo();
    } catch (error) {
        $('cErr').textContent = error.message;
    } finally {
        if (boton) boton.disabled = false;
    }
});
 
$('cDel').addEventListener('click', function () { $('dDel').close(); });
 
$('fDel').addEventListener('submit', async function (e) {
    e.preventDefault();
 
    if (!categoriaPorEliminar) return;
 
    try {
        await peticion(`${API.categorias}/${categoriaPorEliminar.id}`, 'DELETE');
        $('dDel').close();
        toast('Categoría eliminada.');
        categoriaPorEliminar = null;
        await cargarCategorias();
        await cargarTareas();
    } catch (error) {
        toast(error.message);
    }
});
 
// ------------------------------------------------------------
// FORMULARIO DE TAREA (crear / editar)
// ------------------------------------------------------------
function actualizarHoraLimite() {
    // La "hora límite" solo tiene sentido si el evento dura más de un día
    const variosDias = $('fFin').value && $('fFecha').value && $('fFin').value > $('fFecha').value;
    $('lHoraFin').hidden = !variosDias;
    if (!variosDias) $('fHoraFin').value = '';
}
 
$('fFecha').addEventListener('change', function () {
    if (!$('fFin').value || $('fFin').value < $('fFecha').value) $('fFin').value = $('fFecha').value;
    actualizarHoraLimite();
});
 
$('fFin').addEventListener('change', actualizarHoraLimite);
 
function abrirFormulario(tarea = null) {
    tareaEditando = tarea;
 
    $('fTask').reset();
    $('fErr').textContent = '';
 
    if (tarea) {
        $('dTitle').textContent = 'Editar evento';
        $('fTitulo').value = tarea.titulo;
        $('fDesc').value = tarea.descripcion;
        llenarSelectCategorias(tarea.categoria_id ?? '');
        $('fEstado').value = tarea.estado;
        $('fFecha').value = tarea.fecha_inicio;
        $('fHora').value = tarea.hora_inicio || '09:00';
        $('fFin').value = tarea.fecha_fin;
        $('fHoraFin').value = tarea.hora_fin || '';
        $('delTask').hidden = false;
    } else {
        $('dTitle').textContent = 'Nuevo evento';
        llenarSelectCategorias('');
        $('fFecha').value = fechaElegida;
        $('fFin').value = fechaElegida;
        $('fHora').value = '09:00';
        $('delTask').hidden = true;
    }
 
    actualizarHoraLimite();
    $('dTask').showModal();
    $('fTitulo').focus();
}
 
$('addTask').addEventListener('click', function () { abrirFormulario(null); });
$('cTask').addEventListener('click', function () { $('dTask').close(); });
 
$('delTask').addEventListener('click', function () {
    if (tareaEditando) pedirEliminarTarea(tareaEditando);
});
 
$('fTask').addEventListener('submit', async function (e) {
    e.preventDefault();
    $('fErr').textContent = '';
 
    const tarea = {
        titulo: $('fTitulo').value.trim(),
        descripcion: $('fDesc').value.trim(),
        categoria_id: $('fCat').value === '' ? null : Number($('fCat').value),
        estado: $('fEstado').value,
        fecha_inicio: $('fFecha').value,
        hora_inicio: $('fHora').value,
        fecha_fin: $('fFin').value,
        hora_fin: $('fHoraFin').value
    };
 
    if (!tarea.titulo) return void ($('fErr').textContent = 'El título es obligatorio.');
    if (!tarea.descripcion) return void ($('fErr').textContent = 'La descripción es obligatoria.');
    if (!tarea.fecha_inicio) return void ($('fErr').textContent = 'Elige la fecha de inicio.');
    if (!tarea.hora_inicio) return void ($('fErr').textContent = 'Elige la hora de inicio.');
    if (!tarea.fecha_fin) return void ($('fErr').textContent = 'Elige la fecha de finalización.');
 
    if (tarea.fecha_fin < tarea.fecha_inicio) {
        $('fErr').textContent = 'La fecha de finalización no puede ser anterior a la de inicio.';
        return;
    }
 
    if (tarea.fecha_fin === tarea.fecha_inicio && tarea.hora_fin && tarea.hora_fin <= tarea.hora_inicio) {
        $('fErr').textContent = 'La hora límite debe ser posterior a la hora de inicio.';
        return;
    }
 
    const boton = e.submitter;
    if (boton) boton.disabled = true;
 
    try {
        if (tareaEditando) {
            await peticion(`${API.tareas}/${tareaEditando.id}`, 'PUT', aApi(tarea));
            toast('Evento actualizado.');
        } else {
            await peticion(API.tareas, 'POST', aApi(tarea));
            toast('Evento creado.');
        }
 
        // Saltar al día del evento para verlo de inmediato
        fechaElegida = tarea.fecha_inicio;
        const f = deISO(fechaElegida);
        anio = f.getFullYear();
        mes = f.getMonth();
 
        $('dTask').close();
        await cargarTareas();
    } catch (error) {
        $('fErr').textContent = error.message;
    } finally {
        if (boton) boton.disabled = false;
    }
});
 
// ------------------------------------------------------------
// DETALLE DE TAREA
// ------------------------------------------------------------
function agregarDetalle(dl, etiqueta, valor) {
    const dt = document.createElement('dt');
    dt.textContent = etiqueta;
    const dd = document.createElement('dd');
    dd.textContent = valor;
    dl.append(dt, dd);
}
 
function abrirDetalle(t) {
    tareaVista = t;
 
    const cat = categoriaPorId(t.categoria_id);
    const cuerpo = $('vBody');
    cuerpo.replaceChildren();
 
    $('vTitle').textContent = t.titulo;
 
    agregarDetalle(cuerpo, 'Descripción', t.descripcion || 'Sin descripción');
    agregarDetalle(cuerpo, 'Categoría', cat ? `${cat.emoji} ${cat.nombre}` : 'Sin categoría');
    agregarDetalle(cuerpo, 'Estado', ESTADO_NOMBRE[t.estado]);
    agregarDetalle(cuerpo, 'Inicio', `${fechaLegible(t.fecha_inicio)}${t.hora_inicio ? ' · ' + t.hora_inicio : ''}`);
    agregarDetalle(cuerpo, 'Fecha límite', `${fechaLegible(t.fecha_fin)}${t.hora_fin ? ' · ' + t.hora_fin : ''}`);
 
    $('dView').showModal();
}
 
$('vClose').addEventListener('click', function () { $('dView').close(); });
 
$('vEdit').addEventListener('click', function () {
    $('dView').close();
    if (tareaVista) abrirFormulario(tareaVista);
});
 
$('vDel').addEventListener('click', function () {
    if (tareaVista) pedirEliminarTarea(tareaVista);
});
 
// ------------------------------------------------------------
// ELIMINAR TAREA
// ------------------------------------------------------------
function pedirEliminarTarea(t) {
    tareaPorEliminar = t;
    $('delTMsg').textContent = `¿Eliminar "${t.titulo}"? Esta acción no se puede deshacer.`;
 
    $('dView').close();
    $('dTask').close();
    $('dDelT').showModal();
}
 
$('cDelT').addEventListener('click', function () { $('dDelT').close(); });
 
$('fDelT').addEventListener('submit', async function (e) {
    e.preventDefault();
 
    if (!tareaPorEliminar) return;
 
    try {
        await peticion(`${API.tareas}/${tareaPorEliminar.id}`, 'DELETE');
        $('dDelT').close();
        toast('Evento eliminado.');
        tareaPorEliminar = null;
        await cargarTareas();
    } catch (error) {
        toast(error.message);
    }
});
 
// ------------------------------------------------------------
// MARCAR COMO COMPLETADA (checkbox de la lista)
// ------------------------------------------------------------
async function alternarCompletada(t, completada) {
    const actualizada = { ...t, estado: completada ? 'completada' : 'pendiente' };
 
    try {
        await peticion(`${API.tareas}/${t.id}`, 'PUT', aApi(actualizada));
        toast(completada ? '¡Evento completado! +10 XP ⭐' : 'Evento marcado como pendiente.');
    } catch (error) {
        toast(error.message);
    }
 
    await cargarTareas();
}
 
// ------------------------------------------------------------
// CONFIGURACIÓN: DATOS, TEMA, TAMAÑO DE LETRA, FOTO
// ------------------------------------------------------------
const usuario = window.PLANIFICADOR_USER || {};
const raiz = document.documentElement;
 
function marcarSegmento(contenedor, valor) {
    contenedor.querySelectorAll('button[data-v]').forEach(function (b) {
        const activo = b.dataset.v === valor;
        b.classList.toggle('on', activo);
        b.setAttribute('aria-pressed', String(activo));
    });
}
 
function aplicarTema(valor) {
    if (valor === 'light' || valor === 'dark') raiz.setAttribute('data-theme', valor);
    else raiz.removeAttribute('data-theme');   // "system": decide el navegador
 
    marcarSegmento($('segTheme'), valor);
}
 
function aplicarTamano(valor) {
    if (valor === 'sm' || valor === 'lg') raiz.setAttribute('data-fs', valor);
    else raiz.removeAttribute('data-fs');      // "md": tamaño normal
 
    marcarSegmento($('segFs'), valor);
}
 
const claveFoto = `planificador_foto_${usuario.id ?? 'u'}`;
 
function aplicarFoto() {
    const foto = leerLocal(claveFoto);
 
    if (foto) {
        botonPerfil.style.backgroundImage = `url("${foto}")`;
        botonPerfil.style.backgroundSize = 'cover';
        botonPerfil.style.backgroundPosition = 'center';
        botonPerfil.textContent = '';
        botonPerfil.setAttribute('aria-label', 'Perfil');
    } else {
        botonPerfil.style.backgroundImage = '';
        botonPerfil.textContent = 'Perfil';
    }
}
 
function abrirConfiguracion() {
    $('sName').value = usuario.name ?? '';
    $('sMail').value = usuario.email ?? '';
    $('sErr').textContent = '';
    $('setHint').textContent = 'Estos datos pertenecen a tu cuenta.';
    $('dSet').showModal();
}
 
document.querySelectorAll('#segTheme button[data-v]').forEach(function (b) {
    b.addEventListener('click', function () {
        guardarLocal('planificador_tema', b.dataset.v);
        aplicarTema(b.dataset.v);
    });
});
 
document.querySelectorAll('#segFs button[data-v]').forEach(function (b) {
    b.addEventListener('click', function () {
        guardarLocal('planificador_fs', b.dataset.v);
        aplicarTamano(b.dataset.v);
    });
});
 
$('sSave').addEventListener('click', async function () {
    $('sErr').textContent = '';
 
    const name = $('sName').value.trim();
    const email = $('sMail').value.trim();
 
    if (!name) return void ($('sErr').textContent = 'El nombre no puede estar vacío.');
    if (!/^\S+@\S+\.\S+$/.test(email)) return void ($('sErr').textContent = 'Escribe un correo válido.');
 
    $('sSave').disabled = true;
 
    try {
        await peticion(API.perfil, 'PUT', { name: name, email: email });
 
        usuario.name = name;
        usuario.email = email;
        $('uName').textContent = name;
        $('uMail').textContent = email;
 
        toast('Datos actualizados.');
    } catch (error) {
        $('sErr').textContent = error.message;
    } finally {
        $('sSave').disabled = false;
    }
});
 
$('sPhoto').addEventListener('change', function () {
    const archivo = this.files[0];
    if (!archivo) return;
 
    if (archivo.size > 500 * 1024) {
        toast('La imagen es muy pesada (máximo 500 KB).');
        this.value = '';
        return;
    }
 
    const lector = new FileReader();
    lector.onload = function () {
        guardarLocal(claveFoto, String(lector.result));
        aplicarFoto();
        toast('Foto actualizada.');
    };
    lector.readAsDataURL(archivo);
});
 
$('sPhotoDel').addEventListener('click', function () {
    guardarLocal(claveFoto, null);
    $('sPhoto').value = '';
    aplicarFoto();
});
 
$('sClose').addEventListener('click', function () { $('dSet').close(); });
 
// ------------------------------------------------------------
// INICIO
// ------------------------------------------------------------
aplicarTema(leerLocal('planificador_tema') || 'system');
aplicarTamano(leerLocal('planificador_fs') || 'md');
aplicarFoto();
construirMenuPerfil();
renderizarTodo();
 
cargarCategorias().then(cargarTareas);