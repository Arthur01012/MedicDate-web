/**
 * Controlador de la vista pública: Consejos de salud y noticias
 * Archivo PHP: pages/public/consejos.php
 */
(function inicializarConsejosPublico() {
  'use strict';

  const Service = window.ConsejosService;
  const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

  let todasLasPublicaciones = [];
  let filtroActual = 'Todos';

  function esc(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, function reemplazar(ch) {
      return {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      }[ch];
    });
  }

  function fechaLarga(iso) {
    if (!iso) return '—';
    const d = new Date(iso + 'T12:00:00');
    if (Number.isNaN(d.getTime())) return esc(iso);
    return `${d.getDate()} de ${MESES[d.getMonth()]} de ${d.getFullYear()}`;
  }

  function formatearParrafos(texto) {
    const bloques = String(texto || '').split(/\n\s*\n/);
    let html = '';
    for (let i = 0; i < bloques.length; i++) {
      const limpio = esc(bloques[i].trim()).replace(/\n/g, '<br>');
      if (limpio !== '') {
        html += `<p>${limpio}</p>`;
      }
    }
    return html || '<p>Sin contenido.</p>';
  }

  function actualizarBotonesFiltro() {
    const botones = document.querySelectorAll('[data-filtro-tipo]');
    for (let i = 0; i < botones.length; i++) {
      const btn = botones[i];
      btn.classList.toggle('on', btn.dataset.filtroTipo === filtroActual);
    }
  }

  function renderLista() {
    const grid = document.getElementById('gridConsejosPublicos');
    const vacio = document.getElementById('vacioConsejosPublicos');

    const filtradas = [];
    for (let i = 0; i < todasLasPublicaciones.length; i++) {
      const pub = todasLasPublicaciones[i];
      if (!pub.publicada) continue;
      if (filtroActual === 'Todos' || pub.tipo === filtroActual) {
        filtradas.push(pub);
      }
    }

    filtradas.sort(function ordenarPorFecha(a, b) {
      return String(b.fecha || '').localeCompare(String(a.fecha || ''));
    });

    if (filtradas.length === 0) {
      grid.innerHTML = '';
      vacio.classList.remove('d-none');
      return;
    }

    vacio.classList.add('d-none');
    let html = '';
    for (let i = 0; i < filtradas.length; i++) {
      const c = filtradas[i];
      const esNoticia = c.tipo === 'Noticia';
      const claseTop = esNoticia ? 'es-noticia' : 'es-consejo';
      const claseBadge = esNoticia ? 'b-ok' : 'b-azul';

      html += `
        <a class="consejo-card" href="consejos.php?id=${c.id_contenido}" data-ver-consejo="${c.id_contenido}">
          <div class="consejo-top ${claseTop}"></div>
          <div class="consejo-body">
            <span class="consejo-badge ${claseBadge}">${esc(c.tipo)}</span>
            <h3>${esc(c.titulo)}</h3>
            <p>${esc(c.resumen)}</p>
            <p class="consejo-fecha">${fechaLarga(c.fecha)}</p>
          </div>
        </a>
      `;
    }
    grid.innerHTML = html;
  }

  function mostrarVistaListado() {
    document.getElementById('cabeceraTituloConsejos').textContent = 'Consejos de salud y noticias';
    document.getElementById('cabeceraSubtituloConsejos').textContent = 'Información útil para cuidarte y novedades del centro.';
    document.getElementById('seccionDetalleConsejo').classList.add('d-none');
    document.getElementById('seccionListaConsejos').classList.remove('d-none');
    document.title = 'Consejos de salud y noticias | MedicDate';
    actualizarBotonesFiltro();
    renderLista();
  }

  function mostrarVistaDetalle(publicacion) {
    document.getElementById('cabeceraTituloConsejos').textContent = publicacion.titulo;
    document.getElementById('cabeceraSubtituloConsejos').textContent = `${publicacion.tipo} · ${fechaLarga(publicacion.fecha)}`;
    document.getElementById('cuerpoDetalleConsejo').innerHTML = formatearParrafos(publicacion.contenido);
    document.getElementById('seccionListaConsejos').classList.add('d-none');
    document.getElementById('seccionDetalleConsejo').classList.remove('d-none');
    document.title = `${publicacion.titulo} | MedicDate`;
    window.scrollTo(0, 0);
  }

  async function abrirDetallePorId(idContenido, actualizarUrl) {
    let encontrada = null;
    for (let i = 0; i < todasLasPublicaciones.length; i++) {
      if (Number(todasLasPublicaciones[i].id_contenido) === Number(idContenido)) {
        encontrada = todasLasPublicaciones[i];
        break;
      }
    }

    if (!encontrada) {
      try {
        const data = await Service.obtenerDetalleConsejoPublico(idContenido);
        encontrada = data.publicacion || null;
      } catch (_) {
        encontrada = null;
      }
    }

    if (!encontrada) {
      mostrarVistaListado();
      return;
    }

    if (actualizarUrl) {
      try {
        history.pushState({ id: idContenido }, '', `consejos.php?id=${idContenido}`);
      } catch (_) {
        // Ignorar
      }
    }
    mostrarVistaDetalle(encontrada);
  }

  function manejarClickFiltro(evento) {
    const btn = evento.target.closest('[data-filtro-tipo]');
    if (!btn) return;
    filtroActual = btn.dataset.filtroTipo;
    actualizarBotonesFiltro();
    renderLista();
  }

  function manejarClickTarjeta(evento) {
    const card = evento.target.closest('[data-ver-consejo]');
    if (!card) return;
    evento.preventDefault();
    abrirDetallePorId(Number(card.dataset.verConsejo), true);
  }

  function manejarClickVolver(evento) {
    evento.preventDefault();
    try {
      history.pushState({}, '', 'consejos.php');
    } catch (_) {
      // Ignorar
    }
    mostrarVistaListado();
  }

  function manejarPopState() {
    const params = new URLSearchParams(window.location.search);
    const id = Number(params.get('id'));
    if (id > 0) {
      abrirDetallePorId(id, false);
    } else {
      mostrarVistaListado();
    }
  }

  async function iniciar() {
    document.querySelector('.consejos-filtros').addEventListener('click', manejarClickFiltro);
    document.getElementById('gridConsejosPublicos').addEventListener('click', manejarClickTarjeta);
    document.getElementById('btnVolverConsejos').addEventListener('click', manejarClickVolver);
    window.addEventListener('popstate', manejarPopState);

    try {
      const data = await Service.obtenerConsejosPublicos();
      todasLasPublicaciones = data.publicaciones || [];
    } catch (_) {
      todasLasPublicaciones = [];
    }

    const params = new URLSearchParams(window.location.search);
    const idInicial = Number(params.get('id'));
    if (idInicial > 0) {
      await abrirDetallePorId(idInicial, false);
    } else {
      mostrarVistaListado();
    }
  }

  document.addEventListener('DOMContentLoaded', iniciar);
})();
