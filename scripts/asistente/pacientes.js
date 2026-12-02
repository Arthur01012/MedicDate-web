(function initPacientesAsistenteUi() {
  'use strict';

  const formBusq = document.getElementById('formBuscarPacientes');
  const inpBusq = document.getElementById('busqPac');
  const selEst = document.getElementById('estPac');
  const contResultados = document.getElementById('resultadosPacientesAsist');
  const btnLimpiar = document.getElementById('btnLimpiarPacAsist');

  let ctrlBusq = null;
  let timer = null;

  function construirUrlBusqueda() {
    const fd = new FormData(formBusq);
    const params = new URLSearchParams();
    fd.forEach(function (val, key) {
      const limpio = String(val || '').trim();
      if (limpio !== '') {
        params.set(key, limpio);
      }
    });
    const base = formBusq.getAttribute('action') || 'pacientes.php';
    const qs = params.toString();
    return qs ? (base + '?' + qs) : base;
  }

  function actualizarVisibilidadLimpiar() {
    if (!btnLimpiar) return;
    const q = inpBusq ? inpBusq.value.trim() : '';
    const est = selEst ? selEst.value : 'activo';
    if (q !== '' || est !== 'activo') {
      btnLimpiar.classList.remove('oculto');
    } else {
      btnLimpiar.classList.add('oculto');
    }
  }

  async function cargarResultadosPacientes(url) {
    if (!contResultados) {
      window.location.href = url;
      return;
    }
    if (ctrlBusq) ctrlBusq.abort();
    ctrlBusq = new AbortController();
    contResultados.classList.add('cargando-seccion');
    actualizarVisibilidadLimpiar();

    try {
      const resp = await window.fetch(url, {
        credentials: 'same-origin',
        cache: 'no-store',
        signal: ctrlBusq.signal
      });
      if (!resp.ok) throw new Error('HTTP ' + resp.status);
      const html = await resp.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const nuevoCont = doc.querySelector('#resultadosPacientesAsist');
      const nuevoTotal = doc.querySelector('#contadorPacientesAsist');
      const actualTotal = document.getElementById('contadorPacientesAsist');

      if (!nuevoCont) {
        window.location.href = url;
        return;
      }
      contResultados.innerHTML = nuevoCont.innerHTML;
      if (actualTotal && nuevoTotal) {
        actualTotal.textContent = nuevoTotal.textContent;
      }
      window.history.replaceState(null, '', url);
    } catch (err) {
      if (err && err.name === 'AbortError') return;
      window.location.href = url;
    } finally {
      contResultados.classList.remove('cargando-seccion');
    }
  }

  if (formBusq) {
    formBusq.addEventListener('submit', function (ev) {
      ev.preventDefault();
      clearTimeout(timer);
      cargarResultadosPacientes(construirUrlBusqueda());
    });

    if (selEst) {
      selEst.addEventListener('change', function () {
        clearTimeout(timer);
        cargarResultadosPacientes(construirUrlBusqueda());
      });
    }

    if (inpBusq) {
      inpBusq.addEventListener('input', function () {
        actualizarVisibilidadLimpiar();
        clearTimeout(timer);
        timer = setTimeout(function () {
          cargarResultadosPacientes(construirUrlBusqueda());
        }, 300);
      });
    }
  }

  if (btnLimpiar && formBusq) {
    btnLimpiar.addEventListener('click', function (ev) {
      ev.preventDefault();
      clearTimeout(timer);
      if (inpBusq) inpBusq.value = '';
      if (selEst) selEst.value = 'activo';
      cargarResultadosPacientes(construirUrlBusqueda());
    });
  }

  document.addEventListener('click', function (ev) {
    const pagBtn = ev.target.closest('#resultadosPacientesAsist .pag-controles a.pag-btn');
    if (pagBtn && pagBtn.href) {
      ev.preventDefault();
      cargarResultadosPacientes(pagBtn.href);
    }
  });

  const inputCurp = document.getElementById('pCurp');
  if (inputCurp) {
    inputCurp.addEventListener('input', function () {
      inputCurp.value = inputCurp.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 18);
    });
  }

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
        const cerrar = activo.querySelector('.pie a.btn');
        if (cerrar) window.location.href = cerrar.href;
      }
    }
  });
})();
