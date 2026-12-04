<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/sesion.php';
require_once __DIR__ . '/../../includes/helpers_vista.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

iniciarSesionSegura();

$paso  = 1;
$error = '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_GET['reiniciar'])) {
    unset($_SESSION['recuperar']);
} else {
    $datos = is_array($_SESSION['recuperar'] ?? null) ? $_SESSION['recuperar'] : [];
    $pasoAutorizado = (int) ($datos['paso_autorizado'] ?? 1);
    if (!in_array($pasoAutorizado, [1, 2, 3], true)) {
        $pasoAutorizado = 1;
    }

    $pasoForm = (int) ($_POST['paso'] ?? 1);

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
        $paso = $pasoAutorizado;
    } elseif (!in_array($pasoForm, [1, 2, 3], true)) {
        $error = 'Paso de recuperación no válido.';
        $paso = $pasoAutorizado;
    } elseif ($pasoForm === 1) {
        $correo = strtolower(trim((string) ($_POST['correo'] ?? '')));
        if ($correo === '' || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            $error = 'Escribe un correo electrónico válido.';
            $paso = 1;
        } else {
            $resp = consumirEndpointApi('auth/recuperar.php', 'POST', [], [
                'paso'   => 1,
                'correo' => $correo,
            ]);

            if ($resp['ok']) {
                $_SESSION['recuperar'] = [
                    'paso_autorizado'      => 2,
                    'correo'               => $correo,
                    'pregunta'             => (string) ($resp['datos']['pregunta'] ?? ''),
                    'respuesta_verificada' => '',
                    'token_recuperacion'   => '',
                    'completado'           => false,
                ];
                $paso = 2;
            } else {
                $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo verificar el correo.';
                $paso = 1;
            }
        }
    } elseif ($pasoForm === 2) {
        $correoSesion = (string) ($datos['correo'] ?? '');
        if ($pasoAutorizado < 2 || $correoSesion === '') {
            unset($_SESSION['recuperar']);
            $error = 'Primero escribe tu correo electrónico.';
            $paso = 1;
        } else {
            $respuesta = trim((string) ($_POST['respuesta'] ?? ''));
            if ($respuesta === '') {
                $error = 'Escribe tu respuesta.';
                $paso = 2;
            } else {
                $resp = consumirEndpointApi('auth/recuperar.php', 'POST', [], [
                    'paso'      => 2,
                    'correo'    => $correoSesion,
                    'respuesta' => $respuesta,
                ]);

                if ($resp['ok']) {
                    $datos['paso_autorizado']      = 3;
                    $datos['respuesta_verificada'] = $respuesta;
                    $datos['token_recuperacion']   = (string) ($resp['datos']['token_recuperacion'] ?? '');
                    $_SESSION['recuperar']         = $datos;
                    $paso = 3;
                } else {
                    $error = $resp['error'] !== '' ? $resp['error'] : 'La respuesta no es correcta.';
                    $paso = 2;
                }
            }
        }
    } else {

        $correoSesion = (string) ($datos['correo'] ?? '');
        if ($pasoAutorizado < 3 || $correoSesion === '') {
            $error = 'Debes validar primero tu pregunta secreta.';
            $paso = $pasoAutorizado;
        } else {
            $claveNueva     = (string) ($_POST['clave_nueva'] ?? '');
            $claveConfirmar = (string) ($_POST['clave_confirmar'] ?? '');

            if (strlen($claveNueva) < 8) {
                $error = 'La contraseña debe tener al menos 8 caracteres.';
                $paso = 3;
            } elseif ($claveNueva !== $claveConfirmar) {
                $error = 'Las contraseñas no coinciden.';
                $paso = 3;
            } else {
                $resp = consumirEndpointApi('auth/recuperar.php', 'POST', [], [
                    'paso'               => 3,
                    'correo'             => $correoSesion,
                    'respuesta'          => (string) ($datos['respuesta_verificada'] ?? ''),
                    'token_recuperacion' => (string) ($datos['token_recuperacion'] ?? ''),
                    'clave_nueva'        => $claveNueva,
                ]);

                if ($resp['ok']) {
                    unset($_SESSION['recuperar']);
                    $paso = 4;
                } else {
                    $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo actualizar la contraseña.';
                    $paso = 3;
                }
            }
        }
    }
}

$subtitulos = [
    1 => 'Escribe el correo de tu cuenta.',
    2 => 'Responde tu pregunta secreta.',
    3 => 'Crea una contraseña de al menos 8 caracteres.',
    4 => 'Ya puedes iniciar sesión con tu contraseña nueva.'
];
$subtituloActual = $subtitulos[$paso] ?? $subtitulos[1];
$preguntaVisible = (string) ($_SESSION['recuperar']['pregunta'] ?? '');
$csrf            = tokenCsrf();

$tituloPagina    = 'Recuperar contraseña | MedicDate';
$metaDescription = 'Recuperación de acceso para personal autorizado de MedicDate.';
$metaRobots      = 'noindex, nofollow';
$pagina          = 'recuperar';
$rutaBase        = '../../';
$scriptsExtra    = ['scripts/common/ver_clave.js'];
require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/header.php';
?>

