/**
 * Lógica de interfaz exclusiva para Mis Pacientes del Médico (PHP-First):
 *  - Búsqueda reactiva automática con restauración de foco
 *  - Confirmación de incidencias y cierre con Escape
 */
(function initPacientesDoctorUi() {
  'use strict';

  const formBusq = document.getElementById('formBuscarDocPac');
  const inpBusq = document.getElementById('busqDocPac');
  const CLAVE_FOCO = 'md_foco_busq_pac_doc';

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

  if (formBusq && inpBusq) {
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
        const cerrar = activo.querySelector('.pie a.btn-p, .pie a.btn');
        if (cerrar) window.location.href = cerrar.href;
      }
    }
  });
})();
