/**
 * Lógica de interfaz exclusiva para Pacientes del Asistente (PHP-First).
 * Normaliza la CURP en mayúsculas, confirma acciones de cancelación/inasistencia
 * y cierra modales con Escape.
 */
(function initPacientesAsistenteUi() {
  'use strict';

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
