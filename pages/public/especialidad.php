<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cliente_api.php';
require_once __DIR__ . '/../../includes/helpers_vista.php';

// Convierte [1,2,3,5] en "Lun a Mié y Vie"
function textoDias(array $dias): string
{
    $nombres = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];
    $filtrados = [];
    foreach ($dias as $d) {
        $num = (int) $d;
        if (isset($nombres[$num])) {
            $filtrados[] = $num;
        }
    }
    $dias = array_values(array_unique($filtrados));
    sort($dias);

    if (count($dias) === 0) {
        return '';
    }

    // Agrupa los días que van seguidos
    $tramos = [];
    $inicio = $previo = $dias[0];
    foreach (array_slice($dias, 1) as $dia) {
        if ($dia === $previo + 1) {
            $previo = $dia;
            continue;
        }
        $tramos[] = [$inicio, $previo];
        $inicio = $previo = $dia;
    }
    $tramos[] = [$inicio, $previo];

    $partes = [];
    foreach ($tramos as $tramo) {
        if ($tramo[1] - $tramo[0] >= 2) {
            $partes[] = $nombres[$tramo[0]] . ' a ' . $nombres[$tramo[1]];
        } else {
            for ($d = $tramo[0]; $d <= $tramo[1]; $d++) {
                $partes[] = $nombres[$d];
            }
        }
    }

    if (count($partes) > 1) {
        $ultimo = array_pop($partes);
        return implode(', ', $partes) . ' y ' . $ultimo;
    }
    return $partes[0] ?? '';
}

$id = (int) ($_GET['id'] ?? 0);
$esp = null;
$medicos = [];
$horarios = [];

if ($id > 0) {
    $respDetalle = consumirEndpointApi('portal/especialidades.php', 'GET', [
        'modo' => 'publico',
        'id_especialidad' => $id,
    ]);
    if ($respDetalle['ok']) {
        $esp = is_array($respDetalle['datos']['especialidad'] ?? null) ? $respDetalle['datos']['especialidad'] : null;
        $medicos = is_array($respDetalle['datos']['medicos'] ?? null) ? $respDetalle['datos']['medicos'] : [];
        $horariosRaw = is_array($respDetalle['datos']['horarios'] ?? null) ? $respDetalle['datos']['horarios'] : [];
        foreach ($horariosRaw as $idEmp => $grupos) {
            $horarios[(int) $idEmp] = is_array($grupos) ? $grupos : [];
        }
    }
}

if (!$esp) {
    http_response_code(404);
}

$nombreEsp       = (string) ($esp['nombre'] ?? '');
$tituloPagina    = ($esp ? $nombreEsp : 'Especialidad no encontrada') . ' | MedicDate';
$metaDescription = $esp
    ? (trim((string) ($esp['resumen'] ?? '')) ?: "Conoce a los médicos y horarios de {$nombreEsp} en el Centro Médico Sagrado Corazón.")
    : 'La especialidad médica solicitada no se encuentra disponible en MedicDate.';
$metaRobots      = $esp ? 'index, follow' : 'noindex, follow';
$pagina          = 'especialidades';
$rutaBase        = '../../';
$estilosExtra    = ['styles/especialidades.css'];
require __DIR__ . '/../../includes/head.php';
require __DIR__ . '/../../includes/header.php';
?>

<main id="contenido-principal" class="flex-grow-1">

<?php if (!$esp): ?>

    <section class="esp-banda">
        <div class="contenedor">
            <h1>Especialidad no encontrada</h1>
            <p>Es posible que ya no esté disponible.</p>
        </div>
    </section>
    <section class="contenedor py-5">
        <a class="esp-volver" href="especialidades.php">← Todas las especialidades</a>
    </section>

<?php else: ?>

    <section class="esp-banda">
        <div class="contenedor">
            <h1><?= e($nombreEsp) ?></h1>
            <?php if (!empty($esp['resumen'])): ?>
                <p><?= e((string) $esp['resumen']) ?></p>
            <?php endif; ?>
        </div>
    </section>

    <section class="contenedor py-5">
        <a class="esp-volver" href="especialidades.php">← Todas las especialidades</a>

        <?php if (!empty($esp['descripcion'])): ?>
            <p class="esp-detalle mt-3"><?= e((string) $esp['descripcion']) ?></p>
        <?php endif; ?>

        <h2 class="seccion-titulo mt-5 mb-4">Médicos de esta especialidad</h2>

        <?php if (count($medicos) === 0): ?>
            <p class="esp-aviso m-0">Por ahora no hay médicos publicados en esta especialidad.</p>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($medicos as $medico):
                    $nombresMed = trim((string) ($medico['nombres'] ?? ''));
                    $apPat = trim((string) ($medico['apellido_paterno'] ?? ''));
                    $apMat = trim((string) ($medico['apellido_materno'] ?? ''));
                    $nombreCompleto = trim($nombresMed . ' ' . $apPat . ' ' . $apMat);
                    $iniciales = mb_strtoupper(
                        mb_substr($nombresMed, 0, 1) . mb_substr($apPat, 0, 1)
                    );
                    $gruposHorario = $horarios[(int) ($medico['id_empleado'] ?? 0)] ?? [];
                ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="medico">
                            <span class="avatar avatar-grande" aria-hidden="true"><?= e($iniciales) ?></span>
                            <h3><?= e($nombreCompleto) ?></h3>
                            <span class="medico-esp"><?= e($nombreEsp) ?></span>
                            <?php if (!empty($medico['descripcion_publica'])): ?>
                                <p><?= e((string) $medico['descripcion_publica']) ?></p>
                            <?php endif; ?>
                            <div class="esp-horarios">
                                <?php if (count($gruposHorario) === 0): ?>
                                    <span class="dias-chip"><i class="bi bi-calendar-check" aria-hidden="true"></i> Horario por confirmar</span>
                                <?php else: ?>
                                    <?php foreach ($gruposHorario as $clave => $dias):
                                        if (!str_contains((string) $clave, '|') || !is_array($dias)) {
                                            continue;
                                        }
                                        [$desde, $hasta] = explode('|', (string) $clave, 2);
                                        $textoDias = textoDias($dias);
                                        if ($textoDias === '') {
                                            continue;
                                        }
                                    ?>
                                        <span class="dias-chip"><i class="bi bi-calendar-check" aria-hidden="true"></i> <?= e($textoDias) ?> · <?= e($desde) ?> – <?= e($hasta) ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="seccion-texto mt-4 mb-0">Las citas se reservan desde la app móvil de MedicDate.</p>
        <?php endif; ?>
    </section>

<?php endif; ?>

</main>

<?php require __DIR__ . '/../../includes/pie_esp.php'; ?>
