<?php
declare(strict_types=1);

$rolesPermitidos = ['asistente', 'administrador'];
require __DIR__ . '/../../../includes/guardia.php';
require_once __DIR__ . '/../../../includes/helpers_vista.php';

$tokenApi = obtenerTokenSesionWeb();
$error    = '';

// Parámetros GET actuales (filtros de tabla + panel de disponibilidad)
$fechaDesde     = trim((string) ($_GET['fecha_desde'] ?? ''));
$fechaHasta     = trim((string) ($_GET['fecha_hasta'] ?? ''));
$lapso          = strtolower(trim((string) ($_GET['lapso'] ?? '')));
$idEspecialidad = (int) ($_GET['id_especialidad'] ?? 0);
$idMedicoFiltro = (int) ($_GET['id_medico'] ?? 0);
$estadoFiltro   = strtolower(trim((string) ($_GET['estado'] ?? '')));
$paginaSol      = max(1, (int) ($_GET['pag'] ?? 1));

$dispMedico = (int) ($_GET['disp_medico'] ?? ($idMedicoFiltro > 0 ? $idMedicoFiltro : 0));
$dispFecha  = trim((string) ($_GET['disp_fecha'] ?? ($fechaDesde !== '' ? $fechaDesde : date('Y-m-d'))));

$filtrosBase = [
    'fecha_desde'     => $fechaDesde,
    'fecha_hasta'     => $fechaHasta,
    'lapso'           => $lapso,
    'id_especialidad' => $idEspecialidad > 0 ? $idEspecialidad : '',
    'id_medico'       => $idMedicoFiltro > 0 ? $idMedicoFiltro : '',
    'estado'          => $estadoFiltro,
    'disp_medico'     => $dispMedico > 0 ? $dispMedico : '',
    'disp_fecha'      => $dispFecha,
];

