/**
 * Lógica de interfaz exclusiva para Mis Pacientes del Médico (PHP-First).
 */
(function initPacientesDoctorUi() {
  'use strict';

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
