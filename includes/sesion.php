<?php
declare(strict_types=1);

/**
 * Helpers procedimentales de sesión persistente en cookie segura, CSRF y sincronización con apisWeb.
 * Inspirado en aplicaciones-web/parcial_3/config/seguridad.php, adaptado para persistencia
 * en cookie first-party sincronizada con sesion_usuario.fecha_expiracion.
 */

require_once __DIR__ . '/cliente_api.php';

const DURACION_SESION_WEB = 43200; // 12 horas (sincronizado con sesion_usuario)
const COOKIE_TOKEN_WEB = 'medicdate_token';
const INTERVALO_REVALIDACION_SEG = 60;

function esConexionHttps(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return false;
}

function escaparHtml(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function iniciarSesionSegura(int $duracionSegundos = DURACION_SESION_WEB): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $lifetime = max(300, $duracionSegundos);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string) $lifetime);

    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path' => '/',
        'domain' => '',
        'secure' => esConexionHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!session_start()) {
        throw new RuntimeException('No fue posible iniciar la sesión.');
    }
}

function guardarCookieTokenWeb(string $token, int $expiraEnSegundos = DURACION_SESION_WEB): void
{
    $lifetime = max(300, $expiraEnSegundos);
    setcookie(COOKIE_TOKEN_WEB, $token, [
        'expires' => time() + $lifetime,
        'path' => '/',
        'domain' => '',
        'secure' => esConexionHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[COOKIE_TOKEN_WEB] = $token;
}

function limpiarCookieTokenWeb(): void
{
    setcookie(COOKIE_TOKEN_WEB, '', [
        'expires' => time() - 42000,
        'path' => '/',
        'domain' => '',
        'secure' => esConexionHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[COOKIE_TOKEN_WEB]);
}

function renovarCookieSesionPhp(int $expiraEnSegundos = DURACION_SESION_WEB): void
{
    if (session_status() !== PHP_SESSION_ACTIVE || !ini_get('session.use_cookies')) {
        return;
    }

    $lifetime = max(300, $expiraEnSegundos);
    setcookie(session_name(), session_id(), [
        'expires' => time() + $lifetime,
        'path' => '/',
        'domain' => '',
        'secure' => esConexionHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function obtenerTokenSesionWeb(): ?string
{
    iniciarSesionSegura();

    if (!empty($_SESSION['token']) && is_string($_SESSION['token'])) {
        return trim($_SESSION['token']);
    }

    if (!empty($_COOKIE[COOKIE_TOKEN_WEB]) && is_string($_COOKIE[COOKIE_TOKEN_WEB])) {
        return trim($_COOKIE[COOKIE_TOKEN_WEB]);
    }

    return null;
}

function calcularSegundosHastaExpiracion(?string $fechaExpiracion, int $porDefecto = DURACION_SESION_WEB): int
{
    if ($fechaExpiracion === null || trim($fechaExpiracion) === '') {
        return $porDefecto;
    }

    $ts = strtotime($fechaExpiracion);
    if ($ts === false) {
        return $porDefecto;
    }

    $restante = $ts - time();
    return $restante > 300 ? $restante : $porDefecto;
}

function guardarSesionWeb(array $usuario, array $sesion, bool $regenerarId = true): array
{
    $expiraEn = isset($sesion['expira_en_segundos']) && is_numeric($sesion['expira_en_segundos'])
        ? (int) $sesion['expira_en_segundos']
        : calcularSegundosHastaExpiracion(isset($sesion['fecha_expiracion']) ? (string) $sesion['fecha_expiracion'] : null);

    iniciarSesionSegura($expiraEn);
    if ($regenerarId && !headers_sent()) {
        session_regenerate_id(true);
    }

    $token = trim((string) ($sesion['token'] ?? ($_SESSION['token'] ?? ($_COOKIE[COOKIE_TOKEN_WEB] ?? ''))));
    $rol = strtolower(trim((string) ($usuario['rol'] ?? '')));
    $roles = is_array($usuario['roles'] ?? null) ? array_values($usuario['roles']) : ($rol !== '' ? [$rol] : []);

    $_SESSION['id_usuario'] = (int) ($usuario['id_usuario'] ?? 0);
    $_SESSION['id_persona'] = isset($usuario['id_persona']) ? (int) $usuario['id_persona'] : null;
    $_SESSION['id_empleado'] = isset($usuario['id_empleado']) && $usuario['id_empleado'] !== null
        ? (int) $usuario['id_empleado']
        : null;
    $_SESSION['nombre'] = trim((string) ($usuario['nombre'] ?? ''));
    $_SESSION['correo'] = strtolower(trim((string) ($usuario['correo'] ?? '')));
    $_SESSION['rol'] = $rol;
    $_SESSION['roles'] = $roles;
    $_SESSION['id_sesion'] = isset($sesion['id_sesion']) ? (int) $sesion['id_sesion'] : null;
    $_SESSION['fecha_expiracion'] = (string) ($sesion['fecha_expiracion'] ?? '');
    $_SESSION['token'] = $token;
    $_SESSION['ultima_validacion'] = time();

    if ($token !== '' && !headers_sent()) {
        guardarCookieTokenWeb($token, $expiraEn);
        renovarCookieSesionPhp($expiraEn);
    }

    return construirPayloadSesionWeb();
}

function construirPayloadSesionWeb(): array
{
    return [
        'id_usuario' => (int) ($_SESSION['id_usuario'] ?? 0),
        'id_persona' => $_SESSION['id_persona'] ?? null,
        'id_empleado' => $_SESSION['id_empleado'] ?? null,
        'nombre' => (string) ($_SESSION['nombre'] ?? ''),
        'correo' => (string) ($_SESSION['correo'] ?? ''),
        'rol' => (string) ($_SESSION['rol'] ?? ''),
        'roles' => is_array($_SESSION['roles'] ?? null) ? $_SESSION['roles'] : [],
        'id_sesion' => $_SESSION['id_sesion'] ?? null,
        'fecha_expiracion' => (string) ($_SESSION['fecha_expiracion'] ?? ''),
        'token' => (string) ($_SESSION['token'] ?? ''),
    ];
}

/**
 * Sincroniza el estado de la sesión actual con apisWeb/auth/sesion.php.
 * Actualiza nombre, rol, estado y extiende la cookie persistente.
 * Si la sesión fue revocada, expiró o el usuario fue desactivado, cierra sesión.
 */
function sincronizarSesionConApi(bool $forzar = false): ?array
{
    iniciarSesionSegura();

    $token = obtenerTokenSesionWeb();
    if ($token === null || $token === '') {
        return null;
    }

    $tieneSesionLocal = !empty($_SESSION['id_usuario']) && !empty($_SESSION['rol']) && !empty($_SESSION['token']);
    $ultimaValidacion = (int) ($_SESSION['ultima_validacion'] ?? 0);

    if (!$forzar && $tieneSesionLocal && (time() - $ultimaValidacion) < INTERVALO_REVALIDACION_SEG) {
        return construirPayloadSesionWeb();
    }

    $resp = consumirEndpointApi('auth/sesion.php', 'GET', [], null, $token);

    if ($resp['ok'] && !empty($resp['datos']['usuario']) && is_array($resp['datos']['usuario'])) {
        $datosSesion = is_array($resp['datos']['sesion'] ?? null) ? $resp['datos']['sesion'] : [];
        $datosSesion['token'] = $token;
        return guardarSesionWeb($resp['datos']['usuario'], $datosSesion, false);
    }

    // Si la API rechazó explícitamente la sesión o el usuario/empleado está inactivo, cerrar sesión
    if (in_array($resp['status'], [401, 403], true)) {
        cerrarSesionWeb(false);
        return null;
    }

    // Error temporal de red/API: si ya había sesión local válida con token, no expulsar por un fallo transitorio
    if ($tieneSesionLocal) {
        return construirPayloadSesionWeb();
    }

    return null;
}

function tieneRolAutorizadoWeb(array $sesion, array $rolesPermitidos): bool
{
    $permitidos = array_map(static fn(string $r): string => strtolower(trim($r)), $rolesPermitidos);
    $rolPrincipal = strtolower(trim((string) ($sesion['rol'] ?? '')));
    $rolesUsuario = array_map(
        static fn(mixed $r): string => strtolower(trim((string) $r)),
        is_array($sesion['roles'] ?? null) ? $sesion['roles'] : []
    );
    if ($rolPrincipal !== '' && !in_array($rolPrincipal, $rolesUsuario, true)) {
        $rolesUsuario[] = $rolPrincipal;
    }

    if (count(array_intersect($rolesUsuario, $permitidos)) > 0) {
        return true;
    }

    // Un administrador también puede acceder a vistas de asistente
    if (in_array('asistente', $permitidos, true) && in_array('administrador', $rolesUsuario, true)) {
        return true;
    }

    return false;
}

function calcularPrefijoRaizWeb(): string
{
    $raizProyecto = realpath(dirname(__DIR__));
    $scriptActual = isset($_SERVER['SCRIPT_FILENAME']) ? realpath((string) $_SERVER['SCRIPT_FILENAME']) : false;

    if ($raizProyecto === false || $scriptActual === false) {
        return '';
    }

    $raizNorm = str_replace('\\', '/', $raizProyecto);
    $dirScript = str_replace('\\', '/', dirname($scriptActual));

    if (!str_starts_with(strtolower($dirScript), strtolower($raizNorm))) {
        return '';
    }

    $relativo = trim(substr($dirScript, strlen($raizNorm)), '/');
    if ($relativo === '') {
        return '';
    }

    $profundidad = count(explode('/', $relativo));
    return str_repeat('../', $profundidad);
}

function rutaPanelPorRolWeb(string $rol, string $prefijoRaiz = ''): string
{
    $rolNorm = strtolower(trim($rol));
    $rutas = [
        'administrador' => 'pages/private/admin/panel.php',
        'asistente' => 'pages/private/asistente/agenda_general.php',
        'medico' => 'pages/private/doctor/resumen.php',
    ];
    $destino = $rutas[$rolNorm] ?? 'pages/public/login.php';
    return $prefijoRaiz . $destino;
}

function tokenCsrf(): string
{
    iniciarSesionSegura();

    if (!isset($_SESSION['token_csrf']) || !is_string($_SESSION['token_csrf'])) {
        $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['token_csrf'];
}

function validarTokenCsrf(mixed $token): bool
{
    iniciarSesionSegura();

    return is_string($token)
        && isset($_SESSION['token_csrf'])
        && is_string($_SESSION['token_csrf'])
        && hash_equals($_SESSION['token_csrf'], $token);
}

function cerrarSesionWeb(bool $revocarEnApi = true): void
{
    iniciarSesionSegura();

    $token = obtenerTokenSesionWeb();
    if ($revocarEnApi && $token !== null && $token !== '') {
        consumirEndpointApi('auth/logout.php', 'POST', [], [], $token);
    }

    $_SESSION = [];

    if (!headers_sent()) {
        if (ini_get('session.use_cookies')) {
            $parametros = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $parametros['path'] ?: '/',
                'domain' => $parametros['domain'] ?: '',
                'secure' => (bool) $parametros['secure'],
                'httponly' => (bool) $parametros['httponly'],
                'samesite' => $parametros['samesite'] ?: 'Lax',
            ]);
        }
        limpiarCookieTokenWeb();
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Exige una sesión autorizada para endpoints PHP internos (como utils/filtros/*.php)
 * cuando son invocados directamente por HTTP.
 */
function exigirSesionJsonInterna(array $rolesPermitidos = ['administrador', 'medico', 'asistente']): array
{
    $sesion = sincronizarSesionConApi(false);
    if ($sesion === null) {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'exito' => false,
            'codigo' => 'AUTENTICACION_REQUERIDA',
            'mensaje' => 'Se requiere una sesión activa para utilizar este recurso.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!tieneRolAutorizadoWeb($sesion, $rolesPermitidos)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'exito' => false,
            'codigo' => 'ROL_NO_AUTORIZADO',
            'mensaje' => 'No tienes permiso para utilizar este recurso.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    return $sesion;
}
