<?php
$nombreUsuario = $_SESSION['nombre'] ?? ($etiquetaRol ?? 'Usuario');
$rolMostrar    = $etiquetaRol ?? 'Personal';
$limpioNombre  = preg_replace('/^(Dra?\.|Lic\.)\s*/i', '', trim((string) $nombreUsuario));
$partes        = preg_split('/\s+/', (string) $limpioNombre);
$iniciales     = strtoupper(mb_substr($partes[0] ?? 'U', 0, 1) . (isset($partes[1]) ? mb_substr($partes[1], 0, 1) : ''));
?>
<div class="bar">
    <h1><?= htmlspecialchars((string) ($titulo ?? 'Panel'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
    <div class="u">
        <?php if (!empty($enlacePerfil)): ?>
            <a style="display:flex;align-items:center;gap:10px;text-decoration:none;color:inherit" href="<?= htmlspecialchars((string) $enlacePerfil, ENT_QUOTES, 'UTF-8') ?>">
                <span class="av"><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
                <span><?= htmlspecialchars((string) $nombreUsuario, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $rolMostrar, ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        <?php else: ?>
            <span class="av"><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
            <span><?= htmlspecialchars((string) $nombreUsuario, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $rolMostrar, ENT_QUOTES, 'UTF-8') ?></span>
        <?php endif; ?>
        <a class="btn btn-o btn-s" href="../../../index.php">Ver portal</a>
        <a class="btn btn-o btn-s" href="../../public/logout.php">Cerrar sesión</a>
    </div>
</div>
