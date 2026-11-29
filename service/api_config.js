/**
 * Configuración centralizada de APIs web conectada directamente a:
 *   https://medicdate.innego.net/web/apis/medicdate
 * Autenticación estricta mediante Authorization: Bearer <token> y sincronización
 * de sesión persistente en cookie first-party a través de sesion_bridge.php.
 */
(function (global) {
  'use strict';

  const DEFAULT_API_BASE = 'https://medicdate.innego.net/web/apis/medicdate';
  const CLAVE_SESION = 'usuario';

  let perfilActual = null;

  function obtenerApiBase() {
    if (global.MEDICDATE_API_BASE) {
      return String(global.MEDICDATE_API_BASE).replace(/\/+$/, '');
    }
    return DEFAULT_API_BASE;
  }

  function obtenerRutaBridge() {
    const ruta = String((global.location && global.location.pathname) || '').replace(/\\/g, '/');
    if (ruta.includes('/pages/private/')) {
      return '../../public/sesion_bridge.php';
    }
    if (ruta.includes('/pages/public/')) {
      return './sesion_bridge.php';
    }
    return 'pages/public/sesion_bridge.php';
  }

  function normalizarSesion(datos) {
    if (!datos || typeof datos !== 'object') {
      return null;
    }

    const origenUsuario = (datos.usuario && typeof datos.usuario === 'object')
      ? datos.usuario
      : datos;
    const origenSesion = (datos.sesion && typeof datos.sesion === 'object')
      ? datos.sesion
      : {};

    const idUsuario = Number(origenUsuario.id_usuario ?? datos.id_usuario);
    const rolCrudo = origenUsuario.rol ?? datos.rol ??
      (Array.isArray(origenUsuario.roles) ? origenUsuario.roles[0] : (Array.isArray(datos.roles) ? datos.roles[0] : ''));
    const rol = String(rolCrudo || '')
      .trim()
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '');

    const tokenCrudo = origenUsuario.token || origenSesion.token || datos.token || '';
    const token = typeof tokenCrudo === 'string' ? tokenCrudo.trim() : '';

    // Token obligatorio para cualquier sesión válida
    if (!Number.isInteger(idUsuario) || idUsuario <= 0 || !rol || token === '') {
      return null;
    }

    const idEmpleadoRaw = origenUsuario.id_empleado ?? datos.id_empleado;
    const idEmpleado = idEmpleadoRaw !== null && idEmpleadoRaw !== undefined && idEmpleadoRaw !== ''
      ? Number(idEmpleadoRaw)
      : null;

    const rolesOrigen = Array.isArray(origenUsuario.roles)
      ? origenUsuario.roles
      : (Array.isArray(datos.roles) ? datos.roles : []);
    const rolesNormalizados = rolesOrigen
      .map(function (r) {
        return String(r || '').trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
      })
      .filter(Boolean);
    if (rol && !rolesNormalizados.includes(rol)) {
      rolesNormalizados.unshift(rol);
    }

    return {
      id_usuario: idUsuario,
      id_empleado: Number.isInteger(idEmpleado) && idEmpleado > 0 ? idEmpleado : null,
      id_sesion: origenUsuario.id_sesion || origenSesion.id_sesion || datos.id_sesion || null,
      token,
      fecha_expiracion: origenSesion.fecha_expiracion || datos.fecha_expiracion || '',
      nombre: String(origenUsuario.nombre ?? datos.nombre ?? '').trim(),
      correo: String(origenUsuario.correo ?? datos.correo ?? '').trim().toLowerCase(),
      rol,
      roles: rolesNormalizados
    };
  }

  function validarRolSesion(sesion, rolEsperado) {
    if (!sesion) return false;
    if (!rolEsperado) return true;
    const rolRequerido = String(rolEsperado).trim().toLowerCase();
    const listaRoles = Array.isArray(sesion.roles) && sesion.roles.length > 0
      ? sesion.roles
      : [sesion.rol];
    return listaRoles.includes(rolRequerido) ||
      (rolRequerido === 'asistente' && listaRoles.includes('administrador'));
  }

  function guardarSesion(datos) {
    const sesionNormalizada = normalizarSesion(datos);
    if (!sesionNormalizada) {
      const err = new Error('Los datos de sesión recibidos no son válidos.');
      err.codigo = 'SESION_INVALIDA';
      throw err;
    }

    try {
      sessionStorage.setItem(CLAVE_SESION, JSON.stringify(sesionNormalizada));
    } catch (_) {
      const err = new Error('No se pudo guardar la sesión en el navegador.');
      err.codigo = 'ERROR_ALMACENAMIENTO';
      throw err;
    }

    try {
      localStorage.removeItem(CLAVE_SESION);
      localStorage.removeItem('medicdate_api_base');
    } catch (_) {
      // Ignorar si localStorage no está disponible
    }

    const verificada = obtenerSesion();
    if (!verificada || verificada.id_usuario !== sesionNormalizada.id_usuario || verificada.rol !== sesionNormalizada.rol) {
      const err = new Error('No se pudo verificar la sesión guardada.');
      err.codigo = 'ERROR_ALMACENAMIENTO';
      throw err;
    }

    perfilActual = { ...verificada };
    return verificada;
  }

  function obtenerSesion(rolEsperado) {
    let raw = null;
    try {
      raw = sessionStorage.getItem(CLAVE_SESION);
    } catch (_) {
      raw = null;
    }

    if (!raw) {
      return null;
    }

    let parsed = null;
    try {
      parsed = JSON.parse(raw);
    } catch (_) {
      return null;
    }

    const sesion = normalizarSesion(parsed);
    if (!sesion || !validarRolSesion(sesion, rolEsperado)) {
      return null;
    }

    return sesion;
  }

  async function sincronizarSesion(rolEsperado) {
    try {
      const resp = await fetch(obtenerRutaBridge() + '?accion=estado', {
        method: 'GET',
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' },
        cache: 'no-store'
      });

      const texto = await resp.text();
      const json = texto ? JSON.parse(texto) : null;

      if (!resp.ok || !json || json.exito === false || !json.activa) {
        limpiarSesion();
        return null;
      }

      const sesionActualizada = guardarSesion(json);
      if (!validarRolSesion(sesionActualizada, rolEsperado)) {
        return null;
      }
      return sesionActualizada;
    } catch (_) {
      // Fallback solo si ya existe una sesión válida en sessionStorage y hubo error de red temporal
      return obtenerSesion(rolEsperado);
    }
  }

  function registrarPerfilCargado(datosPerfil) {
    if (datosPerfil && typeof datosPerfil === 'object') {
      perfilActual = { ...perfilActual, ...datosPerfil };
    }
  }

  function obtenerPerfilCargado() {
    return perfilActual;
  }

  function limpiarSesion() {
    perfilActual = null;
    try {
      sessionStorage.removeItem(CLAVE_SESION);
    } catch (_) {
      // Ignorar
    }
    try {
      localStorage.removeItem(CLAVE_SESION);
      localStorage.removeItem('medicdate_api_base');
    } catch (_) {
      // Ignorar
    }
  }

  async function cerrarSesion(rutaLogin = '../../public/login.php') {
    try {
      await fetch(obtenerRutaBridge() + '?accion=logout', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json; charset=UTF-8'
        },
        body: JSON.stringify({ accion: 'logout' }),
        cache: 'no-store'
      });
    } catch (_) {
      // Continuar limpieza local incluso si falló la red
    } finally {
      limpiarSesion();
      global.location.href = rutaLogin;
    }
  }

  function construirQuery(params) {
    const qs = new URLSearchParams();
    const entradas = Object.entries(params || {});
    for (let i = 0; i < entradas.length; i++) {
      const clave = entradas[i][0];
      const valor = entradas[i][1];
      if (valor !== null && valor !== undefined && String(valor).trim() !== '') {
        qs.set(clave, String(valor).trim());
      }
    }
    const texto = qs.toString();
    return texto ? '?' + texto : '';
  }

  async function peticionApi(rutaRelativa, opciones = {}) {
    const {
      metodo = 'GET',
      params = {},
      cuerpo = null,
      sesion = null
    } = opciones;

    const base = obtenerApiBase();
    const ruta = String(rutaRelativa).replace(/^\/+/, '');
    const headers = {
      'Accept': 'application/json'
    };

    if (sesion && sesion.token) {
      headers['Authorization'] = 'Bearer ' + sesion.token;
    }

    let url = `${base}/${ruta}`;
    const fetchOpts = {
      method: metodo,
      headers,
      cache: 'no-store'
    };

    if (metodo === 'GET') {
      url += construirQuery(params);
    } else {
      headers['Content-Type'] = 'application/json; charset=UTF-8';
      fetchOpts.body = JSON.stringify({ ...params, ...(cuerpo || {}) });
    }

    const respuesta = await fetch(url, fetchOpts);
    const texto = await respuesta.text();
    let json = null;

    try {
      json = texto ? JSON.parse(texto) : {};
    } catch (_) {
      throw new Error('La API devolvió una respuesta inválida desde ' + url);
    }

    if (!respuesta.ok || (json && json.exito === false)) {
      const err = new Error((json && json.mensaje) || `Error HTTP ${respuesta.status}`);
      err.status = respuesta.status;
      err.codigo = json && json.codigo ? json.codigo : 'ERROR_API';
      err.datos = json;
      throw err;
    }

    if (json && (json.usuario || json.medico)) {
      registrarPerfilCargado(json.usuario || json.medico);
    }

    return json;
  }

  global.MedicDateApi = {
    obtenerApiBase,
    obtenerRutaBridge,
    guardarSesion,
    obtenerSesion,
    sincronizarSesion,
    registrarPerfilCargado,
    obtenerPerfilCargado,
    limpiarSesion,
    cerrarSesion,
    peticionApi
  };
})(window);
