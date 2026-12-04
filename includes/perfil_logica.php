<?php
/**
 * Lógica compartida de "Mi perfil" / "Mi cuenta" (administrador, asistente y médico).
 * La página que la incluye debe definir antes: $paginaPerfil y $etiquetaRol.
 */
$token   = obtenerTokenSesionWeb();
$mensaje = '';
$error   = '';

$tab = (string) ($_GET['tab'] ?? 'datos');
if (!in_array($tab, ['datos', 'clave', 'pregunta'], true)) {
    $tab = 'datos';
}

$correoCuenta = (string) ($_SESSION['correo'] ?? '');
$accion       = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string) ($_POST['accion'] ?? '');
    if (in_array($accion, ['datos', 'clave', 'pregunta'], true)) {
        $tab = $accion;
    }

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Recarga la página e inténtalo de nuevo.';
    } elseif (!in_array($accion, ['datos', 'clave', 'pregunta'], true)) {
        $error = 'Acción no válida.';
    } elseif ($accion === 'datos') {
        $nombres          = trim((string) ($_POST['nombres'] ?? ''));
        $apellidoPaterno  = trim((string) ($_POST['apellido_paterno'] ?? ''));
        $apellidoMaterno  = trim((string) ($_POST['apellido_materno'] ?? ''));
        $telefonoPrincipal  = trim((string) ($_POST['telefono_principal'] ?? ''));
        $telefonoSecundario = trim((string) ($_POST['telefono_secundario'] ?? ''));
        $correoContacto   = trim((string) ($_POST['correo_contacto'] ?? ''));

        if ($nombres === '' || $apellidoPaterno === '') {
            $error = 'Escribe tu nombre y apellido paterno.';
        } elseif (mb_strlen($nombres) < 2 || mb_strlen($nombres) > 80 || mb_strlen($apellidoPaterno) > 80 || mb_strlen($apellidoMaterno) > 80) {
            $error = 'El nombre y los apellidos deben tener de 2 a 80 caracteres.';
        } elseif ($telefonoPrincipal !== '' && preg_match('/^[0-9]{10}$/', $telefonoPrincipal) !== 1) {
            $error = 'El teléfono principal debe tener 10 dígitos.';
        } elseif ($telefonoSecundario !== '' && preg_match('/^[0-9]{10}$/', $telefonoSecundario) !== 1) {
            $error = 'El teléfono secundario debe tener 10 dígitos.';
        } elseif ($correoContacto !== '' && filter_var($correoContacto, FILTER_VALIDATE_EMAIL) === false) {
            $error = 'El correo de contacto no es válido.';
        }
    } elseif ($accion === 'clave' && ($_POST['clave_actual'] ?? '') === '') {
        $error = 'Escribe tu contraseña actual.';
    } elseif ($accion === 'clave' && strlen((string) ($_POST['clave_nueva'] ?? '')) < 8) {
        $error = 'La contraseña nueva debe tener mínimo 8 caracteres.';
    } elseif ($accion === 'clave' && ($_POST['clave_nueva'] ?? '') !== ($_POST['clave_repetir'] ?? '')) {
        $error = 'Las contraseñas nuevas no coinciden.';
    } elseif ($accion === 'pregunta' && ($_POST['clave_actual'] ?? '') === '') {
        $error = 'Escribe tu contraseña actual.';
    } elseif ($accion === 'pregunta' && (int) ($_POST['id_pregunta'] ?? 0) <= 0) {
        $error = 'Elige una pregunta secreta.';
    } elseif ($accion === 'pregunta' && trim((string) ($_POST['respuesta'] ?? '')) === '') {
        $error = 'Escribe tu respuesta.';
    }

    if ($error === '') {
        $resp = consumirEndpointApi('apis_admin/cuenta.php', 'POST', [], [
            'accion'             => $accion,
            'clave_actual'       => $_POST['clave_actual'] ?? '',
            'clave_nueva'        => $_POST['clave_nueva'] ?? '',
            'id_pregunta'        => $_POST['id_pregunta'] ?? 0,
            'respuesta'          => $_POST['respuesta'] ?? '',
            'nombres'            => $_POST['nombres'] ?? '',
            'apellido_paterno'   => $_POST['apellido_paterno'] ?? '',
            'apellido_materno'   => $_POST['apellido_materno'] ?? '',
            'telefono_principal' => $_POST['telefono_principal'] ?? '',
            'telefono_secundario' => $_POST['telefono_secundario'] ?? '',
            'correo_contacto'    => $_POST['correo_contacto'] ?? '',
        ], $token);

        if ($resp['ok']) {
            $mensaje = (string) ($resp['datos']['mensaje'] ?? 'Cambios guardados.');
            if ($accion === 'datos') {
                $nuevoNombre = trim(
                    trim((string) ($_POST['nombres'] ?? '')) . ' '
                    . trim((string) ($_POST['apellido_paterno'] ?? '')) . ' '
                    . trim((string) ($_POST['apellido_materno'] ?? ''))
                );
                $prefijo = '';
                if (preg_match('/^(Dra?\.|Lic\.)\s+/i', (string) ($_SESSION['nombre'] ?? ''), $coincide)) {
                    $prefijo = $coincide[0];
                }
                $_SESSION['nombre'] = $prefijo . preg_replace('/\s+/', ' ', $nuevoNombre);
            }
        } else {
            $error = $resp['error'];
        }
    }
}

$resp           = consumirEndpointApi('apis_admin/cuenta.php', 'GET', [], null, $token);
$preguntas      = $resp['datos']['preguntas'] ?? [];
$preguntaActual = $resp['datos']['pregunta_actual'] ?? 0;
$datos          = is_array($resp['datos']['datos'] ?? null) ? $resp['datos']['datos'] : [];

// Si el guardado de datos falló, se conservan los valores escritos
if ($error !== '' && $accion === 'datos') {
    foreach (['nombres', 'apellido_paterno', 'apellido_materno', 'telefono_principal', 'telefono_secundario', 'correo_contacto'] as $campo) {
        $datos[$campo] = trim((string) ($_POST[$campo] ?? ''));
    }
}

$csrf = tokenCsrf();
