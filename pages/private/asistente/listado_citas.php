<?php
declare(strict_types=1);

$rolesPermitidos = ['asistente', 'administrador'];
require __DIR__ . '/../../../includes/guardia.php';
require_once __DIR__ . '/../../../includes/helpers_vista.php';

$tokenApi = obtenerTokenSesionWeb();
$error    = '';

$fechaDesde     = trim((string) ($_GET['fecha_desde'] ?? ''));
$fechaHasta     = trim((string) ($_GET['fecha_hasta'] ?? ''));
$lapsoRaw       = strtolower(trim((string) ($_GET['lapso'] ?? '')));
$lapso          = $lapsoRaw !== ''
    ? $lapsoRaw
    : (($fechaDesde === '' && $fechaHasta === '') ? 'hoy' : 'todas');
$idEspecialidad = (int) ($_GET['id_especialidad'] ?? 0);
$idMedicoFiltro = (int) ($_GET['id_medico'] ?? 0);
$estadoFiltro   = strtolower(trim((string) ($_GET['estado'] ?? '')));
$paginaSol      = max(1, (int) ($_GET['pag'] ?? 1));

$filtrosBase = [
    'fecha_desde'     => $fechaDesde,
    'fecha_hasta'     => $fechaHasta,
    'lapso'           => $lapso,
    'id_especialidad' => $idEspecialidad > 0 ? $idEspecialidad : '',
    'id_medico'       => $idMedicoFiltro > 0 ? $idMedicoFiltro : '',
    'estado'          => $estadoFiltro,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = strtolower(trim((string) ($_POST['accion'] ?? '')));
    $retornoQuery = trim((string) ($_POST['retorno_query'] ?? ''));
    $urlRetorno = 'listado_citas.php' . ($retornoQuery !== '' ? ('?' . $retornoQuery) : '');

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } elseif ($accion === 'cambiar_estado') {
        $idCita = (int) ($_POST['id_cita'] ?? 0);
        $resp = consumirEndpointApi('apis_asist/gestionar_cita.php', 'POST', [], [
            'accion'      => 'cambiar_estado',
            'id_cita'     => $idCita,
            'estado'      => trim((string) ($_POST['estado_nuevo'] ?? '')),
            'observacion' => trim((string) ($_POST['observacion'] ?? '')),
        ], $tokenApi);

        if ($resp['ok']) {
            $sep = str_contains($urlRetorno, '?') ? '&' : '?';
            header('Location: ' . $urlRetorno . $sep . 'ok=estado&ver_cita=' . $idCita . '#modalCita', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo cambiar el estado de la cita.';
    } elseif ($accion === 'reagendar') {
        $idCita = (int) ($_POST['id_cita'] ?? 0);
        $horaReag = trim((string) ($_POST['hora_reag'] ?? ''));
        $fechaReag = trim((string) ($_POST['fecha_reag'] ?? ''));
        $medicoReag = (int) ($_POST['id_medico_reag'] ?? 0);

        if ($horaReag === '') {
            $error = 'Selecciona uno de los bloques de horario disponibles para reagendar.';
        } else {
            $resp = consumirEndpointApi('apis_asist/gestionar_cita.php', 'POST', [], [
                'accion'                => 'reagendar',
                'id_cita'               => $idCita,
                'id_medico'             => $medicoReag,
                'fecha'                 => $fechaReag,
                'hora'                  => $horaReag,
                'motivo_reagendamiento' => trim((string) ($_POST['motivo_reagendamiento'] ?? '')),
            ], $tokenApi);

            if ($resp['ok']) {
                $filtrosRedir = $filtrosBase;
                $filtrosRedir['ok'] = 'reagendada';
                $filtrosRedir['ver_cita'] = $idCita;
                header('Location: ' . construirUrlQuery('listado_citas.php', $filtrosRedir) . '#modalCita', true, 303);
                exit;
            }
            $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo reagendar la cita.';
        }
    }
}

$paramsAgenda = [];
if ($fechaDesde !== '') $paramsAgenda['fecha_desde'] = $fechaDesde;
if ($fechaHasta !== '') $paramsAgenda['fecha_hasta'] = $fechaHasta;
if ($fechaDesde === '' && $fechaHasta === '') $paramsAgenda['lapso'] = $lapso;
if ($idEspecialidad > 0) $paramsAgenda['id_especialidad'] = $idEspecialidad;
if ($idMedicoFiltro > 0) $paramsAgenda['id_medico'] = $idMedicoFiltro;
if ($estadoFiltro !== '') $paramsAgenda['estado'] = $estadoFiltro;

$respAgenda = consumirEndpointApi('apis_asist/agenda_general.php', 'GET', $paramsAgenda, null, $tokenApi);
$especialidades = is_array($respAgenda['datos']['especialidades'] ?? null) ? $respAgenda['datos']['especialidades'] : [];
$medicos        = is_array($respAgenda['datos']['medicos'] ?? null) ? $respAgenda['datos']['medicos'] : [];
$citas          = is_array($respAgenda['datos']['citas'] ?? null) ? $respAgenda['datos']['citas'] : [];

if ($idEspecialidad > 0 && $idMedicoFiltro > 0) {
    $medicosDeEspecialidad = array_values(array_filter($medicos, static function (array $m) use ($idEspecialidad): bool {
        $ids = is_array($m['especialidad_ids'] ?? null) ? array_map('intval', $m['especialidad_ids']) : [];
        return in_array($idEspecialidad, $ids, true);
    }));

    $pertenece = false;
    foreach ($medicosDeEspecialidad as $mf) {
        if ((int) $mf['id_empleado'] === $idMedicoFiltro) {
            $pertenece = true;
            break;
        }
    }
    if (!$pertenece) {
        $idMedicoFiltro = 0;
        $filtrosBase['id_medico'] = '';
        unset($paramsAgenda['id_medico']);
        $respAgenda = consumirEndpointApi('apis_asist/agenda_general.php', 'GET', $paramsAgenda, null, $tokenApi);
        $citas = is_array($respAgenda['datos']['citas'] ?? null) ? $respAgenda['datos']['citas'] : [];
    }
}

if (!$respAgenda['ok'] && $error === '') {
    $error = $respAgenda['error'] !== '' ? $respAgenda['error'] : 'No se pudo cargar el listado de citas.';
}

$paginacion = paginarArreglo($citas, $paginaSol, 20);

$citaDetalle = null;
$bloquesReagIniciales = [];
$idVerCita = (int) ($_GET['ver_cita'] ?? ($_POST['id_cita'] ?? 0));
if ($idVerCita > 0) {
    $respDet = consumirEndpointApi('apis_asist/agenda_general.php', 'GET', ['id_cita' => $idVerCita], null, $tokenApi);
    if ($respDet['ok'] && is_array($respDet['datos']['cita'] ?? null)) {
        $citaDetalle = $respDet['datos']['cita'];
        if (($citaDetalle['estado'] ?? '') !== 'completada') {
            $respBloqReag = consumirEndpointApi('apis_asist/disponibilidad.php', 'GET', [
                'id_medico'    => (int) ($citaDetalle['medico']['id_empleado'] ?? 0),
                'fecha'        => (string) ($citaDetalle['fecha'] ?? date('Y-m-d')),
                'excluir_cita' => (int) $citaDetalle['id_cita'],
            ], null, $tokenApi);
            if ($respBloqReag['ok'] && is_array($respBloqReag['datos']['espacios'] ?? null)) {
                $bloquesReagIniciales = $respBloqReag['datos']['espacios'];
            }
        }
    }
}

$activo      = 'listado';
$titulo      = 'Listado de citas';
$etiquetaRol = 'Asistente';
$avisosMapa  = [
    'estado'     => 'Estado de la cita actualizado correctamente.',
    'reagendada' => 'Cita reagendada correctamente. Se liberó el horario anterior y se ocupó únicamente el nuevo bloque seleccionado.',
];
$aviso = $avisosMapa[(string) ($_GET['ok'] ?? '')] ?? '';
$csrf  = tokenCsrf();

$queryRetornoStr = http_build_query(array_filter($filtrosBase, static fn($v): bool => $v !== '' && $v !== null));
$urlCerrarModal  = construirUrlQuery('listado_citas.php', array_merge($filtrosBase, ['pag' => $paginacion['pagina']]));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Listado de citas</title>
    <script>document.documentElement.classList.add('js-activo');</script>
    <link rel="stylesheet" href="<?= e(urlAssetVersionado('styles/panel_privado.css', '../../../')) ?>">
</head>
<body>
    <div class="priv">
        <?php require __DIR__ . '/../../../includes/menu_asistente.php'; ?>

        <div class="pc">
            <?php require __DIR__ . '/../../../includes/barra_privada.php'; ?>

            <?php if ($aviso !== ''): ?>
                <div class="alerta-ok"><?= e($aviso) ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alerta-err"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                    <h2 style="font-size:20px">Listado de citas</h2>
                    <div class="filtro" id="tabsLapsoAsist" style="margin:0">
                        <a class="fbtn <?= ($lapso === 'hoy' && $fechaDesde === '' && $fechaHasta === '') ? 'on' : '' ?>" data-lapso="hoy" href="<?= e(construirUrlQuery('listado_citas.php', ['lapso' => 'hoy', 'id_especialidad' => $idEspecialidad ?: '', 'id_medico' => $idMedicoFiltro ?: '', 'estado' => $estadoFiltro])) ?>">Hoy</a>
                        <a class="fbtn <?= ($lapso === 'semana' && $fechaDesde === '' && $fechaHasta === '') ? 'on' : '' ?>" data-lapso="semana" href="<?= e(construirUrlQuery('listado_citas.php', ['lapso' => 'semana', 'id_especialidad' => $idEspecialidad ?: '', 'id_medico' => $idMedicoFiltro ?: '', 'estado' => $estadoFiltro])) ?>">Próximos 7 días</a>
                        <a class="fbtn <?= ($lapso === 'mes' && $fechaDesde === '' && $fechaHasta === '') ? 'on' : '' ?>" data-lapso="mes" href="<?= e(construirUrlQuery('listado_citas.php', ['lapso' => 'mes', 'id_especialidad' => $idEspecialidad ?: '', 'id_medico' => $idMedicoFiltro ?: '', 'estado' => $estadoFiltro])) ?>">Este mes</a>
                        <a class="fbtn <?= ($lapso === 'todas' && $fechaDesde === '' && $fechaHasta === '') ? 'on' : '' ?>" data-lapso="todas" href="<?= e(construirUrlQuery('listado_citas.php', ['lapso' => 'todas', 'id_especialidad' => $idEspecialidad ?: '', 'id_medico' => $idMedicoFiltro ?: '', 'estado' => $estadoFiltro])) ?>">Todas</a>
                    </div>
                </div>

                <form method="get" action="listado_citas.php" class="filt js-auto-form" id="formFiltrosAgenda">
                    <input type="hidden" name="lapso" id="fLapsoHidden" value="<?= e($lapso) ?>">

                    <div class="campo" style="min-width:150px">
                        <label for="fDesde">Desde</label>
                        <input id="fDesde" name="fecha_desde" type="date" value="<?= e($fechaDesde) ?>">
                    </div>
                    <div class="campo" style="min-width:150px">
                        <label for="fHasta">Hasta</label>
                        <input id="fHasta" name="fecha_hasta" type="date" value="<?= e($fechaHasta) ?>">
                    </div>
                    <div class="campo" style="min-width:190px">
                        <label for="fEspecialidad">Especialidad</label>
                        <select id="fEspecialidad" name="id_especialidad">
                            <option value="">Todas</option>
                            <?php foreach ($especialidades as $esp): ?>
                                <option value="<?= (int) $esp['id_especialidad'] ?>" <?= $idEspecialidad === (int) $esp['id_especialidad'] ? 'selected' : '' ?>>
                                    <?= e($esp['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo" style="min-width:210px">
                        <label for="fMedico">Médico</label>
                        <select id="fMedico" name="id_medico">
                            <option value="">Todos</option>
                            <?php foreach ($medicos as $m):
                                $espIdsMed = is_array($m['especialidad_ids'] ?? null) ? array_map('intval', $m['especialidad_ids']) : [];
                                $visibleEnEsp = ($idEspecialidad === 0 || in_array($idEspecialidad, $espIdsMed, true));
                                if (!$visibleEnEsp) {
                                    continue;
                                }
                            ?>
                                <option
                                    value="<?= (int) $m['id_empleado'] ?>"
                                    data-especialidades="<?= e(implode(',', $espIdsMed)) ?>"
                                    <?= $idMedicoFiltro === (int) $m['id_empleado'] ? 'selected' : '' ?>
                                >
                                    <?= e($m['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <template id="tplCatalogoMedicos">
                            <?php foreach ($medicos as $m):
                                $espIdsMed = is_array($m['especialidad_ids'] ?? null) ? array_map('intval', $m['especialidad_ids']) : [];
                            ?>
                                <option value="<?= (int) $m['id_empleado'] ?>" data-especialidades="<?= e(implode(',', $espIdsMed)) ?>"><?= e($m['nombre']) ?></option>
                            <?php endforeach; ?>
                        </template>
                    </div>
                    <div class="campo" style="min-width:160px">
                        <label for="fEstado">Estado</label>
                        <select id="fEstado" name="estado">
                            <option value="">Todos</option>
                            <option value="programada" <?= $estadoFiltro === 'programada' ? 'selected' : '' ?>>Programadas</option>
                            <option value="pendiente" <?= $estadoFiltro === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                            <option value="confirmada" <?= $estadoFiltro === 'confirmada' ? 'selected' : '' ?>>Confirmada</option>
                            <option value="en_progreso" <?= $estadoFiltro === 'en_progreso' ? 'selected' : '' ?>>En progreso</option>
                            <option value="completada" <?= $estadoFiltro === 'completada' ? 'selected' : '' ?>>Atendida</option>
                            <option value="cancelada" <?= $estadoFiltro === 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
                            <option value="inasistencia" <?= $estadoFiltro === 'inasistencia' ? 'selected' : '' ?>>No asistió</option>
                            <option value="reagendada" <?= $estadoFiltro === 'reagendada' ? 'selected' : '' ?>>Reagendadas</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-p btn-s js-submit-manual" style="height:44px">Filtrar</button>
                    <a class="btn btn-o btn-s" id="btnLimpiarFiltrosAgenda" style="height:44px" href="listado_citas.php">Limpiar</a>
                </form>

                <div id="resultadosListadoAsist">
                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Día</th>
                                <th>Hora</th>
                                <th>Paciente / CURP</th>
                                <th>Médico</th>
                                <th>Especialidad</th>
                                <th>Consultorio</th>
                                <th>Estado</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paginacion['items'] as $c): ?>
                                <tr>
                                    <td><?= e(fechaCortaEs($c['fecha'] ?? null)) ?></td>
                                    <td><?= e($c['hora']) ?></td>
                                    <td>
                                        <strong><?= e($c['paciente']) ?></strong>
                                        <?php if (!empty($c['paciente_curp'])): ?>
                                            <div class="curp-code"><?= e($c['paciente_curp']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($c['medico']) ?></td>
                                    <td><?= e($c['especialidad']) ?></td>
                                    <td><?= e($c['consultorio']) ?></td>
                                    <td>
                                        <?= badgeEstadoCitaHtml((string) $c['estado'], (string) ($c['estado_etiqueta'] ?? ''), !empty($c['reagendada']), (int) ($c['veces_reagendada'] ?? 0)) ?>
                                        <?php if (!empty($c['reagendada']) && !empty($c['inicio_anterior'])): ?>
                                            <div style="font-size:12px;color:var(--suave)">Antes: <?= e(fechaHoraCortaEs($c['inicio_anterior'])) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="acc">
                                        <a class="btn btn-o btn-s" href="<?= e(construirUrlQuery('listado_citas.php', array_merge($filtrosBase, ['pag' => $paginacion['pagina'], 'ver_cita' => (int) $c['id_cita']]))) ?>#modalCita">Ver / Gestionar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (count($citas) === 0): ?>
                        <div class="vacio">No se encontraron citas con los filtros seleccionados.</div>
                    <?php endif; ?>
                </div>

                <?= renderizarPaginacionPhp('listado_citas.php', $paginacion, $filtrosBase, 'citas') ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($citaDetalle): ?>
        <div class="modal-backdrop on" id="modalCita" role="dialog" aria-modal="true" aria-labelledby="tituloModalCita">
            <div class="mc mc-lg">
                <h3 id="tituloModalCita">Detalle y gestión de cita #<?= (int) $citaDetalle['id_cita'] ?></h3>

                <?php if ($error !== ''): ?>
                    <div class="alerta-err"><?= e($error) ?></div>
                <?php endif; ?>

                <div class="kv" style="margin-bottom:14px">
                    <b>Fecha y hora</b><span><?= e(fechaLargaEs($citaDetalle['fecha'] ?? null)) ?> · <?= e($citaDetalle['hora']) ?> – <?= e($citaDetalle['hora_fin']) ?></span>
                    <b>Paciente</b><span><strong><?= e($citaDetalle['paciente']['nombre'] ?? '') ?></strong></span>
                    <b>CURP</b><span class="curp-code"><?= e(($citaDetalle['paciente']['curp'] ?? '') ?: 'Sin CURP registrada') ?></span>
                    <b>Teléfono</b><span><?= e($citaDetalle['paciente']['telefono'] ?? '—') ?></span>
                    <b>Médico</b><span><?= e($citaDetalle['medico']['nombre'] ?? '') ?></span>
                    <b>Especialidad</b><span><?= e($citaDetalle['especialidad'] ?? '') ?></span>
                    <b>Consultorio</b><span><?= e($citaDetalle['consultorio'] ?? 'Por asignar') ?></span>
                    <b>Atención</b><span><?= e($citaDetalle['tipo_atencion'] ?? '') ?> — <?= e($citaDetalle['motivo'] ?? '') ?></span>
                    <b>Estado actual</b>
                    <span>
                        <?= badgeEstadoCitaHtml((string) $citaDetalle['estado'], (string) ($citaDetalle['estado_etiqueta'] ?? ''), !empty($citaDetalle['reagendada']), (int) ($citaDetalle['veces_reagendada'] ?? 0)) ?>
                    </span>
                    <?php if (!empty($citaDetalle['reagendada'])): ?>
                        <b>Horario anterior</b><span><?= e(fechaHoraCortaEs($citaDetalle['inicio_anterior'] ?? null)) ?></span>
                        <?php if (!empty($citaDetalle['motivo_reagendamiento'])): ?>
                            <b>Motivo reagendo</b><span><?= e($citaDetalle['motivo_reagendamiento']) ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if (!empty($citaDetalle['motivo_cancelacion'])): ?>
                        <b>Motivo cancelación</b><span><?= e($citaDetalle['motivo_cancelacion']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="sec-form">Cambiar estado de la cita</div>
                <form method="post" action="listado_citas.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="accion" value="cambiar_estado">
                    <input type="hidden" name="id_cita" value="<?= (int) $citaDetalle['id_cita'] ?>">
                    <input type="hidden" name="retorno_query" value="<?= e($queryRetornoStr) ?>">

                    <div class="form-grid-2">
                        <div class="campo">
                            <label for="estadoNuevoCita">Nuevo estado</label>
                            <select id="estadoNuevoCita" name="estado_nuevo" required>
                                <?php
                                $opcionesEstado = [
                                    'pendiente'    => 'Pendiente',
                                    'confirmada'   => 'Confirmada',
                                    'en_progreso'  => 'En progreso',
                                    'completada'   => 'Atendida',
                                    'cancelada'    => 'Cancelada',
                                    'inasistencia' => 'No asistió (inasistencia)',
                                ];
                                foreach ($opcionesEstado as $val => $etq):
                                ?>
                                    <option value="<?= e($val) ?>" <?= ($citaDetalle['estado'] === $val) ? 'selected' : '' ?>><?= e($etq) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="campo">
                            <label for="obsEstadoCita">Observación / motivo</label>
                            <input id="obsEstadoCita" name="observacion" type="text" maxlength="300" placeholder="Ej. Confirmó asistencia por teléfono / Canceló paciente">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-p btn-s">Actualizar estado</button>
                </form>

                <?php if ($citaDetalle['estado'] !== 'completada'): ?>
                    <div class="sec-form">Reagendar cita (selecciona un bloque disponible)</div>
                    <form method="post" action="listado_citas.php" id="formReagendarCita" data-excluir-cita="<?= (int) $citaDetalle['id_cita'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="accion" value="reagendar">
                        <input type="hidden" name="id_cita" value="<?= (int) $citaDetalle['id_cita'] ?>">
                        <input type="hidden" name="retorno_query" value="<?= e($queryRetornoStr) ?>">
                        <input type="hidden" name="hora_reag" id="reagHora" value="">

                        <div class="form-grid-2">
                            <div class="campo">
                                <label for="reagMedico">Médico</label>
                                <select id="reagMedico" name="id_medico_reag">
                                    <?php foreach ($medicos as $m): ?>
                                        <option value="<?= (int) $m['id_empleado'] ?>" <?= ((int) ($citaDetalle['medico']['id_empleado'] ?? 0) === (int) $m['id_empleado']) ? 'selected' : '' ?>>
                                            <?= e($m['nombre']) ?> — <?= e($m['especialidad']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="campo">
                                <label for="reagFecha">Nueva fecha *</label>
                                <input id="reagFecha" name="fecha_reag" type="date" value="<?= e($citaDetalle['fecha'] ?? '') ?>" required>
                            </div>
                        </div>

                        <div class="campo">
                            <label>Bloques de horario (intervalos definidos de 30 min) *</label>
                            <div class="bloques-reag-fila" id="contenedorBloquesReag" role="radiogroup" aria-label="Bloques de horario disponibles">
                                <?php if (count($bloquesReagIniciales) === 0): ?>
                                    <span style="font-size:14px;color:var(--suave)">El médico no tiene bloques configurados en esta fecha. Elige otra fecha.</span>
                                <?php else: ?>
                                    <?php foreach ($bloquesReagIniciales as $bl):
                                        $estBl = (string) ($bl['estado_espacio'] ?? 'disponible');
                                        $esActual = ($estBl === 'actual' || !empty($bl['es_cita_actual']));
                                        $habilitado = ($estBl === 'disponible');
                                        $motivoTooltip = $esActual
                                            ? 'Bloque actual de esta cita'
                                            : ($estBl === 'bloqueado' ? ('Bloqueado: ' . ($bl['bloqueo']['motivo'] ?? '')) : ($estBl === 'ocupado' ? 'Ocupado por otra cita' : 'Disponible'));
                                    ?>
                                        <button
                                            type="button"
                                            class="bloque-pill <?= $esActual ? 'es-actual' : '' ?>"
                                            data-hora="<?= e($bl['hora']) ?>"
                                            title="<?= e($motivoTooltip) ?>"
                                            <?= $habilitado ? '' : 'disabled' ?>
                                        >
                                            <?= e($bl['hora']) ?><?= $esActual ? ' (Actual)' : '' ?>
                                        </button>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <small id="estadoSeleccionBloque" style="color:var(--suave)">Haz clic en un bloque libre para seleccionarlo.</small>
                            <p class="err oculto" id="errReagBloque" style="margin:4px 0 0"></p>
                        </div>

                        <div class="campo">
                            <label for="reagMotivo">Motivo del reagendamiento</label>
                            <input id="reagMotivo" name="motivo_reagendamiento" type="text" maxlength="400" placeholder="Ej. Solicitud del paciente / Reacomodo por bloqueo del médico">
                        </div>
                        <button type="submit" class="btn btn-warn btn-s">Guardar reagendamiento</button>
                    </form>
                <?php endif; ?>

                <?php $histCita = is_array($citaDetalle['historial'] ?? null) ? $citaDetalle['historial'] : []; ?>
                <div class="sec-form">Historial de cambios (<?= count($histCita) ?>)</div>
                <?php if (count($histCita) === 0): ?>
                    <p style="font-size:14px;color:var(--suave);margin:0">Sin movimientos registrados.</p>
                <?php else: ?>
                    <div class="hist-lista">
                        <?php foreach ($histCita as $h): ?>
                            <div class="hist-item">
                                <div class="hist-item-cab">
                                    <strong><?= e(ucfirst(str_replace('_', ' ', (string) $h['accion']))) ?></strong>
                                    <span style="font-size:12px;color:var(--suave)"><?= e(fechaHoraCortaEs($h['fecha_evento'] ?? null)) ?> · <?= e($h['usuario'] ?? 'Sistema') ?></span>
                                </div>
                                <div style="font-size:13px;color:var(--suave)">
                                    <?php if (!empty($h['estado_anterior']) || !empty($h['estado_nuevo'])): ?>
                                        <?= e($h['estado_anterior'] ?: '—') ?> → <b><?= e($h['estado_nuevo'] ?: '—') ?></b> ·
                                    <?php endif; ?>
                                    <?= e($h['observacion'] ?? '') ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="pie" style="margin-top:16px">
                    <a class="btn btn-o" href="<?= e($urlCerrarModal) ?>">Cerrar</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script src="<?= e(urlAssetVersionado('scripts/asistente/agenda.js', '../../../')) ?>"></script>
</body>
</html>
