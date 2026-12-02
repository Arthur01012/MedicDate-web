<?php
declare(strict_types=1);

/**
 * Puente de sesión first-party de MedicDate-web.
 * Comunica el navegador con medicDateApis/apisWeb mediante cURL procedimental,
 * manteniendo la sesión persistente exclusivamente en cookie segura (HttpOnly, SameSite=Lax)
 * y $_SESSION en el servidor (nunca expone el token Bearer al navegador).
 *
 * Acciones:
 *  - GET  ?accion=estado : valida y renueva la sesión contra apisWeb/auth/sesion.php
 *  - POST ?accion=login  : requiere CSRF, autentica contra apisWeb/auth/login.php y crea cookie persistente
 *  - POST ?accion=logout : requiere CSRF, revoca token en apisWeb/auth/logout.php y limpia cookies
 */

require_once __DIR__ . '/../../includes/sesion.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

function responderBridge(int $codigoHttp, array $payload): void
{
    http_response_code($codigoHttp);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$metodo = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($metodo, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    responderBridge(405, [
        'exito' => false,
        'codigo' => 'METODO_NO_PERMITIDO',
        'mensaje' => 'Método HTTP no permitido.'
    ]);
}

$crudo = file_get_contents('php://input');
$cuerpo = ($crudo !== false && trim($crudo) !== '') ? json_decode($crudo, true) : [];
if (!is_array($cuerpo)) {
    $cuerpo = [];
}

$accion = strtolower(trim((string) ($_GET['accion'] ?? ($cuerpo['accion'] ?? ($metodo === 'GET' ? 'estado' : '')))));

if ($metodo === 'GET' && $accion === 'estado') {
    $sesion = sincronizarSesionConApi(true);
    if ($sesion === null) {
        responderBridge(401, [
            'exito' => false,
            'activa' => false,
            'codigo' => 'SESION_INVALIDA',
            'mensaje' => 'No hay una sesión activa.'
        ]);
    }

    responderBridge(200, [
        'exito' => true,
        'activa' => true,
        'usuario' => [
            'id_usuario' => $sesion['id_usuario'],
            'id_persona' => $sesion['id_persona'],
            'id_empleado' => $sesion['id_empleado'],
            'nombre' => $sesion['nombre'],
            'correo' => $sesion['correo'],
            'rol' => $sesion['rol'],
            'roles' => $sesion['roles'],
        ],
        'sesion' => [
            'id_sesion' => $sesion['id_sesion'],
            'fecha_expiracion' => $sesion['fecha_expiracion'],
        ],
    ]);
}

if ($metodo === 'POST') {
    $csrfRecibido = $cuerpo['csrf_token'] ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null));
    if (!validarTokenCsrf($csrfRecibido)) {
        responderBridge(403, [
            'exito' => false,
            'codigo' => 'CSRF_INVALIDO',
            'mensaje' => 'Token CSRF inválido o ausente.'
        ]);
    }

    if ($accion === 'login') {
        $correo = strtolower(trim((string) ($cuerpo['correo'] ?? ($_POST['correo'] ?? ''))));
        $clave = (string) ($cuerpo['clave'] ?? ($_POST['clave'] ?? ''));

        if ($correo === '' || $clave === '') {
            responderBridge(422, [
                'exito' => false,
                'codigo' => 'CREDENCIALES_REQUERIDAS',
                'mensaje' => 'Escribe tu correo y contraseña.'
            ]);
        }

        $resp = consumirEndpointApi('auth/login.php', 'POST', [], [
            'correo' => $correo,
            'clave' => $clave,
        ]);

        if (!$resp['ok']) {
            responderBridge($resp['status'] >= 400 ? $resp['status'] : 401, [
                'exito' => false,
                'codigo' => (string) ($resp['datos']['codigo'] ?? 'CREDENCIALES_INVALIDAS'),
                'mensaje' => $resp['error'] !== '' ? $resp['error'] : 'No se pudo iniciar sesión.'
            ]);
        }

        $usuarioApi = is_array($resp['datos']['usuario'] ?? null) ? $resp['datos']['usuario'] : [];
        $sesionApi = is_array($resp['datos']['sesion'] ?? null) ? $resp['datos']['sesion'] : [];

        if (empty($usuarioApi['id_usuario']) || empty($usuarioApi['rol']) || empty($sesionApi['token'])) {
            responderBridge(502, [
                'exito' => false,
                'codigo' => 'SESION_INVALIDA',
                'mensaje' => 'La API no devolvió un token de sesión válido.'
            ]);
        }

        $sesionGuardada = guardarSesionWeb($usuarioApi, $sesionApi, true);

        responderBridge(200, [
            'exito' => true,
            'mensaje' => (string) ($resp['datos']['mensaje'] ?? 'Sesión iniciada correctamente.'),
            'usuario' => [
                'id_usuario' => $sesionGuardada['id_usuario'],
                'id_persona' => $sesionGuardada['id_persona'],
                'id_empleado' => $sesionGuardada['id_empleado'],
                'nombre' => $sesionGuardada['nombre'],
                'correo' => $sesionGuardada['correo'],
                'rol' => $sesionGuardada['rol'],
                'roles' => $sesionGuardada['roles'],
            ],
            'sesion' => [
                'id_sesion' => $sesionGuardada['id_sesion'],
                'fecha_expiracion' => $sesionGuardada['fecha_expiracion'],
            ],
        ]);
    }

    if ($accion === 'logout') {
        cerrarSesionWeb(true);
        responderBridge(200, [
            'exito' => true,
            'mensaje' => 'Sesión cerrada correctamente.'
        ]);
    }
}

responderBridge(400, [
    'exito' => false,
    'codigo' => 'ACCION_NO_VALIDA',
    'mensaje' => 'Acción no reconocida en el puente de sesión.'
]);
