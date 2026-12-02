<?php
$rutaBase = (string) ($rutaBase ?? '');
$estilosExtra = isset($estilosExtra) && is_array($estilosExtra) ? $estilosExtra : [];
$tituloFinal = trim((string) ($tituloPagina ?? $title ?? 'MedicDate')) ?: 'MedicDate';
$descripcionFinal = trim((string) ($metaDescription ?? '')) ?: 'Centro Médico Sagrado Corazón — Atención médica las 24 horas, especialidades, servicios y consulta de información en MedicDate.';
$robotsFinal = trim((string) ($metaRobots ?? '')) ?: 'index, follow';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tituloFinal, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <meta name="description" content="<?= htmlspecialchars($descripcionFinal, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta name="robots" content="<?= htmlspecialchars($robotsFinal, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars($rutaBase . 'img/favicon.svg', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= htmlspecialchars(function_exists('urlAssetVersionado') ? urlAssetVersionado('styles/estilos.css', $rutaBase) : ($rutaBase . 'styles/estilos.css'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" rel="stylesheet">
    <?php foreach ($estilosExtra as $cssExtra): ?>
        <link href="<?= htmlspecialchars(function_exists('urlAssetVersionado') ? urlAssetVersionado((string) $cssExtra, $rutaBase) : ($rutaBase . ltrim((string) $cssExtra, '/')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" rel="stylesheet">
    <?php endforeach; ?>
</head>
<body class="d-flex flex-column min-vh-100">
