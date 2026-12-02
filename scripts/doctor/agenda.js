/**
 * Lógica de interfaz exclusiva para Mi Agenda y Horarios del Médico (PHP-First):
 *  - Desplazamiento horizontal de bloques de disponibilidad
 *  - Actualización reactiva automática de filtros de fecha y estado
 *  - Confirmación de incidencias y cierre de modales con Escape
 */
(function initAgendaDoctorUi() {
  'use strict';

  document.querySelectorAll('.disp-nav-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const sel = btn.getAttribute('data-scroll-target');
      const dir = parseInt(btn.getAttribute('data-scroll-dir') || '1', 10);
      const pista = sel ? document.querySelector(sel) : null;
      if (pista) {
        pista.scrollBy({ left: dir * 440, behavior: 'smooth' });
      }
    });
  });

  const formDispDoc = document.getElementById('formDispDoc');
  if (formDispDoc) {
    formDispDoc.querySelectorAll('input[type="date"], select').forEach(function (el) {
      el.addEventListener('change', function () {
        formDispDoc.requestSubmit();
      });
    });
  }

  const formFiltrosDoc = document.getElementById('formFiltrosDoc');
  const docDesde = document.getElementById('docDesde');
  const docHasta = document.getElementById('docHasta');
  const docEstado = document.getElementById('docEstado');
  const docLapsoHidden = document.getElementById('docLapsoHidden');

  if (formFiltrosDoc) {
    if (docEstado) {
      docEstado.addEventListener('change', function () {
        formFiltrosDoc.requestSubmit();
      });
    }
    [docDesde, docHasta].forEach(function (el) {
      if (el) {
        el.addEventListener('change', function () {
          if (docLapsoHidden && ((docDesde && docDesde.value) || (docHasta && docHasta.value))) {
            docLapsoHidden.value = 'todas';
          }
          formFiltrosDoc.requestSubmit();
        });
      }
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
