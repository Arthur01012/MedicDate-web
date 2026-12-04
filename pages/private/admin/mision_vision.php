<?php
declare(strict_types=1);

$rolesPermitidos = ['administrador'];
require __DIR__ . '/../../../includes/guardia.php';
require_once __DIR__ . '/../../../includes/helpers_vista.php';

$tokenApi = obtenerTokenSesionWeb();
$error    = '';
$enviado  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } else {
        $mision  = trim((string) ($_POST['mision'] ?? ''));
        $vision  = trim((string) ($_POST['vision'] ?? ''));
        $valores = trim((string) ($_POST['valores'] ?? ''));

        if ($mision === '' || $vision === '' || $valores === '') {
            $error = 'Completa la misión, la visión y los valores.';
        } elseif (mb_strlen($mision) < 30 || mb_strlen($mision) > 600) {
            $error = 'La misión debe tener de 30 a 600 caracteres.';
        } elseif (mb_strlen($vision) < 30 || mb_strlen($vision) > 600) {
            $error = 'La visión debe tener de 30 a 600 caracteres.';
        } elseif (mb_strlen($valores) < 20 || mb_strlen($valores) > 600) {
            $error = 'Los valores deben tener de 20 a 600 caracteres.';
        }

        if ($error === '') {
            $resp = consumirEndpointApi('portal/centro.php', 'POST', [], [
                'seccion' => 'identidad',
                'mision'  => $mision,
                'vision'  => $vision,
                'valores' => $valores,
            ], $tokenApi);

            if ($resp['ok']) {
                header('Location: mision_vision.php?ok=guardado', true, 303);
                exit;
            }
            $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo guardar.';
        }
        $enviado = ['mision' => $mision, 'vision' => $vision, 'valores' => $valores];
    }
}

$respActual = consumirEndpointApi('portal/centro.php', 'GET', [], null, $tokenApi);
$actual = ($respActual['ok'] && is_array($respActual['datos']['centro'] ?? null))
    ? $respActual['datos']['centro']
    : [];

$activo = 'mision';
$titulo = 'Misión y visión';
$aviso  = ($_GET['ok'] ?? '') === 'guardado' ? 'La misión, visión y valores se guardaron y ya están publicados.' : '';
$form   = $enviado ?? [
    'mision'  => (string) ($actual['mision'] ?? ''),
    'vision'  => (string) ($actual['vision'] ?? ''),
    'valores' => (string) ($actual['valores'] ?? ''),
];
$csrf = tokenCsrf();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Misión y visión</title>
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

            <?php if ($error !== ''): ?>
                <div class="alerta-err"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="panel">
                <p style="margin:0 0 16px;color:var(--suave)">Estos textos se muestran en la página "Quiénes somos" del portal.</p>

                <form method="post" action="mision_vision.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <div class="campo">
                        <label for="centroMision">Misión *</label>
                        <textarea id="centroMision" name="mision" rows="4" minlength="30" maxlength="600" required><?= e($form['mision']) ?></textarea>
                    </div>
                    <div class="campo">
                        <label for="centroVision">Visión *</label>
                        <textarea id="centroVision" name="vision" rows="4" minlength="30" maxlength="600" required><?= e($form['vision']) ?></textarea>
                    </div>
                    <div class="campo">
                        <label for="centroValores">Valores *</label>
                        <textarea id="centroValores" name="valores" rows="3" minlength="20" maxlength="600" required><?= e($form['valores']) ?></textarea>
                    </div>

                    <div style="display:flex;gap:12px;flex-wrap:wrap">
                        <button type="submit" class="btn btn-p">Guardar cambios</button>
                        <a class="btn btn-o" href="../../public/nosotros.php" target="_blank" rel="noopener">Ver en el portal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
