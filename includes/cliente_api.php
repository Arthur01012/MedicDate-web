<?php
declare(strict_types=1);

date_default_timezone_set('America/Mexico_City');

/**
 * Cliente HTTP 100% procedimental para consumir los endpoints de medicDateApis/apisWeb.
 * MedicDate-web NO contiene conexiones directas a la base de datos.
 */

const MEDICDATE_API_BASE_DEFECTO = 'https://medicdate.innego.net/web/apis/medicdate';

/**
 * Obtiene la URL base de las APIs web.
 */
function obtenerBaseApiWeb(): string
{
    $env = getenv('MEDICDATE_API_BASE');
    if (is_string($env) && trim($env) !== '') {
        return rtrim(trim($env), '/');
    }
    return MEDICDATE_API_BASE_DEFECTO;
}

/**
 * Ejecuta una petición HTTP procedimental contra un endpoint de apisWeb.
 *
 * @param string $rutaRelativa Ruta relativa al endpoint (ej. 'auth/login.php', 'portal/hero.php')
 * @param string $metodo Método HTTP ('GET', 'POST', etc.)
 * @param array<string, mixed> $parametros Parámetros query string
 * @param array<string, mixed>|null $cuerpo Payload JSON para POST/PUT/DELETE
 * @param string|null $token Token Bearer de sesión
 * @return array{ok: bool, status: int, datos: array<string, mixed>, error: string}
 */
function consumirEndpointApi(
    string $rutaRelativa,
    string $metodo = 'GET',
    array $parametros = [],
    ?array $cuerpo = null,
    ?string $token = null
): array {
    $metodoUpper = strtoupper(trim($metodo));
    $base = obtenerBaseApiWeb();
    $rutaLimpia = ltrim(trim($rutaRelativa), '/');
    $url = $base . '/' . $rutaLimpia;

    $paramsFiltrados = [];
    foreach ($parametros as $clave => $valor) {
        if ($valor !== null && $valor !== '') {
            $paramsFiltrados[(string) $clave] = (string) $valor;
        }
    }

    if (count($paramsFiltrados) > 0) {
        $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($paramsFiltrados);
    }

    $encabezados = [
        'Accept: application/json',
        'Cache-Control: no-cache',
    ];

    if ($token !== null && trim($token) !== '') {
        $encabezados[] = 'Authorization: Bearer ' . trim($token);
    }

    $payloadJson = null;
    if ($metodoUpper !== 'GET') {
        $encabezados[] = 'Content-Type: application/json; charset=UTF-8';
        $payloadJson = json_encode($cuerpo ?? [], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($payloadJson === false) {
            return [
                'ok' => false,
                'status' => 400,
                'datos' => [],
                'error' => 'No fue posible codificar la solicitud JSON.'
            ];
        }
    }

    $respuestaCruda = false;
    $codigoHttp = 0;
    $errorRed = '';

    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $encabezados);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);

        if ($metodoUpper === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payloadJson);
        } elseif ($metodoUpper !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $metodoUpper);
            if ($payloadJson !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payloadJson);
            }
        }

        $respuestaCruda = curl_exec($ch);
        if ($respuestaCruda === false) {
            $errorRed = curl_error($ch);
        }
        $codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $opciones = [
            'http' => [
                'method' => $metodoUpper,
                'header' => implode("\r\n", $encabezados),
                'timeout' => 15,
                'ignore_errors' => true,
            ],
        ];
        if ($payloadJson !== null) {
            $opciones['http']['content'] = $payloadJson;
        }
        $contexto = stream_context_create($opciones);
        $respuestaCruda = @file_get_contents($url, false, $contexto);
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $linea) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $linea, $m)) {
                    $codigoHttp = (int) $m[1];
                }
            }
        }
        if ($respuestaCruda === false) {
            $errorRed = 'No fue posible conectar con el servicio de APIs.';
        }
    }

    if ($respuestaCruda === false) {
        return [
            'ok' => false,
            'status' => 503,
            'datos' => [],
            'error' => $errorRed !== '' ? $errorRed : 'No fue posible comunicarse con el servidor de APIs.'
        ];
    }

    $decodificado = json_decode((string) $respuestaCruda, true);
    if (!is_array($decodificado)) {
        return [
            'ok' => false,
            'status' => $codigoHttp > 0 ? $codigoHttp : 502,
            'datos' => [],
            'error' => 'El servidor de APIs devolvió una respuesta inválida.'
        ];
    }

    $exito = ($codigoHttp >= 200 && $codigoHttp < 300) && (($decodificado['exito'] ?? true) !== false);

    return [
        'ok' => $exito,
        'status' => $codigoHttp > 0 ? $codigoHttp : ($exito ? 200 : 500),
        'datos' => $decodificado,
        'error' => $exito ? '' : (string) ($decodificado['mensaje'] ?? 'Error al comunicarse con la API.')
    ];
}
