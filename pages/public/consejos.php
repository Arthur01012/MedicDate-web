<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cliente_api.php';
require_once __DIR__ . '/../../includes/helpers_vista.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$idSolicitado = isset($_GET['id']);
$idDetalle    = $idSolicitado ? max(0, (int) $_GET['id']) : 0;
$filtroTipo   = strtolower(trim((string) ($_GET['tipo'] ?? '')));
$paginaSol    = max(1, (int) ($_GET['pag'] ?? 1));

$publicacionDetalle = null;
$publicaciones      = [];
$tiposPublicacion   = [];
$errorCarga         = '';
$esNoEncontrado     = false;

if ($idSolicitado && $idDetalle <= 0) {
    $esNoEncontrado = true;
    $errorCarga = 'La publicación solicitada no está disponible.';
} elseif ($idDetalle > 0) {
    $respDet = consumirEndpointApi('consejos/consejos.php', 'GET', ['id_contenido' => $idDetalle]);
    if ($respDet['ok'] && is_array($respDet['datos']['publicacion'] ?? null)) {
        $publicacionDetalle = $respDet['datos']['publicacion'];
    } else {
        $esNoEncontrado = true;
        $errorCarga = $respDet['error'] !== '' ? $respDet['error'] : 'La publicación solicitada ya no está disponible.';
    }
} else {
    $params = [];
    if ($filtroTipo !== '' && $filtroTipo !== 'todos') {
        $params['tipo'] = $filtroTipo;
    }
    $respLista = consumirEndpointApi('consejos/consejos.php', 'GET', $params);
    if ($respLista['ok']) {
        $publicaciones    = is_array($respLista['datos']['publicaciones'] ?? null) ? $respLista['datos']['publicaciones'] : [];
        $tiposPublicacion = is_array($respLista['datos']['tipos_publicacion'] ?? null) ? $respLista['datos']['tipos_publicacion'] : [];
    } else {
        $errorCarga = $respLista['error'] !== '' ? $respLista['error'] : 'No fue posible cargar las publicaciones en este momento.';
    }
}

if ($esNoEncontrado) {
    http_response_code(404);
}

$paginacion = paginarArreglo($publicaciones, $paginaSol, 20);

function badgePublicoClase(string $color): string
{
    $mapa = [
        'verde' => 'b-ok',
        'azul'  => 'b-azul',
        'ambar' => 'b-ambar',
        'gris'  => 'b-gris',
    ];
    return $mapa[strtolower(trim($color))] ?? 'b-azul';
}

function bandaTopClase(string $slug): string
{
    if ($slug === 'noticia') return 'es-noticia';
    if ($slug === 'consejo') return 'es-consejo';
    if ($slug === 'aviso') return 'es-aviso';
    return 'es-otro';
}

if ($esNoEncontrado) {
    $tituloPagina    = 'Publicación no encontrada | MedicDate';
    $metaDescription = 'La publicación solicitada no está disponible en MedicDate.';
    $metaRobots      = 'noindex, follow';
} elseif ($publicacionDetalle) {
    $tituloDetalle   = trim((string) ($publicacionDetalle['titulo'] ?? 'Publicación'));
    $resumenDetalle  = trim((string) ($publicacionDetalle['resumen'] ?? ''));
    $contenidoCorto  = mb_substr(trim((string) ($publicacionDetalle['contenido'] ?? '')), 0, 155);
    $tituloPagina    = $tituloDetalle . ' | MedicDate';
    $metaDescription = $resumenDetalle !== '' ? $resumenDetalle : ($contenidoCorto !== '' ? $contenidoCorto : 'Consejo de salud del Centro Médico Sagrado Corazón.');
    $metaRobots      = 'index, follow';
} else {
    $tituloPagina    = 'Consejos de salud y noticias | MedicDate';
    $metaDescription = 'Consejos de salud, avisos, campañas y noticias del Centro Médico Sagrado Corazón.';
    $metaRobots      = 'index, follow';
}

$pagina       = 'consejos';
$rutaBase     = '../../';
$estilosExtra = ['styles/consejos.css'];
$scriptsExtra = ['scripts/public/consejos.js'];
require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/header.php';
?>

