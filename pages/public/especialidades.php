<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cliente_api.php';
require_once __DIR__ . '/../../includes/helpers_vista.php';

// Solo se muestran las especialidades activas desde el endpoint
$respEsp = consumirEndpointApi('portal/especialidades.php', 'GET', ['modo' => 'publico']);
$especialidades = ($respEsp['ok'] && is_array($respEsp['datos']['especialidades'] ?? null))
    ? $respEsp['datos']['especialidades']
    : [];

$tituloPagina    = 'Especialidades | MedicDate';
$metaDescription = 'Conoce las especialidades médicas disponibles en el Centro Médico Sagrado Corazón en MedicDate.';
$metaRobots      = 'index, follow';
$pagina          = 'especialidades';
$rutaBase        = '../../';
$estilosExtra    = ['styles/especialidades.css'];
require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/header.php';
?>

<main id="contenido-principal" class="flex-grow-1">

    <section class="esp-banda">
        <div class="contenedor">
            <h1>Especialidades</h1>
            <p>Elige la especialidad que necesitas y conoce a los médicos que la atienden.</p>
        </div>
    </section>

    <section class="contenedor py-5">
        <?php if (count($especialidades) === 0): ?>
            <p class="esp-aviso m-0">Por el momento no hay especialidades publicadas.</p>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($especialidades as $esp):
                    $nombreEsp = (string) ($esp['nombre'] ?? '');
                ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="h-100">
                            <a class="esp-tarjeta" href="especialidad.php?id=<?= (int) ($esp['id_especialidad'] ?? 0) ?>">
                                <span class="esp-inicial" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($nombreEsp, 0, 1))) ?></span>
                                <h2><?= e($nombreEsp) ?></h2>
                                <p><?= e((string) ($esp['resumen'] ?? '')) ?></p>
                                <span class="esp-ver">Ver detalle →</span>
                            </a>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</main>

<?php require __DIR__ . '/../../includes/pie_esp.php'; ?>
