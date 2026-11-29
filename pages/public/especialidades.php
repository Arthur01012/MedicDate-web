<?php
require_once __DIR__ . '/../../includes/cliente_api.php';

if (!function_exists('e')) {
    function e($texto)
    {
        return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

// Solo se muestran las especialidades activas desde el endpoint
$respEsp = consumirEndpointApi('portal/especialidades.php', 'GET', ['modo' => 'publico']);
$especialidades = ($respEsp['ok'] && is_array($respEsp['datos']['especialidades'] ?? null))
    ? $respEsp['datos']['especialidades']
    : [];

$title        = 'Especialidades | MedicDate';
$pagina       = 'especialidades';
$rutaBase     = '../../';
$estilosExtra = ['styles/especialidades.css'];
require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/header.php';
?>

<main class="flex-grow-1">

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
                <?php foreach ($especialidades as $esp): ?>
                    <div class="col-md-6 col-lg-4">
                        <a class="esp-tarjeta" href="especialidad.php?id=<?= (int) $esp['id_especialidad'] ?>">
                            <span class="esp-inicial" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($esp['nombre'], 0, 1))) ?></span>
                            <h2><?= e($esp['nombre']) ?></h2>
                            <p><?= e($esp['resumen']) ?></p>
                            <span class="esp-ver">Ver detalle →</span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</main>

<?php require __DIR__ . '/../../includes/pie_esp.php'; ?>
