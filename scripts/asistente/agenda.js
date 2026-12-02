/**
 * Lógica de interfaz para Agenda General del Asistente (PHP-First):
 *  - Desplazamiento horizontal de slots disponibles
 *  - Filtros reactivos automáticos y filtro dependiente Especialidad -> Médicos
 *  - Selección de bloques horarios definidos para reagendar (homologada con app móvil)
 *  - Modal para agendar desde un espacio libre y filtrado rápido de pacientes por CURP/nombre
 */
(function initAgendaAsistenteUi() {
  'use strict';

  // 1. Botones de desplazamiento horizontal en la fila de slots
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

  // 2. Filtros reactivos automáticos + dependencia Especialidad -> Médicos
  const formDisp = document.getElementById('formDisponibilidad');
  if (formDisp) {
    formDisp.querySelectorAll('select, input[type="date"]').forEach(function (el) {
      el.addEventListener('change', function () {
        formDisp.requestSubmit();
      });
    });
  }

  const formFiltros = document.getElementById('formFiltrosAgenda');
  const selEspecialidad = document.getElementById('fEspecialidad');
  const selMedico = document.getElementById('fMedico');
  const tplMedicos = document.getElementById('tplCatalogoMedicos');
  const fDesde = document.getElementById('fDesde');
  const fHasta = document.getElementById('fHasta');
  const fLapsoHidden = document.getElementById('fLapsoHidden');

  function actualizarMedicosPorEspecialidad() {
    if (!selEspecialidad || !selMedico || !tplMedicos) return;
    const espId = selEspecialidad.value.trim();
    const medicoPrevio = selMedico.value;
    const todos = Array.from(tplMedicos.content.querySelectorAll('option'));

    selMedico.innerHTML = '<option value="">Todos</option>';
    let sigueSiendoValido = false;

    todos.forEach(function (optOrig) {
      const ids = (optOrig.getAttribute('data-especialidades') || '').split(',').filter(Boolean);
      if (espId === '' || ids.indexOf(espId) !== -1) {
        const opt = optOrig.cloneNode(true);
        if (opt.value === medicoPrevio) {
          opt.selected = true;
          sigueSiendoValido = true;
        }
        selMedico.appendChild(opt);
      }
    });

    if (!sigueSiendoValido) {
      selMedico.value = '';
    }
  }

  if (formFiltros) {
    if (selEspecialidad) {
      selEspecialidad.addEventListener('change', function () {
        actualizarMedicosPorEspecialidad();
        formFiltros.requestSubmit();
      });
    }
    [selMedico, document.getElementById('fEstado')].forEach(function (el) {
      if (el) {
        el.addEventListener('change', function () {
          formFiltros.requestSubmit();
        });
      }
    });
    [fDesde, fHasta].forEach(function (el) {
      if (el) {
        el.addEventListener('change', function () {
          if (fLapsoHidden && (fDesde.value || fHasta.value)) {
            fLapsoHidden.value = 'todas';
          }
          formFiltros.requestSubmit();
        });
      }
    });
  }

  // 3. Reagendamiento por selección de bloques definidos (homologado con app móvil)
  const formReag = document.getElementById('formReagendarCita');
  const selReagMed = document.getElementById('reagMedico');
  const inpReagFecha = document.getElementById('reagFecha');
  const inpReagHora = document.getElementById('reagHora');
  const contBloques = document.getElementById('contenedorBloquesReag');
  const txtEstadoBloque = document.getElementById('estadoSeleccionBloque');
  const errReagBloque = document.getElementById('errReagBloque');

  function vincularClickPildoras() {
    if (!contBloques || !inpReagHora) return;
    contBloques.querySelectorAll('.bloque-pill').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (btn.disabled) return;
        contBloques.querySelectorAll('.bloque-pill').forEach(function (b) {
          b.classList.remove('seleccionado');
        });
        btn.classList.add('seleccionado');
        const hora = btn.getAttribute('data-hora') || '';
        inpReagHora.value = hora;
        if (txtEstadoBloque) {
          txtEstadoBloque.textContent = 'Bloque seleccionado: ' + hora + ' hrs.';
        }
        if (errReagBloque) {
          errReagBloque.classList.add('oculto');
          errReagBloque.textContent = '';
        }
      });
    });
  }

  async function recargarBloquesReagendamiento() {
    if (!formReag || !selReagMed || !inpReagFecha || !contBloques || !inpReagHora) return;
    const idMed = selReagMed.value;
    const fecha = inpReagFecha.value;
    const excluirCita = formReag.getAttribute('data-excluir-cita') || '0';

    inpReagHora.value = '';
    if (txtEstadoBloque) {
      txtEstadoBloque.textContent = 'Consultando bloques disponibles…';
    }
    contBloques.innerHTML = '<span style="font-size:14px;color:var(--suave)">Cargando bloques…</span>';

    if (!idMed || !fecha) {
      contBloques.innerHTML = '<span style="font-size:14px;color:var(--suave)">Selecciona médico y fecha.</span>';
      return;
    }

    try {
      const params = new URLSearchParams({
        id_medico: idMed,
        fecha: fecha,
        excluir_cita: excluirCita
      });
      const resp = await window.fetch('./bloques_disponibles.php?' + params.toString(), {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
      });
      const data = await resp.json();
      const espacios = Array.isArray(data && data.espacios) ? data.espacios : [];

      contBloques.innerHTML = '';
      if (!data.exito || espacios.length === 0) {
        contBloques.innerHTML = '<span style="font-size:14px;color:var(--suave)">No hay bloques configurados para este médico en la fecha elegida.</span>';
        if (txtEstadoBloque) txtEstadoBloque.textContent = 'Elige otra fecha con disponibilidad.';
        return;
      }

      let libres = 0;
      espacios.forEach(function (bl) {
        const est = String(bl.estado_espacio || 'disponible');
        const esActual = est === 'actual' || Boolean(bl.es_cita_actual);
        const habilitado = est === 'disponible';
        if (habilitado) libres++;

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'bloque-pill' + (esActual ? ' es-actual' : '');
        btn.setAttribute('data-hora', bl.hora || '');
        btn.disabled = !habilitado;
        btn.title = esActual
          ? 'Bloque actual de esta cita'
          : (est === 'bloqueado' ? ('Bloqueado: ' + ((bl.bloqueo && bl.bloqueo.motivo) || '')) : (est === 'ocupado' ? 'Ocupado por otra cita' : 'Disponible'));
        btn.textContent = (bl.hora || '') + (esActual ? ' (Actual)' : '');
        contBloques.appendChild(btn);
      });

      if (txtEstadoBloque) {
        txtEstadoBloque.textContent = libres > 0
          ? 'Haz clic en uno de los ' + libres + ' bloques libres para seleccionarlo.'
          : 'No quedan bloques libres en esta fecha. Elige otro día.';
      }
      vincularClickPildoras();
    } catch (_) {
      contBloques.innerHTML = '<span style="font-size:14px;color:var(--rojo)">No fue posible cargar los bloques. Intenta cambiar la fecha nuevamente.</span>';
    }
  }

  vincularClickPildoras();
  if (selReagMed) selReagMed.addEventListener('change', recargarBloquesReagendamiento);
  if (inpReagFecha) inpReagFecha.addEventListener('change', recargarBloquesReagendamiento);

  if (formReag) {
    formReag.addEventListener('submit', function (ev) {
      if (!inpReagHora || !inpReagHora.value) {
        ev.preventDefault();
        if (errReagBloque) {
          errReagBloque.textContent = 'Selecciona primero un bloque de horario disponible.';
          errReagBloque.classList.remove('oculto');
        }
      }
    });
  }

  // 4. Modal Agendar desde espacio libre + filtro local de pacientes por CURP/nombre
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
