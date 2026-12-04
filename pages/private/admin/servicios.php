<?php
declare(strict_types=1);

$rolesPermitidos = ['administrador'];
require __DIR__ . '/../../../includes/guardia.php';
require_once __DIR__ . '/../../../includes/helpers_vista.php';

$tokenApi   = obtenerTokenSesionWeb();
$error      = '';
$abrirModal = false;
$enviado    = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = strtolower(trim((string) ($_POST['accion'] ?? '')));

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } elseif ($accion === 'guardar') {
        $id             = (int) ($_POST['id_servicio'] ?? 0);
        $nombre         = trim((string) ($_POST['nombre'] ?? ''));
        $resumen        = trim((string) ($_POST['resumen'] ?? ''));
        $descripcion    = trim((string) ($_POST['descripcion'] ?? ''));
        $idEspecialidad = (int) ($_POST['id_especialidad'] ?? 0);
        $duracion       = trim((string) ($_POST['duracion_minutos'] ?? ''));
        $costo          = trim((string) ($_POST['costo_base'] ?? ''));
        $orden          = trim((string) ($_POST['orden'] ?? '0'));
        $publicado      = isset($_POST['publicado_web']) ? 1 : 0;

        if ($nombre === '' || $resumen === '' || $duracion === '') {
            $error = 'Completa el nombre, el resumen y la duración.';
        } elseif (mb_strlen($nombre) < 4 || mb_strlen($nombre) > 120) {
            $error = 'El nombre debe tener de 4 a 120 caracteres.';
        } elseif (mb_strlen($resumen) < 10 || mb_strlen($resumen) > 200) {
            $error = 'El resumen debe tener de 10 a 200 caracteres.';
        } elseif (mb_strlen($descripcion) > 2000) {
            $error = 'El detalle puede tener máximo 2000 caracteres.';
        } elseif (filter_var($duracion, FILTER_VALIDATE_INT, ['options' => ['min_range' => 5, 'max_range' => 480]]) === false) {
            $error = 'La duración debe ser de 5 a 480 minutos.';
        } elseif ($costo !== '' && (!is_numeric($costo) || (float) $costo < 0)) {
            $error = 'El costo debe ser un número mayor o igual a 0.';
        } elseif (filter_var($orden, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]) === false) {
            $error = 'El orden debe ser un número de 0 a 999.';
        }

        if ($error === '') {
            $resp = consumirEndpointApi('portal/servicios.php', 'POST', [], [
                'accion'           => 'guardar',
                'id_servicio'      => $id,
                'nombre'           => $nombre,
                'resumen'          => $resumen,
                'descripcion'      => $descripcion,
                'id_especialidad'  => $idEspecialidad,
                'duracion_minutos' => $duracion,
                'costo_base'       => $costo,
                'orden'            => $orden,
                'publicado_web'    => $publicado,
            ], $tokenApi);

            if ($resp['ok']) {
                header('Location: servicios.php?ok=guardado', true, 303);
                exit;
            }
            $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo guardar el servicio.';
        }

        $abrirModal = true;
        $enviado = [
            'id_servicio'      => $id,
            'nombre'           => $nombre,
            'resumen'          => $resumen,
            'descripcion'      => $descripcion,
            'id_especialidad'  => $idEspecialidad,
            'duracion_minutos' => $duracion,
            'costo_base'       => $costo,
            'orden'            => $orden,
            'publicado_web'    => $publicado,
        ];
    } elseif ($accion === 'desactivar' || $accion === 'activar') {
        $id = (int) ($_POST['id_servicio'] ?? 0);
        $resp = consumirEndpointApi('portal/servicios.php', 'POST', [], [
            'accion'      => $accion,
            'id_servicio' => $id,
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: servicios.php?ok=' . ($accion === 'activar' ? 'activado' : 'desactivado'), true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo actualizar el estado del servicio.';
    }
}

$respLista = consumirEndpointApi('portal/servicios.php', 'GET', [], null, $tokenApi);
$servicios = ($respLista['ok'] && is_array($respLista['datos']['servicios'] ?? null))
    ? $respLista['datos']['servicios']
    : [];
$especialidades = ($respLista['ok'] && is_array($respLista['datos']['especialidades'] ?? null))
    ? $respLista['datos']['especialidades']
    : [];

$editar = null;
$idEditar = (int) ($_GET['editar'] ?? 0);
if ($idEditar > 0) {
    $respEd = consumirEndpointApi('portal/servicios.php', 'GET', ['id_servicio' => $idEditar], null, $tokenApi);
    if ($respEd['ok'] && is_array($respEd['datos']['servicio'] ?? null)) {
        $editar = $respEd['datos']['servicio'];
    }
}

$activo = 'servicios';
$titulo = 'Servicios';
$aviso  = [
    'guardado'    => 'El servicio se guardó correctamente.',
    'activado'    => 'El servicio fue activado.',
    'desactivado' => 'El servicio fue desactivado y dejó de mostrarse en el portal y en las citas nuevas.',
][$_GET['ok'] ?? ''] ?? '';

$form = $enviado ?? $editar ?? [
    'id_servicio'      => 0,
    'nombre'           => '',
    'resumen'          => '',
    'descripcion'      => '',
    'id_especialidad'  => 0,
    'duracion_minutos' => 30,
    'costo_base'       => '',
    'orden'            => 0,
    'publicado_web'    => 1,
];
$modalAbierto = $abrirModal || ($editar !== null);

$filtroEstado = (string) ($_GET['estado'] ?? '');
if (!in_array($filtroEstado, ['activos', 'inactivos'], true)) {
    $filtroEstado = '';
}
if ($filtroEstado !== '') {
    $servicios = array_values(array_filter($servicios, static function ($srv) use ($filtroEstado) {
        return $filtroEstado === 'activos' ? !empty($srv['activo']) : empty($srv['activo']);
    }));
}

$paginacion = paginarArreglo($servicios, max(1, (int) ($_GET['pag'] ?? 1)), 6);
$total = $paginacion['total'];
$csrf = tokenCsrf();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Servicios</title>
    <link rel="stylesheet" href="<?= e(urlAssetVersionado('styles/panel_privado.css', '../../../')) ?>">
</head>
<body>
    <div class="priv">
        <?php require __DIR__ . '/../../../includes/menu_admin.php'; ?>

        <div class="pc">
            <?php require __DIR__ . '/../../../includes/barra_admin.php'; ?>

            <?php if ($aviso !== ''): ?>
                <div class="alerta-ok"><?= e($aviso) ?></div>
            <?php endif; ?>

            <?php if ($error !== '' && !$abrirModal): ?>
                <div class="alerta-err"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;gap:12px;flex-wrap:wrap">
                    <div>
                        <strong><?= $total ?> <?= $total === 1 ? 'servicio' : 'servicios' ?></strong>
                        <p style="margin:4px 0 0;font-size:14px;color:var(--suave)">
                            Desactiva un servicio para ocultarlo sin perder el historial de citas.
                        </p>
                    </div>
                    <a class="btn btn-p btn-s" href="servicios.php#modalServicio">+ Agregar servicio</a>
                </div>

                <form method="get" action="servicios.php" class="filtro-estado">
                    <label for="filtroEstado">Estado</label>
                    <select id="filtroEstado" name="estado" onchange="this.form.submit()">
                        <option value="">Todos</option>
                        <option value="activos" <?= $filtroEstado === 'activos' ? 'selected' : '' ?>>Activos</option>
                        <option value="inactivos" <?= $filtroEstado === 'inactivos' ? 'selected' : '' ?>>Inactivos</option>
                    </select>
                    <noscript><button type="submit" class="btn btn-o btn-s">Filtrar</button></noscript>
                    <?php if ($filtroEstado !== ''): ?>
                        <a class="btn btn-o btn-s" href="servicios.php">Quitar filtro</a>
                    <?php endif; ?>
                </form>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Servicio</th>
                                <th>Especialidad</th>
                                <th>Duración</th>
                                <th>Costo</th>
                                <th>Portal</th>
                                <th>Estado</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paginacion['items'] as $srv):
                                $estaActivo = !empty($srv['activo']);
                            ?>
                                <tr>
                                    <td>
                                        <strong><?= e($srv['nombre']) ?></strong>
                                        <div style="font-size:13px;color:var(--suave)"><?= e($srv['resumen'] ?? '') ?></div>
                                    </td>
                                    <td><?= e(($srv['especialidad'] ?? '') !== '' ? $srv['especialidad'] : '—') ?></td>
                                    <td><?= (int) $srv['duracion_minutos'] ?> min</td>
                                    <td><?= $srv['costo_base'] !== null ? '$' . number_format((float) $srv['costo_base'], 2) : '—' ?></td>
                                    <td>
                                        <?php if (!empty($srv['publicado_web'])): ?>
                                            <span class="badge b-ok">Visible</span>
                                        <?php else: ?>
                                            <span class="badge b-gris">Oculto</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($estaActivo): ?>
                                            <span class="badge b-ok">Activo</span>
                                        <?php else: ?>
                                            <span class="badge b-gris">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="acc">
                                        <a class="btn btn-o btn-s" href="servicios.php?editar=<?= (int) $srv['id_servicio'] ?>#modalServicio">Editar</a>
                                        <form method="post" action="servicios.php" style="display:inline">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="accion" value="<?= $estaActivo ? 'desactivar' : 'activar' ?>">
                                            <input type="hidden" name="id_servicio" value="<?= (int) $srv['id_servicio'] ?>">
                                            <button type="submit" class="btn <?= $estaActivo ? 'btn-warn' : 'btn-o' ?> btn-s">
                                                <?= $estaActivo ? 'Desactivar' : 'Activar' ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if ($total === 0): ?>
                        <div class="vacio"><?= $filtroEstado !== '' ? 'No hay servicios con ese estado.' : 'Todavía no hay servicios registrados.' ?></div>
                    <?php endif; ?>
                </div>

                <?= renderizarPaginacionPhp('servicios.php', $paginacion, ['estado' => $filtroEstado], 'servicios') ?>
            </div>
        </div>
    </div>

    <div class="modal-backdrop<?= $modalAbierto ? ' on' : '' ?>" id="modalServicio" role="dialog" aria-modal="true" aria-labelledby="modalSrvTitulo">
        <div class="mc">
            <h3 id="modalSrvTitulo"><?= (int) $form['id_servicio'] > 0 ? 'Editar servicio' : 'Agregar servicio' ?></h3>

            <?php if ($error !== '' && $abrirModal): ?>
                <div class="alerta-err"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="servicios.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="id_servicio" value="<?= (int) $form['id_servicio'] ?>">

                <div class="campo">
                    <label for="srvNombre">Nombre *</label>
                    <input id="srvNombre" name="nombre" type="text" minlength="4" maxlength="120" value="<?= e($form['nombre']) ?>" placeholder="Consulta de medicina general" required>
                </div>
                <div class="campo">
                    <label for="srvResumen">Resumen *</label>
                    <input id="srvResumen" name="resumen" type="text" minlength="10" maxlength="200" value="<?= e($form['resumen']) ?>" placeholder="Evaluación clínica integral de primer contacto." required>
                </div>
                <div class="campo">
                    <label for="srvDetalle">Detalle</label>
                    <textarea id="srvDetalle" name="descripcion" rows="3" maxlength="2000"><?= e($form['descripcion'] ?? '') ?></textarea>
                </div>

                <div class="form-grid-2">
                    <div class="campo">
                        <label for="srvEspecialidad">Especialidad</label>
                        <select id="srvEspecialidad" name="id_especialidad">
                            <option value="0">Sin especialidad</option>
                            <?php foreach ($especialidades as $esp): ?>
                                <option value="<?= (int) $esp['id_especialidad'] ?>" <?= (int) ($form['id_especialidad'] ?? 0) === (int) $esp['id_especialidad'] ? 'selected' : '' ?>>
                                    <?= e($esp['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="srvDuracion">Duración (minutos) *</label>
                        <input id="srvDuracion" name="duracion_minutos" type="number" min="5" max="480" step="5" value="<?= e((string) $form['duracion_minutos']) ?>" required>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="campo">
                        <label for="srvCosto">Costo (MXN)</label>
                        <input id="srvCosto" name="costo_base" type="number" min="0" step="0.01" value="<?= e((string) ($form['costo_base'] ?? '')) ?>">
                    </div>
                    <div class="campo">
                        <label for="srvOrden">Orden en el portal</label>
                        <input id="srvOrden" name="orden" type="number" min="0" max="999" value="<?= e((string) $form['orden']) ?>">
                    </div>
                </div>

                <label style="display:flex;align-items:center;gap:8px;font-size:14px;color:var(--suave);margin-bottom:8px">
                    <input name="publicado_web" type="checkbox" <?= !empty($form['publicado_web']) ? 'checked' : '' ?>>
                    Mostrar en el portal
                </label>

                <div class="pie">
                    <a class="btn btn-o" href="servicios.php">Cancelar</a>
                    <button type="submit" class="btn btn-p">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
