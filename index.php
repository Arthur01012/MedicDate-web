<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/cliente_api.php';
require_once __DIR__ . '/includes/helpers_vista.php';

$baseSitio = rtrim(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '')), '/\\') . '/';
$respHero = consumirEndpointApi('portal/hero.php', 'GET', ['modo' => 'publico']);
$slides = ($respHero['ok'] && is_array($respHero['datos']['slides'] ?? null))
    ? $respHero['datos']['slides']
    : [];

$respInicio   = consumirEndpointApi('portal/inicio.php', 'GET');
$servicios    = is_array($respInicio['datos']['servicios'] ?? null) ? $respInicio['datos']['servicios'] : [];
$calificacion = is_array($respInicio['datos']['calificacion'] ?? null) ? $respInicio['datos']['calificacion'] : ['promedio' => 0, 'total' => 0];
$resenas      = is_array($respInicio['datos']['resenas'] ?? null) ? $respInicio['datos']['resenas'] : [];
$centro       = is_array($respInicio['datos']['centro'] ?? null) ? $respInicio['datos']['centro'] : ['direccion' => '', 'telefono' => '', 'horario' => ''];

$estrellasPromedio = max(0, min(5, (int) round((float) ($calificacion['promedio'] ?? 0))));

$rutaBase        = '';
$tituloPagina    = 'MedicDate | Centro Médico Sagrado Corazón';
$metaDescription = 'Centro Médico Sagrado Corazón en Huejutla de Reyes, Hgo. Atención médica las 24 horas, especialidades, servicios, reseñas y ubicación.';
$metaRobots      = 'index, follow';
$pagina          = 'inicio';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>

    <main id="contenido-principal" class="flex-grow-1">

        <section class="hero-full">
            <div id="carruselHero" class="carousel slide hero-carrusel<?= count($slides) <= 1 ? ' una-sola' : '' ?>"
                aria-label="Novedades del centro médico"
                <?= count($slides) > 1 ? 'data-bs-ride="carousel" data-bs-interval="6000" data-bs-pause="hover"' : '' ?>>

                <div class="carousel-indicators">
                    <?php foreach ($slides as $i => $slide): ?>
                        <button type="button" data-bs-target="#carruselHero" data-bs-slide-to="<?= (int) $i ?>"
                                <?= $i === 0 ? 'class="active" aria-current="true"' : '' ?>
                                aria-label="Diapositiva <?= (int) $i + 1 ?>"></button>
                    <?php endforeach; ?>
                </div>

                <div class="carousel-inner">
                    <?php if (count($slides) === 0): ?>
                        <div class="carousel-item hero-slide active"
                            style="--imagen: none; background-color: #0B4A82">
                            <div class="contenedor">
                                <div class="hero-contenido d-flex flex-column gap-3">
                                    <h1 class="hero-titulo m-0">Atención médica las 24 horas</h1>
                                    <p class="hero-texto m-0">Centro Médico Sagrado Corazón en Huejutla de Reyes, Hidalgo.</p>
                                    <a class="btn btn-primary btn-grande px-4 align-self-start" href="pages/public/especialidades.php">Ver especialidades</a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($slides as $i => $slide):
                            $imagenRuta = esRutaImagenPermitida((string) ($slide['imagen_ruta'] ?? ''), 'img/hero')
                                ? (string) $slide['imagen_ruta']
                                : '';
                            $cssImagen = $imagenRuta !== ''
                                ? "url('" . e($baseSitio . $imagenRuta) . "')"
                                : 'none';
                            $colorFondo = sanitizarColorHex((string) ($slide['color_fondo'] ?? ''), '#0B4A82');
                            $enlaceSeguro = sanitizarEnlaceHero((string) ($slide['enlace'] ?? ''));
                            $tituloSlide = trim((string) ($slide['titulo'] ?? ''));
                            $textoSlide = trim((string) ($slide['texto'] ?? ''));
                            $botonTexto = trim((string) ($slide['boton_texto'] ?? ''));
                        ?>
                            <div class="carousel-item hero-slide<?= $i === 0 ? ' active' : '' ?>"
                                style="--imagen: <?= $cssImagen ?>; background-color: <?= e($colorFondo) ?>">
                                <div class="contenedor">
                                    <div class="hero-contenido d-flex flex-column gap-3">
                                        <?php if ($i === 0): ?>
                                            <h1 class="hero-titulo m-0"><?= e($tituloSlide !== '' ? $tituloSlide : 'Centro Médico Sagrado Corazón') ?></h1>
                                        <?php else: ?>
                                            <h2 class="hero-titulo m-0"><?= e($tituloSlide) ?></h2>
                                        <?php endif; ?>

                                        <?php if ($textoSlide !== ''): ?>
                                            <p class="hero-texto m-0"><?= e($textoSlide) ?></p>
                                        <?php endif; ?>

                                        <?php if ($botonTexto !== '' && $enlaceSeguro !== ''): ?>
                                            <a class="btn btn-primary btn-grande px-4 align-self-start" href="<?= e($enlaceSeguro) ?>">
                                                <?= e($botonTexto) ?>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <button class="carousel-control-prev" type="button" data-bs-target="#carruselHero" data-bs-slide="prev" aria-label="Anterior">
                    <span class="flecha"><i class="bi bi-chevron-left" aria-hidden="true"></i></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#carruselHero" data-bs-slide="next" aria-label="Siguiente">
                    <span class="flecha"><i class="bi bi-chevron-right" aria-hidden="true"></i></span>
                </button>
            </div>
        </section>

        <section class="contenedor py-5" id="servicios">
            <div class="mb-4">
                <h2 class="seccion-titulo m-0">Nuestros servicios</h2>
                <p class="seccion-texto m-0 mt-2">Atención médica para toda la familia, con citas que reservas desde tu celular.</p>
            </div>
            <div class="row g-3">
                <?php foreach ($servicios as $servicio): ?>
                    <div class="col-sm-6 col-lg-4">
                        <article class="servicio">
                            <span class="servicio-icono" aria-hidden="true"><i class="bi bi-clipboard2-pulse" aria-hidden="true"></i></span>
                            <h3><?= e((string) ($servicio['nombre'] ?? '')) ?></h3>
                            <p><?= e((string) ($servicio['resumen'] ?? '')) ?></p>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="seccion-tonal py-5" id="resenas">
            <div class="contenedor">
                <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
                    <div>
                        <h2 class="seccion-titulo m-0">Lo que dicen nuestros pacientes</h2>
                        <p class="seccion-texto m-0 mt-2">Opiniones de quienes ya se atendieron en el centro.</p>
                    </div>
                    <div class="calificacion">
                        <strong><?= e((string) ($calificacion['promedio'] ?? 0)) ?></strong>
                        <span>
                            <span class="estrellas" role="img" aria-label="<?= e((string) ($calificacion['promedio'] ?? 0)) ?> de 5 estrellas"><?= str_repeat('★', $estrellasPromedio) . str_repeat('☆', 5 - $estrellasPromedio) ?></span>
                            <small class="d-block">Promedio de <?= (int) ($calificacion['total'] ?? 0) ?> opiniones</small>
                        </span>
                    </div>
                </div>
                <div class="row g-3">
                    <?php foreach ($resenas as $resena):
                        $numEstrellas = max(0, min(5, (int) ($resena['estrellas'] ?? 0)));
                        $autor = (string) ($resena['nombre_autor'] ?? '');
                    ?>
                    <div class="col-md-4">
                        <figure class="resena">
                            <span class="estrellas" role="img" aria-label="<?= $numEstrellas ?> de 5 estrellas"><?= str_repeat('★', $numEstrellas) . str_repeat('☆', 5 - $numEstrellas) ?></span>
                            <blockquote><?= e((string) ($resena['texto'] ?? '')) ?></blockquote>
                            <figcaption><span class="avatar" aria-hidden="true"><?= e(mb_substr($autor, 0, 1)) ?></span><span><strong><?= e($autor) ?></strong></span></figcaption>
                        </figure>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="contenedor py-5" id="ubicacion">
            <div class="mb-4">
                <h2 class="seccion-titulo m-0">Contacto y ubicación</h2>
                <p class="seccion-texto m-0 mt-2">Visítanos o escríbenos, con gusto te ayudamos.</p>
            </div>
            <div class="row g-3">
                <div class="col-lg-5">
                    <div class="tarjeta-contacto justify-content-center">
                        <?php
                        $telefonoTexto = (string) ($centro['telefono'] ?? '');
                        $telefonoLimpio = preg_replace('/\D/', '', $telefonoTexto) ?? '';
                        ?>
                        <div class="dato-contacto"><span class="servicio-icono" aria-hidden="true"><i class="bi bi-geo-alt" aria-hidden="true"></i></span><span><strong>Dirección</strong><?= e((string) ($centro['direccion'] ?? '')) ?></span></div>
                        <div class="dato-contacto"><span class="servicio-icono" aria-hidden="true"><i class="bi bi-telephone" aria-hidden="true"></i></span><span><strong>Teléfono</strong><a href="tel:<?= e($telefonoLimpio) ?>"><?= e($telefonoTexto) ?></a></span></div>
                        <div class="dato-contacto"><span class="servicio-icono" aria-hidden="true"><i class="bi bi-clock" aria-hidden="true"></i></span><span><strong>Horario</strong><?= e((string) ($centro['horario'] ?? '')) ?></span></div>
                    </div>
                </div>
                <div class="col-lg-7">
                    <!-- Ubicación real del centro (coordenadas de Google Maps) -->
                    <iframe class="mapa" title="Mapa de ubicación del centro médico" loading="lazy"
                        src="https://maps.google.com/maps?q=21.1522847,-98.3973462&z=17&output=embed"></iframe>
                </div>
            </div>
        </section>
    </main>

<?php
$rutaBase = '';
require __DIR__ . '/includes/pie_esp.php';
?>