<main id="contenido-principal" class="flex-grow-1">
    <section class="consejos-banda">
        <div class="contenedor">
            <?php if ($publicacionDetalle): ?>
                <span class="consejo-badge <?= badgePublicoClase((string) ($publicacionDetalle['color_badge'] ?? 'azul')) ?>" style="margin-bottom:10px">
                    <?= e((string) ($publicacionDetalle['tipo'] ?? '')) ?>
                </span>
                <h1><?= e((string) ($publicacionDetalle['titulo'] ?? '')) ?></h1>
                <p>Publicado el <?= e(fechaLargaEs($publicacionDetalle['fecha'] ?? null)) ?></p>
            <?php elseif ($esNoEncontrado): ?>
                <h1>Publicación no encontrada</h1>
                <p>La publicación solicitada ya no se encuentra disponible.</p>
            <?php else: ?>
                <h1>Consejos de salud y noticias</h1>
                <p>Información útil para cuidarte, avisos, campañas y novedades del Centro Médico Sagrado Corazón.</p>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($idSolicitado): ?>
        <section class="contenedor py-5">
            <a class="consejo-volver" href="consejos.php">← Volver a consejos y noticias</a>

            <?php if ($publicacionDetalle): ?>
                <article class="consejo-articulo">
                    <?php
                    $srcDetalle = urlImagenSitio((string) ($publicacionDetalle['imagen_ruta'] ?? ''), '../../', 'img/noticias');
                    if ($srcDetalle !== ''):
                    ?>
                        <img class="consejo-img-detalle" src="<?= e($srcDetalle) ?>" alt="<?= e((string) ($publicacionDetalle['titulo'] ?? '')) ?>">
                    <?php endif; ?>

                    <?php if (!empty($publicacionDetalle['resumen'])): ?>
                        <p style="font-weight:600;color:#0B5FA5"><?= e((string) $publicacionDetalle['resumen']) ?></p>
                    <?php endif; ?>

                    <?php
                    $parrafos = preg_split('/\R{2,}|\R/', trim((string) ($publicacionDetalle['contenido'] ?? ''))) ?: [];
                    foreach ($parrafos as $par) {
                        $txt = trim((string) $par);
                        if ($txt !== '') {
                            echo '<p>' . e($txt) . '</p>';
                        }
                    }
                    ?>
                </article>
            <?php else: ?>
                <p class="consejos-vacio" role="alert" aria-live="polite"><?= e($errorCarga !== '' ? $errorCarga : 'Publicación no encontrada.') ?></p>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="contenedor py-5">
            <div class="consejos-filtros" role="group" aria-label="Filtrar por tipo de publicación">
                <?php $esTodos = ($filtroTipo === '' || $filtroTipo === 'todos'); ?>
                <a class="consejos-fbtn <?= $esTodos ? 'on' : '' ?>" href="consejos.php" style="text-decoration:none"<?= $esTodos ? ' aria-current="true"' : '' ?>>Todos</a>
                <?php foreach ($tiposPublicacion as $tp):
                    $slugTp = (string) ($tp['slug'] ?? '');
                    $activoTp = ($filtroTipo === $slugTp);
                ?>
                    <a class="consejos-fbtn <?= $activoTp ? 'on' : '' ?>" href="<?= e(construirUrlQuery('consejos.php', ['tipo' => $slugTp])) ?>" style="text-decoration:none"<?= $activoTp ? ' aria-current="true"' : '' ?>>
                        <?= e((string) ($tp['nombre'] ?? '')) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($errorCarga !== ''): ?>
                <p class="consejos-vacio" role="alert" aria-live="polite"><?= e($errorCarga) ?></p>
            <?php elseif (count($paginacion['items']) === 0): ?>
                <p class="consejos-vacio" role="status">No hay publicaciones vigentes en esta categoría por el momento.</p>
            <?php else: ?>
                <div class="consejos-grid">
                    <?php foreach ($paginacion['items'] as $pub):
                        $srcPub = urlImagenSitio((string) ($pub['imagen_ruta'] ?? ''), '../../', 'img/noticias');
                        $tituloPub = (string) ($pub['titulo'] ?? '');
                        $claseBanda = bandaTopClase((string) ($pub['tipo_slug'] ?? 'consejo'));
                    ?>
                        <article class="consejo-card">
                            <a class="consejo-card-enlace" href="<?= e(construirUrlQuery('consejos.php', ['id' => (int) ($pub['id_contenido'] ?? 0)])) ?>">
                                <?php if ($srcPub !== ''): ?>
                                    <img class="consejo-img" src="<?= e($srcPub) ?>" data-banda="<?= e($claseBanda) ?>" alt="<?= e($tituloPub) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="consejo-top <?= $claseBanda ?>"></div>
                                <?php endif; ?>
                                <div class="consejo-body">
                                    <span class="consejo-badge <?= badgePublicoClase((string) ($pub['color_badge'] ?? 'azul')) ?>">
                                        <?= e((string) ($pub['tipo'] ?? '')) ?>
                                    </span>
                                    <h2><?= e($tituloPub) ?></h2>
                                    <p><?= e((string) ($pub['resumen'] ?? '')) ?></p>
                                    <p class="consejo-fecha"><?= e(fechaLargaEs($pub['fecha'] ?? null)) ?></p>
                                </div>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?= renderizarPaginacionPhp('consejos.php', $paginacion, ['tipo' => $filtroTipo], 'publicaciones') ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../../includes/pie_esp.php'; ?>