// =========================================================================
// PROCESAMIENTO POST (CAMBIAR ESTADO / REAGENDAR / CREAR CITA) — CSRF + PRG
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = strtolower(trim((string) ($_POST['accion'] ?? '')));
    $retornoQuery = trim((string) ($_POST['retorno_query'] ?? ''));
    $urlRetorno = 'agenda_general.php' . ($retornoQuery !== '' ? ('?' . $retornoQuery) : '');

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
        $resp = consumirEndpointApi('apis_asist/gestionar_cita.php', 'POST', [], [
            'accion'                => 'reagendar',
            'id_cita'               => $idCita,
            'id_medico'             => (int) ($_POST['id_medico_reag'] ?? 0),
            'fecha'                 => trim((string) ($_POST['fecha_reag'] ?? '')),
            'hora'                  => trim((string) ($_POST['hora_reag'] ?? '')),
            'motivo_reagendamiento' => trim((string) ($_POST['motivo_reagendamiento'] ?? '')),
        ], $tokenApi);

        if ($resp['ok']) {
            $sep = str_contains($urlRetorno, '?') ? '&' : '?';
            header('Location: ' . $urlRetorno . $sep . 'ok=reagendada&ver_cita=' . $idCita . '#modalCita', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo reagendar la cita.';
    } elseif ($accion === 'crear') {
        $resp = consumirEndpointApi('apis_asist/gestionar_cita.php', 'POST', [], [
            'accion'           => 'crear',
            'id_paciente'      => (int) ($_POST['id_paciente'] ?? 0),
            'id_medico'        => (int) ($_POST['id_medico_crear'] ?? 0),
            'id_tipo_atencion' => (int) ($_POST['id_tipo_atencion'] ?? 0),
            'id_consultorio'   => (int) ($_POST['id_consultorio_crear'] ?? 0) ?: null,
            'fecha'            => trim((string) ($_POST['fecha_crear'] ?? '')),
            'hora'             => trim((string) ($_POST['hora_crear'] ?? '')),
            'motivo'           => trim((string) ($_POST['motivo_crear'] ?? '')),
        ], $tokenApi);

        if ($resp['ok']) {
            $sep = str_contains($urlRetorno, '?') ? '&' : '?';
            header('Location: ' . $urlRetorno . $sep . 'ok=creada', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo registrar la nueva cita.';
    }
}

// =========================================================================
// CARGA DE AGENDA GENERAL DESDE API
// =========================================================================
$paramsAgenda = [];
if ($fechaDesde !== '') $paramsAgenda['fecha_desde'] = $fechaDesde;
if ($fechaHasta !== '') $paramsAgenda['fecha_hasta'] = $fechaHasta;
if ($fechaDesde === '' && $fechaHasta === '' && $lapso !== '') $paramsAgenda['lapso'] = $lapso;
if ($idEspecialidad > 0) $paramsAgenda['id_especialidad'] = $idEspecialidad;
if ($idMedicoFiltro > 0) $paramsAgenda['id_medico'] = $idMedicoFiltro;
if ($estadoFiltro !== '') $paramsAgenda['estado'] = $estadoFiltro;

$respAgenda = consumirEndpointApi('apis_asist/agenda_general.php', 'GET', $paramsAgenda, null, $tokenApi);
$resumen        = is_array($respAgenda['datos']['resumen'] ?? null) ? $respAgenda['datos']['resumen'] : [];
$especialidades = is_array($respAgenda['datos']['especialidades'] ?? null) ? $respAgenda['datos']['especialidades'] : [];
$medicos        = is_array($respAgenda['datos']['medicos'] ?? null) ? $respAgenda['datos']['medicos'] : [];
$tiposAtencion  = is_array($respAgenda['datos']['tipos_atencion'] ?? null) ? $respAgenda['datos']['tipos_atencion'] : [];
$citas          = is_array($respAgenda['datos']['citas'] ?? null) ? $respAgenda['datos']['citas'] : [];

if (!$respAgenda['ok'] && $error === '') {
    $error = $respAgenda['error'] !== '' ? $respAgenda['error'] : 'No se pudo cargar la agenda general.';
}

$paginacion = paginarArreglo($citas, $paginaSol, 20);

// Si hay médico seleccionado en el panel de disponibilidad, cargar sus espacios del día
$disponibilidad = null;
$errorDisp = '';
if ($dispMedico === 0 && count($medicos) > 0) {
    $dispMedico = (int) $medicos[0]['id_empleado'];
    $filtrosBase['disp_medico'] = $dispMedico;
}
if ($dispMedico > 0) {
    $respDisp = consumirEndpointApi('apis_asist/disponibilidad.php', 'GET', [
        'id_medico' => $dispMedico,
        'fecha'     => $dispFecha,
    ], null, $tokenApi);
    if ($respDisp['ok']) {
        $disponibilidad = $respDisp['datos'];
    } else {
        $errorDisp = $respDisp['error'] !== '' ? $respDisp['error'] : 'No se pudo consultar la disponibilidad.';
    }
}

// Catálogo de pacientes activos para agendar desde espacio libre
$respPacs = consumirEndpointApi('apis_asist/ficha_pacientes.php', 'GET', ['estado' => 'activo'], null, $tokenApi);
$pacientesActivos = ($respPacs['ok'] && is_array($respPacs['datos']['pacientes'] ?? null))
    ? $respPacs['datos']['pacientes']
    : [];

// Detalle de cita si viene ?ver_cita=ID
$citaDetalle = null;
$idVerCita = (int) ($_GET['ver_cita'] ?? 0);
if ($idVerCita > 0) {
    $respDet = consumirEndpointApi('apis_asist/agenda_general.php', 'GET', ['id_cita' => $idVerCita], null, $tokenApi);
    if ($respDet['ok'] && is_array($respDet['datos']['cita'] ?? null)) {
        $citaDetalle = $respDet['datos']['cita'];
    }
}

$activo      = 'agenda';
$titulo      = 'Agenda general';
$etiquetaRol = 'Asistente';
$avisosMapa  = [
    'estado'     => 'Estado de la cita actualizado correctamente.',
    'reagendada' => 'Cita reagendada correctamente. Se notificó al paciente y quedó marcada como Reagendada.',
    'creada'     => 'Nueva cita registrada correctamente en el espacio seleccionado.',
];
$aviso = $avisosMapa[(string) ($_GET['ok'] ?? '')] ?? '';
$csrf  = tokenCsrf();

$queryRetornoStr = http_build_query(array_filter($filtrosBase, static fn($v): bool => $v !== '' && $v !== null));
$urlCerrarModal  = construirUrlQuery('agenda_general.php', array_merge($filtrosBase, ['pag' => $paginacion['pagina']]));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Agenda general</title>
    <link rel="stylesheet" href="../../../styles/panel_privado.css">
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

            <!-- KPIs de resumen -->
            <div class="resu">
                <div class="card"><b><?= (int) ($resumen['citas_hoy'] ?? 0) ?></b><span>Citas de hoy</span></div>
                <div class="card"><b><?= (int) ($resumen['programadas'] ?? 0) ?></b><span>Programadas</span></div>
                <div class="card"><b><?= (int) ($resumen['pacientes'] ?? 0) ?></b><span>Pacientes activos</span></div>
                <div class="card"><b><?= (int) ($resumen['medicos'] ?? 0) ?></b><span>Médicos activos</span></div>
            </div>

            <!-- PANEL 1: DISPONIBILIDAD POR MÉDICO (CUADRÍCULA DE ESPACIOS) -->
            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                    <div>
                        <h2 style="font-size:20px">Disponibilidad por médico</h2>
                        <p style="margin:4px 0 0;font-size:14px;color:var(--suave)">
                            Consulta los espacios libres, citas ocupadas (con detalle y marca de reagendamiento) y bloqueos del día.
                        </p>
                    </div>
                </div>

                <form method="get" action="agenda_general.php" class="filt">
                    <input type="hidden" name="fecha_desde" value="<?= e($fechaDesde) ?>">
                    <input type="hidden" name="fecha_hasta" value="<?= e($fechaHasta) ?>">
                    <input type="hidden" name="lapso" value="<?= e($lapso) ?>">
                    <input type="hidden" name="id_especialidad" value="<?= $idEspecialidad > 0 ? $idEspecialidad : '' ?>">
                    <input type="hidden" name="id_medico" value="<?= $idMedicoFiltro > 0 ? $idMedicoFiltro : '' ?>">
                    <input type="hidden" name="estado" value="<?= e($estadoFiltro) ?>">

                    <div class="campo" style="min-width:260px">
                        <label for="dispMedico">Médico</label>
                        <select id="dispMedico" name="disp_medico">
                            <?php foreach ($medicos as $m): ?>
                                <option value="<?= (int) $m['id_empleado'] ?>" <?= $dispMedico === (int) $m['id_empleado'] ? 'selected' : '' ?>>
                                    <?= e($m['nombre']) ?> — <?= e($m['especialidad']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="dispFecha">Fecha a consultar</label>
                        <input id="dispFecha" name="disp_fecha" type="date" value="<?= e($dispFecha) ?>">
                    </div>
                    <button type="submit" class="btn btn-p btn-s" style="height:44px">Ver disponibilidad</button>
                </form>

                <?php if ($errorDisp !== ''): ?>
                    <div class="alerta-err"><?= e($errorDisp) ?></div>
                <?php elseif ($disponibilidad !== null): ?>
                    <?php
                    $resEsp = $disponibilidad['resumen_espacios'] ?? [];
                    $espacios = is_array($disponibilidad['espacios'] ?? null) ? $disponibilidad['espacios'] : [];
                    $medDisp = $disponibilidad['medico'] ?? [];
                    ?>
                    <div class="disp-resumen">
                        <strong><?= e($medDisp['nombre'] ?? '') ?></strong>
                        <span>(<?= e($medDisp['especialidades'] ?? '') ?>)</span>
                        <span>· <?= e(fechaLargaEs($disponibilidad['fecha'] ?? $dispFecha)) ?></span>
                        <span class="badge b-ok"><?= (int) ($resEsp['disponibles'] ?? 0) ?> disponibles</span>
                        <span class="badge b-azul"><?= (int) ($resEsp['ocupados'] ?? 0) ?> ocupados</span>
                        <span class="badge b-rojo"><?= (int) ($resEsp['bloqueados'] ?? 0) ?> bloqueados</span>
                    </div>

                    <?php if (count($espacios) === 0): ?>
                        <div class="vacio" style="padding:20px 0">Este médico no tiene horarios configurados para la fecha seleccionada.</div>
                    <?php else: ?>
                        <div class="disp-grid">
                            <?php foreach ($espacios as $sp): ?>
                                <?php
                                $tipoSp = (string) ($sp['estado_espacio'] ?? 'disponible');
                                $citaSp = is_array($sp['cita'] ?? null) ? $sp['cita'] : null;
                                $bloqSp = is_array($sp['bloqueo'] ?? null) ? $sp['bloqueo'] : null;
                                $esReagSp = $citaSp && !empty($citaSp['reagendada']);
                                $claseCard = $tipoSp === 'ocupado'
                                    ? ('slot-ocupado' . ($esReagSp ? ' es-reag' : ''))
                                    : ($tipoSp === 'bloqueado' ? 'slot-bloqueado' : 'slot-libre');
                                ?>
                                <div class="slot-card <?= $claseCard ?>">
                                    <div class="slot-hora">
                                        <span><?= e($sp['hora']) ?> – <?= e($sp['hora_fin']) ?></span>
                                        <?php if ($tipoSp === 'disponible'): ?>
                                            <span class="badge b-ok" style="font-size:11px;padding:1px 8px">Libre</span>
                                        <?php elseif ($tipoSp === 'bloqueado'): ?>
                                            <span class="badge b-rojo" style="font-size:11px;padding:1px 8px">Bloqueado</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="slot-meta">
                                        <span style="font-size:12px"><?= e($sp['consultorio'] ?? '') ?></span>
                                        <?php if ($tipoSp === 'ocupado' && $citaSp): ?>
                                            <strong style="margin-top:4px"><?= e($citaSp['paciente']) ?></strong>
                                            <?php if (!empty($citaSp['curp'])): ?>
                                                <div class="curp-code" style="font-size:11px"><?= e($citaSp['curp']) ?></div>
                                            <?php endif; ?>
                                            <div><?= e($citaSp['tipo_atencion']) ?></div>
                                            <div style="margin-top:4px">
                                                <?= badgeEstadoCitaHtml((string) $citaSp['estado'], (string) ($citaSp['estado_etiqueta'] ?? ''), $esReagSp, (int) ($citaSp['veces_reagendada'] ?? 0)) ?>
                                            </div>
                                        <?php elseif ($tipoSp === 'bloqueado' && $bloqSp): ?>
                                            <strong style="margin-top:4px;color:#8C1D18"><?= e($bloqSp['motivo']) ?></strong>
                                        <?php else: ?>
                                            <span style="color:var(--verde)">Espacio disponible para consulta</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="slot-accion">
                                        <?php if ($tipoSp === 'disponible'): ?>
                                            <button
                                                type="button"
                                                class="btn btn-p btn-s btn-agendar-slot"
                                                data-fecha="<?= e($disponibilidad['fecha'] ?? $dispFecha) ?>"
                                                data-hora="<?= e($sp['hora']) ?>"
                                                data-medico="<?= (int) ($medDisp['id_empleado'] ?? $dispMedico) ?>"
                                                data-medico-nombre="<?= e($medDisp['nombre'] ?? '') ?>"
                                                data-consultorio="<?= (int) ($sp['id_consultorio'] ?? 0) ?>"
                                                data-consultorio-nombre="<?= e($sp['consultorio'] ?? '') ?>"
                                            >Agendar</button>
                                        <?php elseif ($tipoSp === 'ocupado' && $citaSp): ?>
                                            <a class="btn btn-o btn-s" href="<?= e(construirUrlQuery('agenda_general.php', array_merge($filtrosBase, ['pag' => $paginacion['pagina'], 'ver_cita' => (int) $citaSp['id_cita']]))) ?>#modalCita">Gestionar</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- PANEL 2: LISTADO GENERAL DE CITAS CON RANGO DE FECHAS, ESPECIALIDAD Y PAGINACIÓN 20/PÁG -->
            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                    <h2 style="font-size:20px">Listado de citas</h2>
                    <div class="filtro" style="margin:0">
                        <a class="fbtn <?= ($lapso === 'hoy' && $fechaDesde === '' && $fechaHasta === '') ? 'on' : '' ?>" href="<?= e(construirUrlQuery('agenda_general.php', ['lapso' => 'hoy', 'disp_medico' => $dispMedico, 'disp_fecha' => $dispFecha])) ?>">Hoy</a>
                        <a class="fbtn <?= ($lapso === 'semana' && $fechaDesde === '' && $fechaHasta === '') ? 'on' : '' ?>" href="<?= e(construirUrlQuery('agenda_general.php', ['lapso' => 'semana', 'disp_medico' => $dispMedico, 'disp_fecha' => $dispFecha])) ?>">Próximos 7 días</a>
                        <a class="fbtn <?= ($lapso === 'mes' && $fechaDesde === '' && $fechaHasta === '') ? 'on' : '' ?>" href="<?= e(construirUrlQuery('agenda_general.php', ['lapso' => 'mes', 'disp_medico' => $dispMedico, 'disp_fecha' => $dispFecha])) ?>">Este mes</a>
                        <a class="fbtn <?= ($lapso === '' && $fechaDesde === '' && $fechaHasta === '') ? 'on' : '' ?>" href="<?= e(construirUrlQuery('agenda_general.php', ['disp_medico' => $dispMedico, 'disp_fecha' => $dispFecha])) ?>">Todas</a>
                    </div>
                </div>

                <form method="get" action="agenda_general.php" class="filt">
                    <input type="hidden" name="disp_medico" value="<?= $dispMedico > 0 ? $dispMedico : '' ?>">
                    <input type="hidden" name="disp_fecha" value="<?= e($dispFecha) ?>">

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
                    <div class="campo" style="min-width:200px">
                        <label for="fMedico">Médico</label>
                        <select id="fMedico" name="id_medico">
                            <option value="">Todos</option>
                            <?php foreach ($medicos as $m): ?>
                                <option value="<?= (int) $m['id_empleado'] ?>" <?= $idMedicoFiltro === (int) $m['id_empleado'] ? 'selected' : '' ?>>
                                    <?= e($m['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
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
                    <button type="submit" class="btn btn-p btn-s" style="height:44px">Filtrar</button>
                    <a class="btn btn-o btn-s" style="height:44px" href="agenda_general.php">Limpiar</a>
                </form>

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
                                        <a class="btn btn-o btn-s" href="<?= e(construirUrlQuery('agenda_general.php', array_merge($filtrosBase, ['pag' => $paginacion['pagina'], 'ver_cita' => (int) $c['id_cita']]))) ?>#modalCita">Ver / Gestionar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (count($citas) === 0): ?>
                        <div class="vacio">No se encontraron citas con los filtros seleccionados.</div>
                    <?php endif; ?>
                </div>

                <?= renderizarPaginacionPhp('agenda_general.php', $paginacion, $filtrosBase, 'citas') ?>
            </div>
        </div>
    </div>

    <!-- MODAL: DETALLE DE CITA + CAMBIO DE ESTADO + REAGENDAMIENTO + HISTORIAL -->
    <?php if ($citaDetalle): ?>
        <div class="modal-backdrop on" id="modalCita" role="dialog" aria-modal="true" aria-labelledby="tituloModalCita">
            <div class="mc mc-lg">
                <h3 id="tituloModalCita">Detalle y gestión de cita #<?= (int) $citaDetalle['id_cita'] ?></h3>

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

                <!-- Sub-sección: Cambiar estado -->
                <div class="sec-form">Cambiar estado de la cita</div>
                <form method="post" action="agenda_general.php">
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

                <!-- Sub-sección: Reagendar -->
                <?php if ($citaDetalle['estado'] !== 'completada'): ?>
                    <div class="sec-form">Reagendar cita</div>
                    <form method="post" action="agenda_general.php">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="accion" value="reagendar">
                        <input type="hidden" name="id_cita" value="<?= (int) $citaDetalle['id_cita'] ?>">
                        <input type="hidden" name="retorno_query" value="<?= e($queryRetornoStr) ?>">

                        <div class="form-grid-3">
                            <div class="campo">
                                <label for="reagMedico">Médico</label>
                                <select id="reagMedico" name="id_medico_reag">
                                    <?php foreach ($medicos as $m): ?>
                                        <option value="<?= (int) $m['id_empleado'] ?>" <?= ((int) ($citaDetalle['medico']['id_empleado'] ?? 0) === (int) $m['id_empleado']) ? 'selected' : '' ?>>
                                            <?= e($m['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="campo">
                                <label for="reagFecha">Nueva fecha *</label>
                                <input id="reagFecha" name="fecha_reag" type="date" value="<?= e($citaDetalle['fecha'] ?? '') ?>" required>
                            </div>
                            <div class="campo">
                                <label for="reagHora">Nueva hora *</label>
                                <input id="reagHora" name="hora_reag" type="time" value="<?= e($citaDetalle['hora'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="campo">
                            <label for="reagMotivo">Motivo del reagendamiento</label>
                            <input id="reagMotivo" name="motivo_reagendamiento" type="text" maxlength="400" placeholder="Ej. Solicitud del paciente / Reacomodo por bloqueo del médico">
                        </div>
                        <button type="submit" class="btn btn-warn btn-s">Guardar reagendamiento</button>
                    </form>
                <?php endif; ?>

                <!-- Historial de movimientos de la cita -->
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

    <!-- MODAL: AGENDAR CITA DESDE UN ESPACIO LIBRE -->
    <div class="modal-backdrop" id="modalCrearCita" role="dialog" aria-modal="true" aria-labelledby="tituloCrearCita">
        <div class="mc mc-lg">
            <h3 id="tituloCrearCita">Agendar cita en espacio disponible</h3>
            <p id="resumenSlotSeleccionado" style="margin:0 0 14px;font-size:14px;color:var(--azul-osc);font-weight:500"></p>

            <form method="post" action="agenda_general.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="accion" value="crear">
                <input type="hidden" name="retorno_query" value="<?= e($queryRetornoStr) ?>">
                <input type="hidden" name="id_medico_crear" id="crearIdMedico" value="<?= $dispMedico ?>">
                <input type="hidden" name="id_consultorio_crear" id="crearIdConsultorio" value="">
                <input type="hidden" name="fecha_crear" id="crearFecha" value="<?= e($dispFecha) ?>">
                <input type="hidden" name="hora_crear" id="crearHora" value="">

                <div class="campo">
                    <label for="filtroPacienteCita">Buscar paciente por CURP o nombre</label>
                    <input id="filtroPacienteCita" type="search" placeholder="Escribe parte de la CURP o nombre para filtrar la lista…">
                </div>

                <div class="campo">
                    <label for="crearIdPaciente">Paciente *</label>
                    <select id="crearIdPaciente" name="id_paciente" required>
                        <option value="">Selecciona un paciente…</option>
                        <?php foreach ($pacientesActivos as $p): ?>
                            <option value="<?= (int) $p['id_paciente'] ?>" data-texto="<?= e(mb_strtolower(($p['nombre'] ?? '') . ' ' . ($p['curp'] ?? ''), 'UTF-8')) ?>">
                                <?= e($p['nombre']) ?><?= !empty($p['curp']) ? (' — ' . e($p['curp'])) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grid-2">
                    <div class="campo">
                        <label for="crearTipoAtencion">Tipo de atención *</label>
                        <select id="crearTipoAtencion" name="id_tipo_atencion" required>
                            <?php foreach ($tiposAtencion as $ta): ?>
                                <option value="<?= (int) $ta['id_tipo_atencion'] ?>">
                                    <?= e($ta['nombre']) ?> (<?= (int) $ta['duracion_minutos'] ?> min)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="crearMotivo">Motivo de consulta</label>
                        <input id="crearMotivo" name="motivo_crear" type="text" maxlength="300" placeholder="Motivo breve o estudio solicitado">
                    </div>
                </div>

                <div class="pie">
                    <button type="button" class="btn btn-o" id="btnCerrarModalCrear">Cancelar</button>
                    <button type="submit" class="btn btn-p">Confirmar cita</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../../../scripts/asistente/agenda.js"></script>
</body>
</html>
