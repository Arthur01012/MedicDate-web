<?php
declare(strict_types=1);

/**
 * Puente interno de solo lectura para consultar bloques horarios disponibles
 * al cambiar médico o fecha en el modal de Reagendar cita (Asistente / Administrador).
 * No accede directamente a BD ni expone el token de sesión al cliente.
 */

require_once __DIR__ . '/../../../includes/sesion.php';

$sesion = exigirSesionJsonInterna(['asistente', 'administrador']);
$tokenApi = obtenerTokenSesionWeb();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$idMedico = isset($_GET['id_medico']) ? (int) $_GET['id_medico'] : 0;
$fecha = trim((string) ($_GET['fecha'] ?? ''));
$excluirCita = isset($_GET['excluir_cita']) ? (int) $_GET['excluir_cita'] : 0;

if ($idMedico <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    http_response_code(422);
    echo json_encode([
        'exito' => false,
        'mensaje' => 'Indica un médico y una fecha válida (YYYY-MM-DD).'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$params = [
    'id_medico' => $idMedico,
    'fecha'     => $fecha,
];
if ($excluirCita > 0) {
    $params['excluir_cita'] = $excluirCita;
}

$resp = consumirEndpointApi('apis_asist/disponibilidad.php', 'GET', $params, null, $tokenApi);
http_response_code($resp['status'] > 0 ? $resp['status'] : ($resp['ok'] ? 200 : 500));
echo json_encode($resp['datos'] ?: [
    'exito' => false,
    'mensaje' => $resp['error'] !== '' ? $resp['error'] : 'No se pudo consultar la disponibilidad.'
], JSON_UNESCAPED_UNICODE);
