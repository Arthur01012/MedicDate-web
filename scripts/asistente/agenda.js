/**
 * Lógica de interfaz exclusiva para Agenda General del Asistente (PHP-First).
 * Abre el modal de creación al pulsar un espacio libre, filtra pacientes por CURP/nombre
 * y permite cerrar modales con Escape o clic en el fondo.
 */
(function initAgendaAsistenteUi() {
  'use strict';

  const modalCrear = document.getElementById('modalCrearCita');
  const btnCerrarCrear = document.getElementById('btnCerrarModalCrear');
  const resumenSlot = document.getElementById('resumenSlotSeleccionado');
  const inputMedico = document.getElementById('crearIdMedico');
  const inputCons = document.getElementById('crearIdConsultorio');
  const inputFecha = document.getElementById('crearFecha');
  const inputHora = document.getElementById('crearHora');
  const filtroPac = document.getElementById('filtroPacienteCita');
  const selectPac = document.getElementById('crearIdPaciente');

  const opcionesOriginales = selectPac
    ? Array.from(selectPac.options).map(function (opt) {
        return {
          value: opt.value,
          text: opt.textContent,
          texto: (opt.getAttribute('data-texto') || opt.textContent || '').toLowerCase()
        };
      })
    : [];

  document.querySelectorAll('.btn-agendar-slot').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (!modalCrear) return;
      const fecha = btn.getAttribute('data-fecha') || '';
      const hora = btn.getAttribute('data-hora') || '';
      const medico = btn.getAttribute('data-medico') || '';
      const medicoNombre = btn.getAttribute('data-medico-nombre') || '';
      const cons = btn.getAttribute('data-consultorio') || '';
      const consNombre = btn.getAttribute('data-consultorio-nombre') || '';

      if (inputMedico) inputMedico.value = medico;
      if (inputCons) inputCons.value = cons;
      if (inputFecha) inputFecha.value = fecha;
      if (inputHora) inputHora.value = hora;
      if (resumenSlot) {
        resumenSlot.textContent = `${medicoNombre} · ${fecha} a las ${hora}` + (consNombre ? ` · ${consNombre}` : '');
      }
      modalCrear.classList.add('on');
    });
  });

  if (btnCerrarCrear && modalCrear) {
    btnCerrarCrear.addEventListener('click', function () {
      modalCrear.classList.remove('on');
    });
    modalCrear.addEventListener('click', function (ev) {
      if (ev.target === modalCrear) {
        modalCrear.classList.remove('on');
      }
    });
  }

  if (filtroPac && selectPac) {
    filtroPac.addEventListener('input', function () {
      const q = filtroPac.value.trim().toLowerCase();
      const selActual = selectPac.value;
      selectPac.innerHTML = '';
      opcionesOriginales.forEach(function (item, idx) {
        if (idx === 0 || q === '' || item.texto.indexOf(q) !== -1) {
          const opt = document.createElement('option');
          opt.value = item.value;
          opt.textContent = item.text;
          if (item.value === selActual) opt.selected = true;
          selectPac.appendChild(opt);
        }
      });
    });
  }

  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') {
      if (modalCrear && modalCrear.classList.contains('on')) {
        modalCrear.classList.remove('on');
        return;
      }
      const modalCita = document.getElementById('modalCita');
      if (modalCita) {
        const cerrar = modalCita.querySelector('.pie a.btn');
        if (cerrar) window.location.href = cerrar.href;
      }
    }
  });
})();
