/**
 * Controlador de la vista privada: Consejos y noticias (Administrador)
 * Archivo HTML: pages/private/admin/consejos.html
 */
(function inicializarAdminConsejos() {
  'use strict';

  const UI = window.MedicDateUI;
  const Service = window.ConsejosService;

  let listaPublicaciones = [];
  let idPendienteEliminar = null;

  function fechaHoyIso() {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  }

  function badgeTipo(tipo) {
    const esNoticia = String(tipo || '').toLowerCase() === 'noticia';
    const cls = esNoticia ? 'b-ok' : 'b-azul';
    const texto = esNoticia ? 'Noticia' : 'Consejo';
    return `<span class="badge ${cls}">${UI.esc(texto)}</span>`;
  }

  function badgePublicada(publicada) {
    if (publicada) {
      return '<span class="badge b-ok">Publicada</span>';
    }
    return '<span class="badge b-gris">Oculta</span>';
  }

  function recortarTexto(texto, limite) {
    const limpio = String(texto ?? '');
    if (limpio.length > limite) {
      return limpio.slice(0, limite) + '…';
    }
    return limpio;
  }

  function renderTabla(publicaciones) {
    const tbody = document.getElementById('tbodyConsejos');
    const vacio = document.getElementById('estadoVacioConsejos');
    const contador = document.getElementById('contadorPublicaciones');

    const total = Array.isArray(publicaciones) ? publicaciones.length : 0;
    contador.textContent = `${total} ${total === 1 ? 'registro' : 'registros'}`;

    if (total === 0) {
      tbody.innerHTML = '';
      vacio.classList.remove('oculto');
      return;
    }

    vacio.classList.add('oculto');
    let html = '';
    for (let i = 0; i < publicaciones.length; i++) {
      const r = publicaciones[i];
      html += `
        <tr>
          <td>${badgeTipo(r.tipo)}</td>
          <td>${UI.esc(recortarTexto(r.titulo, 70))}</td>
          <td>${UI.fechaCorta(r.fecha)}</td>
          <td>${badgePublicada(r.publicada)}</td>
          <td class="acc">
            <button type="button" class="btn btn-o btn-s" data-editar-consejo="${r.id_contenido}">Editar</button>
            <button type="button" class="btn btn-r btn-s" data-eliminar-consejo="${r.id_contenido}">Eliminar</button>
          </td>
        </tr>
      `;
    }
    tbody.innerHTML = html;
  }

  async function cargarPublicaciones() {
    try {
      const data = await Service.obtenerConsejosAdmin();
      if (data.usuario && data.usuario.nombre) {
        document.getElementById('topbarUsuario').textContent = `${data.usuario.nombre} · Administrador`;
        document.getElementById('topbarAvatar').textContent = UI.iniciales(data.usuario.nombre);
      }
      listaPublicaciones = data.publicaciones || [];
      renderTabla(listaPublicaciones);
    } catch (error) {
      UI.manejarErrorApi(error, 'No se pudieron cargar las publicaciones.');
    }
  }

  function mostrarErrorFormulario(mensaje) {
    const el = document.getElementById('errorModalConsejo');
    el.textContent = mensaje;
    el.style.display = 'block';
  }

  function ocultarErrorFormulario() {
    const el = document.getElementById('errorModalConsejo');
    el.textContent = '';
    el.style.display = 'none';
  }

  function abrirModalFormulario(idContenido) {
    ocultarErrorFormulario();
    let registro = null;

    if (idContenido) {
      for (let i = 0; i < listaPublicaciones.length; i++) {
        if (Number(listaPublicaciones[i].id_contenido) === Number(idContenido)) {
          registro = listaPublicaciones[i];
          break;
        }
      }
    }

    document.getElementById('tituloModalConsejo').textContent = registro
      ? 'Editar publicación'
      : 'Agregar publicación';

    document.getElementById('f_id_contenido').value = registro ? registro.id_contenido : 0;
    document.getElementById('f_tipo').value = registro ? registro.tipo : '';
    document.getElementById('f_titulo').value = registro ? registro.titulo : '';
    document.getElementById('f_resumen').value = registro ? registro.resumen : '';
    document.getElementById('f_contenido').value = registro ? registro.contenido : '';
    document.getElementById('f_fecha').value = registro && registro.fecha ? registro.fecha : fechaHoyIso();
    document.getElementById('f_publicada').checked = registro ? Boolean(registro.publicada) : true;

    document.getElementById('modalFormularioConsejo').classList.add('on');
  }

  function cerrarModalFormulario() {
    document.getElementById('modalFormularioConsejo').classList.remove('on');
  }

  async function manejarGuardarFormulario(evento) {
    evento.preventDefault();
    ocultarErrorFormulario();

    const idContenido = Number(document.getElementById('f_id_contenido').value) || 0;
    const tipo = document.getElementById('f_tipo').value.trim();
    const titulo = document.getElementById('f_titulo').value.trim();
    const resumen = document.getElementById('f_resumen').value.trim();
    const contenido = document.getElementById('f_contenido').value.trim();
    const fecha = document.getElementById('f_fecha').value.trim();
    const publicada = document.getElementById('f_publicada').checked;

    if (!tipo) {
      mostrarErrorFormulario('Completa el campo: Tipo.');
      return;
    }
    if (!titulo) {
      mostrarErrorFormulario('Completa el campo: Título.');
      return;
    }
    if (!resumen) {
      mostrarErrorFormulario('Completa el campo: Resumen.');
      return;
    }
    if (!contenido) {
      mostrarErrorFormulario('Completa el campo: Contenido.');
      return;
    }
    if (!fecha) {
      mostrarErrorFormulario('Completa el campo: Fecha.');
      return;
    }

    try {
      const resp = await Service.guardarConsejoAdmin({
        id_contenido: idContenido,
        tipo,
        titulo,
        resumen,
        contenido,
        fecha,
        publicada
      });
      cerrarModalFormulario();
      UI.toast(resp.mensaje || (idContenido ? 'Cambios guardados.' : 'Registro agregado.'));
      await cargarPublicaciones();
    } catch (error) {
      if (error && error.status === 422 && error.message) {
        mostrarErrorFormulario(error.message);
        return;
      }
      UI.manejarErrorApi(error, 'No se pudo guardar la publicación.');
    }
  }

  function abrirModalEliminar(idContenido) {
    let registro = null;
    for (let i = 0; i < listaPublicaciones.length; i++) {
      if (Number(listaPublicaciones[i].id_contenido) === Number(idContenido)) {
        registro = listaPublicaciones[i];
        break;
      }
    }
    if (!registro) return;

    idPendienteEliminar = registro.id_contenido;
    document.getElementById('nombreEliminarConsejo').textContent = registro.titulo;
    document.getElementById('modalEliminarConsejo').classList.add('on');
  }

  function cerrarModalEliminar() {
    idPendienteEliminar = null;
    document.getElementById('modalEliminarConsejo').classList.remove('on');
  }

  async function confirmarEliminar() {
    if (!idPendienteEliminar) return;
    const id = idPendienteEliminar;

    try {
      const resp = await Service.eliminarConsejoAdmin(id);
      cerrarModalEliminar();
      UI.toast(resp.mensaje || 'Registro eliminado.');
      await cargarPublicaciones();
    } catch (error) {
      cerrarModalEliminar();
      UI.manejarErrorApi(error, 'No se pudo eliminar la publicación.');
    }
  }

  function manejarClickTabla(evento) {
    const btnEditar = evento.target.closest('[data-editar-consejo]');
    if (btnEditar) {
      abrirModalFormulario(Number(btnEditar.dataset.editarConsejo));
      return;
    }

    const btnEliminar = evento.target.closest('[data-eliminar-consejo]');
    if (btnEliminar) {
      abrirModalEliminar(Number(btnEliminar.dataset.eliminarConsejo));
    }
  }

  function manejarClickBackdrop(evento) {
    if (evento.target === this) {
      this.classList.remove('on');
    }
  }

  async function iniciarVista() {
    const sesion = await UI.inicializarLayoutPrivado({ rol: 'administrador', navActivo: 'consejos' });
    if (!sesion) return;

    document.getElementById('btnAgregarPublicacion').addEventListener('click', function onClickAgregar() {
      abrirModalFormulario(0);
    });
    document.getElementById('btnCancelarModalConsejo').addEventListener('click', cerrarModalFormulario);
    document.getElementById('formConsejo').addEventListener('submit', manejarGuardarFormulario);
    document.getElementById('tbodyConsejos').addEventListener('click', manejarClickTabla);

    document.getElementById('btnCancelarEliminarConsejo').addEventListener('click', cerrarModalEliminar);
    document.getElementById('btnConfirmarEliminarConsejo').addEventListener('click', confirmarEliminar);

    document.getElementById('modalFormularioConsejo').addEventListener('mousedown', manejarClickBackdrop);
    document.getElementById('modalEliminarConsejo').addEventListener('mousedown', manejarClickBackdrop);

    await cargarPublicaciones();
  }

  document.addEventListener('DOMContentLoaded', iniciarVista);
})();
