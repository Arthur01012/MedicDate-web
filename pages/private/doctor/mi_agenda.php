<?php
declare(strict_types=1);

$rolesPermitidos = ['medico'];
require __DIR__ . '/../../../includes/guardia.php';
require_once __DIR__ . '/../../../includes/helpers_vista.php';

$tokenApi = obtenerTokenSesionWeb();
$error    = '';

// Parámetros GET
$fechaDesde   = trim((string) ($_GET['fecha_desde'] ?? ''));
$fechaHasta   = trim((string) ($_GET['fecha_hasta'] ?? ''));
$lapso        = strtolower(trim((string) ($_GET['lapso'] ?? (($fechaDesde !== '' || $fechaHasta !== '') ? 'todas' : 'hoy'))));
$estadoFiltro = strtolower(trim((string) ($_GET['estado'] ?? '')));
$dispFecha    = trim((string) ($_GET['disp_fecha'] ?? ($fechaDesde !== '' ? $fechaDesde : date('Y-m-d'))));
$paginaSol    = max(1, (int) ($_GET['pag'] ?? 1));

$filtrosBase = [
    'fecha_desde' => $fechaDesde,
    'fecha_hasta' => $fechaHasta,
    'lapso'       => $lapso,
    'estado'      => $estadoFiltro,
    'disp_fecha'  => $dispFecha,
];

