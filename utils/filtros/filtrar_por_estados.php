<?php
declare(strict_types=1);

/**
 * Utilidad de filtro: filtrar citas por estado.
 * Admite estados exactos de BD ('pendiente', 'confirmada', 'en_progreso', 'completada', 'cancelada', 'inasistencia')
 * así como etiquetas visuales del prototipo ('Programada', 'Atendida', 'Cancelada').
 * Puede usarse mediante require_once o invocarse directamente vía HTTP (GET/POST JSON).
 */

/**
 * @param array<int, array<string, mixed>> $citas
 * @param string $estado
 * @return array<int, array<string, mixed>>
 */
function filtrarCitasPorEstado(array $citas, string $estado = ''): array
{
    $objetivo = strtolower(trim($estado));
    if ($objetivo === '' || $objetivo === 'todos') {
        return array_values($citas);
    }

    $resultado = [];
    foreach ($citas as $cita) {
        if (!is_array($cita)) {
            continue;
        }
        $estadoCita = strtolower(trim((string) ($cita['estado'] ?? ($cita['estado_etiqueta'] ?? ''))));
        $etiquetaCita = strtolower(trim((string) ($cita['estado_etiqueta'] ?? '')));

        if ($objetivo === 'programada') {
            $coincide = in_array($estadoCita, ['pendiente', 'confirmada', 'en_progreso', 'programada'], true)
                || $etiquetaCita === 'programada';
        } elseif ($objetivo === 'atendida' || $objetivo === 'completada') {
            $coincide = in_array($estadoCita, ['completada', 'atendida'], true)
                || $etiquetaCita === 'atendida';
        } elseif ($objetivo === 'cancelada') {
            $coincide = in_array($estadoCita, ['cancelada', 'inasistencia'], true)
                || $etiquetaCita === 'cancelada';
        } else {
            $coincide = ($estadoCita === $objetivo) || ($etiquetaCita === $objetivo);
        }

        if ($coincide) {
            $resultado[] = $cita;
        }
    }

    return $resultado;
}

if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && basename((string) $_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    require_once __DIR__ . '/../../includes/sesion.php';
    exigirSesionJsonInterna(['medico', 'asistente', 'administrador']);

    header('Content-Type: application/json; charset=UTF-8');
    $crudo = file_get_contents('php://input');
    $json = ($crudo !== false && trim($crudo) !== '') ? json_decode($crudo, true) : null;
    $entrada = is_array($json) ? array_merge($_GET, $_POST, $json) : array_merge($_GET, $_POST);

    $citas = isset($entrada['citas']) && is_array($entrada['citas']) ? $entrada['citas'] : [];
    $estado = (string) ($entrada['estado'] ?? '');
    $filtradas = filtrarCitasPorEstado($citas, $estado);

    echo json_encode([
        'exito' => true,
        'estado' => $estado,
        'total' => count($filtradas),
        'citas' => $filtradas
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
