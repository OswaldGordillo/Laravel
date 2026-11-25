const $=s=>document.querySelector(s);
const pad=n=>String(n).padStart(2,'0');
function toast(msg,type){
  const t=document.createElement('div');t.className='toast'+(type==='err'?' err':type==='info'?' info':'');
  const i=document.createElement('b');i.textContent=type==='err'?'!':type==='info'?'i':'✓';
  const s=document.createElement('span');s.textContent=msg;t.append(i,s);
  const box=$('#toasts');box.append(t);try{box.hidePopover()}catch(e){}try{box.showPopover()}catch(e){}
  while(box.children.length>3)box.firstChild.remove();
  setTimeout(()=>{t.remove();if(!box.children.length){try{box.hidePopover()}catch(e){}}},type==='err'?5000:3200);
}
const key=d=>d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate());
const parse=k=>{const [y,m,d]=k.split('-').map(Number);return new Date(y,m-1,d)};
const today=new Date(), todayK=key(today);
const MESES=['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
const fmt12=t=>{const [h,m]=t.split(':').map(Number);return (h%12||12)+':'+pad(m)+' '+(h<12?'a. m.':'p. m.')};

let UKEY='planificador_invitado';
let S;
const seed=()=>({cats:[{id:'ev',name:'Eventos',color:'#ffbe3d'},{id:'re',name:'Reuniones',color:'#ff7a8a'},{id:'tr',name:'Trabajos',color:'#3cc9d9'}],
 tasks:[
 {id:1,title:'Crear wireframe de la página principal para el planificador semanal.',cat:'tr',date:todayK,time:'12:00',done:false},
 {id:2,title:'Ir a una cita médica de control con el otorrinolaringólogo',cat:'ev',date:todayK,time:'14:00',done:false},
 {id:3,title:'Reunión con equipo para definir Sprint 2 del planificador de tareas',cat:'re',date:todayK,time:'18:00',done:false}],
 next:4});
const lsGet=(k,d)=>{try{const v=localStorage.getItem(k);return v?JSON.parse(v):d}catch(e){return d}};
const lsSet=(k,v)=>{try{localStorage.setItem(k,JSON.stringify(v));return true}catch(e){return false}};
function loadState(){S=lsGet(UKEY,null)||(UKEY==='planificador_invitado'?lsGet('planificador',null):null);if(!S||!S.cats)S=seed()}
let ACC=lsGet('planificador_cuentas',{users:[],current:null});
if(!ACC.users.some(u=>u.id===ACC.current))ACC.current=null;
UKEY=ACC.current?'planificador_'+ACC.current:'planificador_invitado';
loadState();
let saveWarned=false;
const save=()=>{try{localStorage.setItem(UKEY,JSON.stringify(S))}catch(e){if(!saveWarned){saveWarned=true;toast('No se pudieron guardar los cambios en este navegador.','err')}}};

let sel=todayK, view=new Date(today.getFullYear(),today.getMonth(),1), filter=null, editing=null;
const cat=id=>S.cats.find(c=>c.id===id)||{id:'',name:'Sin categoría',color:'#a9b0dd'};
const dayTasks=k=>S.tasks.filter(t=>t.date===k&&(!filter||t.cat===filter)).sort((a,b)=>a.time.localeCompare(b.time));

function renderCal(){
  $('#calTitle').textContent=MESES[view.getMonth()]+' '+view.getFullYear();
  $('#mesAnio').textContent=MESES[today.getMonth()]+' '+today.getFullYear();
  const g=$('#cal');g.innerHTML='';
  'DLMMJVS'.split('').forEach(l=>{const d=document.createElement('div');d.className='dow';d.textContent=l;g.append(d)});
  const start=new Date(view.getFullYear(),view.getMonth(),1-view.getDay());
  for(let i=0;i<42;i++){
    const d=new Date(start.getFullYear(),start.getMonth(),start.getDate()+i),k=key(d);
    const b=document.createElement('button');
    b.className='day'+(d.getMonth()!==view.getMonth()?' out':'')+(k===todayK?' today':'')+(k===sel?' sel':'')+(k<todayK?' past':'')+(S.tasks.some(t=>t.date===k)?' has':'');
    b.textContent=d.getDate();
    b.setAttribute('aria-label',d.getDate()+' de '+MESES[d.getMonth()]);
    b.onclick=()=>{sel=k;if(d.getMonth()!==view.getMonth())view=new Date(d.getFullYear(),d.getMonth(),1);renderAll()};
    g.append(b);
  }
}
function renderCats(){
  const c=$('#cats');c.innerHTML='';if(!S.cats.length)c.innerHTML='<p class="empty" style="padding:8px 0;text-align:left">Sin categorías. Agrega una nueva abajo.</p>';
  S.cats.forEach(x=>{
    const n=S.tasks.filter(t=>t.cat===x.id&&t.date===sel).length;
    const b=document.createElement('button');b.className='cat';b.style.setProperty('--c',x.color);
    b.setAttribute('aria-pressed',filter===x.id);
    b.innerHTML='<span class="dot"></span><b></b><small>'+n+'</small>';
    b.querySelector('b').textContent=x.name;
    b.title='Filtrar por '+x.name;
    b.onclick=()=>{filter=filter===x.id?null:x.id;renderAll()};
    const r=document.createElement('div');r.className='catrow';
    const del=document.createElement('button');del.className='catdel';del.textContent='×';del.setAttribute('aria-label','Eliminar categoría '+x.name);del.title='Eliminar categoría';
    del.onclick=()=>askDelCat(x);
    r.append(b,del);c.append(r);
  });
}
function renderTasks(){
  const d=parse(sel);
  $('#selLabel').textContent=d.toLocaleDateString('es-CO',{weekday:'long',day:'numeric',month:'long'})+(filter?' · '+cat(filter).name:'');
  const ul=$('#tasks');ul.innerHTML='';
  const list=dayTasks(sel);
  if(!list.length){ul.innerHTML='<li class="empty">No hay tareas para este día. Agrega la primera con el botón de abajo.</li>';return}
  list.forEach(t=>{
    const c=cat(t.cat),li=document.createElement('li');
    li.className='task'+(t.done?' done':'');li.style.setProperty('--c',c.color);
    li.innerHTML='<button class="check" aria-label="Marcar como hecha">'+(t.done?'✓':'')+'</button><div><div class="t"></div><div class="row2" style="margin-top:6px"><span class="chip"></span><span class="time"></span></div></div><span></span><button class="ic" aria-label="Editar">✎</button>';
    li.querySelector('.t').textContent=t.title;
    li.querySelector('.chip').textContent=c.name;
    li.querySelector('.time').textContent=fmt12(t.time);
    li.querySelector('.check').onclick=()=>{t.done=!t.done;save();renderAll();if(t.done)toast('¡Tarea completada!')};
    li.querySelector('.ic').onclick=()=>openTask(t);
    ul.append(li);
  });
}
function renderTl(){
  const o=$('#tl');o.innerHTML='';
  const list=dayTasks(sel);
  if(!list.length){o.innerHTML='<li class="empty" style="padding-left:0;list-style:none">Tu línea de tiempo está libre.</li>';return}
  list.forEach(t=>{
    const li=document.createElement('li');li.style.setProperty('--c',cat(t.cat).color);
    li.innerHTML='<div class="h"></div><div class="box'+(t.done?' done':'')+'"></div>';
    li.querySelector('.h').textContent=fmt12(t.time);
    li.querySelector('.box').textContent=t.title;
    o.append(li);
  });
}
function renderAll(){
  $('#hoy').textContent=today.toLocaleDateString('es-CO',{weekday:'long',day:'numeric',month:'long',year:'numeric'});
  renderCal();renderCats();renderTasks();renderTl();save();
}

function fillCats(v){$('#fCat').innerHTML='';if(!S.cats.length){$('#fCat').innerHTML='<option value="">Sin categoría</option>';return}S.cats.forEach(c=>{const o=document.createElement('option');o.value=c.id;o.textContent=c.name;$('#fCat').append(o)});if(v)$('#fCat').value=v}
function openTask(t){
  editing=t||null;fillCats(t?t.cat:(filter||(S.cats[0]&&S.cats[0].id)));
  $('#dTitle').textContent=t?'Editar evento':'Nuevo evento';
  $('#fTitulo').value=t?t.title:'';$('#fFecha').value=t?t.date:(sel<todayK?todayK:sel);$('#fHora').value=t?t.time:'09:00';
  $('#fFecha').min=(t&&t.date<todayK)?'':todayK;$('#fErr').textContent='';
  $('#delTask').hidden=!t;$('#dTask').showModal();$('#fTitulo').focus();
}
$('#addTask').onclick=()=>openTask(null);
$('#cTask').onclick=()=>$('#dTask').close();
$('#delTask').onclick=()=>{S.tasks=S.tasks.filter(x=>x!==editing);$('#dTask').close();renderAll();toast('Evento eliminado.')};
$('#fTask').addEventListener('submit',e=>{e.preventDefault();
  const data={title:$('#fTitulo').value.trim(),cat:$('#fCat').value,date:$('#fFecha').value,time:$('#fHora').value};
  const err=m=>{$('#fErr').textContent=m};
  if(!data.title)return err('Escribe un título para el evento.');
  if(!data.date||!data.time)return err('Elige la fecha y la hora del evento.');
  const changed=!editing||editing.date!==data.date||editing.time!==data.time;
  if(changed&&new Date(data.date+'T'+data.time)<new Date())return err(data.date<todayK?'No puedes crear eventos en fechas pasadas.':'Esa hora de hoy ya pasó. Elige una hora posterior.');
  const was=!!editing;if(editing)Object.assign(editing,data);else S.tasks.push({id:S.next++,done:false,...data});
  sel=data.date;view=new Date(parse(sel).getFullYear(),parse(sel).getMonth(),1);$('#dTask').close();toast(was?'Evento actualizado.':'Evento creado.');
  renderAll();
});
$('#addCat').onclick=()=>{$('#cName').value='';$('#cErr').textContent='';$('#dCat').showModal();$('#cName').focus()};
$('#cCat').onclick=()=>$('#dCat').close();
$('#fCatForm').addEventListener('submit',e=>{e.preventDefault();
  const n=$('#cName').value.trim(),err=m=>{$('#cErr').textContent=m};
  if(!n)return err('Escribe un nombre para la categoría.');
  if(S.cats.some(c=>c.name.toLowerCase()===n.toLowerCase()))return err('Ya existe una categoría con ese nombre.');
  S.cats.push({id:'c'+Date.now(),name:n,color:$('#cColor').value});$('#dCat').close();renderAll();toast('Categoría “'+n+'” creada.');
});
let delCat=null;
function askDelCat(c){
  delCat=c;const rest=S.cats.filter(x=>x.id!==c.id),n=S.tasks.filter(t=>t.cat===c.id).length;
  $('#delMsg').textContent='¿Eliminar la categoría “'+c.name+'”?'+(n?' Sus '+n+(n===1?' tarea pasará':' tareas pasarán')+(rest.length?' a “'+rest[0].name+'”.':' a “Sin categoría”.'):'');
  $('#dDel').showModal();
}
$('#cDel').onclick=()=>$('#dDel').close();
$('#fDel').addEventListener('submit',()=>{
  const rest=S.cats.filter(x=>x.id!==delCat.id);
  S.tasks.forEach(t=>{if(t.cat===delCat.id)t.cat=rest.length?rest[0].id:''});
  S.cats=rest;if(filter===delCat.id)filter=null;renderAll();toast('Categoría “'+delCat.name+'” eliminada.');
});
const pfBtn=$('#pfBtn'),pfMenu=$('#pfMenu');
const pfSet=o=>{pfMenu.hidden=!o;pfBtn.setAttribute('aria-expanded',o)};
pfBtn.onclick=e=>{e.stopPropagation();pfSet(pfMenu.hidden)};
document.addEventListener('click',e=>{if(!pfMenu.contains(e.target))pfSet(false)});
document.addEventListener('keydown',e=>{if(e.key==='Escape')pfSet(false)});

/* ---- Perfil y configuración ---- */
const PREFS=Object.assign({theme:'system',fs:'md'},lsGet('planificador_prefs',{}));
function applyPrefs(){
  const r=document.documentElement;
  if(PREFS.theme==='system')r.removeAttribute('data-theme');else r.setAttribute('data-theme',PREFS.theme);
  r.setAttribute('data-fs',PREFS.fs);
  document.querySelectorAll('#segTheme button').forEach(b=>b.setAttribute('aria-pressed',b.dataset.v===PREFS.theme));
  document.querySelectorAll('#segFs button').forEach(b=>b.setAttribute('aria-pressed',b.dataset.v===PREFS.fs));
}
const user=()=>ACC.users.find(u=>u.id===ACC.current)||null;
const saveAcc=()=>{if(!lsSet('planificador_cuentas',ACC))toast('No se pudieron guardar los cambios en este navegador.','err')};
const hash=async t=>{
  if(!(window.crypto&&crypto.subtle))return btoa(unescape(encodeURIComponent(t)));
  const b=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(t));
  return [...new Uint8Array(b)].map(x=>x.toString(16).padStart(2,'0')).join('');
};
function switchTo(id){
  ACC.current=id;saveAcc();
  UKEY=id?'planificador_'+id:'planificador_invitado';
  loadState();filter=null;sel=todayK;view=new Date(today.getFullYear(),today.getMonth(),1);
  renderAll();renderMenu();
}
function logout(){switchTo(null);toast('Sesión cerrada correctamente.')}
function renderMenu(){
  const u=user(),b=$('#pfBtn'),m=$('#menuItems');
  $('#uSmall').textContent=u?'Sesión iniciada como':'Sin sesión iniciada';
  $('#uName').textContent=u?u.name:'Invitado';$('#uMail').textContent=u?u.email:'';
  b.classList.toggle('has-img',!!(u&&u.photo));
  b.style.backgroundImage=(u&&u.photo)?'url('+u.photo+')':'';
  b.textContent=u?(u.photo?'':u.name.trim().charAt(0).toUpperCase()):'Perfil';
  b.setAttribute('aria-label',u?'Perfil de '+u.name:'Perfil');
  m.innerHTML='';
  const items=u?[['Configuración',openSet],['Cambiar cuenta',openAcc],['Cerrar sesión',logout,1]]:[['Iniciar sesión',()=>openAuth('login')],['Registrarse',()=>openAuth('register')],['Cambiar cuenta',openAcc],['Configuración',openSet]];
  items.forEach(([t,fn,dg])=>{const x=document.createElement('button');x.className='mi'+(dg?' dg':'');x.textContent=t;x.onclick=()=>{pfSet(false);fn()};m.append(x)});
}
let aMode='login';
function openAuth(m){
  aMode=m;const reg=m==='register';
  $('#aTitle').textContent=reg?'Crear cuenta':'Iniciar sesión';
  $('#lName').hidden=!reg;$('#lPass2').hidden=!reg;
  $('#aGo').textContent=reg?'Registrarme':'Entrar';
  $('#aSwap').textContent=reg?'¿Ya tienes cuenta? Inicia sesión':'¿No tienes cuenta? Regístrate';
  $('#aPass').autocomplete=reg?'new-password':'current-password';
  ['#aName','#aMail','#aPass','#aPass2'].forEach(s=>$(s).value='');$('#aErr').textContent='';
  if(!$('#dAuth').open)$('#dAuth').showModal();
  $(reg?'#aName':'#aMail').focus();
}
$('#aSwap').onclick=()=>openAuth(aMode==='login'?'register':'login');
$('#aCancel').onclick=()=>$('#dAuth').close();
$('#fAuth').addEventListener('submit',async e=>{
  e.preventDefault();const err=m=>{$('#aErr').textContent=m};
  const name=$('#aName').value.trim(),mail=$('#aMail').value.trim().toLowerCase(),pass=$('#aPass').value;
  if(!/^\S+@\S+\.\S+$/.test(mail))return err('Escribe un correo válido.');
  if(aMode==='register'){
    if(!name)return err('Escribe tu nombre.');
    if(pass.length<6)return err('La contraseña debe tener al menos 6 caracteres.');
    if(pass!==$('#aPass2').value)return err('Las contraseñas no coinciden.');
    if(ACC.users.some(u=>u.email===mail))return err('Ya existe una cuenta con ese correo.');
    const id='u'+Date.now();
    ACC.users.push({id,name,email:mail,pass:await hash(id+':'+pass),photo:''});
    switchTo(id);$('#dAuth').close();toast('Cuenta creada. ¡Bienvenido, '+name+'!');
  }else{
    if(!pass)return err('Escribe tu contraseña.');
    const u=ACC.users.find(x=>x.email===mail);
    if(!u||u.pass!==await hash(u.id+':'+pass))return err('Correo o contraseña incorrectos.');
    switchTo(u.id);$('#dAuth').close();toast('Sesión iniciada. ¡Hola, '+u.name+'!');
  }
});
function openAcc(){
  const l=$('#accList');l.innerHTML='';
  if(!ACC.users.length)l.innerHTML='<p class="sm">Aún no hay cuentas guardadas en este navegador.</p>';
  ACC.users.forEach(u=>{
    const b=document.createElement('button');b.type='button';b.className='mi';
    b.textContent=u.name+' · '+u.email+(u.id===ACC.current?' (actual)':'');
    b.onclick=()=>{$('#dAcc').close();if(u.id!==ACC.current){switchTo(u.id);toast('Cambiaste a la cuenta de '+u.name+'.')}};
    l.append(b);
  });
  $('#dAcc').showModal();
}
$('#accClose').onclick=()=>$('#dAcc').close();
$('#accAdd').onclick=()=>{$('#dAcc').close();openAuth('login')};
$('#fAcc').addEventListener('submit',e=>e.preventDefault());
function openSet(){
  const u=user();
  ['#sName','#sMail','#sSave','#sPhoto','#sPhotoDel'].forEach(s=>{$(s).disabled=!u});
  $('#sName').value=u?u.name:'';$('#sMail').value=u?u.email:'';$('#sErr').textContent='';$('#sPhoto').value='';
  $('#setHint').textContent=u?'':'Inicia sesión para editar tus datos y tu foto. El modo y el tamaño de letra sí puedes cambiarlos ahora.';
  applyPrefs();$('#dSet').showModal();
}
$('#sClose').onclick=()=>$('#dSet').close();
$('#fSet').addEventListener('submit',e=>e.preventDefault());
$('#sSave').onclick=()=>{
  const u=user(),name=$('#sName').value.trim(),mail=$('#sMail').value.trim().toLowerCase(),err=m=>{$('#sErr').textContent=m};
  if(!name)return err('Escribe tu nombre.');
  if(!/^\S+@\S+\.\S+$/.test(mail))return err('Escribe un correo válido.');
  if(ACC.users.some(x=>x.id!==u.id&&x.email===mail))return err('Ese correo ya lo usa otra cuenta.');
  $('#sErr').textContent='';u.name=name;u.email=mail;saveAcc();renderMenu();toast('Datos actualizados.');
};
document.querySelectorAll('#segTheme button').forEach(b=>b.onclick=()=>{PREFS.theme=b.dataset.v;lsSet('planificador_prefs',PREFS);applyPrefs();toast('Modo '+b.textContent.toLowerCase()+' activado.')});
document.querySelectorAll('#segFs button').forEach(b=>b.onclick=()=>{PREFS.fs=b.dataset.v;lsSet('planificador_prefs',PREFS);applyPrefs();toast('Tamaño de letra: '+b.textContent.toLowerCase()+'.')});
$('#sPhoto').onchange=e=>{
  const f=e.target.files[0];if(!f)return;
  if(!f.type.startsWith('image/'))return toast('El archivo debe ser una imagen.','err');
  if(f.size>5*1024*1024)return toast('La imagen es muy pesada (máximo 5 MB).','err');
  const img=new Image(),url=URL.createObjectURL(f);
  img.onload=()=>{
    const c=document.createElement('canvas');c.width=c.height=160;const x=c.getContext('2d'),s=Math.min(img.width,img.height);
    x.drawImage(img,(img.width-s)/2,(img.height-s)/2,s,s,0,0,160,160);URL.revokeObjectURL(url);
    const u=user();u.photo=c.toDataURL('image/jpeg',.85);saveAcc();renderMenu();toast('Foto de perfil actualizada.');
  };
  img.onerror=()=>{URL.revokeObjectURL(url);toast('No se pudo leer la imagen.','err')};
  img.src=url;
};
$('#sPhotoDel').onclick=()=>{const u=user();if(!u.photo)return toast('No tienes una foto para quitar.','err');u.photo='';saveAcc();renderMenu();$('#sPhoto').value='';toast('Foto eliminada.')};
applyPrefs();renderMenu();
$('#prev').onclick=()=>{view=new Date(view.getFullYear(),view.getMonth()-1,1);renderCal()};
$('#next').onclick=()=>{view=new Date(view.getFullYear(),view.getMonth()+1,1);renderCal()};
renderAll();
