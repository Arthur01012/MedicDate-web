<?php
require_once __DIR__ . '/../../includes/cliente_api.php';

if (!function_exists('e')) {
    function e($texto)
    {
        return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

// Solo preguntas activas, obtenidas desde el endpoint
$respFaq = consumirEndpointApi('portal/faq.php', 'GET', ['modo' => 'publico']);
$preguntas = ($respFaq['ok'] && is_array($respFaq['datos']['preguntas'] ?? null))
    ? $respFaq['datos']['preguntas']
    : [];

$title        = 'Preguntas frecuentes | MedicDate';
$pagina       = 'faq';
$rutaBase     = '../../';
$estilosExtra = ['styles/faq_aviso.css'];
require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/header.php';
?>

<main class="flex-grow-1">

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
                            <span><?= e($fila['pregunta']) ?></span>
                            <span class="faq-mas" aria-hidden="true"></span>
                        </summary>
                        <p class="faq-respuesta"><?= nl2br(e($fila['respuesta'])) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</main>

<?php require __DIR__ . '/../../includes/pie_esp.php'; ?>
