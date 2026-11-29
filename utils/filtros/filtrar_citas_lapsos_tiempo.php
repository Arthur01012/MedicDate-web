<?php
declare(strict_types=1);

/**
 * Utilidad de filtro: filtrar citas por lapso de tiempo (hoy, semana, mes, todas)
 * o por una fecha exacta (YYYY-MM-DD).
 * Puede usarse mediante require_once o invocarse directamente vía HTTP (GET/POST JSON).
 */

/**
 * @param array<int, array<string, mixed>> $citas
 * @param string $lapso 'hoy' | 'semana' | 'mes' | 'todas'
 * @param string|null $fechaExacta Formato YYYY-MM-DD
 * @return array<int, array<string, mixed>>
 */
function filtrarCitasPorLapso(array $citas, string $lapso = 'hoy', ?string $fechaExacta = null): array
{
    $hoy = new DateTimeImmutable('today');
    $hoyIso = $hoy->format('Y-m-d');
    $finSemanaIso = $hoy->modify('+6 days')->format('Y-m-d');
    $mesActual = $hoy->format('Y-m');

    $resultado = [];
    $lapsoNormalizado = strtolower(trim($lapso));
    $fechaExactaLimpia = $fechaExacta !== null ? substr(trim($fechaExacta), 0, 10) : '';

    foreach ($citas as $cita) {
        if (!is_array($cita)) {
            continue;
        }
        $fechaCruda = (string) ($cita['fecha'] ?? ($cita['inicio'] ?? ''));
        $fechaCita = substr(trim($fechaCruda), 0, 10);
        if ($fechaCita === '') {
            continue;
        }

        if ($fechaExactaLimpia !== '') {
            if ($fechaCita === $fechaExactaLimpia) {
                $resultado[] = $cita;
            }
            continue;
        }

        $coincide = match ($lapsoNormalizado) {
            'hoy' => $fechaCita === $hoyIso,
            'semana' => $fechaCita >= $hoyIso && $fechaCita <= $finSemanaIso,
            'mes' => str_starts_with($fechaCita, $mesActual),
            default => true,
        };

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
    $lapso = (string) ($entrada['lapso'] ?? 'hoy');
    $fecha = isset($entrada['fecha']) && trim((string) $entrada['fecha']) !== ''
        ? trim((string) $entrada['fecha'])
        : null;

    $filtradas = filtrarCitasPorLapso($citas, $lapso, $fecha);

    echo json_encode([
        'exito' => true,
        'lapso' => $lapso,
        'fecha' => $fecha,
        'total' => count($filtradas),
        'citas' => $filtradas
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
