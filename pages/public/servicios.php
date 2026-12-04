<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cliente_api.php';
require_once __DIR__ . '/../../includes/helpers_vista.php';

$respSrv = consumirEndpointApi('portal/servicios.php', 'GET', ['modo' => 'publico']);
$servicios = ($respSrv['ok'] && is_array($respSrv['datos']['servicios'] ?? null))
    ? $respSrv['datos']['servicios']
    : [];

$paginacion = paginarArreglo($servicios, max(1, (int) ($_GET['pag'] ?? 1)), 6);

$tituloPagina    = 'Servicios | MedicDate';
$metaDescription = 'Conoce los servicios médicos que ofrece el Centro Médico Sagrado Corazón en MedicDate.';
$metaRobots      = 'index, follow';
$pagina          = 'servicios';
$rutaBase        = '../../';
$estilosExtra    = ['styles/especialidades.css', 'styles/consejos.css'];
require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/header.php';
?>

<main id="contenido-principal" class="flex-grow-1">

    <section class="esp-banda">
        <div class="contenedor">
            <h1>Servicios</h1>
            <p>Atención médica para toda la familia, con citas que reservas desde tu celular.</p>
        </div>
    </section>

    <section class="contenedor py-5">
        <?php if (count($servicios) === 0): ?>
            <p class="esp-aviso m-0">Por el momento no hay servicios publicados.</p>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($paginacion['items'] as $srv): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="h-100">
                            <div class="esp-tarjeta">
                                <h2><?= e((string) ($srv['nombre'] ?? '')) ?></h2>
                                <p><?= e((string) ($srv['resumen'] ?? '')) ?></p>
                                <?php if (($srv['especialidad'] ?? '') !== ''): ?>
                                    <p class="mb-1"><strong>Especialidad:</strong> <?= e((string) $srv['especialidad']) ?></p>
                                <?php endif; ?>
                                <p class="mb-0">
                                    <strong>Duración:</strong> <?= (int) ($srv['duracion_minutos'] ?? 0) ?> min
                                    <?php if (($srv['costo_base'] ?? null) !== null): ?>
                                        · <strong>Costo:</strong> $<?= number_format((float) $srv['costo_base'], 2) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
            <?= renderizarPaginacionPhp('servicios.php', $paginacion, [], 'servicios') ?>
        <?php endif; ?>
    </section>

</main>

<?php require __DIR__ . '/../../includes/pie_esp.php'; ?>
