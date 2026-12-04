<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cliente_api.php';
require_once __DIR__ . '/../../includes/helpers_vista.php';

$respCentro = consumirEndpointApi('portal/centro.php', 'GET');
$centro = ($respCentro['ok'] && is_array($respCentro['datos']['centro'] ?? null))
    ? $respCentro['datos']['centro']
    : [];

$bloques = [
    ['titulo' => 'Misión',   'icono' => 'bi-bullseye', 'texto' => trim((string) ($centro['mision'] ?? ''))],
    ['titulo' => 'Visión',   'icono' => 'bi-eye',      'texto' => trim((string) ($centro['vision'] ?? ''))],
    ['titulo' => 'Valores',  'icono' => 'bi-heart',    'texto' => trim((string) ($centro['valores'] ?? ''))],
];
$bloques = array_values(array_filter($bloques, static function ($b) {
    return $b['texto'] !== '';
}));

$tituloPagina    = 'Quiénes somos | MedicDate';
$metaDescription = 'Conoce la misión, visión y valores del Centro Médico Sagrado Corazón en Huejutla de Reyes, Hidalgo.';
$metaRobots      = 'index, follow';
$pagina          = 'nosotros';
$rutaBase        = '../../';
$estilosExtra    = ['styles/especialidades.css'];
require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/header.php';
?>

<main id="contenido-principal" class="flex-grow-1">

    <section class="esp-banda">
        <div class="contenedor">
            <h1>Quiénes somos</h1>
            <p>Conoce lo que nos mueve y cómo cuidamos de tu salud.</p>
        </div>
    </section>

    <section class="contenedor py-5">
        <?php if (count($bloques) === 0): ?>
            <p class="esp-aviso m-0">Por el momento no hay información publicada.</p>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($bloques as $bloque): ?>
                    <div class="col-lg-4">
                        <article class="h-100">
                            <div class="esp-tarjeta">
                                <span class="esp-inicial" aria-hidden="true"><i class="bi <?= e($bloque['icono']) ?>"></i></span>
                                <h2><?= e($bloque['titulo']) ?></h2>
                                <p><?= e($bloque['texto']) ?></p>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="mt-5 d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="<?= e($rutaBase . 'index.php#ubicacion') ?>">Contacto y ubicación</a>
            <a class="btn btn-outline-primary" href="especialidades.php">Ver especialidades</a>
        </div>
    </section>

</main>

<?php require __DIR__ . '/../../includes/pie_esp.php'; ?>
