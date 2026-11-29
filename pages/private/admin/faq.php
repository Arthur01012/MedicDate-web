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
    $id        = (int) ($_POST['id_pregunta'] ?? 0);
    $pregunta  = trim((string) ($_POST['pregunta'] ?? ''));
    $respuesta = trim(str_replace("\r\n", "\n", (string) ($_POST['respuesta'] ?? '')));
    $ordenTxt  = trim((string) ($_POST['orden'] ?? ''));

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } elseif ($pregunta === '' || $respuesta === '') {
        $error = 'Completa la pregunta y la respuesta.';
    } elseif (mb_strlen($pregunta) > 200) {
        $error = 'La pregunta puede tener máximo 200 caracteres.';
    } elseif ($ordenTxt !== '' && (!ctype_digit($ordenTxt) || (int) $ordenTxt > 65535)) {
        $error = 'El orden debe ser un número entre 0 y 65535.';
    }

    if ($error === '') {
        $resp = consumirEndpointApi('portal/faq.php', 'POST', [], [
            'accion'      => 'guardar',
            'id_pregunta' => $id,
            'pregunta'    => $pregunta,
            'respuesta'   => $respuesta,
            'orden'       => $ordenTxt,
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: faq.php?ok=guardado', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo guardar la pregunta.';
    }

    $abrirModal = true;
    $enviado = [
        'id_pregunta' => $id,
        'pregunta'    => $pregunta,
        'respuesta'   => $respuesta,
        'orden'       => $ordenTxt,
    ];
}

// ---------- Eliminar (baja lógica: activo = 0) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } else {
        $id = (int) ($_POST['id_pregunta'] ?? 0);
        $resp = consumirEndpointApi('portal/faq.php', 'POST', [], [
            'accion'      => 'eliminar',
            'id_pregunta' => $id,
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: faq.php?ok=eliminado', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo eliminar la pregunta.';
    }
}

// ---------- Datos de la pantalla ----------
$respLista = consumirEndpointApi('portal/faq.php', 'GET', ['modo' => 'admin'], null, $tokenApi);
$preguntas = ($respLista['ok'] && is_array($respLista['datos']['preguntas'] ?? null))
    ? $respLista['datos']['preguntas']
    : [];

$editar = null;
if (isset($_GET['editar'])) {
    $idEditar = (int) $_GET['editar'];
    if ($idEditar > 0) {
        $respEd = consumirEndpointApi('portal/faq.php', 'GET', [
            'modo'        => 'admin',
            'id_pregunta' => $idEditar,
        ], null, $tokenApi);
        if ($respEd['ok'] && is_array($respEd['datos']['pregunta'] ?? null)) {
            $editar = $respEd['datos']['pregunta'];
        }
    }
}

$eliminar = null;
if (isset($_GET['eliminar'])) {
    $idEliminar = (int) $_GET['eliminar'];
    if ($idEliminar > 0) {
        $respEl = consumirEndpointApi('portal/faq.php', 'GET', [
            'modo'        => 'admin',
            'id_pregunta' => $idEliminar,
        ], null, $tokenApi);
        if ($respEl['ok'] && is_array($respEl['datos']['pregunta'] ?? null)) {
            $eliminar = $respEl['datos']['pregunta'];
        }
    }
}

$activo = 'faq';
$titulo = 'Preguntas frecuentes';
$aviso  = [
    'guardado'  => 'La pregunta se guardó.',
    'eliminado' => 'La pregunta se eliminó.',
][$_GET['ok'] ?? ''] ?? '';

$form = $enviado ?? $editar ?? [
    'id_pregunta' => 0,
    'pregunta'    => '',
    'respuesta'   => '',
    'orden'       => '',
];
$total = count($preguntas);
$csrf = tokenCsrf();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Preguntas frecuentes</title>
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

            <?php if ($error !== '' && !$abrirModal): ?>
                <div class="panel" style="background:#F6D5D2;color:#5F130E"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;gap:12px;flex-wrap:wrap">
                    <strong><?= $total ?> <?= $total === 1 ? 'registro' : 'registros' ?></strong>
                    <a class="btn btn-p btn-s" href="faq.php#modalPregunta">+ Agregar pregunta</a>
                </div>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Pregunta</th>
                                <th>Respuesta</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($preguntas as $fila): ?>
                                <tr>
                                    <td><?= e($fila['pregunta']) ?></td>
                                    <td><?= e(mb_strimwidth((string) $fila['respuesta'], 0, 110, '…')) ?></td>
                                    <td class="acc">
                                        <a class="btn btn-o btn-s" href="faq.php?editar=<?= (int) $fila['id_pregunta_frecuente'] ?>#modalPregunta">Editar</a>
                                        <a class="btn btn-r btn-s" href="faq.php?eliminar=<?= (int) $fila['id_pregunta_frecuente'] ?>#modalEliminar">Eliminar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if ($total === 0): ?>
                        <div class="vacio">Todavía no hay preguntas registradas.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Ventana: agregar / editar pregunta -->
    <div class="modal-backdrop<?= $abrirModal ? ' on' : '' ?>" id="modalPregunta" role="dialog" aria-modal="true" aria-labelledby="modalPreguntaTitulo">
        <div class="mc">
            <h3 id="modalPreguntaTitulo"><?= (int) $form['id_pregunta'] > 0 ? 'Editar pregunta' : 'Agregar pregunta' ?></h3>

            <?php if ($error !== ''): ?>
                <div style="background:#F6D5D2;color:#5F130E;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:14px"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="faq.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="id_pregunta" value="<?= (int) $form['id_pregunta'] ?>">

                <div class="campo">
                    <label for="faqPregunta">Pregunta *</label>
                    <input id="faqPregunta" name="pregunta" type="text" maxlength="200" value="<?= e($form['pregunta']) ?>" placeholder="¿Cuál es el horario de atención?" required>
                </div>
                <div class="campo">
                    <label for="faqRespuesta">Respuesta *</label>
                    <textarea id="faqRespuesta" name="respuesta" rows="5" required><?= e($form['respuesta']) ?></textarea>
                </div>
                <div class="campo">
                    <label for="faqOrden">Orden (opcional)</label>
                    <input id="faqOrden" name="orden" type="number" min="0" max="65535" value="<?= e($form['orden']) ?>" placeholder="Vacío = al final de la lista">
                </div>

                <div class="pie">
                    <a class="btn btn-o" href="faq.php">Cancelar</a>
                    <button type="submit" class="btn btn-p">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Ventana: confirmar eliminación -->
    <?php if ($eliminar): ?>
        <div class="modal-backdrop" id="modalEliminar" role="dialog" aria-modal="true" aria-labelledby="modalEliminarTitulo">
            <div class="mc" style="max-width:420px">
                <h3 id="modalEliminarTitulo">Eliminar pregunta</h3>
                <p style="color:var(--suave)">
                    ¿Seguro que quieres eliminar <strong>"<?= e($eliminar['pregunta']) ?>"</strong>?
                    Dejará de mostrarse en el portal.
                </p>
                <form method="post" action="faq.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id_pregunta" value="<?= (int) $eliminar['id_pregunta'] ?>">
                    <div class="pie">
                        <a class="btn btn-o" href="faq.php">Cancelar</a>
                        <button type="submit" class="btn btn-r">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</body>
</html>
