<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/sesion.php';
require_once __DIR__ . '/../../includes/helpers_vista.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$error   = '';
$enviado = false;
$f = [
    'rol' => '', 'nombres' => '', 'apellido_paterno' => '', 'apellido_materno' => '',
    'telefono_principal' => '', 'correo_acceso' => '', 'cedula_profesional' => '',
    'id_especialidad' => 0, 'id_pregunta_secreta' => 0, 'respuesta_secreta' => '',
];

$respCat = consumirEndpointApi('auth/registro.php', 'GET');
$especialidades = ($respCat['ok'] && is_array($respCat['datos']['especialidades'] ?? null)) ? $respCat['datos']['especialidades'] : [];
$preguntas = ($respCat['ok'] && is_array($respCat['datos']['preguntas'] ?? null)) ? $respCat['datos']['preguntas'] : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['rol', 'nombres', 'apellido_paterno', 'apellido_materno', 'telefono_principal', 'correo_acceso', 'cedula_profesional', 'respuesta_secreta'] as $campo) {
        $f[$campo] = trim((string) ($_POST[$campo] ?? ''));
    }
    $f['rol'] = strtolower($f['rol']);
    $f['correo_acceso'] = strtolower($f['correo_acceso']);
    $f['id_especialidad'] = (int) ($_POST['id_especialidad'] ?? 0);
    $f['id_pregunta_secreta'] = (int) ($_POST['id_pregunta_secreta'] ?? 0);
    $clave = (string) ($_POST['clave'] ?? '');
    $claveRepetir = (string) ($_POST['clave_repetir'] ?? '');

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } elseif (!in_array($f['rol'], ['asistente', 'medico'], true)) {
        $error = 'Elige si eres asistente o médico.';
    } elseif ($f['nombres'] === '' || $f['apellido_paterno'] === '' || $f['correo_acceso'] === '') {
        $error = 'Completa nombre, apellido paterno y correo.';
    } elseif (mb_strlen($f['nombres']) < 2 || mb_strlen($f['nombres']) > 80 || mb_strlen($f['apellido_paterno']) > 80 || mb_strlen($f['apellido_materno']) > 80) {
        $error = 'Nombre y apellidos: máximo 80 caracteres.';
    } elseif (!filter_var($f['correo_acceso'], FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo no es válido.';
    } elseif ($f['telefono_principal'] !== '' && preg_match('/^[0-9]{10}$/', $f['telefono_principal']) !== 1) {
        $error = 'El teléfono debe tener 10 dígitos.';
    } elseif ($f['rol'] === 'medico' && preg_match('/^[A-Za-z0-9]{7,12}$/', $f['cedula_profesional']) !== 1) {
        $error = 'La cédula debe tener de 7 a 12 letras o números.';
    } elseif ($f['rol'] === 'medico' && $f['id_especialidad'] <= 0) {
        $error = 'Elige tu especialidad.';
    } elseif (strlen($clave) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($clave !== $claveRepetir) {
        $error = 'Las contraseñas no coinciden.';
    } elseif ($f['id_pregunta_secreta'] <= 0 || mb_strlen($f['respuesta_secreta']) < 2) {
        $error = 'Elige una pregunta secreta y escribe tu respuesta.';
    } else {
        $resp = consumirEndpointApi('auth/registro.php', 'POST', [], [
            'rol'                 => $f['rol'],
            'nombres'             => $f['nombres'],
            'apellido_paterno'    => $f['apellido_paterno'],
            'apellido_materno'    => $f['apellido_materno'],
            'telefono_principal'  => $f['telefono_principal'],
            'correo_acceso'       => $f['correo_acceso'],
            'clave'               => $clave,
            'cedula_profesional'  => $f['cedula_profesional'],
            'id_especialidad'     => $f['id_especialidad'],
            'id_pregunta_secreta' => $f['id_pregunta_secreta'],
            'respuesta_secreta'   => $f['respuesta_secreta'],
            'sitio_web'           => (string) ($_POST['sitio_web'] ?? ''),
            'ip_cliente'          => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        ]);

        if ($resp['ok']) {
            $enviado = true;
        } else {
            $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo enviar la solicitud.';
        }
    }
}

$csrf            = tokenCsrf();
$tituloPagina    = 'Crear cuenta | MedicDate';
$metaDescription = 'Solicita tu cuenta de personal en MedicDate.';
$metaRobots      = 'noindex, nofollow';
$pagina          = 'registro';
$rutaBase        = '../../';
$scriptsExtra    = ['scripts/common/ver_clave.js'];
require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/header.php';

$ojo = '<svg class="ojo-ver" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>'
     . '<svg class="ojo-ocultar" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
?>

<main id="contenido-principal" class="flex-grow-1 d-flex login-fondo">
    <div class="w-100 d-flex align-items-center justify-content-center p-4">
        <div class="login-tarjeta registro-tarjeta d-flex flex-column gap-3">

            <?php if ($enviado): ?>
                <div class="d-flex flex-column gap-3">
                    <h1 class="m-0 fw-bold">Solicitud enviada</h1>
                    <div class="alert alert-success m-0" role="status">
                        Tu cuenta quedó pendiente de validación. Cuando un administrador la apruebe, podrás iniciar sesión con tu correo y contraseña.
                    </div>
                    <a class="btn btn-primary btn-grande" href="login.php">Ir a iniciar sesión</a>
                </div>
            <?php else: ?>
                <div class="d-flex align-items-center gap-3">
                    <span class="registro-icono" aria-hidden="true"><i class="bi bi-person-plus"></i></span>
                    <div>
                        <h1 class="m-0 fw-bold">Crear cuenta</h1>
                        <p class="m-0" style="color: var(--texto-suave)">Un administrador revisará tu solicitud antes de activar la cuenta.</p>
                    </div>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger m-0" role="alert" aria-live="polite"><strong><?= e($error) ?></strong></div>
                <?php endif; ?>

                <form method="post" action="registro.php" class="d-flex flex-column gap-2" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <div style="position:absolute;left:-9999px" aria-hidden="true">
                        <label for="sitioWeb">No llenar</label>
                        <input id="sitioWeb" name="sitio_web" type="text" tabindex="-1" autocomplete="off">
                    </div>

                    <p class="registro-seccion m-0">Tus datos</p>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label mb-1" for="regRol">Soy *</label>
                            <select class="form-select" id="regRol" name="rol" required>
                                <option value="">Elige una opción</option>
                                <option value="asistente" <?= $f['rol'] === 'asistente' ? 'selected' : '' ?>>Asistente</option>
                                <option value="medico" <?= $f['rol'] === 'medico' ? 'selected' : '' ?>>Médico</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" for="regNombres">Nombre(s) *</label>
                            <input class="form-control" id="regNombres" name="nombres" type="text" maxlength="80" value="<?= e($f['nombres']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" for="regPaterno">Apellido paterno *</label>
                            <input class="form-control" id="regPaterno" name="apellido_paterno" type="text" maxlength="80" value="<?= e($f['apellido_paterno']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" for="regMaterno">Apellido materno</label>
                            <input class="form-control" id="regMaterno" name="apellido_materno" type="text" maxlength="80" value="<?= e($f['apellido_materno']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" for="regTel">Teléfono</label>
                            <input class="form-control" id="regTel" name="telefono_principal" type="tel" inputmode="numeric" maxlength="10" placeholder="10 dígitos" value="<?= e($f['telefono_principal']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" for="regCorreo">Correo (tu usuario) *</label>
                            <input class="form-control" id="regCorreo" name="correo_acceso" type="email" maxlength="254" autocomplete="username" value="<?= e($f['correo_acceso']) ?>" required>
                        </div>
                    </div>

                    <div id="bloqueMedico" class="row g-2" style="display:<?= $f['rol'] === 'medico' ? 'flex' : 'none' ?>">
                        <div class="col-md-4">
                            <label class="form-label mb-1" for="regCedula">Cédula profesional *</label>
                            <input class="form-control" id="regCedula" name="cedula_profesional" type="text" maxlength="12" value="<?= e($f['cedula_profesional']) ?>">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label mb-1" for="regEsp">Especialidad *</label>
                            <select class="form-select" id="regEsp" name="id_especialidad">
                                <option value="0">Elige una especialidad</option>
                                <?php foreach ($especialidades as $esp): ?>
                                    <option value="<?= (int) $esp['id_especialidad'] ?>" <?= $f['id_especialidad'] === (int) $esp['id_especialidad'] ? 'selected' : '' ?>><?= e($esp['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <p class="registro-seccion m-0">Contraseña y recuperación</p>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label mb-1" for="regClave">Contraseña (mínimo 8) *</label>
                            <div class="position-relative">
                                <input class="form-control pe-5" id="regClave" name="clave" type="password" minlength="8" autocomplete="new-password" required>
                                <button class="boton-ojo js-ver-clave" type="button" data-clave="regClave" aria-pressed="false" aria-controls="regClave" aria-label="Mostrar contraseña"><?= $ojo ?></button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1" for="regClave2">Repite la contraseña *</label>
                            <div class="position-relative">
                                <input class="form-control pe-5" id="regClave2" name="clave_repetir" type="password" minlength="8" autocomplete="new-password" required>
                                <button class="boton-ojo js-ver-clave" type="button" data-clave="regClave2" aria-pressed="false" aria-controls="regClave2" aria-label="Mostrar contraseña"><?= $ojo ?></button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1" for="regPregunta">Pregunta secreta *</label>
                            <select class="form-select" id="regPregunta" name="id_pregunta_secreta" required>
                                <option value="0">Elige una pregunta</option>
                                <?php foreach ($preguntas as $p): ?>
                                    <option value="<?= (int) $p['id_pregunta_secreta'] ?>" <?= $f['id_pregunta_secreta'] === (int) $p['id_pregunta_secreta'] ? 'selected' : '' ?>><?= e($p['texto']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1" for="regRespuesta">Respuesta *</label>
                            <input class="form-control" id="regRespuesta" name="respuesta_secreta" type="text" maxlength="100" autocomplete="off" value="<?= e($f['respuesta_secreta']) ?>" required>
                        </div>
                    </div>

                    <div class="d-flex gap-2 pt-2">
                        <button class="btn btn-primary btn-grande flex-grow-1" type="submit">Enviar solicitud</button>
                        <a class="btn btn-outline-primary btn-grande" href="login.php">Ya tengo cuenta</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(urlAssetVersionado('scripts/common/ver_clave.js', $rutaBase)) ?>"></script>
<script>
    (function () {
        var rol = document.getElementById('regRol');
        var bloque = document.getElementById('bloqueMedico');
        if (rol && bloque) {
            rol.addEventListener('change', function () {
                bloque.style.display = rol.value === 'medico' ? 'flex' : 'none';
            });
        }
    })();
</script>
</body>
</html>
