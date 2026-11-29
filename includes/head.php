<?php
$rutaBase = $rutaBase ?? '';
$estilosExtra = isset($estilosExtra) && is_array($estilosExtra) ? $estilosExtra : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($title ?? 'MedicDate'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= htmlspecialchars($rutaBase . 'styles/estilos.css', ENT_QUOTES, 'UTF-8') ?>" rel="stylesheet">
    <?php foreach ($estilosExtra as $cssExtra): ?>
        <link href="<?= htmlspecialchars($rutaBase . ltrim((string) $cssExtra, '/'), ENT_QUOTES, 'UTF-8') ?>" rel="stylesheet">
    <?php endforeach; ?>
</head>
<body class="d-flex flex-column min-vh-100">
