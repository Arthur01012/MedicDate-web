<?php
require_once __DIR__ . '/../../includes/sesion.php';
iniciarSesionSegura();

$paso  = 1;
$error = '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    unset($_SESSION['recuperar']);
} else {
    $pasoForm = (int) ($_POST['paso'] ?? 1);
    $datos    = $_SESSION['recuperar'] ?? [];

    if ($pasoForm === 1) {
        $datos = ['correo' => trim($_POST['correo'] ?? '')];
    } elseif ($pasoForm === 2) {
        $datos['respuesta'] = $_POST['respuesta'] ?? '';
    } elseif ($_POST['clave_nueva'] !== $_POST['clave_confirmar']) {
        $error = 'Las contraseñas no coinciden.';
    }

    if ($error === '') {
        $resp = consumirEndpointApi('auth/recuperar.php', 'POST', [], [
            'paso'        => $pasoForm,
            'correo'      => $datos['correo'] ?? '',
            'respuesta'   => $datos['respuesta'] ?? '',
            'clave_nueva' => $_POST['clave_nueva'] ?? ''
        ]);

        if ($resp['ok']) {
            if ($pasoForm === 1) {
                $datos['pregunta'] = $resp['datos']['pregunta'];
            }
            $paso = $pasoForm + 1;
        } else {
            $error = $resp['error'];
            $paso  = $pasoForm;
        }
    } else {
        $paso = $pasoForm;
    }

    $_SESSION['recuperar'] = $datos;

    // Terminó: se borran los datos
    if ($paso === 4) {
        unset($_SESSION['recuperar']);
    }
}

$subtitulos = [
    1 => 'Escribe el correo de tu cuenta.',
    2 => 'Responde tu pregunta secreta.',
    3 => 'Crea una contraseña de al menos 8 caracteres.',
    4 => 'Ya puedes iniciar sesión con tu contraseña nueva.'
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña | MedicDate</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../../styles/estilos.css" rel="stylesheet">
</head>
<body>
    <div class="row g-0 min-vh-100">

        <!-- Lado azul -->
        <div class="col-lg-6 d-none d-lg-flex login-lado">
            <span class="circulo" style="right: -120px; top: -120px; width: 360px; height: 360px"></span>
            <span class="circulo" style="left: -90px; bottom: 90px; width: 260px; height: 260px"></span>

            <a class="position-relative d-flex align-items-center gap-2 text-decoration-none text-white align-self-start" href="../../index.php">
                <svg width="40" height="40" viewBox="0 0 40 40" fill="none" aria-hidden="true" role="img">
                    <rect width="40" height="40" rx="10" fill="rgba(255,255,255,0.18)"/>
                    <path d="M17 10h6v7h7v6h-7v7h-6v-7h-7v-6h7v-7z" fill="#FFFFFF"/>
                </svg>
                <span class="logo-texto text-white">MedicDate</span>
            </a>

            <div class="position-relative d-flex flex-column gap-4" style="max-width: 460px">
                <div class="d-flex flex-column gap-3">
                    <h1 class="m-0">Recupera tu acceso.</h1>
                    <p class="m-0 claro" style="font-size: 17px; line-height: 1.55">Responde tu pregunta secreta y crea una contraseña nueva. No enviamos códigos por correo.</p>
                </div>
                <ul class="list-unstyled m-0 d-flex flex-column gap-3">
                    <li class="d-flex align-items-center gap-3">
                        <i class="bi bi-check-lg"></i>
                        <span>Escribe tu correo</span>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <i class="bi bi-check-lg"></i>
                        <span>Responde tu pregunta secreta</span>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <i class="bi bi-check-lg"></i>
                        <span>Crea tu contraseña nueva</span>
                    </li>
                </ul>
            </div>

            <span class="position-relative claro" style="font-size: 14px">© 2026 Centro Médico Sagrado Corazón · Huejutla de Reyes, Hgo.</span>
        </div>

        <!-- Formulario -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center login-fondo p-4">
            <div class="login-tarjeta d-flex flex-column gap-4">

                <div class="pasos-progreso">
                    <span class="<?= $paso >= 1 ? 'activo' : '' ?>"></span>
                    <span class="<?= $paso >= 2 ? 'activo' : '' ?>"></span>
                    <span class="<?= $paso >= 3 ? 'activo' : '' ?>"></span>
                </div>
                <div class="d-flex flex-column gap-2">
                    <span style="font-size: 13px; color: var(--texto-suave)"><?= $paso <= 3 ? "Paso $paso de 3" : 'Listo' ?></span>
                    <h2 class="m-0 fw-bold" style="font-size: 26px">Recuperar contraseña</h2>
                    <p class="m-0" style="color: var(--texto-suave)"><?= $subtitulos[$paso] ?></p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger m-0"><?= escaparHtml($error) ?></div>
                <?php endif; ?>

                <?php if ($paso === 1): ?>
                    <form method="post" class="d-flex flex-column gap-3">
                        <input type="hidden" name="paso" value="1">
                        <div>
                            <label class="form-label" for="correo">Correo</label>
                            <input class="form-control" style="height: 52px" id="correo" name="correo" type="email" autocomplete="username" placeholder="nombre@centromedico.com" required>
                        </div>
                        <button class="btn btn-primary btn-grande" type="submit">Continuar</button>
                    </form>

                <?php elseif ($paso === 2): ?>
                    <form method="post" class="d-flex flex-column gap-3">
                        <input type="hidden" name="paso" value="2">
                        <div class="pregunta-secreta"><?= escaparHtml($_SESSION['recuperar']['pregunta']) ?></div>
                        <div>
                            <label class="form-label" for="respuesta">Tu respuesta</label>
                            <input class="form-control" style="height: 52px" id="respuesta" name="respuesta" type="text" autocomplete="off" required>
                        </div>
                        <button class="btn btn-primary btn-grande" type="submit">Continuar</button>
                    </form>

                <?php elseif ($paso === 3): ?>
                    <form method="post" class="d-flex flex-column gap-3">
                        <input type="hidden" name="paso" value="3">
                        <div>
                            <label class="form-label" for="claveNueva">Contraseña nueva</label>
                            <input class="form-control" style="height: 52px" id="claveNueva" name="clave_nueva" type="password" minlength="8" autocomplete="new-password" required>
                        </div>
                        <div>
                            <label class="form-label" for="claveConfirmar">Confirmar contraseña</label>
                            <input class="form-control" style="height: 52px" id="claveConfirmar" name="clave_confirmar" type="password" minlength="8" autocomplete="new-password" required>
                        </div>
                        <button class="btn btn-primary btn-grande" type="submit">Guardar contraseña</button>
                    </form>

                <?php else: ?>
                    <a class="btn btn-primary btn-grande" href="login.php">Iniciar sesión</a>
                <?php endif; ?>

                <a class="btn btn-link btn-grande text-center" style="color: var(--texto-suave)" href="login.php">&larr; Volver a iniciar sesión</a>
            </div>
        </div>
    </div>
</body>
</html>
