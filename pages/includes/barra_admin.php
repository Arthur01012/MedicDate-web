<?php
$nombreUsuario = $_SESSION['nombre'] ?? 'Administrador';
$partes        = preg_split('/\s+/', trim((string) $nombreUsuario));
$iniciales     = strtoupper(mb_substr($partes[0] ?? 'A', 0, 1) . (isset($partes[1]) ? mb_substr($partes[1], 0, 1) : ''));
?>
<div class="bar">
    <h1><?= htmlspecialchars((string) ($titulo ?? 'Panel'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
    <div class="u">
        <a style="display:flex;align-items:center;gap:10px;text-decoration:none;color:inherit" href="./cuenta.php">
            <span class="av"><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
            <span><?= htmlspecialchars((string) $nombreUsuario, ENT_QUOTES, 'UTF-8') ?> · Administrador</span>
        </a>
        <a class="btn btn-o btn-s" href="../../../index.php">Ver portal</a>
        <a class="btn btn-o btn-s" href="../../public/logout.php">Cerrar sesión</a>
    </div>
</div>
