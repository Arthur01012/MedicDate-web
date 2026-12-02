<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cliente_api.php';
require_once __DIR__ . '/../../includes/helpers_vista.php';

// Solo preguntas activas, obtenidas desde el endpoint
$respFaq = consumirEndpointApi('portal/faq.php', 'GET', ['modo' => 'publico']);
$preguntas = ($respFaq['ok'] && is_array($respFaq['datos']['preguntas'] ?? null))
    ? $respFaq['datos']['preguntas']
    : [];

$tituloPagina    = 'Preguntas frecuentes | MedicDate';
$metaDescription = 'Preguntas frecuentes sobre citas médicas, horarios de atención y servicios del Centro Médico Sagrado Corazón.';
$metaRobots      = 'index, follow';
$pagina          = 'faq';
$rutaBase        = '../../';
$estilosExtra    = ['styles/faq_aviso.css'];
require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/header.php';
?>

<main id="contenido-principal" class="flex-grow-1">

    <section class="info-banda">
        <div class="contenedor">
            <h1>Preguntas frecuentes</h1>
            <p>Resolvemos las dudas más comunes de nuestros pacientes.</p>
        </div>
    </section>

    <section class="contenedor py-5">
        <?php if (count($preguntas) === 0): ?>
            <p class="info-aviso m-0">Por el momento no hay preguntas publicadas.</p>
        <?php else: ?>
            <div class="faq-lista">
                <?php foreach ($preguntas as $fila): ?>
                    <details class="faq-item">
                        <summary>
                            <span><?= e((string) ($fila['pregunta'] ?? '')) ?></span>
                            <span class="faq-mas" aria-hidden="true"></span>
                        </summary>
                        <p class="faq-respuesta"><?= nl2br(e((string) ($fila['respuesta'] ?? ''))) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</main>

<?php require __DIR__ . '/../../includes/pie_esp.php'; ?>
