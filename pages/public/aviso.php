<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cliente_api.php';
require_once __DIR__ . '/../../includes/helpers_vista.php';

$respAviso = consumirEndpointApi('portal/aviso.php', 'GET');
$aviso = ($respAviso['ok'] && is_array($respAviso['datos']['aviso'] ?? null))
    ? $respAviso['datos']['aviso']
    : null;

// Los párrafos se separan con una línea en blanco
$parrafos = [];
if ($aviso && trim((string) ($aviso['texto'] ?? '')) !== '') {
    $parrafos = preg_split('/(?:\r?\n){2,}/', trim((string) $aviso['texto'])) ?: [];
}

$tsActualizacion = ($aviso && !empty($aviso['fecha_actualizacion']))
    ? strtotime((string) $aviso['fecha_actualizacion'])
    : false;

$tituloPagina    = 'Aviso de privacidad | MedicDate';
$metaDescription = 'Aviso de privacidad del Centro Médico Sagrado Corazón sobre el uso y protección de datos personales en MedicDate.';
$metaRobots      = 'index, follow';
$pagina          = 'aviso';
$rutaBase        = '../../';
$estilosExtra    = ['styles/faq_aviso.css'];
require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/header.php';
?>

<main id="contenido-principal" class="flex-grow-1">

    <section class="info-banda">
        <div class="contenedor">
            <h1>Aviso de privacidad</h1>
            <p>Cómo cuidamos tus datos personales.</p>
        </div>
    </section>

    <section class="contenedor py-5">
        <?php if (count($parrafos) === 0): ?>
            <p class="info-aviso m-0">El aviso de privacidad no está disponible por el momento.</p>
        <?php else: ?>
            <article class="aviso-tarjeta">
                <?php foreach ($parrafos as $parrafo): ?>
                    <p><?= nl2br(e(trim((string) $parrafo))) ?></p>
                <?php endforeach; ?>
            </article>
            <?php if ($tsActualizacion !== false): ?>
                <p class="aviso-fecha">Última actualización: <time datetime="<?= e(date('Y-m-d', $tsActualizacion)) ?>"><?= e(date('d/m/Y', $tsActualizacion)) ?></time></p>
            <?php endif; ?>
        <?php endif; ?>
    </section>

</main>

<?php require __DIR__ . '/../../includes/pie_esp.php'; ?>
