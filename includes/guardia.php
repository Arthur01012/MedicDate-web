<?php
declare(strict_types=1);

require_once __DIR__ . '/sesion.php';

$rolesRequeridosGuardia = isset($rolesPermitidos) && is_array($rolesPermitidos) && count($rolesPermitidos) > 0
    ? $rolesPermitidos
    : ['administrador'];

$prefijoRaiz = calcularPrefijoRaizWeb();
$rutaLoginGuardia = $prefijoRaiz . 'pages/public/login.php';

$sesionActiva = sincronizarSesionConApi(false);

if ($sesionActiva === null || empty($sesionActiva['id_usuario']) || empty($sesionActiva['token'])) {
    header('Location: ' . $rutaLoginGuardia, true, 303);
    exit;
}

if (!tieneRolAutorizadoWeb($sesionActiva, $rolesRequeridosGuardia)) {
    $destinoRol = rutaPanelPorRolWeb((string) $sesionActiva['rol'], $prefijoRaiz);
    header('Location: ' . $destinoRol, true, 303);
    exit;
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
