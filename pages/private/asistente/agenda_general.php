<?php
declare(strict_types=1);

$rolesPermitidos = ['asistente', 'administrador'];
require __DIR__ . '/../../../includes/guardia.php';
require_once __DIR__ . '/../../../includes/helpers_vista.php';

$tokenApi = obtenerTokenSesionWeb();
$error    = '';

$dispMedico = (int) ($_GET['disp_medico'] ?? 0);
$dispFecha  = trim((string) ($_GET['disp_fecha'] ?? date('Y-m-d')));

$filtrosBase = [
    'disp_medico' => $dispMedico > 0 ? $dispMedico : '',
    'disp_fecha'  => $dispFecha,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = strtolower(trim((string) ($_POST['accion'] ?? '')));
    $retornoQuery = trim((string) ($_POST['retorno_query'] ?? ''));
    $urlRetorno = 'agenda_general.php' . ($retornoQuery !== '' ? ('?' . $retornoQuery) : '');

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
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

$respAgenda = consumirEndpointApi('apis_asist/agenda_general.php', 'GET', ['lapso' => 'hoy'], null, $tokenApi);
$resumen       = is_array($respAgenda['datos']['resumen'] ?? null) ? $respAgenda['datos']['resumen'] : [];
$medicos       = is_array($respAgenda['datos']['medicos'] ?? null) ? $respAgenda['datos']['medicos'] : [];
$tiposAtencion = is_array($respAgenda['datos']['tipos_atencion'] ?? null) ? $respAgenda['datos']['tipos_atencion'] : [];

if (!$respAgenda['ok'] && $error === '') {
    $error = $respAgenda['error'] !== '' ? $respAgenda['error'] : 'No se pudo cargar la agenda general.';
}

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

$respPacs = consumirEndpointApi('apis_asist/ficha_pacientes.php', 'GET', ['estado' => 'activo'], null, $tokenApi);
$pacientesActivos = ($respPacs['ok'] && is_array($respPacs['datos']['pacientes'] ?? null))
    ? $respPacs['datos']['pacientes']
    : [];

$activo      = 'agenda';
$titulo      = 'Agenda general';
$etiquetaRol = 'Asistente';
$avisosMapa  = [
    'creada' => 'Nueva cita registrada correctamente en el bloque seleccionado.',
];
$aviso = $avisosMapa[(string) ($_GET['ok'] ?? '')] ?? '';
$csrf  = tokenCsrf();

$queryRetornoStr = http_build_query(array_filter($filtrosBase, static fn($v): bool => $v !== '' && $v !== null));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Agenda general</title>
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

            <div class="resu">
                <div class="card"><b><?= (int) ($resumen['citas_hoy'] ?? 0) ?></b><span>Citas de hoy</span></div>
                <div class="card"><b><?= (int) ($resumen['programadas'] ?? 0) ?></b><span>Programadas</span></div>
                <div class="card"><b><?= (int) ($resumen['pacientes'] ?? 0) ?></b><span>Pacientes activos</span></div>
                <div class="card"><b><?= (int) ($resumen['medicos'] ?? 0) ?></b><span>Médicos activos</span></div>
            </div>

            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                    <div>
                        <h2 style="font-size:20px">Disponibilidad por médico</h2>
                        <p style="margin:4px 0 0;font-size:14px;color:var(--suave)">
                            Consulta los horarios del día: espacios libres, citas ocupadas y horarios bloqueados.
                        </p>
                    </div>
                </div>

                <form method="get" action="agenda_general.php" class="filt js-auto-form" id="formDisponibilidad">
                    <div class="campo" style="min-width:280px">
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
                    <button type="submit" class="btn btn-p btn-s js-submit-manual" style="height:44px">Ver disponibilidad</button>
                </form>

                <div id="resultadosDisponibilidadAsist">
                <?php if ($errorDisp !== ''): ?>
                    <div class="alerta-err"><?= e($errorDisp) ?></div>
                <?php elseif ($disponibilidad !== null): ?>
                    <?php
                    $resEsp = $disponibilidad['resumen_espacios'] ?? [];
                    $espacios = is_array($disponibilidad['espacios'] ?? null) ? $disponibilidad['espacios'] : [];
                    $medDisp = $disponibilidad['medico'] ?? [];
                    ?>
                    <div class="disp-carrusel-cab">
                        <div class="disp-resumen">
                            <strong><?= e($medDisp['nombre'] ?? '') ?></strong>
                            <span>(<?= e($medDisp['especialidades'] ?? '') ?>)</span>
                            <span>· <?= e(fechaLargaEs($disponibilidad['fecha'] ?? $dispFecha)) ?></span>
                            <span class="badge b-ok"><?= (int) ($resEsp['disponibles'] ?? 0) ?> disponibles</span>
                            <span class="badge b-azul"><?= (int) ($resEsp['ocupados'] ?? 0) ?> ocupados</span>
                            <span class="badge b-rojo"><?= (int) ($resEsp['bloqueados'] ?? 0) ?> bloqueados</span>
                        </div>
                    </div>

                    <?php if (count($espacios) === 0): ?>
                        <div class="vacio" style="padding:20px 0">Este médico no tiene horarios configurados para la fecha seleccionada.</div>
                    <?php else: ?>
                        <div class="tw">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Horario</th>
                                        <th>Consultorio</th>
                                        <th>Paciente / Detalle</th>
                                        <th>Estado</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($espacios as $sp): ?>
                                        <?php
                                        $tipoSp = (string) ($sp['estado_espacio'] ?? 'disponible');
                                        $citaSp = is_array($sp['cita'] ?? null) ? $sp['cita'] : null;
                                        $bloqSp = is_array($sp['bloqueo'] ?? null) ? $sp['bloqueo'] : null;
                                        $esReagSp = $citaSp && !empty($citaSp['reagendada']);
                                        ?>
                                        <tr>
                                            <td><strong><?= e($sp['hora']) ?> – <?= e($sp['hora_fin']) ?></strong></td>
                                            <td><?= e($sp['consultorio'] ?? '') ?></td>
                                            <td>
                                                <?php if ($tipoSp === 'ocupado' && $citaSp): ?>
                                                    <strong><?= e($citaSp['paciente']) ?></strong>
                                                    <?php if (!empty($citaSp['curp'])): ?>
                                                        <div class="curp-code"><?= e($citaSp['curp']) ?></div>
                                                    <?php endif; ?>
                                                    <div style="font-size:12px;color:var(--suave)"><?= e($citaSp['tipo_atencion']) ?></div>
                                                <?php elseif ($tipoSp === 'bloqueado' && $bloqSp): ?>
                                                    <strong style="color:#8C1D18"><?= e($bloqSp['motivo']) ?></strong>
                                                <?php else: ?>
                                                    <span style="color:var(--verde)">Espacio disponible para consulta</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($tipoSp === 'ocupado' && $citaSp): ?>
                                                    <?= badgeEstadoCitaHtml((string) $citaSp['estado'], (string) ($citaSp['estado_etiqueta'] ?? ''), $esReagSp, (int) ($citaSp['veces_reagendada'] ?? 0)) ?>
                                                <?php elseif ($tipoSp === 'bloqueado'): ?>
                                                    <span class="badge b-rojo">Bloqueado</span>
                                                <?php else: ?>
                                                    <span class="badge b-ok">Libre</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="acc">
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
                                                    <a class="btn btn-o btn-s" href="<?= e(construirUrlQuery('listado_citas.php', ['ver_cita' => (int) $citaSp['id_cita']])) ?>#modalCita">Gestionar</a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                </div>
            </div>

        </div>
    </div>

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
                                    <?= e($ta['nombre']) ?>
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

    <script src="<?= e(urlAssetVersionado('scripts/asistente/agenda.js', '../../../')) ?>"></script>
</body>
</html>
