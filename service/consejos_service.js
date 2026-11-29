/**
 * Servicio del módulo Consejos y noticias (Público y Administrador)
 * Consume:
 *   - GET (consultas): consejos/consejos.php
 *   - POST (alta, edición, baja): consejos/gestionar_consejos.php
 * Utiliza la sesión existente en MedicDateApi.obtenerSesion('administrador')
 * para las operaciones privadas del administrador.
 */
(function inicializarConsejosService(global) {
  'use strict';

  function sesionAdminRequerida() {
    const sesion = global.MedicDateApi.obtenerSesion('administrador');
    if (!sesion) {
      const err = new Error('No hay una sesión activa de administrador. Inicia sesión nuevamente.');
      err.status = 401;
      err.codigo = 'SESION_REQUERIDA';
      throw err;
    }
    return sesion;
  }

  async function obtenerConsejosPublicos(tipo = '') {
    const params = { modo: 'publico' };
    if (tipo && String(tipo).toLowerCase() !== 'todos') {
      params.tipo = tipo;
    }
    return global.MedicDateApi.peticionApi('consejos/consejos.php', {
      metodo: 'GET',
      params
    });
  }

  async function obtenerDetalleConsejoPublico(idContenido) {
    return global.MedicDateApi.peticionApi('consejos/consejos.php', {
      metodo: 'GET',
      params: {
        modo: 'publico',
        id_contenido: idContenido
      }
    });
  }

  async function obtenerConsejosAdmin() {
    return global.MedicDateApi.peticionApi('consejos/consejos.php', {
      metodo: 'GET',
      sesion: sesionAdminRequerida(),
      params: { modo: 'admin' }
    });
  }

  async function obtenerDetalleConsejoAdmin(idContenido) {
    return global.MedicDateApi.peticionApi('consejos/consejos.php', {
      metodo: 'GET',
      sesion: sesionAdminRequerida(),
      params: {
        modo: 'admin',
        id_contenido: idContenido
      }
    });
  }

  async function guardarConsejoAdmin(datos) {
    return global.MedicDateApi.peticionApi('consejos/gestionar_consejos.php', {
      metodo: 'POST',
      sesion: sesionAdminRequerida(),
      cuerpo: {
        accion: 'guardar',
        id_contenido: datos.id_contenido || 0,
        tipo: datos.tipo || '',
        titulo: datos.titulo || '',
        resumen: datos.resumen || '',
        contenido: datos.contenido || '',
        fecha: datos.fecha || '',
        publicada: Boolean(datos.publicada)
      }
    });
  }

  async function eliminarConsejoAdmin(idContenido) {
    return global.MedicDateApi.peticionApi('consejos/gestionar_consejos.php', {
      metodo: 'POST',
      sesion: sesionAdminRequerida(),
      cuerpo: {
        accion: 'eliminar',
        id_contenido: idContenido
      }
    });
  }

  global.ConsejosService = {
    obtenerConsejosPublicos,
    obtenerDetalleConsejoPublico,
    obtenerConsejosAdmin,
    obtenerDetalleConsejoAdmin,
    guardarConsejoAdmin,
    eliminarConsejoAdmin
  };
})(window);
