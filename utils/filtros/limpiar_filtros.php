<?php
declare(strict_types=1);

function limpiarFiltros(string $contexto = 'asistente_agenda'): array
{
    return match (strtolower(trim($contexto))) {
        'asistente_pacientes', 'doctor_pacientes' => [
            'busqueda' => ''
        ],
        'doctor_agenda' => [
            'lapso' => 'hoy',
            'fecha' => '',
            'estado' => ''
        ],
        default => [
            'fecha' => '',
            'id_medico' => '',
            'estado' => ''
        ]
    };
}

if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && basename((string) $_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    require_once __DIR__ . '/../../includes/sesion.php';
    exigirSesionJsonInterna(['medico', 'asistente', 'administrador']);

    header('Content-Type: application/json; charset=UTF-8');
    $contexto = (string) ($_GET['contexto'] ?? ($_POST['contexto'] ?? 'asistente_agenda'));
    echo json_encode([
        'exito' => true,
        'contexto' => $contexto,
        'filtros' => limpiarFiltros($contexto)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
