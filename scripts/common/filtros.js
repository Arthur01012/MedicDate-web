/**
 * Funciones de búsqueda y filtrado del lado cliente para Asistente y Médico.
 * Sincronizadas con los módulos PHP en utils/filtros/.
 */
(function inicializarFiltros(global) {
  'use strict';

  function normalizarTexto(texto) {
    return String(texto || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function fechaHoyIso(diasExtra = 0) {
    const d = new Date();
    d.setDate(d.getDate() + diasExtra);
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  }

  function buscarPaciente(pacientes, termino) {
    const lista = Array.isArray(pacientes) ? pacientes : [];
    const q = normalizarTexto(termino);
    if (!q) return [...lista];

    const resultado = [];
    for (let i = 0; i < lista.length; i++) {
      const p = lista[i];
      const nombre = p.nombre || p.nombre_completo || '';
      const correo = p.correo || p.correo_contacto || '';
      const telefono = p.telefono || p.telefono_principal || '';
      const texto = normalizarTexto(`${nombre} ${correo} ${telefono}`);
      if (texto.includes(q)) {
        resultado.push(p);
      }
    }
    return resultado;
  }

  function buscarPacienteMedico(pacientes, termino) {
    const lista = Array.isArray(pacientes) ? pacientes : [];
    const q = normalizarTexto(termino);
    if (!q) return [...lista];

    const resultado = [];
    for (let i = 0; i < lista.length; i++) {
      const p = lista[i];
      const nombre = p.nombre || p.nombre_completo || '';
      const correo = p.correo || p.correo_contacto || '';
      const telefono = p.telefono || p.telefono_principal || '';
      const alergias = p.alergias || '';
      const notas = p.notas_medicas || p.ultima_nota || '';
      const texto = normalizarTexto(`${nombre} ${correo} ${telefono} ${alergias} ${notas}`);
      if (texto.includes(q)) {
        resultado.push(p);
      }
    }
    return resultado;
  }

  function filtrarCitasLapso(citas, lapso = 'hoy', fechaExacta = '') {
    const lista = Array.isArray(citas) ? citas : [];
    const resultado = [];
    const fechaExactaLimpia = String(fechaExacta || '').trim().slice(0, 10);

    if (fechaExactaLimpia) {
      for (let i = 0; i < lista.length; i++) {
        const c = lista[i];
        const fechaCita = String(c.fecha || c.fecha_iso || c.inicio || '').trim().slice(0, 10);
        if (fechaCita === fechaExactaLimpia) {
          resultado.push(c);
        }
      }
      return resultado;
    }

    const hoy = fechaHoyIso(0);
    const finSemana = fechaHoyIso(6);
    const mesActual = hoy.slice(0, 7);
    const lapsoNormalizado = String(lapso || 'todas').toLowerCase().trim();

    if (lapsoNormalizado !== 'hoy' && lapsoNormalizado !== 'semana' && lapsoNormalizado !== 'mes') {
      return [...lista];
    }

    for (let i = 0; i < lista.length; i++) {
      const c = lista[i];
      const fechaCita = String(c.fecha || c.fecha_iso || c.inicio || '').trim().slice(0, 10);
      if (lapsoNormalizado === 'hoy' && fechaCita === hoy) {
        resultado.push(c);
      } else if (lapsoNormalizado === 'semana' && fechaCita >= hoy && fechaCita <= finSemana) {
        resultado.push(c);
      } else if (lapsoNormalizado === 'mes' && fechaCita.startsWith(mesActual)) {
        resultado.push(c);
      }
    }
    return resultado;
  }

  function filtrarPorEstado(citas, estado = '') {
    const lista = Array.isArray(citas) ? citas : [];
    const est = String(estado || '').toLowerCase().trim();
    if (!est || est === 'todos') return [...lista];

    const resultado = [];
    for (let i = 0; i < lista.length; i++) {
      const c = lista[i];
      const actual = String(c.estado || '').toLowerCase().trim();
      const etiqueta = String(c.estado_etiqueta || '').toLowerCase().trim();
      let coincide = false;

      if (est === 'programada') {
        coincide = ['pendiente', 'confirmada', 'en_progreso', 'programada'].includes(actual) || etiqueta === 'programada';
      } else if (est === 'atendida' || est === 'completada') {
        coincide = ['completada', 'atendida'].includes(actual) || etiqueta === 'atendida';
      } else if (est === 'cancelada') {
        coincide = ['cancelada', 'inasistencia'].includes(actual) || etiqueta === 'cancelada';
      } else {
        coincide = actual === est || etiqueta === est;
      }

      if (coincide) {
        resultado.push(c);
      }
    }
    return resultado;
  }

  function limpiarFiltros(contexto) {
    if (contexto === 'asistente_pacientes' || contexto === 'doctor_pacientes') {
      return { busqueda: '' };
    }
    if (contexto === 'doctor_agenda') {
      return { lapso: 'hoy', fecha: '', estado: '' };
    }
    return { fecha: '', id_medico: '', estado: '' };
  }

  global.MedicDateFiltros = {
    normalizarTexto,
    fechaHoyIso,
    buscarPaciente,
    buscarPacienteMedico,
    filtrarCitasLapso,
    filtrarPorEstado,
    limpiarFiltros
  };
})(window);
