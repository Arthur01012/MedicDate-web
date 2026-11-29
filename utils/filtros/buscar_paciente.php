<?php
declare(strict_types=1);

/**
 * Utilidad de filtro: búsqueda de pacientes para el perfil Asistente.
 * Filtra una lista de pacientes por nombre, correo o teléfono (insensible a mayúsculas y acentos).
 * Puede usarse mediante require_once o invocarse directamente vía HTTP (GET/POST JSON).
 */

function normalizarTextoFiltro(?string $texto): string
{
    $reemplazos = [
        'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'n',
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n'
    ];
    $sinAcentos = strtr(trim((string) $texto), $reemplazos);
    $minusculas = function_exists('mb_strtolower')
        ? mb_strtolower($sinAcentos, 'UTF-8')
        : strtolower($sinAcentos);
    return preg_replace('/\s+/', ' ', $minusculas) ?? $minusculas;
}

/**
 * @param array<int, array<string, mixed>> $pacientes
 * @param string $termino
 * @return array<int, array<string, mixed>>
 */
function buscarPacienteAsistente(array $pacientes, string $termino): array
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
            ($paciente['telefono'] ?? ($paciente['telefono_principal'] ?? ''))
        );
        if ($objetivo !== '' && str_contains($objetivo, $consulta)) {
            $resultado[] = $paciente;
        }
    }

    return $resultado;
}

// Si el archivo se invoca directamente por HTTP, exigir sesión autorizada antes de procesar
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && basename((string) $_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    require_once __DIR__ . '/../../includes/sesion.php';
    exigirSesionJsonInterna(['asistente', 'administrador']);

    header('Content-Type: application/json; charset=UTF-8');
    $crudo = file_get_contents('php://input');
    $json = ($crudo !== false && trim($crudo) !== '') ? json_decode($crudo, true) : null;
    $entrada = is_array($json) ? array_merge($_GET, $_POST, $json) : array_merge($_GET, $_POST);

    $pacientes = isset($entrada['pacientes']) && is_array($entrada['pacientes']) ? $entrada['pacientes'] : [];
    $termino = (string) ($entrada['busqueda'] ?? ($entrada['termino'] ?? ''));
    $filtrados = buscarPacienteAsistente($pacientes, $termino);

    echo json_encode([
        'exito' => true,
        'busqueda' => $termino,
        'total' => count($filtrados),
        'pacientes' => $filtrados
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
