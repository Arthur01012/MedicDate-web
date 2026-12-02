/**
 * Lógica de interfaz exclusiva para Pacientes del Asistente (PHP-First):
 *  - Búsqueda y filtro reactivo automático con restauración de foco
 *  - Normalización de CURP en mayúsculas
 *  - Confirmación de incidencias y cierre con Escape
 */
(function initPacientesAsistenteUi() {
  'use strict';

  const formBusq = document.getElementById('formBuscarPacientes');
  const inpBusq = document.getElementById('busqPac');
  const selEst = document.getElementById('estPac');
  const CLAVE_FOCO = 'md_foco_busq_pac_asist';

  if (inpBusq && window.sessionStorage) {
    if (sessionStorage.getItem(CLAVE_FOCO) === '1' && !window.location.hash) {
      sessionStorage.removeItem(CLAVE_FOCO);
      inpBusq.focus();
      const len = inpBusq.value.length;
      try {
        inpBusq.setSelectionRange(len, len);
      } catch (_) {}
    }
  }

  if (formBusq) {
    if (selEst) {
      selEst.addEventListener('change', function () {
        formBusq.requestSubmit();
      });
    }
    if (inpBusq) {
      let timer = null;
      inpBusq.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
          if (window.sessionStorage) {
            sessionStorage.setItem(CLAVE_FOCO, '1');
          }
          formBusq.requestSubmit();
        }, 380);
      });
    }
  }

  const inputCurp = document.getElementById('pCurp');
  if (inputCurp) {
    inputCurp.addEventListener('input', function () {
      inputCurp.value = inputCurp.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 18);
    });
  }

  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      const msg = form.getAttribute('data-confirm') || '¿Confirmas esta acción?';
      if (!window.confirm(msg)) {
        ev.preventDefault();
      }
    });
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