<main id="contenido-principal" class="flex-grow-1 d-flex">
    <div class="row g-0 flex-grow-1 w-100 m-0">

        <div class="col-lg-6 d-none d-lg-flex login-lado">
            <span class="circulo" style="right: -120px; top: -120px; width: 360px; height: 360px"></span>
            <span class="circulo" style="left: -90px; bottom: 90px; width: 260px; height: 260px"></span>

            <div class="position-relative d-flex flex-column gap-4" style="max-width: 460px">
                <div class="d-flex flex-column gap-3">
                    <p class="login-hero-titulo m-0">Recupera tu acceso.</p>
                    <p class="m-0 claro" style="font-size: 17px; line-height: 1.55">Responde tu pregunta secreta y crea una contraseña nueva. No enviamos códigos por correo.</p>
                </div>
                <ul class="list-unstyled m-0 d-flex flex-column gap-3">
                    <li class="d-flex align-items-center gap-3">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Escribe tu correo</span>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Responde tu pregunta secreta</span>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Crea tu contraseña nueva</span>
                    </li>
                </ul>
            </div>

            <span class="position-relative claro" style="font-size: 14px">© 2026 Centro Médico Sagrado Corazón · Huejutla de Reyes, Hgo.</span>
        </div>

        <div class="col-lg-6 d-flex align-items-center justify-content-center login-fondo p-4">
            <div class="login-tarjeta d-flex flex-column gap-4">

                <div class="pasos-progreso" aria-hidden="true">
                    <span class="<?= $paso >= 1 ? 'activo' : '' ?>"></span>
                    <span class="<?= $paso >= 2 ? 'activo' : '' ?>"></span>
                    <span class="<?= $paso >= 3 ? 'activo' : '' ?>"></span>
                </div>
                <div class="d-flex flex-column gap-2">
                    <span style="font-size: 13px; color: var(--texto-suave)"><?= $paso <= 3 ? "Paso $paso de 3" : 'Listo' ?></span>
                    <h1 class="m-0 fw-bold" style="font-size: 26px">Recuperar contraseña</h1>
                    <p class="m-0" style="color: var(--texto-suave)"><?= escaparHtml($subtituloActual) ?></p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger m-0" role="alert" aria-live="polite"><?= escaparHtml($error) ?></div>
                <?php endif; ?>

                <?php if ($paso === 1): ?>
                    <form method="post" action="recuperar.php" class="d-flex flex-column gap-3">
                        <input type="hidden" name="csrf_token" value="<?= escaparHtml($csrf) ?>">
                        <input type="hidden" name="paso" value="1">
                        <div>
                            <label class="form-label" for="correo">Correo</label>
                            <input class="form-control" style="height: 52px" id="correo" name="correo" type="email" autocomplete="username" placeholder="nombre@centromedico.com" required>
                        </div>
                        <button class="btn btn-primary btn-grande" type="submit">Continuar</button>
                    </form>

                <?php elseif ($paso === 2): ?>
                    <form method="post" action="recuperar.php" class="d-flex flex-column gap-3">
                        <input type="hidden" name="csrf_token" value="<?= escaparHtml($csrf) ?>">
                        <input type="hidden" name="paso" value="2">
                        <div class="pregunta-secreta"><?= escaparHtml($preguntaVisible) ?></div>
                        <div>
                            <label class="form-label" for="respuesta">Tu respuesta</label>
                            <input class="form-control" style="height: 52px" id="respuesta" name="respuesta" type="text" autocomplete="off" required>
                        </div>
                        <button class="btn btn-primary btn-grande" type="submit">Continuar</button>
                        <a class="btn btn-link btn-grande text-center" style="color: var(--texto-suave)" href="recuperar.php?reiniciar=1">Usar otro correo</a>
                    </form>

                <?php elseif ($paso === 3): ?>
                    <form method="post" action="recuperar.php" class="d-flex flex-column gap-3">
                        <input type="hidden" name="csrf_token" value="<?= escaparHtml($csrf) ?>">
                        <input type="hidden" name="paso" value="3">
                        <div>
                            <label class="form-label" for="claveNueva">Contraseña nueva</label>
                            <div class="position-relative">
                                <input class="form-control pe-5" style="height: 52px" id="claveNueva" name="clave_nueva" type="password" minlength="8" autocomplete="new-password" required>
                                <button class="boton-ojo js-ver-clave" type="button" data-clave="claveNueva" aria-pressed="false" aria-controls="claveNueva" aria-label="Mostrar contraseña">
                                    <svg class="ojo-ver" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg class="ojo-ocultar" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="form-label" for="claveConfirmar">Confirmar contraseña</label>
                            <div class="position-relative">
                                <input class="form-control pe-5" style="height: 52px" id="claveConfirmar" name="clave_confirmar" type="password" minlength="8" autocomplete="new-password" required>
                                <button class="boton-ojo js-ver-clave" type="button" data-clave="claveConfirmar" aria-pressed="false" aria-controls="claveConfirmar" aria-label="Mostrar contraseña">
                                    <svg class="ojo-ver" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg class="ojo-ocultar" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                </button>
                            </div>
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
</main>

<?php require __DIR__ . '/../../includes/pie_esp.php'; ?>
