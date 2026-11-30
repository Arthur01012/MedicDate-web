<?php
require_once __DIR__ . '/includes/cliente_api.php';

$baseSitio = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
$respHero = consumirEndpointApi('portal/hero.php', 'GET', ['modo' => 'publico']);
$slides = ($respHero['ok'] && is_array($respHero['datos']['slides'] ?? null))
    ? $respHero['datos']['slides']
    : [];

$respInicio   = consumirEndpointApi('portal/inicio.php', 'GET');
$servicios    = $respInicio['datos']['servicios'] ?? [];
$calificacion = $respInicio['datos']['calificacion'] ?? ['promedio' => 0, 'total' => 0];
$resenas      = $respInicio['datos']['resenas'] ?? [];
$centro       = $respInicio['datos']['centro'] ?? ['direccion' => '', 'telefono' => '', 'horario' => ''];

$estrellasPromedio = (int) round($calificacion['promedio'] ?? 0);

$title  = 'MedicDate | Centro Médico Sagrado Corazón';
$pagina = 'inicio';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>

    <main class="flex-grow-1">

        <section class="hero-full">
            <div id="carruselHero" class="carousel slide hero-carrusel<?= count($slides) <= 1 ? ' una-sola' : '' ?>"
                aria-label="Novedades del centro médico"
                <?= count($slides) > 1 ? 'data-bs-ride="carousel" data-bs-interval="6000" data-bs-pause="hover"' : '' ?>>

                <div class="carousel-indicators">
                    <?php foreach ($slides as $i => $slide): ?>
                        <button type="button" data-bs-target="#carruselHero" data-bs-slide-to="<?= $i ?>"
                                <?= $i === 0 ? 'class="active" aria-current="true"' : '' ?>
                                aria-label="Diapositiva <?= $i + 1 ?>"></button>
                    <?php endforeach; ?>
                </div>

                <div class="carousel-inner">
                    <?php foreach ($slides as $i => $slide): ?>
                        <div class="carousel-item hero-slide<?= $i === 0 ? ' active' : '' ?>"
                            style="--imagen: url('<?= htmlspecialchars($baseSitio . $slide['imagen_ruta']) ?>'); background-color: <?= htmlspecialchars($slide['color_fondo'] ?: '#0B4A82') ?>">
                            <div class="contenedor">
                                <div class="hero-contenido d-flex flex-column gap-3">
                                    <?php if ($i === 0): ?>
                                        <h1 class="hero-titulo m-0"><?= htmlspecialchars($slide['titulo']) ?></h1>
                                    <?php else: ?>
                                        <h2 class="hero-titulo m-0"><?= htmlspecialchars($slide['titulo']) ?></h2>
                                    <?php endif; ?>

                                    <?php if (!empty($slide['texto'])): ?>
                                        <p class="hero-texto m-0"><?= htmlspecialchars($slide['texto']) ?></p>
                                    <?php endif; ?>

                                    <?php if (!empty($slide['boton_texto']) && !empty($slide['enlace'])): ?>
                                        <a class="btn btn-primary btn-grande px-4 align-self-start" href="<?= htmlspecialchars($slide['enlace']) ?>">
                                            <?= htmlspecialchars($slide['boton_texto']) ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button class="carousel-control-prev" type="button" data-bs-target="#carruselHero" data-bs-slide="prev" aria-label="Anterior">
                    <span class="flecha"><i class="bi bi-chevron-left"></i></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#carruselHero" data-bs-slide="next" aria-label="Siguiente">
                    <span class="flecha"><i class="bi bi-chevron-right"></i></span>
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
                        <div class="servicio">
                            <span class="servicio-icono"><i class="bi bi-clipboard2-pulse"></i></span>
                            <h3><?= htmlspecialchars($servicio['nombre']) ?></h3>
                            <p><?= htmlspecialchars($servicio['resumen']) ?></p>
                        </div>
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
                        <strong><?= $calificacion['promedio'] ?? 0 ?></strong>
                        <span>
                            <span class="estrellas" aria-label="<?= $calificacion['promedio'] ?? 0 ?> de 5 estrellas"><?= str_repeat('★', $estrellasPromedio) . str_repeat('☆', 5 - $estrellasPromedio) ?></span>
                            <small class="d-block">Promedio de <?= (int) ($calificacion['total'] ?? 0) ?> opiniones</small>
                        </span>
                    </div>
                </div>
                <div class="row g-3">
                    <?php foreach ($resenas as $resena): ?>
                    <?php $numEstrellas = max(0, min(5, (int) ($resena['estrellas'] ?? 0))); ?>
                    <div class="col-md-4">
                        <figure class="resena">
                            <span class="estrellas" aria-label="<?= $numEstrellas ?> de 5 estrellas"><?= str_repeat('★', $numEstrellas) . str_repeat('☆', 5 - $numEstrellas) ?></span>
                            <blockquote><?= htmlspecialchars($resena['texto']) ?></blockquote>
                            <figcaption><span class="avatar"><?= htmlspecialchars(mb_substr($resena['nombre_autor'], 0, 1)) ?></span><span><strong><?= htmlspecialchars($resena['nombre_autor']) ?></strong></span></figcaption>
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
                        <div class="dato-contacto"><span class="servicio-icono"><i class="bi bi-geo-alt"></i></span><span><strong>Dirección</strong><?= htmlspecialchars($centro['direccion']) ?></span></div>
                        <div class="dato-contacto"><span class="servicio-icono"><i class="bi bi-telephone"></i></span><span><strong>Teléfono</strong><a href="tel:<?= preg_replace('/\D/', '', $centro['telefono']) ?>"><?= htmlspecialchars($centro['telefono']) ?></a></span></div>
                        <div class="dato-contacto"><span class="servicio-icono"><i class="bi bi-clock"></i></span><span><strong>Horario</strong><?= htmlspecialchars($centro['horario']) ?></span></div>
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