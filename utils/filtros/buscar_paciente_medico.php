<?php
declare(strict_types=1);

/**
 * Utilidad de filtro: búsqueda de pacientes atendidos para el perfil Médico.
 * Filtra por nombre, correo, teléfono, alergias o notas médicas.
 * Puede usarse mediante require_once o invocarse directamente vía HTTP (GET/POST JSON).
 */

require_once __DIR__ . '/buscar_paciente.php';

/**
 * @param array<int, array<string, mixed>> $pacientes
 * @param string $termino
 * @return array<int, array<string, mixed>>
 */
function buscarPacienteMedico(array $pacientes, string $termino): array
{
    $consulta = normalizarTextoFiltro($termino);
    if ($consulta === '') {
        return array_values($pacientes);
    }

    $resultado = [];
    foreach ($pacientes as $paciente) {
        if (!is_array($paciente)) {
            continue;
        }
        $objetivo = normalizarTextoFiltro(
            ($paciente['nombre'] ?? ($paciente['nombre_completo'] ?? '')) . ' ' .
            ($paciente['correo'] ?? ($paciente['correo_contacto'] ?? '')) . ' ' .
            ($paciente['telefono'] ?? ($paciente['telefono_principal'] ?? '')) . ' ' .
            ($paciente['alergias'] ?? '') . ' ' .
            ($paciente['notas_medicas'] ?? '')
        );
        if ($objetivo !== '' && str_contains($objetivo, $consulta)) {
            $resultado[] = $paciente;
        }
    }

    return $resultado;
}

if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && basename((string) $_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    require_once __DIR__ . '/../../includes/sesion.php';
    exigirSesionJsonInterna(['medico', 'administrador']);

    header('Content-Type: application/json; charset=UTF-8');
    $crudo = file_get_contents('php://input');
    $json = ($crudo !== false && trim($crudo) !== '') ? json_decode($crudo, true) : null;
    $entrada = is_array($json) ? array_merge($_GET, $_POST, $json) : array_merge($_GET, $_POST);

    $pacientes = isset($entrada['pacientes']) && is_array($entrada['pacientes']) ? $entrada['pacientes'] : [];
    $termino = (string) ($entrada['busqueda'] ?? ($entrada['termino'] ?? ''));
    $filtrados = buscarPacienteMedico($pacientes, $termino);

    echo json_encode([
        'exito' => true,
        'busqueda' => $termino,
        'total' => count($filtrados),
        'pacientes' => $filtrados
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
