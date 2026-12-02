<?php
declare(strict_types=1);

$rolesPermitidos = ['medico'];
require __DIR__ . '/../../../includes/guardia.php';
require_once __DIR__ . '/../../../includes/helpers_vista.php';

$tokenApi = obtenerTokenSesionWeb();
$error    = '';

// =========================================================================
// PROCESAMIENTO POST (HORARIOS REGULARES Y BLOQUEOS DE HORARIO) — CSRF+PRG
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = strtolower(trim((string) ($_POST['accion'] ?? '')));

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } elseif ($accion === 'guardar_horario') {
        $resp = consumirEndpointApi('priv_doc/gestionar_horarios.php', 'POST', [], [
            'accion'            => 'guardar_horario',
            'id_horario'        => (int) ($_POST['id_horario'] ?? 0) ?: null,
            'dia_semana'        => (int) ($_POST['dia_semana'] ?? 0),
            'hora_inicio'       => trim((string) ($_POST['hora_inicio'] ?? '')),
            'hora_fin'          => trim((string) ($_POST['hora_fin'] ?? '')),
            'intervalo_minutos' => (int) ($_POST['intervalo_minutos'] ?? 30),
            'id_consultorio'    => (int) ($_POST['id_consultorio'] ?? 0) ?: null,
            'vigencia_desde'    => trim((string) ($_POST['vigencia_desde'] ?? date('Y-m-d'))),
            'vigencia_hasta'    => trim((string) ($_POST['vigencia_hasta'] ?? '')),
            'activo'            => isset($_POST['activo']),
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: horarios.php?ok=horario_guardado', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo guardar el horario.';
    } elseif ($accion === 'eliminar_horario') {
        $resp = consumirEndpointApi('priv_doc/gestionar_horarios.php', 'POST', [], [
            'accion'     => 'eliminar_horario',
            'id_horario' => (int) ($_POST['id_horario'] ?? 0),
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: horarios.php?ok=horario_eliminado', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo eliminar el horario.';
    } elseif ($accion === 'guardar_bloqueo') {
        $resp = consumirEndpointApi('priv_doc/gestionar_horarios.php', 'POST', [], [
            'accion'         => 'guardar_bloqueo',
            'id_bloqueo'     => (int) ($_POST['id_bloqueo'] ?? 0) ?: null,
            'inicio'         => trim((string) ($_POST['inicio'] ?? '')),
            'fin'            => trim((string) ($_POST['fin'] ?? '')),
            'motivo'         => trim((string) ($_POST['motivo'] ?? '')),
            'id_consultorio' => (int) ($_POST['id_consultorio'] ?? 0) ?: null,
        ], $tokenApi);

        if ($resp['ok']) {
            $afectadas = (int) ($resp['datos']['citas_afectadas'] ?? 0);
            $extra = $afectadas > 0 ? ('&afectadas=' . $afectadas) : '';
            header('Location: horarios.php?ok=bloqueo_guardado' . $extra, true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo guardar el bloqueo de horario.';
    } elseif ($accion === 'eliminar_bloqueo') {
        $resp = consumirEndpointApi('priv_doc/gestionar_horarios.php', 'POST', [], [
            'accion'     => 'eliminar_bloqueo',
            'id_bloqueo' => (int) ($_POST['id_bloqueo'] ?? 0),
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: horarios.php?ok=bloqueo_eliminado', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo eliminar el bloqueo.';
    }
}

// =========================================================================
// CARGA DE HORARIOS, BLOQUEOS Y CONSULTORIOS
// =========================================================================
$respDatos = consumirEndpointApi('priv_doc/gestionar_horarios.php', 'GET', [], null, $tokenApi);
$horarios     = ($respDatos['ok'] && is_array($respDatos['datos']['horarios'] ?? null)) ? $respDatos['datos']['horarios'] : [];
$bloqueos     = ($respDatos['ok'] && is_array($respDatos['datos']['bloqueos'] ?? null)) ? $respDatos['datos']['bloqueos'] : [];
$consultorios = ($respDatos['ok'] && is_array($respDatos['datos']['consultorios'] ?? null)) ? $respDatos['datos']['consultorios'] : [];

if (!$respDatos['ok'] && $error === '') {
    $error = $respDatos['error'] !== '' ? $respDatos['error'] : 'No se pudo cargar tu configuración de horarios.';
}

$editarHorario = null;
$idEdHor = (int) ($_GET['editar_horario'] ?? 0);
if ($idEdHor > 0) {
    foreach ($horarios as $h) {
        if ((int) $h['id_horario'] === $idEdHor) {
            $editarHorario = $h;
            break;
        }
    }
}

$editarBloqueo = null;
$idEdBloq = (int) ($_GET['editar_bloqueo'] ?? 0);
if ($idEdBloq > 0) {
    foreach ($bloqueos as $b) {
        if ((int) $b['id_bloqueo'] === $idEdBloq) {
            $editarBloqueo = $b;
            break;
        }
    }
}

$formHor = $editarHorario ?? [
    'id_horario'        => 0,
    'dia_semana'        => 1,
    'hora_inicio'       => '09:00',
    'hora_fin'          => '17:00',
    'intervalo_minutos' => 30,
    'id_consultorio'    => null,
    'vigencia_desde'    => date('Y-m-d'),
    'vigencia_hasta'    => '',
    'activo'            => true,
];

$formBloq = $editarBloqueo ?? [
    'id_bloqueo'     => 0,
    'inicio'         => date('Y-m-d') . ' 13:00:00',
    'fin'            => date('Y-m-d') . ' 14:00:00',
    'motivo'         => '',
    'id_consultorio' => null,
];

$activo      = 'horarios';
$titulo      = 'Horarios y bloqueos';
$etiquetaRol = 'Médico';
$avisosMapa  = [
    'horario_guardado'  => 'Bloque de horario regular guardado correctamente.',
    'horario_eliminado' => 'Bloque de horario regular eliminado.',
    'bloqueo_guardado'  => 'Bloqueo de horario registrado correctamente.',
    'bloqueo_eliminado' => 'Bloqueo de horario eliminado.',
];
$aviso = $avisosMapa[(string) ($_GET['ok'] ?? '')] ?? '';
$citasAfectadas = (int) ($_GET['afectadas'] ?? 0);
if ($aviso !== '' && $citasAfectadas > 0) {
    $aviso .= " Atención (RN17): existen {$citasAfectadas} cita(s) programada(s) en ese intervalo que deberán reagendarse.";
}
$csrf = tokenCsrf();
$diasSemana = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Horarios y bloqueos</title>
    <link rel="stylesheet" href="../../../styles/panel_privado.css">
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

            <!-- SECCIÓN 1: BLOQUEOS DE HORARIO -->
            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px">
                    <div>
                        <h2 style="font-size:20px">Mis bloqueos de horario</h2>
                        <p style="margin:4px 0 0;font-size:14px;color:var(--suave)">
                            Bloquea horas de comida, capacitaciones, cirugías o descansos de temporada. Estos espacios se ocultan en la app móvil y aparecen marcados en la agenda.
                        </p>
                    </div>
                    <a class="btn btn-p btn-s" href="horarios.php#modalBloqueo">+ Agregar bloqueo</a>
                </div>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Inicio</th>
                                <th>Fin</th>
                                <th>Motivo</th>
                                <th>Consultorio</th>
                                <th>Estado</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bloqueos as $b): ?>
                                <tr>
                                    <td><?= e(fechaHoraCortaEs($b['inicio'] ?? null)) ?></td>
                                    <td><?= e(fechaHoraCortaEs($b['fin'] ?? null)) ?></td>
                                    <td><strong><?= e($b['motivo']) ?></strong></td>
                                    <td><?= e($b['consultorio'] ?? 'Solo médico') ?></td>
                                    <td>
                                        <?php if (!empty($b['vigente'])): ?>
                                            <span class="badge b-rojo">Vigente / Próximo</span>
                                        <?php else: ?>
                                            <span class="badge b-gris">Finalizado</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="acc">
                                        <a class="btn btn-o btn-s" href="horarios.php?editar_bloqueo=<?= (int) $b['id_bloqueo'] ?>#modalBloqueo">Editar</a>
                                        <form method="post" action="horarios.php" style="display:inline" data-confirm="¿Eliminar este bloqueo de horario?">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="accion" value="eliminar_bloqueo">
                                            <input type="hidden" name="id_bloqueo" value="<?= (int) $b['id_bloqueo'] ?>">
                                            <button type="submit" class="btn btn-r btn-s">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (count($bloqueos) === 0): ?>
                        <div class="vacio">No tienes bloqueos de horario registrados.</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- SECCIÓN 2: HORARIOS REGULARES DE ATENCIÓN -->
            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px">
                    <div>
                        <h2 style="font-size:20px">Horarios regulares de atención</h2>
                        <p style="margin:4px 0 0;font-size:14px;color:var(--suave)">
                            Define tus bloques semanales (Lunes a Domingo). Para guardias nocturnas 24/7 divide el turno antes y después de las 00:00 (ej. 22:00–23:59 y 00:00–06:00).
                        </p>
                    </div>
                    <a class="btn btn-o btn-s" href="horarios.php#modalHorario">+ Agregar bloque de atención</a>
                </div>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Día</th>
                                <th>Horario</th>
                                <th>Intervalo</th>
                                <th>Consultorio</th>
                                <th>Vigencia</th>
                                <th>Estado</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($horarios as $h): ?>
                                <tr>
                                    <td><strong><?= e($h['dia_nombre']) ?></strong></td>
                                    <td><?= e($h['hora_inicio']) ?> – <?= e($h['hora_fin']) ?></td>
                                    <td><?= (int) $h['intervalo_minutos'] ?> min</td>
                                    <td><?= e($h['consultorio']) ?></td>
                                    <td>
                                        <?= e($h['vigencia_desde']) ?>
                                        <?= !empty($h['vigencia_hasta']) ? (' a ' . e($h['vigencia_hasta'])) : ' (permanente)' ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($h['activo'])): ?>
                                            <span class="badge b-ok">Activo</span>
                                        <?php else: ?>
                                            <span class="badge b-gris">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="acc">
                                        <a class="btn btn-o btn-s" href="horarios.php?editar_horario=<?= (int) $h['id_horario'] ?>#modalHorario">Editar</a>
                                        <form method="post" action="horarios.php" style="display:inline" data-confirm="¿Eliminar este bloque de horario regular?">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="accion" value="eliminar_horario">
                                            <input type="hidden" name="id_horario" value="<?= (int) $h['id_horario'] ?>">
                                            <button type="submit" class="btn btn-r btn-s">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (count($horarios) === 0): ?>
                        <div class="vacio">Aún no tienes horarios regulares registrados.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: AGREGAR / EDITAR BLOQUEO DE HORARIO -->
    <div class="modal-backdrop <?= $editarBloqueo ? 'on' : '' ?>" id="modalBloqueo" role="dialog" aria-modal="true" aria-labelledby="tituloModalBloq">
        <div class="mc">
            <h3 id="tituloModalBloq"><?= $editarBloqueo ? 'Editar bloqueo de horario' : 'Nuevo bloqueo de horario' ?></h3>

            <form method="post" action="horarios.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="accion" value="guardar_bloqueo">
                <input type="hidden" name="id_bloqueo" value="<?= (int) $formBloq['id_bloqueo'] ?>">

                <div class="campo">
                    <label for="bInicio">Fecha y hora de inicio *</label>
                    <input id="bInicio" name="inicio" type="datetime-local" value="<?= e(valorDatetimeLocal($formBloq['inicio'] ?? '')) ?>" required>
                </div>
                <div class="campo">
                    <label for="bFin">Fecha y hora de fin *</label>
                    <input id="bFin" name="fin" type="datetime-local" value="<?= e(valorDatetimeLocal($formBloq['fin'] ?? '')) ?>" required>
                </div>
                <div class="campo">
                    <label for="bMotivo">Motivo del bloqueo *</label>
                    <input id="bMotivo" name="motivo" type="text" maxlength="255" value="<?= e($formBloq['motivo'] ?? '') ?>" placeholder="Ej. Comida 1 hora / Capacitación / Temporada decembrina" required>
                </div>
                <div class="campo">
                    <label for="bCons">Consultorio (opcional)</label>
                    <select id="bCons" name="id_consultorio">
                        <option value="">Solo bloquear mi agenda personal</option>
                        <?php foreach ($consultorios as $co): ?>
                            <option value="<?= (int) $co['id_consultorio'] ?>" <?= ((int) ($formBloq['id_consultorio'] ?? 0) === (int) $co['id_consultorio']) ? 'selected' : '' ?>>
                                <?= e($co['nombre']) ?> (<?= e($co['codigo']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="pie">
                    <a class="btn btn-o" href="horarios.php">Cancelar</a>
                    <button type="submit" class="btn btn-p"><?= $editarBloqueo ? 'Guardar cambios' : 'Registrar bloqueo' ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: AGREGAR / EDITAR HORARIO REGULAR -->
    <div class="modal-backdrop <?= $editarHorario ? 'on' : '' ?>" id="modalHorario" role="dialog" aria-modal="true" aria-labelledby="tituloModalHor">
        <div class="mc">
            <h3 id="tituloModalHor"><?= $editarHorario ? 'Editar horario regular' : 'Agregar horario de atención' ?></h3>

            <form method="post" action="horarios.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="accion" value="guardar_horario">
                <input type="hidden" name="id_horario" value="<?= (int) $formHor['id_horario'] ?>">

                <div class="form-grid-2">
                    <div class="campo">
                        <label for="hDia">Día de la semana *</label>
                        <select id="hDia" name="dia_semana" required>
                            <?php foreach ($diasSemana as $num => $nom): ?>
                                <option value="<?= $num ?>" <?= ((int) $formHor['dia_semana'] === $num) ? 'selected' : '' ?>><?= e($nom) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="hInterv">Intervalo (min) *</label>
                        <input id="hInterv" name="intervalo_minutos" type="number" min="15" max="120" step="5" value="<?= (int) $formHor['intervalo_minutos'] ?>" required>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="campo">
                        <label for="hInicio">Hora inicio *</label>
                        <input id="hInicio" name="hora_inicio" type="time" value="<?= e($formHor['hora_inicio']) ?>" required>
                    </div>
                    <div class="campo">
                        <label for="hFin">Hora fin *</label>
                        <input id="hFin" name="hora_fin" type="time" value="<?= e($formHor['hora_fin']) ?>" required>
                    </div>
                </div>

                <div class="campo">
                    <label for="hCons">Consultorio asignado</label>
                    <select id="hCons" name="id_consultorio">
                        <option value="">Sin consultorio fijo</option>
                        <?php foreach ($consultorios as $co): ?>
                            <option value="<?= (int) $co['id_consultorio'] ?>" <?= ((int) ($formHor['id_consultorio'] ?? 0) === (int) $co['id_consultorio']) ? 'selected' : '' ?>>
                                <?= e($co['nombre']) ?> (<?= e($co['codigo']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grid-2">
                    <div class="campo">
                        <label for="hDesde">Vigente desde *</label>
                        <input id="hDesde" name="vigencia_desde" type="date" value="<?= e($formHor['vigencia_desde']) ?>" required>
                    </div>
                    <div class="campo">
                        <label for="hHasta">Vigente hasta (opcional)</label>
                        <input id="hHasta" name="vigencia_hasta" type="date" value="<?= e($formHor['vigencia_hasta'] ?? '') ?>">
                    </div>
                </div>

                <label style="display:flex;align-items:center;gap:8px;font-size:14px;margin-bottom:10px">
                    <input type="checkbox" name="activo" value="1" <?= !empty($formHor['activo']) ? 'checked' : '' ?> style="width:18px;height:18px">
                    Horario activo
                </label>

                <div class="pie">
                    <a class="btn btn-o" href="horarios.php">Cancelar</a>
                    <button type="submit" class="btn btn-p"><?= $editarHorario ? 'Guardar cambios' : 'Guardar horario' ?></button>
                </div>
            </form>
        </div>
    </div>

    <script src="../../../scripts/doctor/agenda.js"></script>
</body>
</html>
