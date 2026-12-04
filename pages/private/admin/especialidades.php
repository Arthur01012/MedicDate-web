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
        $id          = (int) ($_POST['id_especialidad'] ?? 0);
        $nombre      = trim((string) ($_POST['nombre'] ?? ''));
        $resumen     = trim((string) ($_POST['resumen'] ?? ''));
        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));

        if ($nombre === '' || $resumen === '' || $descripcion === '') {
            $error = 'Completa el nombre, el resumen y el detalle.';
        } elseif (mb_strlen($nombre) > 100) {
            $error = 'El nombre puede tener máximo 100 caracteres.';
        } elseif (mb_strlen($resumen) > 200) {
            $error = 'El resumen puede tener máximo 200 caracteres.';
        } elseif (mb_strlen($nombre) < 4) {
            $error = 'El nombre debe tener al menos 4 caracteres.';
        } elseif (mb_strlen($resumen) < 10) {
            $error = 'El resumen debe tener al menos 10 caracteres.';
        } elseif (mb_strlen($descripcion) < 20) {
            $error = 'El detalle debe tener al menos 20 caracteres.';
        }

        if ($error === '') {
            $resp = consumirEndpointApi('portal/especialidades.php', 'POST', [], [
                'accion'          => 'guardar',
                'id_especialidad' => $id,
                'nombre'          => $nombre,
                'resumen'         => $resumen,
                'descripcion'     => $descripcion,
            ], $tokenApi);

            if ($resp['ok']) {
                header('Location: especialidades.php?ok=guardado', true, 303);
                exit;
            }
            $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo guardar la especialidad.';
        }

        $abrirModal = true;
        $enviado = [
            'id_especialidad' => $id,
            'nombre'          => $nombre,
            'resumen'         => $resumen,
            'descripcion'     => $descripcion,
        ];
    } elseif ($accion === 'desactivar' || $accion === 'activar') {
        $id = (int) ($_POST['id_especialidad'] ?? 0);
        $resp = consumirEndpointApi('portal/especialidades.php', 'POST', [], [
            'accion'          => $accion,
            'id_especialidad' => $id,
        ], $tokenApi);

        if ($resp['ok']) {
            $claveOk = $accion === 'activar' ? 'activada' : 'desactivada';
            header('Location: especialidades.php?ok=' . $claveOk, true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo actualizar el estado de la especialidad.';
    } elseif ($accion === 'eliminar') {
        $id = (int) ($_POST['id_especialidad'] ?? 0);
        $resp = consumirEndpointApi('portal/especialidades.php', 'POST', [], [
            'accion'          => 'eliminar',
            'id_especialidad' => $id,
        ], $tokenApi);

        if ($resp['ok']) {
            $esFisica = !empty($resp['datos']['eliminacion_fisica']);
            header('Location: especialidades.php?ok=' . ($esFisica ? 'eliminado' : 'desactivada_asoc'), true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo eliminar la especialidad.';
    }
}

$respLista = consumirEndpointApi('portal/especialidades.php', 'GET', ['modo' => 'admin'], null, $tokenApi);
$especialidades = ($respLista['ok'] && is_array($respLista['datos']['especialidades'] ?? null))
    ? $respLista['datos']['especialidades']
    : [];

$editar = null;
if (isset($_GET['editar'])) {
    $idEditar = (int) $_GET['editar'];
    if ($idEditar > 0) {
        $respEd = consumirEndpointApi('portal/especialidades.php', 'GET', [
            'modo'            => 'admin',
            'id_especialidad' => $idEditar,
        ], null, $tokenApi);
        if ($respEd['ok'] && is_array($respEd['datos']['especialidad'] ?? null)) {
            $editar = $respEd['datos']['especialidad'];
        }
    }
}

$eliminar = null;
if (isset($_GET['eliminar'])) {
    $idEliminar = (int) $_GET['eliminar'];
    if ($idEliminar > 0) {
        $respEl = consumirEndpointApi('portal/especialidades.php', 'GET', [
            'modo'            => 'admin',
            'id_especialidad' => $idEliminar,
        ], null, $tokenApi);
        if ($respEl['ok'] && is_array($respEl['datos']['especialidad'] ?? null)) {
            $eliminar = $respEl['datos']['especialidad'];
        }
    }
}

$activo = 'especialidades';
$titulo = 'Especialidades';
$aviso  = [
    'guardado'         => 'La especialidad se guardó correctamente.',
    'activada'         => 'La especialidad fue activada y vuelve a mostrarse en el portal.',
    'desactivada'      => 'La especialidad fue desactivada (baja lógica) y dejó de mostrarse en el portal.',
    'desactivada_asoc' => 'La especialidad tiene registros asociados, por lo que fue desactivada en lugar de eliminarse permanentemente.',
    'eliminado'        => 'La especialidad sin registros asociados se eliminó permanentemente.',
][$_GET['ok'] ?? ''] ?? '';

$form = $enviado ?? $editar ?? [
    'id_especialidad' => 0,
    'nombre'          => '',
    'resumen'         => '',
    'descripcion'     => '',
];
$modalAbierto = $abrirModal || ($editar !== null);
$filtroEstado = (string) ($_GET['estado'] ?? '');
if (!in_array($filtroEstado, ['activos', 'inactivos'], true)) {
    $filtroEstado = '';
}
if ($filtroEstado !== '') {
    $especialidades = array_values(array_filter($especialidades, static function ($esp) use ($filtroEstado) {
        $activa = !isset($esp['activo']) || !empty($esp['activo']);
        return $filtroEstado === 'activos' ? $activa : !$activa;
    }));
}
$total = count($especialidades);
$csrf = tokenCsrf();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Especialidades</title>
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
                        <strong><?= $total ?> <?= $total === 1 ? 'registro' : 'registros' ?></strong>
                        <p style="margin:4px 0 0;font-size:14px;color:var(--suave)">
                            Desactiva especialidades para ocultarlas sin perder historial; la eliminación física solo se habilita cuando no existen médicos, servicios ni citas asociadas.
                        </p>
                    </div>
                    <a class="btn btn-p btn-s" href="especialidades.php#modalEspecialidad">+ Agregar especialidad</a>
                </div>

                <form method="get" action="especialidades.php" class="filtro-estado">
                    <label for="filtroEstado">Estado</label>
                    <select id="filtroEstado" name="estado" onchange="this.form.submit()">
                        <option value="">Todas</option>
                        <option value="activos" <?= $filtroEstado === 'activos' ? 'selected' : '' ?>>Activas</option>
                        <option value="inactivos" <?= $filtroEstado === 'inactivos' ? 'selected' : '' ?>>Inactivas</option>
                    </select>
                    <noscript><button type="submit" class="btn btn-o btn-s">Filtrar</button></noscript>
                    <?php if ($filtroEstado !== ''): ?>
                        <a class="btn btn-o btn-s" href="especialidades.php">Quitar filtro</a>
                    <?php endif; ?>
                </form>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Resumen</th>
                                <th>Registros asociados</th>
                                <th>Estado</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($especialidades as $esp):
                                $estaActiva = !isset($esp['activo']) || !empty($esp['activo']);
                                $medC = (int) ($esp['medicos'] ?? 0);
                                $serC = (int) ($esp['servicios'] ?? 0);
                                $citC = (int) ($esp['citas'] ?? 0);
                                $puedeFisico = !empty($esp['puede_eliminar_fisico']);
                            ?>
                                <tr>
                                    <td><strong><?= e($esp['nombre']) ?></strong></td>
                                    <td><?= e($esp['resumen']) ?></td>
                                    <td style="font-size:13px;color:var(--suave)">
                                        <?php if ($puedeFisico): ?>
                                            <span>Sin vínculos</span>
                                        <?php else: ?>
                                            <?= $medC ?> méd. · <?= $serC ?> serv. · <?= $citC ?> citas
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($estaActiva): ?>
                                            <span class="badge b-ok">Activa</span>
                                        <?php else: ?>
                                            <span class="badge b-gris">Inactiva</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="acc">
                                        <a class="btn btn-o btn-s" href="especialidades.php?editar=<?= (int) $esp['id_especialidad'] ?>#modalEspecialidad">Editar</a>
                                        <form method="post" action="especialidades.php" style="display:inline">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="accion" value="<?= $estaActiva ? 'desactivar' : 'activar' ?>">
                                            <input type="hidden" name="id_especialidad" value="<?= (int) $esp['id_especialidad'] ?>">
                                            <button type="submit" class="btn <?= $estaActiva ? 'btn-warn' : 'btn-o' ?> btn-s">
                                                <?= $estaActiva ? 'Desactivar' : 'Activar' ?>
                                            </button>
                                        </form>
                                        <?php if ($puedeFisico): ?>
                                            <a class="btn btn-r btn-s" href="especialidades.php?eliminar=<?= (int) $esp['id_especialidad'] ?>#modalEliminar">Eliminar</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if ($total === 0): ?>
                        <div class="vacio"><?= $filtroEstado !== '' ? 'No hay especialidades con ese estado.' : 'Todavía no hay especialidades registradas.' ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="modal-backdrop<?= $modalAbierto ? ' on' : '' ?>" id="modalEspecialidad" role="dialog" aria-modal="true" aria-labelledby="modalEspTitulo">
        <div class="mc">
            <h3 id="modalEspTitulo"><?= (int) $form['id_especialidad'] > 0 ? 'Editar especialidad' : 'Agregar especialidad' ?></h3>

            <?php if ($error !== '' && $abrirModal): ?>
                <div class="alerta-err"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="especialidades.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="id_especialidad" value="<?= (int) $form['id_especialidad'] ?>">

                <div class="campo">
                    <label for="espNombre">Nombre *</label>
                    <input id="espNombre" name="nombre" type="text" minlength="4" maxlength="100" value="<?= e($form['nombre']) ?>" placeholder="Medicina general" required>
                </div>
                <div class="campo">
                    <label for="espResumen">Resumen *</label>
                    <input id="espResumen" name="resumen" type="text" minlength="10" maxlength="200" value="<?= e($form['resumen']) ?>" placeholder="Primer contacto y atención integral." required>
                </div>
                <div class="campo">
                    <label for="espDetalle">Detalle *</label>
                    <textarea id="espDetalle" name="descripcion" rows="5" minlength="20" required><?= e($form['descripcion']) ?></textarea>
                </div>

                <div class="pie">
                    <a class="btn btn-o" href="especialidades.php">Cancelar</a>
                    <button type="submit" class="btn btn-p">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($eliminar): ?>
        <div class="modal-backdrop on" id="modalEliminar" role="dialog" aria-modal="true" aria-labelledby="modalEliminarTitulo">
            <div class="mc" style="max-width:440px">
                <h3 id="modalEliminarTitulo"><?= !empty($eliminar['puede_eliminar_fisico']) ? 'Eliminar especialidad permanentemente' : 'Desactivar especialidad' ?></h3>
                <?php if (!empty($eliminar['puede_eliminar_fisico'])): ?>
                    <p style="color:var(--suave)">
                        <strong>"<?= e($eliminar['nombre']) ?>"</strong> no tiene médicos, servicios ni citas asociadas.
                        ¿Seguro que deseas eliminarla de forma permanente?
                    </p>
                <?php else: ?>
                    <p style="color:var(--suave)">
                        <strong>"<?= e($eliminar['nombre']) ?>"</strong> cuenta con registros asociados
                        (<?= (int) ($eliminar['medicos'] ?? 0) ?> médicos, <?= (int) ($eliminar['servicios'] ?? 0) ?> servicios, <?= (int) ($eliminar['citas'] ?? 0) ?> citas),
                        por lo que únicamente se desactivará sin borrar datos históricos.
                    </p>
                <?php endif; ?>
                <form method="post" action="especialidades.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id_especialidad" value="<?= (int) $eliminar['id_especialidad'] ?>">
                    <div class="pie">
                        <a class="btn btn-o" href="especialidades.php">Cancelar</a>
                        <button type="submit" class="btn btn-r"><?= !empty($eliminar['puede_eliminar_fisico']) ? 'Eliminar definitivamente' : 'Desactivar' ?></button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</body>
</html>
