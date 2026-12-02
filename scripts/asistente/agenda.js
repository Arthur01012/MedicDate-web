(function initAgendaAsistenteUi() {
  'use strict';

  const formDisp = document.getElementById('formDisponibilidad');
  const contDisp = document.getElementById('resultadosDisponibilidadAsist');
  const formFiltros = document.getElementById('formFiltrosAgenda');
  const contLista = document.getElementById('resultadosListadoAsist');
  const tabsLapso = document.getElementById('tabsLapsoAsist');
  const btnLimpiar = document.getElementById('btnLimpiarFiltrosAgenda');

  const selEspecialidad = document.getElementById('fEspecialidad');
  const selMedico = document.getElementById('fMedico');
  const selEstado = document.getElementById('fEstado');
  const tplMedicos = document.getElementById('tplCatalogoMedicos');
  const fDesde = document.getElementById('fDesde');
  const fHasta = document.getElementById('fHasta');
  const fLapsoHidden = document.getElementById('fLapsoHidden');

  let ctrlDisp = null;
  let ctrlLista = null;

  function construirUrlFormulario(form, extras) {
    const fd = new FormData(form);
    const params = new URLSearchParams();
    fd.forEach(function (val, key) {
      const limpio = String(val || '').trim();
      if (limpio !== '') {
        params.set(key, limpio);
      }
    });
    if (extras) {
      Object.keys(extras).forEach(function (k) {
        const v = String(extras[k] ?? '').trim();
        if (v !== '') params.set(k, v);
        else params.delete(k);
      });
    }
    const base = form.getAttribute('action') || 'agenda_general.php';
    const qs = params.toString();
    return qs ? (base + '?' + qs) : base;
  }

  function sincronizarOcultos() {
    if (formDisp && formFiltros) {
      const dispMed = formDisp.querySelector('[name="disp_medico"]');
      const dispFec = formDisp.querySelector('[name="disp_fecha"]');
      const hidDispMed = formFiltros.querySelector('input[name="disp_medico"]');
      const hidDispFec = formFiltros.querySelector('input[name="disp_fecha"]');
      if (dispMed && hidDispMed) hidDispMed.value = dispMed.value;
      if (dispFec && hidDispFec) hidDispFec.value = dispFec.value;

      ['fecha_desde', 'fecha_hasta', 'lapso', 'id_especialidad', 'id_medico', 'estado'].forEach(function (campo) {
        const origen = formFiltros.querySelector('[name="' + campo + '"]');
        const destino = formDisp.querySelector('input[name="' + campo + '"]');
        if (origen && destino) destino.value = origen.value;
      });
    }
  }

  async function actualizarSeccionesPorUrl(url, selectores, esDisp) {
    if (esDisp) {
      if (ctrlDisp) ctrlDisp.abort();
      ctrlDisp = new AbortController();
    } else {
      if (ctrlLista) ctrlLista.abort();
      ctrlLista = new AbortController();
    }
    const signal = esDisp ? ctrlDisp.signal : ctrlLista.signal;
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
      let reemplazoExitoso = false;

      selectores.forEach(function (sel) {
        const actual = document.querySelector(sel);
        const nuevo = doc.querySelector(sel);
        if (actual && nuevo) {
          actual.innerHTML = nuevo.innerHTML;
          reemplazoExitoso = true;
        }
      });

      if (!reemplazoExitoso) {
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

  function dispararFiltroDisponibilidad() {
    if (!formDisp || !contDisp) return;
    sincronizarOcultos();
    const url = construirUrlFormulario(formDisp);
    actualizarSeccionesPorUrl(url, ['#resultadosDisponibilidadAsist', '#tabsLapsoAsist'], true);
  }

  function dispararFiltroListado(extras) {
    if (!formFiltros || !contLista) return;
    sincronizarOcultos();
    const url = construirUrlFormulario(formFiltros, extras);
    actualizarSeccionesPorUrl(url, ['#resultadosListadoAsist', '#tabsLapsoAsist'], false);
  }

  if (formDisp) {
    formDisp.addEventListener('submit', function (ev) {
      ev.preventDefault();
      dispararFiltroDisponibilidad();
    });
    formDisp.querySelectorAll('select, input[type="date"]').forEach(function (el) {
      el.addEventListener('change', dispararFiltroDisponibilidad);
    });
  }

  if (formFiltros) {
    formFiltros.addEventListener('submit', function (ev) {
      ev.preventDefault();
      dispararFiltroListado();
    });

    if (selEspecialidad) {
      selEspecialidad.addEventListener('change', function () {
        actualizarMedicosPorEspecialidad();
        dispararFiltroListado();
      });
    }

    [selMedico, selEstado].forEach(function (el) {
      if (el) {
        el.addEventListener('change', function () {
          dispararFiltroListado();
        });
      }
    });

    [fDesde, fHasta].forEach(function (el) {
      if (el) {
        el.addEventListener('change', function () {
          if (fLapsoHidden && ((fDesde && fDesde.value) || (fHasta && fHasta.value))) {
            fLapsoHidden.value = 'todas';
          }
          dispararFiltroListado();
        });
      }
    });
  }

  if (btnLimpiar && formFiltros) {
    btnLimpiar.addEventListener('click', function (ev) {
      ev.preventDefault();
      if (fDesde) fDesde.value = '';
      if (fHasta) fHasta.value = '';
      if (selEspecialidad) selEspecialidad.value = '';
      actualizarMedicosPorEspecialidad();
      if (selMedico) selMedico.value = '';
      if (selEstado) selEstado.value = '';
      if (fLapsoHidden) fLapsoHidden.value = 'hoy';
      dispararFiltroListado();
    });
  }

  document.addEventListener('click', function (ev) {
    const tabBtn = ev.target.closest('#tabsLapsoAsist a.fbtn');
    if (tabBtn && formFiltros) {
      ev.preventDefault();
      const nuevoLapso = tabBtn.getAttribute('data-lapso') || 'hoy';
      if (fLapsoHidden) fLapsoHidden.value = nuevoLapso;
      if (fDesde) fDesde.value = '';
      if (fHasta) fHasta.value = '';
      dispararFiltroListado();
      return;
    }

    const pagBtn = ev.target.closest('#resultadosListadoAsist .pag-controles a.pag-btn');
    if (pagBtn && pagBtn.href) {
      ev.preventDefault();
      actualizarSeccionesPorUrl(pagBtn.href, ['#resultadosListadoAsist', '#tabsLapsoAsist'], false);
      return;
    }

    const slotBtn = ev.target.closest('.btn-agendar-slot');
    if (slotBtn) {
      const modalCrear = document.getElementById('modalCrearCita');
      if (!modalCrear) return;
      const fecha = slotBtn.getAttribute('data-fecha') || '';
      const hora = slotBtn.getAttribute('data-hora') || '';
      const medico = slotBtn.getAttribute('data-medico') || '';
      const medicoNombre = slotBtn.getAttribute('data-medico-nombre') || '';
      const cons = slotBtn.getAttribute('data-consultorio') || '';
      const consNombre = slotBtn.getAttribute('data-consultorio-nombre') || '';

      const inputMedico = document.getElementById('crearIdMedico');
      const inputCons = document.getElementById('crearIdConsultorio');
      const inputFecha = document.getElementById('crearFecha');
      const inputHora = document.getElementById('crearHora');
      const resumenSlot = document.getElementById('resumenSlotSeleccionado');

      if (inputMedico) inputMedico.value = medico;
      if (inputCons) inputCons.value = cons;
      if (inputFecha) inputFecha.value = fecha;
      if (inputHora) inputHora.value = hora;
      if (resumenSlot) {
        resumenSlot.textContent = `${medicoNombre} · ${fecha} a las ${hora}` + (consNombre ? ` · ${consNombre}` : '');
      }
      modalCrear.classList.add('on');
    }
  });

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

  const modalCrear = document.getElementById('modalCrearCita');
  const btnCerrarCrear = document.getElementById('btnCerrarModalCrear');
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
