(function initAgendaDoctorUi() {
  'use strict';

  const formDispDoc = document.getElementById('formDispDoc');
  const contDispDoc = document.getElementById('resultadosDispDoc');
  const formFiltrosDoc = document.getElementById('formFiltrosDoc');
  const contCitasDoc = document.getElementById('resultadosCitasDoc');
  const btnLimpiarDoc = document.getElementById('btnLimpiarFiltrosDoc');

  const docDesde = document.getElementById('docDesde');
  const docHasta = document.getElementById('docHasta');
  const docEstado = document.getElementById('docEstado');
  const docLapsoHidden = document.getElementById('docLapsoHidden');

  let ctrlDisp = null;
  let ctrlCitas = null;

  function construirUrlFormulario(form) {
    const fd = new FormData(form);
    const params = new URLSearchParams();
    fd.forEach(function (val, key) {
      const limpio = String(val || '').trim();
      if (limpio !== '') {
        params.set(key, limpio);
      }
    });
    const base = form.getAttribute('action') || 'mi_agenda.php';
    const qs = params.toString();
    return qs ? (base + '?' + qs) : base;
  }

  function sincronizarOcultosDoc() {
    if (formDispDoc && formFiltrosDoc) {
      const dispFec = formDispDoc.querySelector('[name="disp_fecha"]');
      const hidDispFec = formFiltrosDoc.querySelector('input[name="disp_fecha"]');
      if (dispFec && hidDispFec) hidDispFec.value = dispFec.value;

      ['fecha_desde', 'fecha_hasta', 'lapso', 'estado'].forEach(function (campo) {
        const origen = formFiltrosDoc.querySelector('[name="' + campo + '"]');
        const destino = formDispDoc.querySelector('input[name="' + campo + '"]');
        if (origen && destino) destino.value = origen.value;
      });
    }
  }

  async function actualizarSeccionesDoc(url, selectores, esDisp) {
    if (esDisp) {
      if (ctrlDisp) ctrlDisp.abort();
      ctrlDisp = new AbortController();
    } else {
      if (ctrlCitas) ctrlCitas.abort();
      ctrlCitas = new AbortController();
    }
    const signal = esDisp ? ctrlDisp.signal : ctrlCitas.signal;
    const nodos = selectores.map(function (s) { return document.querySelector(s); }).filter(Boolean);
    nodos.forEach(function (n) { n.classList.add('cargando-seccion'); });

    try {
      const resp = await window.fetch(url, {
        credentials: 'same-origin',
        cache: 'no-store',
        signal: signal
      });
      if (!resp.ok) throw new Error('HTTP ' + resp.status);
      const html = await resp.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      let ok = false;

      selectores.forEach(function (sel) {
        const actual = document.querySelector(sel);
        const nuevo = doc.querySelector(sel);
        if (actual && nuevo) {
          actual.innerHTML = nuevo.innerHTML;
          ok = true;
        }
      });

      if (!ok) {
        window.location.href = url;
        return;
      }
      window.history.replaceState(null, '', url);
    } catch (err) {
      if (err && err.name === 'AbortError') return;
      window.location.href = url;
    } finally {
      nodos.forEach(function (n) { n.classList.remove('cargando-seccion'); });
    }
  }

  function dispararDisponibilidadDoc() {
    if (!formDispDoc || !contDispDoc) return;
    sincronizarOcultosDoc();
    const url = construirUrlFormulario(formDispDoc);
    actualizarSeccionesDoc(url, ['#resultadosDispDoc', '#tabsLapsoDoc'], true);
  }

  function dispararFiltrosCitasDoc() {
    if (!formFiltrosDoc || !contCitasDoc) return;
    sincronizarOcultosDoc();
    const url = construirUrlFormulario(formFiltrosDoc);
    actualizarSeccionesDoc(url, ['#resultadosCitasDoc', '#tabsLapsoDoc'], false);
  }

  if (formDispDoc) {
    formDispDoc.addEventListener('submit', function (ev) {
      ev.preventDefault();
      dispararDisponibilidadDoc();
    });
    formDispDoc.querySelectorAll('input[type="date"], select').forEach(function (el) {
      el.addEventListener('change', dispararDisponibilidadDoc);
    });
  }

  if (formFiltrosDoc) {
    formFiltrosDoc.addEventListener('submit', function (ev) {
      ev.preventDefault();
      dispararFiltrosCitasDoc();
    });
    if (docEstado) {
      docEstado.addEventListener('change', dispararFiltrosCitasDoc);
    }
    [docDesde, docHasta].forEach(function (el) {
      if (el) {
        el.addEventListener('change', function () {
          if (docLapsoHidden && ((docDesde && docDesde.value) || (docHasta && docHasta.value))) {
            docLapsoHidden.value = 'todas';
          }
          dispararFiltrosCitasDoc();
        });
      }
    });
  }

  if (btnLimpiarDoc && formFiltrosDoc) {
    btnLimpiarDoc.addEventListener('click', function (ev) {
      ev.preventDefault();
      if (docDesde) docDesde.value = '';
      if (docHasta) docHasta.value = '';
      if (docEstado) docEstado.value = '';
      if (docLapsoHidden) docLapsoHidden.value = 'hoy';
      dispararFiltrosCitasDoc();
    });
  }

  document.addEventListener('click', function (ev) {
    const tabBtn = ev.target.closest('#tabsLapsoDoc a.fbtn');
    if (tabBtn && formFiltrosDoc) {
      ev.preventDefault();
      const nuevoLapso = tabBtn.getAttribute('data-lapso') || 'hoy';
      if (docLapsoHidden) docLapsoHidden.value = nuevoLapso;
      if (docDesde) docDesde.value = '';
      if (docHasta) docHasta.value = '';
      dispararFiltrosCitasDoc();
      return;
    }

    const pagBtn = ev.target.closest('#resultadosCitasDoc .pag-controles a.pag-btn');
    if (pagBtn && pagBtn.href) {
      ev.preventDefault();
      actualizarSeccionesDoc(pagBtn.href, ['#resultadosCitasDoc', '#tabsLapsoDoc'], false);
    }
  });

  document.addEventListener('submit', function (ev) {
    const form = ev.target.closest('form[data-confirm]');
    if (!form) return;
    const msg = form.getAttribute('data-confirm') || '¿Confirmas esta acción?';
    if (!window.confirm(msg)) {
      ev.preventDefault();
    }
  });

  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') {
      const activo = document.querySelector('.modal-backdrop.on, .modal-backdrop:target');
      if (activo) {
        const cerrar = activo.querySelector('.pie a.btn-p, .pie a.btn');
        if (cerrar) window.location.href = cerrar.href;
      }
    }
  });
})();
