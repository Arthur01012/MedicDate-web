<?php
$rolesPermitidos = ['administrador'];
require __DIR__ . '/../../../includes/guardia.php';

if (!function_exists('e')) {
    function e($texto)
    {
        return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

$tokenApi   = obtenerTokenSesionWeb();
$error      = '';
$abrirModal = false;
$enviado    = null;

// ---------- Guardar (agregar o editar) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardar') {
    $id          = (int) ($_POST['id_especialidad'] ?? 0);
    $nombre      = trim((string) ($_POST['nombre'] ?? ''));
    $resumen     = trim((string) ($_POST['resumen'] ?? ''));
    $descripcion = trim((string) ($_POST['descripcion'] ?? ''));

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } elseif ($nombre === '' || $resumen === '' || $descripcion === '') {
        $error = 'Completa el nombre, el resumen y el detalle.';
    } elseif (mb_strlen($nombre) > 100) {
        $error = 'El nombre puede tener máximo 100 caracteres.';
    } elseif (mb_strlen($resumen) > 200) {
        $error = 'El resumen puede tener máximo 200 caracteres.';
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
}

// ---------- Eliminar (baja lógica: activo = 0) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } else {
        $id = (int) ($_POST['id_especialidad'] ?? 0);
        $resp = consumirEndpointApi('portal/especialidades.php', 'POST', [], [
            'accion'          => 'eliminar',
            'id_especialidad' => $id,
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: especialidades.php?ok=eliminado', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo eliminar la especialidad.';
    }
}

// ---------- Datos de la pantalla ----------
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
    'guardado'  => 'La especialidad se guardó.',
    'eliminado' => 'La especialidad se eliminó.',
][$_GET['ok'] ?? ''] ?? '';

$form = $enviado ?? $editar ?? [
    'id_especialidad' => 0,
    'nombre'          => '',
    'resumen'         => '',
    'descripcion'     => '',
];
$modalAbierto = $abrirModal;
$total = count($especialidades);
$csrf = tokenCsrf();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Especialidades</title>
    <link rel="stylesheet" href="../../../styles/panel_privado.css">
</head>
<body>
    <div class="priv">
        <?php require __DIR__ . '/../../../includes/menu_admin.php'; ?>

        <div class="pc">
            <?php require __DIR__ . '/../../../includes/barra_admin.php'; ?>

            <?php if ($aviso !== ''): ?>
                <div class="panel" style="background:#CDE9D6;color:#0B3D22"><?= e($aviso) ?></div>
            <?php endif; ?>

            <?php if ($error !== '' && !$modalAbierto): ?>
                <div class="panel" style="background:#F6D5D2;color:#5F130E"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;gap:12px;flex-wrap:wrap">
                    <strong><?= $total ?> <?= $total === 1 ? 'registro' : 'registros' ?></strong>
                    <a class="btn btn-p btn-s" href="especialidades.php#modalEspecialidad">+ Agregar especialidad</a>
                </div>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Resumen</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($especialidades as $esp): ?>
                                <tr>
                                    <td><?= e($esp['nombre']) ?></td>
                                    <td><?= e($esp['resumen']) ?></td>
                                    <td class="acc">
                                        <a class="btn btn-o btn-s" href="especialidades.php?editar=<?= (int) $esp['id_especialidad'] ?>#modalEspecialidad">Editar</a>
                                        <a class="btn btn-r btn-s" href="especialidades.php?eliminar=<?= (int) $esp['id_especialidad'] ?>#modalEliminar">Eliminar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if ($total === 0): ?>
                        <div class="vacio">Todavía no hay especialidades registradas.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Ventana: agregar / editar especialidad -->
    <div class="modal-backdrop<?= $modalAbierto ? ' on' : '' ?>" id="modalEspecialidad" role="dialog" aria-modal="true" aria-labelledby="modalEspTitulo">
        <div class="mc">
            <h3 id="modalEspTitulo"><?= (int) $form['id_especialidad'] > 0 ? 'Editar especialidad' : 'Agregar especialidad' ?></h3>

            <?php if ($error !== ''): ?>
                <div style="background:#F6D5D2;color:#5F130E;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:14px"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="especialidades.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="id_especialidad" value="<?= (int) $form['id_especialidad'] ?>">

                <div class="campo">
                    <label for="espNombre">Nombre *</label>
                    <input id="espNombre" name="nombre" type="text" maxlength="100" value="<?= e($form['nombre']) ?>" placeholder="Medicina general" required>
                </div>
                <div class="campo">
                    <label for="espResumen">Resumen *</label>
                    <input id="espResumen" name="resumen" type="text" maxlength="200" value="<?= e($form['resumen']) ?>" placeholder="Primer contacto y atención integral." required>
                </div>
                <div class="campo">
                    <label for="espDetalle">Detalle *</label>
                    <textarea id="espDetalle" name="descripcion" rows="5" required><?= e($form['descripcion']) ?></textarea>
                </div>

                <div class="pie">
                    <a class="btn btn-o" href="especialidades.php">Cancelar</a>
                    <button type="submit" class="btn btn-p">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Ventana: confirmar eliminación -->
    <?php if ($eliminar): ?>
        <div class="modal-backdrop" id="modalEliminar" role="dialog" aria-modal="true" aria-labelledby="modalEliminarTitulo">
            <div class="mc" style="max-width:420px">
                <h3 id="modalEliminarTitulo">Eliminar especialidad</h3>
                <p style="color:var(--suave)">
                    ¿Seguro que quieres eliminar <strong>"<?= e($eliminar['nombre']) ?>"</strong>?
                    Dejará de mostrarse en el portal.
                </p>
                <?php if ((int) ($eliminar['medicos'] ?? 0) > 0): ?>
                    <p style="color:var(--suave)">
                        Tiene <strong><?= (int) $eliminar['medicos'] ?></strong>
                        <?= (int) $eliminar['medicos'] === 1 ? 'médico asignado' : 'médicos asignados' ?>.
                    </p>
                <?php endif; ?>
                <form method="post" action="especialidades.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id_especialidad" value="<?= (int) $eliminar['id_especialidad'] ?>">
                    <div class="pie">
                        <a class="btn btn-o" href="especialidades.php">Cancelar</a>
                        <button type="submit" class="btn btn-r">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</body>
</html>
