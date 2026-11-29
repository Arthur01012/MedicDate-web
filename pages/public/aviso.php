<?php
require_once __DIR__ . '/../../includes/cliente_api.php';

if (!function_exists('e')) {
    function e($texto)
    {
        return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

$respAviso = consumirEndpointApi('portal/aviso.php', 'GET');
$aviso = ($respAviso['ok'] && is_array($respAviso['datos']['aviso'] ?? null))
    ? $respAviso['datos']['aviso']
    : null;

// Los párrafos se separan con una línea en blanco
$parrafos = [];
if ($aviso && trim((string) ($aviso['texto'] ?? '')) !== '') {
    $parrafos = preg_split('/(?:\r?\n){2,}/', trim((string) $aviso['texto']));
}

$title        = 'Aviso de privacidad | MedicDate';
$pagina       = 'aviso';
$rutaBase     = '../../';
$estilosExtra = ['styles/faq_aviso.css'];
require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/header.php';
?>

<main class="flex-grow-1">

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
            <div class="aviso-tarjeta">
                <?php foreach ($parrafos as $parrafo): ?>
                    <p><?= nl2br(e(trim($parrafo))) ?></p>
                <?php endforeach; ?>
            </div>
            <p class="aviso-fecha">Última actualización: <?= e(date('d/m/Y', strtotime($aviso['fecha_actualizacion']))) ?></p>
        <?php endif; ?>
    </section>

</main>

<?php require __DIR__ . '/../../includes/pie_esp.php'; ?>
