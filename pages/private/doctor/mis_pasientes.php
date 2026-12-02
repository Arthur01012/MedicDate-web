<?php
declare(strict_types=1);

$rolesPermitidos = ['medico'];
require __DIR__ . '/../../../includes/guardia.php';
require_once __DIR__ . '/../../../includes/helpers_vista.php';

$tokenApi = obtenerTokenSesionWeb();
$error    = '';

$busqueda  = trim((string) ($_GET['busqueda'] ?? ''));
$paginaSol = max(1, (int) ($_GET['pag'] ?? 1));
$filtrosBase = ['busqueda' => $busqueda];

// =========================================================================
// PROCESAMIENTO POST (GUARDAR ALERGIAS/NOTAS O MARCAR CANCELÓ/NO ASISTIÓ)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = strtolower(trim((string) ($_POST['accion'] ?? '')));

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } elseif ($accion === 'guardar_expediente') {
        $idPac = (int) ($_POST['id_paciente'] ?? 0);
        $resp = consumirEndpointApi('priv_doc/cargar_pacientes.php', 'POST', [], [
            'id_paciente'   => $idPac,
            'alergias'      => trim((string) ($_POST['alergias'] ?? '')),
            'notas_medicas' => trim((string) ($_POST['notas_medicas'] ?? '')),
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: ' . construirUrlQuery('mis_pasientes.php', array_merge($filtrosBase, ['ver' => $idPac, 'ok' => 'expediente'])) . '#modalHistorial', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudieron actualizar las alergias y notas médicas.';
    } elseif (in_array($accion, ['cancelar', 'inasistencia'], true)) {
        $idCita = (int) ($_POST['id_cita'] ?? 0);
        $idPacVer = (int) ($_POST['id_paciente_ver'] ?? 0);
        $resp = consumirEndpointApi('priv_doc/notas_cita.php', 'POST', [], [
            'id_cita'     => $idCita,
            'accion'      => $accion,
            'observacion' => trim((string) ($_POST['observacion'] ?? '')),
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: ' . construirUrlQuery('mis_pasientes.php', array_merge($filtrosBase, ['ver' => $idPacVer, 'ok' => 'cita_' . $accion])) . '#modalHistorial', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo actualizar el estado de la cita.';
    }
}

// =========================================================================
// CARGA DE MIS PACIENTES (CON CURP) Y PAGINACIÓN 20/PÁGINA
// =========================================================================
$respLista = consumirEndpointApi('priv_doc/cargar_pacientes.php', 'GET', ['busqueda' => $busqueda], null, $tokenApi);
$pacientes = ($respLista['ok'] && is_array($respLista['datos']['pacientes'] ?? null))
    ? $respLista['datos']['pacientes']
    : [];
if (!$respLista['ok'] && $error === '') {
    $error = $respLista['error'] !== '' ? $respLista['error'] : 'No se pudieron cargar tus pacientes.';
}

$paginacion = paginarArreglo($pacientes, $paginaSol, 20);

// Detalle e historial de un paciente (?ver=ID)
$verPac = null;
$verHistorial = [];
$verResumen = [];
$idVer = (int) ($_GET['ver'] ?? 0);
if ($idVer > 0) {
    $respDet = consumirEndpointApi('priv_doc/cargar_pacientes.php', 'GET', ['id_paciente' => $idVer], null, $tokenApi);
    if ($respDet['ok'] && is_array($respDet['datos']['paciente'] ?? null)) {
        $verPac = $respDet['datos']['paciente'];
        $verHistorial = is_array($respDet['datos']['historial'] ?? null) ? $respDet['datos']['historial'] : [];
        $verResumen = is_array($respDet['datos']['resumen_citas'] ?? null) ? $respDet['datos']['resumen_citas'] : [];
    }
}

$activo      = 'pacientes';
$titulo      = 'Mis pacientes';
$etiquetaRol = 'Médico';
$avisosMapa  = [
    'expediente'        => 'Alergias y notas médicas actualizadas correctamente.',
    'cita_cancelar'     => 'La cita fue marcada como Cancelada en el historial.',
    'cita_inasistencia' => 'La cita fue marcada como No asistió (inasistencia).',
];
$aviso = $avisosMapa[(string) ($_GET['ok'] ?? '')] ?? '';
$csrf  = tokenCsrf();
$urlBaseTabla = construirUrlQuery('mis_pasientes.php', array_merge($filtrosBase, ['pag' => $paginacion['pagina']]));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Mis pacientes</title>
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

            <div class="panel">
                <p style="margin:0 0 14px;color:var(--suave)">
                    Consulta tus pacientes por CURP o nombre, revisa su historial de consultas, registra alergias y marca cancelaciones o inasistencias.
                </p>

                <form method="get" action="mis_pasientes.php" class="filt" id="formBuscarDocPac">
                    <div class="campo" style="flex:1;min-width:240px">
                        <label for="busqDocPac">Buscar por CURP, nombre, teléfono o alergias</label>
                        <input id="busqDocPac" name="busqueda" type="search" autocomplete="off" value="<?= e($busqueda) ?>" placeholder="CURP, nombre completo o alergia…">
                    </div>
                    <button type="submit" class="btn btn-p btn-s js-submit-manual" style="height:44px">Buscar</button>
                    <?php if ($busqueda !== ''): ?>
                        <a class="btn btn-o btn-s" style="height:44px" href="mis_pasientes.php">Limpiar</a>
                    <?php endif; ?>
                </form>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Paciente</th>
                                <th>CURP</th>
                                <th>Edad</th>
                                <th>Alergias</th>
                                <th>Citas</th>
                                <th>Última / Próxima</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paginacion['items'] as $p): ?>
                                <tr>
                                    <td><strong><?= e($p['nombre']) ?></strong></td>
                                    <td>
                                        <?php if (!empty($p['curp'])): ?>
                                            <span class="curp-code"><?= e($p['curp']) ?></span>
                                        <?php else: ?>
                                            <span style="color:var(--suave);font-size:13px">Sin CURP</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $p['edad'] !== null ? ((int) $p['edad'] . ' años') : '—' ?></td>
                                    <td><?= !empty($p['alergias']) ? ('<span style="color:#8C1D18">' . e($p['alergias']) . '</span>') : '<span style="color:var(--suave)">Ninguna</span>' ?></td>
                                    <td>
                                        <b><?= (int) $p['total_citas'] ?></b>
                                        <?php if ((int) ($p['citas_canceladas'] ?? 0) > 0): ?>
                                            <span class="badge b-rojo" style="font-size:11px;margin-left:4px"><?= (int) $p['citas_canceladas'] ?> canc.</span>
                                        <?php endif; ?>
                                        <?php if ((int) ($p['citas_inasistencia'] ?? 0) > 0): ?>
                                            <span class="badge b-ambar" style="font-size:11px;margin-left:4px"><?= (int) $p['citas_inasistencia'] ?> falta</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:13px">
                                        <?php if (!empty($p['ultima_consulta'])): ?>
                                            <div>Últ: <?= e(fechaCortaEs($p['ultima_consulta'])) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($p['proxima_cita_fecha'])): ?>
                                            <div style="color:var(--azul-osc)">Próx: <?= e(fechaCortaEs($p['proxima_cita_fecha'])) ?> <?= e($p['proxima_cita_hora'] ?? '') ?></div>
                                        <?php elseif (empty($p['ultima_consulta'])): ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td class="acc">
                                        <a class="btn btn-o btn-s" href="<?= e(construirUrlQuery('mis_pasientes.php', array_merge($filtrosBase, ['pag' => $paginacion['pagina'], 'ver' => (int) $p['id_paciente']]))) ?>#modalHistorial">Historial</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (count($pacientes) === 0): ?>
                        <div class="vacio">No se encontraron pacientes en tu historial.</div>
                    <?php endif; ?>
                </div>

                <?= renderizarPaginacionPhp('mis_pasientes.php', $paginacion, $filtrosBase, 'pacientes') ?>
            </div>
        </div>
    </div>

    <!-- MODAL: EXPEDIENTE E HISTORIAL DEL PACIENTE CON EL MÉDICO -->
    <?php if ($verPac): ?>
        <div class="modal-backdrop on" id="modalHistorial" role="dialog" aria-modal="true" aria-labelledby="tituloDocHistPac">
            <div class="mc mc-lg">
                <h3 id="tituloDocHistPac"><?= e($verPac['nombre']) ?></h3>

                <div class="kv" style="margin-bottom:14px">
                    <b>CURP</b><span class="curp-code"><?= e(($verPac['curp'] ?? '') ?: 'Sin CURP registrada') ?></span>
                    <b>Edad</b><span><?= $verPac['edad'] !== null ? ((int) $verPac['edad'] . ' años') : '—' ?></span>
                    <b>Teléfono</b><span><?= e($verPac['telefono'] ?? '—') ?></span>
                    <b>Correo</b><span><?= e($verPac['correo'] ?? '—') ?></span>
                    <b>Domicilio</b><span><?= e(($verPac['domicilio'] ?? '') ?: 'Sin domicilio registrado') ?></span>
                </div>

                <div class="disp-resumen" style="margin-top:0">
                    <span class="badge b-azul">Total: <?= (int) ($verResumen['total'] ?? count($verHistorial)) ?></span>
                    <span class="badge b-ok">Atendidas: <?= (int) ($verResumen['completadas'] ?? 0) ?></span>
                    <span class="badge b-rojo">Canceladas: <?= (int) ($verResumen['canceladas'] ?? 0) ?></span>
                    <span class="badge b-ambar">No asistió: <?= (int) ($verResumen['inasistencias'] ?? 0) ?></span>
                </div>

                <!-- Alergias y notas médicas editables -->
                <div class="sec-form">Alergias y notas médicas del paciente</div>
                <form method="post" action="mis_pasientes.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="accion" value="guardar_expediente">
                    <input type="hidden" name="id_paciente" value="<?= (int) $verPac['id_paciente'] ?>">
                    <div class="form-grid-2">
                        <div class="campo">
                            <label for="docAlergias">Alergias</label>
                            <textarea id="docAlergias" name="alergias" style="min-height:70px"><?= e($verPac['alergias'] ?? '') ?></textarea>
                        </div>
                        <div class="campo">
                            <label for="docNotasMed">Notas médicas generales</label>
                            <textarea id="docNotasMed" name="notas_medicas" style="min-height:70px"><?= e($verPac['notas_medicas'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-p btn-s">Guardar expediente</button>
                </form>

                <!-- Historial de citas con acciones rápidas -->
                <div class="sec-form">Historial de citas contigo</div>
                <?php if (count($verHistorial) === 0): ?>
                    <p style="font-size:14px;color:var(--suave)">Sin citas registradas.</p>
                <?php else: ?>
                    <div class="hist-lista">
                        <?php foreach ($verHistorial as $c): ?>
                            <div class="hist-item">
                                <div class="hist-item-cab">
                                    <strong><?= e(fechaCortaEs($c['fecha'] ?? null)) ?> · <?= e($c['hora']) ?> — <?= e($c['tipo_atencion']) ?></strong>
                                    <div>
                                        <?= badgeEstadoCitaHtml((string) $c['estado'], (string) ($c['estado_etiqueta'] ?? ''), !empty($c['reagendada']), (int) ($c['veces_reagendada'] ?? 0)) ?>
                                    </div>
                                </div>
                                <div style="font-size:13px;color:var(--suave)">
                                    <?= e($c['consultorio'] ?? 'Por asignar') ?> · <?= e($c['motivo']) ?>
                                </div>
                                <?php if (!empty($c['reagendada']) && !empty($c['inicio_anterior'])): ?>
                                    <div style="font-size:12px;color:#4E1D94;margin-top:4px">
                                        Reagendada (antes: <?= e(fechaHoraCortaEs($c['inicio_anterior'])) ?>)
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($c['notas_internas'])): ?>
                                    <div style="margin-top:6px;padding:8px 10px;border-radius:8px;background:#fff;border:1px solid var(--linea);font-size:13px">
                                        <b>Notas clínicas:</b> <?= e($c['notas_internas']) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($c['motivo_cancelacion'])): ?>
                                    <div style="font-size:12px;color:#8C1D18;margin-top:4px">Motivo cancelación: <?= e($c['motivo_cancelacion']) ?></div>
                                <?php endif; ?>

                                <?php if (!empty($c['puede_cancelar']) || !empty($c['puede_marcar_inasistencia'])): ?>
                                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
                                        <form method="post" action="mis_pasientes.php" style="margin:0" data-confirm="¿Marcar esta cita como Cancelada?">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="accion" value="cancelar">
                                            <input type="hidden" name="id_cita" value="<?= (int) $c['id_cita'] ?>">
                                            <input type="hidden" name="id_paciente_ver" value="<?= (int) $verPac['id_paciente'] ?>">
                                            <input type="hidden" name="observacion" value="Cancelada por el médico desde el historial del paciente.">
                                            <button type="submit" class="btn btn-r btn-s">Marcar canceló</button>
                                        </form>
                                        <form method="post" action="mis_pasientes.php" style="margin:0" data-confirm="¿Marcar que el paciente NO asistió a esta cita?">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="accion" value="inasistencia">
                                            <input type="hidden" name="id_cita" value="<?= (int) $c['id_cita'] ?>">
                                            <input type="hidden" name="id_paciente_ver" value="<?= (int) $verPac['id_paciente'] ?>">
                                            <input type="hidden" name="observacion" value="Paciente no asistió a la consulta programada.">
                                            <button type="submit" class="btn btn-warn btn-s">No asistió</button>
                                        </form>
                                        <a class="btn btn-o btn-s" href="./mi_agenda.php?ver_cita=<?= (int) $c['id_cita'] ?>#modalCita">Abrir en agenda</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="pie" style="margin-top:16px">
                    <a class="btn btn-p" href="<?= e($urlBaseTabla) ?>">Cerrar</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script src="<?= e(urlAssetVersionado('scripts/doctor/pacientes.js', '../../../')) ?>"></script>
</body>
</html>
