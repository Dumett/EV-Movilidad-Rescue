/* ==========================================================================
   LÓGICA DEL MÓDULO DE AUTENTICACIÓN (js/scripts.js) - ONLINE Y OFFLINE
   ========================================================================== */

// Registra el Service Worker desde la pantalla de login
if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register('sw.js').catch(() => {});
}

// Alterna entre las pestañas Iniciar Sesión y Crear Cuenta
function cambiarModo(modo, boton) {
  document.querySelectorAll('.auth-tab').forEach(b => b.classList.remove('active'));
  boton.classList.add('active');
  document.getElementById('auth-mensaje').innerHTML = '';

  if (modo === 'login') {
    document.getElementById('form-login').classList.remove('hidden');
    document.getElementById('form-registro').classList.add('hidden');
  } else {
    document.getElementById('form-login').classList.add('hidden');
    document.getElementById('form-registro').classList.remove('hidden');
  }
}

// INICIAR SESIÓN (funciona con servidor PHP y tiene respaldo offline)
async function iniciarSesion(e) {
  e.preventDefault();
  const msg = document.getElementById('auth-mensaje');
  const correo = document.getElementById('login-correo').value.trim().toLowerCase();
  const password = document.getElementById('login-password').value;

  try {
    // 1. Intento ONLINE contra PHP/SQLite
    const res = await fetch('api/auth.php?accion=login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ correo, password })
    });
    const json = await res.json();

    if (json.ok) {
      // Guarda la sesión en localStorage para permitir acceso futuro sin internet
      localStorage.setItem('ev_sesion', JSON.stringify(json.usuario));
      msg.innerHTML = `<div class="msg-ok">${json.mensaje}. Redirigiendo...</div>`;
      window.location.href = json.destino;
    } else {
      msg.innerHTML = `<div class="msg-error">${json.error}</div>`;
    }
  } catch (err) {
    // 2. Respaldo OFFLINE (cuentas de prueba o usuario guardado localmente)
    const demo =
      (correo === 'usuario@evrescue.com' && password === 'usuario123')
        ? { nombre: 'Conductor Demo', correo, rol: 'usuario' }
        : (correo === 'tecnico@evrescue.com' && password === 'tecnico123')
        ? { nombre: 'Técnico Demo', correo, rol: 'tecnico' }
        : null;

    if (demo) {
      localStorage.setItem('ev_sesion', JSON.stringify(demo));
      msg.innerHTML = `<div class="msg-ok">Modo offline activo. Redirigiendo...</div>`;
      window.location.href = demo.rol === 'tecnico' ? 'admin/panel.html' : 'index.html';
    } else {
      msg.innerHTML = `<div class="msg-error">Sin conexión con el servidor. Verifica que PHP esté encendido o usa una cuenta de prueba.</div>`;
    }
  }
}

// REGISTRAR NUEVO USUARIO (solo disponible con conexión al servidor PHP)
async function registrarUsuario(e) {
  e.preventDefault();
  const msg = document.getElementById('auth-mensaje');
  const payload = {
    nombre: document.getElementById('reg-nombre').value.trim(),
    correo: document.getElementById('reg-correo').value.trim().toLowerCase(),
    password: document.getElementById('reg-password').value,
    rol: document.getElementById('reg-rol').value
  };

  try {
    const res = await fetch('api/auth.php?accion=registro', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const json = await res.json();

    if (json.ok) {
      msg.innerHTML = `<div class="msg-ok">${json.mensaje}</div>`;
      document.getElementById('form-registro').reset();
    } else {
      msg.innerHTML = `<div class="msg-error">${json.error}</div>`;
    }
  } catch (err) {
    msg.innerHTML = `<div class="msg-error">Error de conexión con el servidor. Se requiere internet/PHP para crear cuentas nuevas.</div>`;
  }
}