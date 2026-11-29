/**
 * Servicio de acceso del personal
 * Autentica mediante sesion_bridge.php (puente first-party hacia apisWeb/auth/login.php)
 * para establecer la cookie persistente HttpOnly y sincronizar el estado de sesión.
 */
(function (global) {
  'use strict';

  async function iniciarSesion(correo, clave) {
    const urlBridge = global.MedicDateApi.obtenerRutaBridge() + '?accion=login';
    const resp = await fetch(urlBridge, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json; charset=UTF-8'
      },
      body: JSON.stringify({ accion: 'login', correo, clave }),
      cache: 'no-store'
    });

    const texto = await resp.text();
    let json = null;
    try {
      json = texto ? JSON.parse(texto) : {};
    } catch (_) {
      throw new Error('No se recibió una respuesta válida al iniciar sesión.');
    }

    if (!resp.ok || json.exito === false) {
      const err = new Error(json.mensaje || `Error HTTP ${resp.status}`);
      err.status = resp.status;
      err.codigo = json.codigo || 'CREDENCIALES_INVALIDAS';
      err.datos = json;
      throw err;
    }

    const sesion = global.MedicDateApi.guardarSesion(json);
    return {
      ...json,
      sesion,
      usuario: json.usuario ? { ...json.usuario, ...sesion } : sesion
    };
  }

  global.AuthService = {
    iniciarSesion
  };
})(window);