// =========================================================================
// PROCESAMIENTO POST (NOTAS / ATENDER / CANCELAR / INASISTENCIA) — CSRF+PRG
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = strtolower(trim((string) ($_POST['accion'] ?? '')));
    $retornoQuery = trim((string) ($_POST['retorno_query'] ?? ''));
    $urlRetorno = 'mi_agenda.php' . ($retornoQuery !== '' ? ('?' . $retornoQuery) : '');

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } elseif (in_array($accion, ['guardar_notas', 'marcar_atendida', 'cancelar', 'inasistencia'], true)) {
        $idCita = (int) ($_POST['id_cita'] ?? 0);
        $resp = consumirEndpointApi('priv_doc/notas_cita.php', 'POST', [], [
            'id_cita'        => $idCita,
            'accion'         => $accion,
            'notas_internas' => trim((string) ($_POST['notas_internas'] ?? '')),
            'observacion'    => trim((string) ($_POST['observacion'] ?? '')),
        ], $tokenApi);

        if ($resp['ok']) {
            $sep = str_contains($urlRetorno, '?') ? '&' : '?';
            header('Location: ' . $urlRetorno . $sep . 'ok=' . $accion . '&ver_cita=' . $idCita . '#modalCita', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo actualizar la cita.';
    }
}

// =========================================================================
// CARGA DE AGENDA DEL MÉDICO Y DISPONIBILIDAD DEL DÍA
// =========================================================================
$paramsAgenda = [];
if ($fechaDesde !== '') $paramsAgenda['fecha_desde'] = $fechaDesde;
if ($fechaHasta !== '') $paramsAgenda['fecha_hasta'] = $fechaHasta;
if ($fechaDesde === '' && $fechaHasta === '') $paramsAgenda['lapso'] = $lapso;
if ($estadoFiltro !== '') $paramsAgenda['estado'] = $estadoFiltro;

$respAgenda = consumirEndpointApi('priv_doc/cargar_agenda_doc.php', 'GET', $paramsAgenda, null, $tokenApi);
$citas = ($respAgenda['ok'] && is_array($respAgenda['datos']['citas'] ?? null))
    ? $respAgenda['datos']['citas']
    : [];
if (!$respAgenda['ok'] && $error === '') {
    $error = $respAgenda['error'] !== '' ? $respAgenda['error'] : 'No se pudo cargar tu agenda.';
}

$paginacion = paginarArreglo($citas, $paginaSol, 20);

// Disponibilidad propia (misma cuadrícula que asistente)
$respDisp = consumirEndpointApi('apis_asist/disponibilidad.php', 'GET', ['fecha' => $dispFecha], null, $tokenApi);
$disponibilidad = $respDisp['ok'] && is_array($respDisp['datos'] ?? null) ? $respDisp['datos'] : null;
$errorDisp = !$respDisp['ok'] ? ($respDisp['error'] !== '' ? $respDisp['error'] : 'No se pudo consultar tu disponibilidad.') : '';

// Detalle de cita si viene ?ver_cita=ID
$citaDetalle = null;
$idVerCita = (int) ($_GET['ver_cita'] ?? 0);
if ($idVerCita > 0) {
    $respDet = consumirEndpointApi('priv_doc/cargar_agenda_doc.php', 'GET', ['id_cita' => $idVerCita], null, $tokenApi);
    if ($respDet['ok'] && is_array($respDet['datos']['cita'] ?? null)) {
        $citaDetalle = $respDet['datos']['cita'];
    }
}

$activo      = 'agenda';
$titulo      = 'Mi agenda';
$etiquetaRol = 'Médico';
$avisosMapa  = [
    'guardar_notas'   => 'Notas clínicas guardadas correctamente.',
    'marcar_atendida' => 'Cita marcada como atendida y registrada en el historial.',
    'cancelar'        => 'Cita marcada como Cancelada y notificada al paciente.',
    'inasistencia'    => 'Cita marcada como No asistió (inasistencia).',
];
$aviso = $avisosMapa[(string) ($_GET['ok'] ?? '')] ?? '';
$csrf  = tokenCsrf();

$queryRetornoStr = http_build_query(array_filter($filtrosBase, static fn($v): bool => $v !== '' && $v !== null));
$urlCerrarModal  = construirUrlQuery('mi_agenda.php', array_merge($filtrosBase, ['pag' => $paginacion['pagina']]));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Mi agenda</title>
    <script>document.documentElement.classList.add('js-activo');</script>
    <link rel="stylesheet" href="<?= e(urlAssetVersionado('styles/panel_privado.css', '../../../')) ?>">
</head>
<body>
    <div class="priv">
        <?php require __DIR__ . '/../../../includes/menu_doctor.php'; ?>

        <div class="pc">
            <?php require __DIR__ . '/../../../includes/barra_privada.php'; ?>

            <?php if ($aviso !== ''): ?>
                <div class="alerta-ok"><?= e($aviso) ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alerta-err"><?= e($error) ?></div>
            <?php endif; ?>

            <!-- PANEL 1: DISPONIBILIDAD DE MI JORNADA -->
            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                    <div>
                        <h2 style="font-size:20px">Disponibilidad de mi jornada</h2>
                        <p style="margin:4px 0 0;font-size:14px;color:var(--suave)">
                            Visualiza todos tus espacios libres, citas programadas y bloques de horario configurados.
                        </p>
                    </div>
                    <a class="btn btn-p btn-s" href="./horarios.php">Configurar horarios y bloqueos</a>
                </div>

                <form method="get" action="mi_agenda.php" class="filt" id="formDispDoc">
                    <input type="hidden" name="fecha_desde" value="<?= e($fechaDesde) ?>">
                    <input type="hidden" name="fecha_hasta" value="<?= e($fechaHasta) ?>">
                    <input type="hidden" name="lapso" value="<?= e($lapso) ?>">
                    <input type="hidden" name="estado" value="<?= e($estadoFiltro) ?>">

                    <div class="campo">
                        <label for="dispFechaDoc">Fecha a visualizar</label>
                        <input id="dispFechaDoc" name="disp_fecha" type="date" value="<?= e($dispFecha) ?>">
                    </div>
                    <button type="submit" class="btn btn-p btn-s js-submit-manual" style="height:44px">Ver espacios</button>
                </form>

                <?php if ($errorDisp !== ''): ?>
                    <div class="alerta-err"><?= e($errorDisp) ?></div>
                <?php elseif ($disponibilidad !== null): ?>
                    <?php
                    $resEsp = $disponibilidad['resumen_espacios'] ?? [];
                    $espacios = is_array($disponibilidad['espacios'] ?? null) ? $disponibilidad['espacios'] : [];
                    $fechaDispReal = (string) ($disponibilidad['fecha'] ?? $dispFecha);
                    ?>
                    <div class="disp-carrusel-cab">
                        <div class="disp-resumen">
                            <strong><?= e(fechaLargaEs($fechaDispReal)) ?></strong>
                            <span class="badge b-ok"><?= (int) ($resEsp['disponibles'] ?? 0) ?> disponibles</span>
                            <span class="badge b-azul"><?= (int) ($resEsp['ocupados'] ?? 0) ?> ocupados</span>
                            <span class="badge b-rojo"><?= (int) ($resEsp['bloqueados'] ?? 0) ?> bloqueados</span>
                        </div>
                        <?php if (count($espacios) > 3): ?>
                            <div class="disp-nav" aria-label="Desplazar bloques de horario">
                                <button type="button" class="disp-nav-btn" data-scroll-target="#carruselDispDoc" data-scroll-dir="-1" title="Desplazar a la izquierda">‹</button>
                                <button type="button" class="disp-nav-btn" data-scroll-target="#carruselDispDoc" data-scroll-dir="1" title="Desplazar a la derecha">›</button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (count($espacios) === 0): ?>
                        <div class="vacio" style="padding:20px 0">No tienes horarios de atención configurados para este día. Puedes agregarlos en <a href="./horarios.php">Horarios y bloqueos</a>.</div>
                    <?php else: ?>
                        <div class="disp-grid" id="carruselDispDoc">
                            <?php foreach ($espacios as $sp): ?>
                                <?php
                                $tipoSp = (string) ($sp['estado_espacio'] ?? 'disponible');
                                $citaSp = is_array($sp['cita'] ?? null) ? $sp['cita'] : null;
                                $bloqSp = is_array($sp['bloqueo'] ?? null) ? $sp['bloqueo'] : null;
                                $esReagSp = $citaSp && !empty($citaSp['reagendada']);
                                $claseCard = $tipoSp === 'ocupado'
                                    ? ('slot-ocupado' . ($esReagSp ? ' es-reag' : ''))
                                    : ($tipoSp === 'bloqueado' ? 'slot-bloqueado' : 'slot-libre');
                                $urlBloquearSlot = construirUrlQuery('./horarios.php', [
                                    'bloquear_inicio' => $fechaDispReal . 'T' . ($sp['hora'] ?? '09:00'),
                                    'bloquear_fin'    => $fechaDispReal . 'T' . ($sp['hora_fin'] ?? '09:30'),
                                ]) . '#modalBloqueo';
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
                                            <span style="color:var(--verde)">Espacio disponible</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="slot-accion">
                                        <?php if ($tipoSp === 'ocupado' && $citaSp): ?>
                                            <a class="btn btn-o btn-s" href="<?= e(construirUrlQuery('mi_agenda.php', array_merge($filtrosBase, ['pag' => $paginacion['pagina'], 'ver_cita' => (int) $citaSp['id_cita']]))) ?>#modalCita">Atender / Notas</a>
                                        <?php elseif ($tipoSp === 'disponible'): ?>
                                            <a class="btn btn-o btn-s" href="<?= e($urlBloquearSlot) ?>">Bloquear</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- PANEL 2: LISTADO DE CITAS CON RANGO DE FECHAS Y PAGINACIÓN 20/PÁGINA -->
            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                    <h2 style="font-size:20px">Mis citas</h2>
                    <div class="filtro" style="margin:0">
                        <a class="fbtn <?= ($lapso === 'hoy' && $fechaDesde === '' && $fechaHasta === '') ? 'on' : '' ?>" href="<?= e(construirUrlQuery('mi_agenda.php', ['lapso' => 'hoy', 'estado' => $estadoFiltro, 'disp_fecha' => $dispFecha])) ?>">Hoy</a>
                        <a class="fbtn <?= ($lapso === 'semana' && $fechaDesde === '' && $fechaHasta === '') ? 'on' : '' ?>" href="<?= e(construirUrlQuery('mi_agenda.php', ['lapso' => 'semana', 'estado' => $estadoFiltro, 'disp_fecha' => $dispFecha])) ?>">Próximos 7 días</a>
                        <a class="fbtn <?= ($lapso === 'mes' && $fechaDesde === '' && $fechaHasta === '') ? 'on' : '' ?>" href="<?= e(construirUrlQuery('mi_agenda.php', ['lapso' => 'mes', 'estado' => $estadoFiltro, 'disp_fecha' => $dispFecha])) ?>">Este mes</a>
                        <a class="fbtn <?= ($lapso === 'todas' && $fechaDesde === '' && $fechaHasta === '') ? 'on' : '' ?>" href="<?= e(construirUrlQuery('mi_agenda.php', ['lapso' => 'todas', 'estado' => $estadoFiltro, 'disp_fecha' => $dispFecha])) ?>">Todas</a>
                    </div>
                </div>

                <form method="get" action="mi_agenda.php" class="filt" id="formFiltrosDoc">
                    <input type="hidden" name="disp_fecha" value="<?= e($dispFecha) ?>">
                    <input type="hidden" name="lapso" id="docLapsoHidden" value="<?= e($lapso) ?>">
                    <div class="campo" style="min-width:155px">
                        <label for="docDesde">Desde</label>
                        <input id="docDesde" name="fecha_desde" type="date" value="<?= e($fechaDesde) ?>">
                    </div>
                    <div class="campo" style="min-width:155px">
                        <label for="docHasta">Hasta</label>
                        <input id="docHasta" name="fecha_hasta" type="date" value="<?= e($fechaHasta) ?>">
                    </div>
                    <div class="campo" style="min-width:170px">
                        <label for="docEstado">Estado</label>
                        <select id="docEstado" name="estado">
                            <option value="">Todos</option>
                            <option value="programada" <?= $estadoFiltro === 'programada' ? 'selected' : '' ?>>Programadas</option>
                            <option value="completada" <?= $estadoFiltro === 'completada' ? 'selected' : '' ?>>Atendidas</option>
                            <option value="cancelada" <?= $estadoFiltro === 'cancelada' ? 'selected' : '' ?>>Canceladas</option>
                            <option value="inasistencia" <?= $estadoFiltro === 'inasistencia' ? 'selected' : '' ?>>No asistió</option>
                            <option value="reagendada" <?= $estadoFiltro === 'reagendada' ? 'selected' : '' ?>>Reagendadas</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-p btn-s js-submit-manual" style="height:44px">Filtrar</button>
                    <a class="btn btn-o btn-s" style="height:44px" href="mi_agenda.php">Limpiar</a>
                </form>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Día</th>
                                <th>Hora</th>
                                <th>Paciente / CURP</th>
                                <th>Motivo</th>
                                <th>Consultorio</th>
                                <th>Estado</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paginacion['items'] as $c): ?>
                                <tr>
                                    <td><?= e(fechaCortaEs($c['fecha'] ?? null)) ?></td>
                                    <td><strong><?= e($c['hora']) ?></strong></td>
                                    <td>
                                        <strong><?= e($c['paciente']) ?></strong>
                                        <?php if (!empty($c['paciente_curp'])): ?>
                                            <div class="curp-code"><?= e($c['paciente_curp']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($c['motivo']) ?></td>
                                    <td><?= e($c['consultorio']) ?></td>
                                    <td>
                                        <?= badgeEstadoCitaHtml((string) $c['estado'], (string) ($c['estado_etiqueta'] ?? ''), !empty($c['reagendada']), (int) ($c['veces_reagendada'] ?? 0)) ?>
                                        <?php if (!empty($c['reagendada']) && !empty($c['inicio_anterior'])): ?>
                                            <div style="font-size:12px;color:var(--suave)">Antes: <?= e(fechaHoraCortaEs($c['inicio_anterior'])) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="acc">
                                        <a class="btn btn-o btn-s" href="<?= e(construirUrlQuery('mi_agenda.php', array_merge($filtrosBase, ['pag' => $paginacion['pagina'], 'ver_cita' => (int) $c['id_cita']]))) ?>#modalCita">Atender / Ver</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (count($citas) === 0): ?>
                        <div class="vacio">No hay citas en el periodo seleccionado.</div>
                    <?php endif; ?>
                </div>

                <?= renderizarPaginacionPhp('mi_agenda.php', $paginacion, $filtrosBase, 'citas') ?>
            </div>
        </div>
    </div>

    <!-- MODAL: ATENCIÓN DE CITA DEL MÉDICO (NOTAS, ATENDIDA, CANCELÓ, NO ASISTIÓ) -->
    <?php if ($citaDetalle): ?>
        <div class="modal-backdrop on" id="modalCita" role="dialog" aria-modal="true" aria-labelledby="tituloModalDocCita">
            <div class="mc mc-lg">
                <h3 id="tituloModalDocCita">Consulta #<?= (int) $citaDetalle['id_cita'] ?></h3>

                <div class="kv" style="margin-bottom:14px">
                    <b>Fecha y hora</b><span><?= e(fechaLargaEs($citaDetalle['fecha'] ?? null)) ?> · <?= e($citaDetalle['hora']) ?> – <?= e($citaDetalle['hora_fin']) ?></span>
                    <b>Paciente</b><span><strong><?= e($citaDetalle['paciente']['nombre'] ?? '') ?></strong> (<?= ($citaDetalle['paciente']['edad'] ?? null) !== null ? ((int) $citaDetalle['paciente']['edad'] . ' años') : 'Edad N/D' ?>)</span>
                    <b>CURP</b><span class="curp-code"><?= e(($citaDetalle['paciente']['curp'] ?? '') ?: 'Sin CURP') ?></span>
                    <b>Teléfono</b><span><?= e($citaDetalle['paciente']['telefono'] ?? '—') ?></span>
                    <b>Alergias</b><span style="color:#8C1D18"><?= e(($citaDetalle['paciente']['alergias'] ?? '') ?: 'Ninguna registrada') ?></span>
                    <b>Consultorio</b><span><?= e($citaDetalle['consultorio'] ?? 'Por asignar') ?></span>
                    <b>Motivo</b><span><?= e($citaDetalle['motivo'] ?? '') ?></span>
                    <b>Estado</b>
                    <span><?= badgeEstadoCitaHtml((string) $citaDetalle['estado'], (string) ($citaDetalle['estado_etiqueta'] ?? ''), !empty($citaDetalle['reagendada']), (int) ($citaDetalle['veces_reagendada'] ?? 0)) ?></span>
                    <?php if (!empty($citaDetalle['reagendada']) && !empty($citaDetalle['inicio_anterior'])): ?>
                        <b>Horario anterior</b><span><?= e(fechaHoraCortaEs($citaDetalle['inicio_anterior'])) ?></span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($citaDetalle['puede_editar_notas'])): ?>
                    <div class="sec-form">Notas clínicas internas (privadas del médico)</div>
                    <form method="post" action="mi_agenda.php">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="id_cita" value="<?= (int) $citaDetalle['id_cita'] ?>">
                        <input type="hidden" name="retorno_query" value="<?= e($queryRetornoStr) ?>">

                        <div class="campo">
                            <label for="docNotas">Notas de consulta</label>
                            <textarea id="docNotas" name="notas_internas" style="min-height:110px" placeholder="Escribe hallazgos clínicos, diagnóstico o seguimiento…"><?= e($citaDetalle['notas_internas'] ?? '') ?></textarea>
                        </div>

                        <?php if (empty($citaDetalle['puede_marcar_atendida']) && in_array($citaDetalle['estado'], ['pendiente', 'confirmada', 'en_progreso'], true)): ?>
                            <p style="font-size:13px;color:var(--suave);margin:0 0 10px">Podrás marcarla como atendida a partir de la fecha programada (<?= e($citaDetalle['fecha'] ?? '') ?>).</p>
                        <?php endif; ?>

                        <div style="display:flex;gap:8px;flex-wrap:wrap">
                            <button type="submit" name="accion" value="guardar_notas" class="btn btn-o btn-s">Guardar notas</button>
                            <?php if (!empty($citaDetalle['puede_marcar_atendida'])): ?>
                                <button type="submit" name="accion" value="marcar_atendida" class="btn btn-p btn-s">Marcar como atendida</button>
                            <?php endif; ?>
                        </div>
                    </form>
                <?php endif; ?>

                <?php if (!empty($citaDetalle['puede_cancelar']) || !empty($citaDetalle['puede_marcar_inasistencia'])): ?>
                    <div class="sec-form">Incidencias de asistencia</div>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
                        <form method="post" action="mi_agenda.php" style="flex:1;min-width:220px;margin:0" data-confirm="¿Confirmas marcar esta cita como Cancelada?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="id_cita" value="<?= (int) $citaDetalle['id_cita'] ?>">
                            <input type="hidden" name="accion" value="cancelar">
                            <input type="hidden" name="retorno_query" value="<?= e($queryRetornoStr) ?>">
                            <div class="campo" style="margin-bottom:8px">
                                <label for="motivoCancDoc">Motivo de cancelación</label>
                                <input id="motivoCancDoc" name="observacion" type="text" maxlength="300" placeholder="Ej. Paciente avisó que no podrá acudir">
                            </div>
                            <button type="submit" class="btn btn-r btn-s">Marcar canceló</button>
                        </form>

                        <form method="post" action="mi_agenda.php" style="margin:0" data-confirm="¿Confirmas marcar que el paciente NO asistió?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="id_cita" value="<?= (int) $citaDetalle['id_cita'] ?>">
                            <input type="hidden" name="accion" value="inasistencia">
                            <input type="hidden" name="retorno_query" value="<?= e($queryRetornoStr) ?>">
                            <input type="hidden" name="observacion" value="Paciente no se presentó a consulta.">
                            <button type="submit" class="btn btn-warn btn-s">Marcar no asistió</button>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="pie" style="margin-top:16px">
                    <a class="btn btn-o" href="./mis_pasientes.php?ver=<?= (int) ($citaDetalle['paciente']['id_paciente'] ?? 0) ?>#modalHistorial">Ver historial del paciente</a>
                    <a class="btn btn-p" href="<?= e($urlCerrarModal) ?>">Cerrar</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script src="<?= e(urlAssetVersionado('scripts/doctor/agenda.js', '../../../')) ?>"></script>
</body>
</html>
