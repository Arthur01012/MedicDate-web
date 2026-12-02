<?php
declare(strict_types=1);

date_default_timezone_set('America/Mexico_City');

/**
 * Funciones auxiliares 100% procedimentales para renderizado PHP-First
 * (escape seguro, formato de fechas en español, badges y paginación de 20 elementos).
 */

if (!function_exists('e')) {
    function e($texto): string
    {
        return htmlspecialchars((string) ($texto ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

function fechaCortaEs(?string $iso): string
{
    if (!$iso || trim($iso) === '') {
        return '—';
    }
    $soloFecha = substr(trim($iso), 0, 10);
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $soloFecha);
    if (!$dt) {
        return $iso;
    }
    $dias = [1 => 'lun', 2 => 'mar', 3 => 'mié', 4 => 'jue', 5 => 'vie', 6 => 'sáb', 7 => 'dom'];
    $meses = [1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr', 5 => 'may', 6 => 'jun', 7 => 'jul', 8 => 'ago', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic'];
    $d = $dias[(int) $dt->format('N')] ?? '';
    $m = $meses[(int) $dt->format('n')] ?? '';
    return $d . ' ' . (int) $dt->format('j') . ' ' . $m;
}

function fechaLargaEs(?string $iso): string
{
    if (!$iso || trim($iso) === '') {
        return '—';
    }
    $soloFecha = substr(trim($iso), 0, 10);
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $soloFecha);
    if (!$dt) {
        return $iso;
    }
    $meses = [1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr', 5 => 'may', 6 => 'jun', 7 => 'jul', 8 => 'ago', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic'];
    return (int) $dt->format('j') . ' de ' . ($meses[(int) $dt->format('n')] ?? '') . ' de ' . $dt->format('Y');
}

function fechaHoraCortaEs(?string $dtStr): string
{
    if (!$dtStr || trim($dtStr) === '') {
        return '—';
    }
    $limpio = str_replace('T', ' ', trim($dtStr));
    $fecha = substr($limpio, 0, 10);
    $hora = strlen($limpio) >= 16 ? substr($limpio, 11, 5) : '';
    $res = fechaCortaEs($fecha);
    return $hora !== '' ? ($res . ' · ' . $hora) : $res;
}

function valorDatetimeLocal(?string $dtStr): string
{
    if (!$dtStr || trim($dtStr) === '') {
        return '';
    }
    $limpio = str_replace(' ', 'T', trim($dtStr));
    return substr($limpio, 0, 16);
}

function badgeEstadoCitaHtml(string $estado, ?string $etiqueta = null, bool $reagendada = false, int $veces = 0): string
{
    $clave = strtolower(trim($estado));
    $cls = 'b-azul';
    $texto = $etiqueta ?: ucfirst($estado);

    if ($clave === 'completada' || $clave === 'atendida') {
        $cls = 'b-ok';
        $texto = 'Atendida';
    } elseif ($clave === 'cancelada') {
        $cls = 'b-rojo';
        $texto = 'Cancelada';
    } elseif ($clave === 'inasistencia') {
        $cls = 'b-ambar';
        $texto = 'No asistió';
    } elseif ($clave === 'en_progreso') {
        $cls = 'b-azul';
        $texto = 'En progreso';
    } elseif ($clave === 'confirmada') {
        $cls = 'b-azul';
        $texto = 'Confirmada';
    } elseif ($clave === 'pendiente') {
        $cls = 'b-gris';
        $texto = 'Pendiente';
    }

    $html = '<span class="badge ' . $cls . '">' . e($texto) . '</span>';
    if ($reagendada) {
        $sufijo = $veces > 1 ? (' ×' . $veces) : '';
        $html .= ' <span class="badge b-reag" title="Cita reagendada">Reagendada' . e($sufijo) . '</span>';
    }
    return $html;
}

function paginarArreglo(array $items, int $paginaSolicitada, int $porPagina = 20): array
{
    $total = count($items);
    $porPagina = max(1, $porPagina);
    $totalPaginas = max(1, (int) ceil($total / $porPagina));
    $pagina = max(1, min($paginaSolicitada, $totalPaginas));
    $inicio = ($pagina - 1) * $porPagina;
    $slice = array_slice($items, $inicio, $porPagina);

    return [
        'items' => $slice,
        'pagina' => $pagina,
        'total_paginas' => $totalPaginas,
        'total' => $total,
        'desde' => $total > 0 ? ($inicio + 1) : 0,
        'hasta' => min($inicio + $porPagina, $total),
        'por_pagina' => $porPagina
    ];
}

function construirUrlQuery(string $archivo, array $params): string
{
    $filtrados = [];
    foreach ($params as $k => $v) {
        if ($v !== null && $v !== '') {
            $filtrados[$k] = $v;
        }
    }
    if (count($filtrados) === 0) {
        return $archivo;
    }
    return $archivo . '?' . http_build_query($filtrados);
}

function renderizarPaginacionPhp(
    string $archivo,
    array $paginacion,
    array $paramsQuery,
    string $etiquetaItems = 'registros',
    string $clavePagina = 'pag'
): string {
    $total = (int) $paginacion['total'];
    if ($total === 0) {
        return '';
    }
    $pagina = (int) $paginacion['pagina'];
    $totalPaginas = (int) $paginacion['total_paginas'];
    $desde = (int) $paginacion['desde'];
    $hasta = (int) $paginacion['hasta'];

    $html = '<nav class="paginacion" aria-label="Paginación de ' . e($etiquetaItems) . '">';
    $html .= '<span class="pag-info">Mostrando ' . $desde . '–' . $hasta . ' de ' . $total . ' ' . e($etiquetaItems) . '</span>';

    if ($totalPaginas > 1) {
        $html .= '<div class="pag-controles">';

        if ($pagina > 1) {
            $pAnt = array_merge($paramsQuery, [$clavePagina => $pagina - 1]);
            $html .= '<a class="pag-btn" href="' . e(construirUrlQuery($archivo, $pAnt)) . '">‹ Anterior</a>';
        } else {
            $html .= '<span class="pag-btn disabled">‹ Anterior</span>';
        }

        $inicioRango = max(1, $pagina - 2);
        $finRango = min($totalPaginas, $pagina + 2);

        if ($inicioRango > 1) {
            $p1 = array_merge($paramsQuery, [$clavePagina => 1]);
            $html .= '<a class="pag-btn" href="' . e(construirUrlQuery($archivo, $p1)) . '">1</a>';
            if ($inicioRango > 2) {
                $html .= '<span class="pag-puntos">…</span>';
            }
        }

        for ($i = $inicioRango; $i <= $finRango; $i++) {
            $pi = array_merge($paramsQuery, [$clavePagina => $i]);
            $cls = $i === $pagina ? 'pag-btn on' : 'pag-btn';
            $ariaActual = $i === $pagina ? ' aria-current="page"' : '';
            $html .= '<a class="' . $cls . '" href="' . e(construirUrlQuery($archivo, $pi)) . '"' . $ariaActual . '>' . $i . '</a>';
        }

        if ($finRango < $totalPaginas) {
            if ($finRango < $totalPaginas - 1) {
                $html .= '<span class="pag-puntos">…</span>';
            }
            $pUlt = array_merge($paramsQuery, [$clavePagina => $totalPaginas]);
            $html .= '<a class="pag-btn" href="' . e(construirUrlQuery($archivo, $pUlt)) . '">' . $totalPaginas . '</a>';
        }

        if ($pagina < $totalPaginas) {
            $pSig = array_merge($paramsQuery, [$clavePagina => $pagina + 1]);
            $html .= '<a class="pag-btn" href="' . e(construirUrlQuery($archivo, $pSig)) . '">Siguiente ›</a>';
        } else {
            $html .= '<span class="pag-btn disabled">Siguiente ›</span>';
        }

        $html .= '</div>';
    }

    $html .= '</nav>';
    return $html;
}

function esEnlaceHeroSeguro(?string $enlace): bool
{
    $valor = trim((string) ($enlace ?? ''));
    if ($valor === '') {
        return true;
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $valor) === 1) {
        return false;
    }
    if (str_starts_with($valor, '#')) {
        return !str_contains($valor, ':') && strlen($valor) > 1;
    }
    if (str_starts_with($valor, '/')) {
        return !str_starts_with($valor, '//') && !str_contains($valor, '..');
    }
    if (preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $valor) === 1) {
        if (filter_var($valor, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $esquema = strtolower((string) parse_url($valor, PHP_URL_SCHEME));
        return in_array($esquema, ['http', 'https'], true);
    }
    if (str_contains($valor, ':') || str_contains($valor, '..') || str_starts_with($valor, '//')) {
        return false;
    }
    return true;
}

function sanitizarEnlaceHero(?string $enlace): string
{
    $valor = trim((string) ($enlace ?? ''));
    return esEnlaceHeroSeguro($valor) ? $valor : '';
}

function sanitizarColorHex(?string $color, string $defecto = '#0B4A82'): string
{
    $valor = trim((string) ($color ?? ''));
    return preg_match('/^#[0-9A-Fa-f]{6}$/', $valor) === 1 ? $valor : $defecto;
}

function esRutaImagenPermitida(?string $ruta, string $carpeta): bool
{
    $valor = ltrim(trim((string) ($ruta ?? '')), '/');
    if ($valor === '' || str_contains($valor, '..') || str_contains($valor, '\\')) {
        return false;
    }
    $carpetaLimpia = trim($carpeta, '/');
    return preg_match('#^' . preg_quote($carpetaLimpia, '#') . '/[A-Za-z0-9._-]+\.(?:jpg|jpeg|png|webp)$#i', $valor) === 1;
}

function urlAssetVersionado(string $rutaRelativa, string $prefijoRaiz = ''): string
{
    $limpia = ltrim(trim($rutaRelativa), '/');
    $abs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $limpia);
    $ver = is_file($abs) ? (string) @filemtime($abs) : '1';
    $sep = str_contains($limpia, '?') ? '&' : '?';
    return $prefijoRaiz . $limpia . $sep . 'v=' . $ver;
}

function urlImagenSitio(?string $imagenRuta, string $prefijoRaiz = '', string $carpetaPermitida = 'img/noticias'): string
{
    $limpia = ltrim(trim((string) ($imagenRuta ?? '')), '/');
    if (!esRutaImagenPermitida($limpia, $carpetaPermitida)) {
        return '';
    }
    $abs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $limpia);
    if (is_file($abs)) {
        $ver = (string) @filemtime($abs);
        return $prefijoRaiz . $limpia . '?v=' . $ver;
    }
    return $prefijoRaiz . $limpia;
}
