<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/sesion.php';
require_once __DIR__ . '/../../includes/helpers_vista.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && ($_GET['cerrada'] ?? '') !== '1') {
    $sesionActiva = sincronizarSesionConApi(false);
    if ($sesionActiva !== null && !empty($sesionActiva['rol'])) {
        $destinoActivo = rutaPanelPorRolWeb((string) $sesionActiva['rol'], '../../');
        if ($destinoActivo !== '../../pages/public/login.php') {
            header('Location: ' . $destinoActivo, true, 303);
            exit;
        }
    }
}

$errorTitulo = '';
$errorDetalle = '';
$correoIngresado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correoIngresado = strtolower(trim((string) ($_POST['correo'] ?? '')));
    $claveIngresada = (string) ($_POST['clave'] ?? '');

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $errorTitulo = 'Tu formulario expiró por seguridad.';
        $errorDetalle = 'Recarga la página e inténtalo de nuevo.';
    } elseif ($correoIngresado === '' || $claveIngresada === '') {
        $errorTitulo = 'Escribe tu correo y contraseña.';
    } else {
        $resp = consumirEndpointApi('auth/login.php', 'POST', [], [
            'correo' => $correoIngresado,
            'clave'  => $claveIngresada,
        ]);

        if (!$resp['ok']) {
            $errorTitulo = $resp['error'] !== '' ? $resp['error'] : 'No se pudo iniciar sesión.';
        } else {
            $usuarioApi = is_array($resp['datos']['usuario'] ?? null) ? $resp['datos']['usuario'] : [];
            $sesionApi = is_array($resp['datos']['sesion'] ?? null) ? $resp['datos']['sesion'] : [];

            if (empty($usuarioApi['id_usuario']) || empty($usuarioApi['rol']) || empty($sesionApi['token'])) {
                $errorTitulo = 'No se pudo iniciar sesión.';
                $errorDetalle = 'La API no devolvió una sesión válida.';
            } else {
                $destino = rutaPanelPorRolWeb((string) $usuarioApi['rol'], '../../');
                if ($destino === '../../pages/public/login.php') {
                    $errorTitulo = 'No se pudo iniciar sesión.';
                    $errorDetalle = 'Tu cuenta no tiene un perfil válido asignado.';
                } else {
                    guardarSesionWeb($usuarioApi, $sesionApi, true);
                    header('Location: ' . $destino, true, 303);
                    exit;
                }
            }
        }
    }
}

$csrf            = tokenCsrf();
$tituloPagina    = 'Acceso del personal | MedicDate';
$metaDescription = 'Acceso exclusivo para personal médico, asistentes y administradores de MedicDate.';
$metaRobots      = 'noindex, nofollow';
$pagina          = 'login';
$rutaBase        = '../../';
$scriptsExtra    = ['scripts/auth/login.js'];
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
                    <p class="login-hero-titulo m-0">Atención las 24 horas, bien organizada.</p>
                    <p class="m-0 claro" style="font-size: 17px; line-height: 1.55">Acceso para el personal del Centro Médico Sagrado Corazón, en Huejutla de Reyes, Hidalgo.</p>
                </div>
                <ul class="list-unstyled m-0 d-flex flex-column gap-3">
                    <li class="d-flex align-items-center gap-3">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Agenda del día, de lunes a domingo</span>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Pacientes y citas</span>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Contenido del portal siempre actualizado</span>
                    </li>
                </ul>
            </div>

            <span class="position-relative claro" style="font-size: 14px">© 2026 Centro Médico Sagrado Corazón · Huejutla de Reyes, Hgo.</span>
        </div>

        <div class="col-lg-6 d-flex align-items-center justify-content-center login-fondo p-4">
            <div class="login-tarjeta d-flex flex-column gap-4">
                <div class="d-flex flex-column gap-2">
                    <h1 class="m-0 fw-bold" style="font-size: 28px">Iniciar sesión</h1>
                    <p class="m-0" style="color: var(--texto-suave)">Escribe tu correo y contraseña.</p>
                </div>

                <?php if ($errorTitulo !== ''): ?>
                    <div id="mensajeError" class="alert alert-danger m-0" role="alert" aria-live="polite">
                        <strong id="errorTitulo"><?= e($errorTitulo) ?></strong>
                        <?php if ($errorDetalle !== ''): ?>
                            <div id="errorDetalle" style="font-size: 14px"><?= e($errorDetalle) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form id="formLogin" method="post" action="login.php" class="d-flex flex-column gap-3" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <div>
                        <label class="form-label" for="usuario">Correo</label>
                        <input class="form-control" style="height: 52px" id="usuario" name="correo" type="email" autocomplete="username" placeholder="nombre@centromedico.com" value="<?= e($correoIngresado) ?>" required>
                    </div>
                    <div>
                        <label class="form-label" for="clave">Contraseña</label>
                        <div class="position-relative">
                            <input class="form-control pe-5" style="height: 52px" id="clave" name="clave" type="password" autocomplete="current-password" required>
                            <button class="boton-ojo" id="botonOjo" type="button" aria-pressed="false" aria-controls="clave" aria-label="Mostrar contraseña">
                                <svg class="ojo-ver" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="ojo-ocultar" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="text-end">
                        <a class="fw-medium text-decoration-none" href="recuperar.php">¿Olvidaste tu contraseña?</a>
                    </div>
                    <div class="d-flex flex-column gap-1">
                        <button class="btn btn-primary btn-grande" type="submit">Entrar</button>
                        <a class="btn btn-outline-primary btn-grande" href="registro.php">Crear cuenta</a>
                        <a class="btn btn-link btn-grande" style="color: var(--texto-suave); height: 48px" href="../../index.php">&larr; Volver al portal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(urlAssetVersionado('scripts/auth/login.js', $rutaBase)) ?>"></script>
</body>
</html>
