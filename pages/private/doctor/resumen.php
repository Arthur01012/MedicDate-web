<?php
declare(strict_types=1);

$rolesPermitidos = ['medico'];
require __DIR__ . '/../../../includes/guardia.php';
require_once __DIR__ . '/../../../includes/helpers_vista.php';

$tokenApi = obtenerTokenSesionWeb();
$error    = '';

$resp = consumirEndpointApi('priv_doc/resumen.php', 'GET', [], null, $tokenApi);
$datos = $resp['ok'] && is_array($resp['datos'] ?? null) ? $resp['datos'] : [];
if (!$resp['ok']) {
    $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo cargar el resumen médico.';
}

$medico        = is_array($datos['medico'] ?? null) ? $datos['medico'] : [];
$resumen       = is_array($datos['resumen'] ?? null) ? $datos['resumen'] : [];
$siguienteCita = is_array($datos['siguiente_cita'] ?? null) ? $datos['siguiente_cita'] : null;
$grafica7Dias  = is_array($datos['grafica_7_dias'] ?? null) ? $datos['grafica_7_dias'] : [];
$agendaHoy     = is_array($datos['agenda_hoy'] ?? null) ? $datos['agenda_hoy'] : [];

$maxGraf = 1;
foreach ($grafica7Dias as $g) {
    $t = (int) ($g['total'] ?? 0);
    if ($t > $maxGraf) {
        $maxGraf = $t;
    }
}

$activo      = 'resumen';
$titulo      = 'Resumen';
$etiquetaRol = 'Médico';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Resumen del médico</title>
    <link rel="stylesheet" href="<?= e(urlAssetVersionado('styles/panel_privado.css', '../../../')) ?>">
</head>
<body>
    <div class="priv">
        <?php require __DIR__ . '/../../../includes/menu_doctor.php'; ?>

        <div class="pc">
            <?php require __DIR__ . '/../../../includes/barra_privada.php'; ?>

            <?php if ($error !== ''): ?>
                <div class="alerta-err"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="panel" style="display:flex;flex-wrap:wrap;gap:16px;align-items:center;justify-content:space-between">
                <div>
                    <h2 style="font-size:22px">Hola, <?= e($medico['nombre'] ?? ($_SESSION['nombre'] ?? 'Médico')) ?></h2>
                    <p style="margin:4px 0 0;color:var(--suave)">
                        <?= e($medico['especialidades'] ?? 'Medicina general') ?>
                        <?php if (!empty($medico['dias_atencion'])): ?>
                            · <?= e($medico['dias_atencion']) ?>
                        <?php endif; ?>
                        <?php if (!empty($medico['horario'])): ?>
                            (<?= e($medico['horario']) ?>)
                        <?php endif; ?>
                    </p>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <a class="btn btn-p btn-s" href="./horarios.php">Horarios y bloqueos</a>
                    <a class="btn btn-o btn-s" href="../../../index.php#medicos">Ver portal público</a>
                </div>
            </div>

            <div class="resu">
                <div class="card"><b><?= (int) ($resumen['citas_hoy'] ?? 0) ?></b><span>Citas hoy</span></div>
                <div class="card"><b><?= (int) ($resumen['por_atender_hoy'] ?? 0) ?></b><span>Por atender hoy</span></div>
                <div class="card"><b><?= (int) ($resumen['atendidas_hoy'] ?? 0) ?></b><span>Atendidas hoy</span></div>
                <div class="card"><b><?= (int) ($resumen['proximos_7_dias'] ?? 0) ?></b><span>Próximos 7 días</span></div>
                <div class="card"><b><?= (int) ($resumen['pacientes'] ?? 0) ?></b><span>Pacientes</span></div>
                <div class="card"><b><?= (int) ($resumen['bloqueos_vigentes'] ?? 0) ?></b><span>Bloqueos vigentes</span></div>
            </div>

            <div class="grid g2">
                <div class="panel">
                    <h3 style="font-size:18px;margin-bottom:12px">Siguiente por atender</h3>
                    <?php if ($siguienteCita): ?>
                        <div class="kv" style="margin-bottom:14px">
                            <b>Fecha y hora</b><span><?= e(fechaCortaEs($siguienteCita['fecha'] ?? null)) ?> · <strong><?= e($siguienteCita['hora']) ?></strong></span>
                            <b>Paciente</b><span><strong><?= e($siguienteCita['paciente']) ?></strong></span>
                            <?php if (!empty($siguienteCita['paciente_curp'])): ?>
                                <b>CURP</b><span class="curp-code"><?= e($siguienteCita['paciente_curp']) ?></span>
                            <?php endif; ?>
                            <b>Motivo</b><span><?= e($siguienteCita['motivo']) ?></span>
                            <b>Estado</b><span><?= badgeEstadoCitaHtml((string) $siguienteCita['estado'], (string) ($siguienteCita['estado_etiqueta'] ?? ''), !empty($siguienteCita['reagendada'])) ?></span>
                        </div>
                        <a class="btn btn-p btn-s" href="./mi_agenda.php?ver_cita=<?= (int) $siguienteCita['id_cita'] ?>#modalCita">Abrir cita y notas</a>
                    <?php else: ?>
                        <p style="margin:0;color:var(--suave)">No tienes citas pendientes por atender en este momento.</p>
                    <?php endif; ?>
                </div>

                <div class="panel">
                    <h3 style="font-size:18px;margin-bottom:12px">Citas de los próximos 7 días</h3>
                    <div style="display:flex;gap:10px;align-items:flex-end;height:130px;padding-top:10px">
                        <?php foreach ($grafica7Dias as $g): ?>
                            <?php
                            $tot = (int) ($g['total'] ?? 0);
                            $pct = max(8, (int) round(($tot / $maxGraf) * 100));
                            $esHoy = !empty($g['es_hoy']);
                            ?>
                            <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;height:100%;justify-content:flex-end">
                                <span style="font-size:13px;font-weight:700;color:var(--texto)"><?= $tot ?></span>
                                <div style="width:100%;max-width:34px;height:<?= $pct ?>%;border-radius:8px 8px 4px 4px;background:<?= $esHoy ? 'var(--azul)' : 'var(--azul-claro)' ?>"></div>
                                <span style="font-size:12px;color:<?= $esHoy ? 'var(--azul-osc)' : 'var(--suave)' ?>;font-weight:<?= $esHoy ? '700' : '400' ?>"><?= e($g['dia'] ?? '') ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;gap:12px;flex-wrap:wrap">
                    <h3 style="font-size:18px">Agenda de hoy</h3>
                    <a class="btn btn-o btn-s" href="./mi_agenda.php">Ver toda mi agenda y disponibilidad</a>
                </div>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Día</th>
                                <th>Hora</th>
                                <th>Paciente / CURP</th>
                                <th>Motivo</th>
                                <th>Estado</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agendaHoy as $c): ?>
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
                                    <td><?= badgeEstadoCitaHtml((string) $c['estado'], (string) ($c['estado_etiqueta'] ?? ''), !empty($c['reagendada'])) ?></td>
                                    <td class="acc">
                                        <a class="btn btn-o btn-s" href="./mi_agenda.php?ver_cita=<?= (int) $c['id_cita'] ?>#modalCita">Atender / Ver</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (count($agendaHoy) === 0): ?>
                        <div class="vacio">No tienes citas programadas para hoy.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="../../../scripts/doctor/resumen.js"></script>
</body>
</html>
