<?php
$rutaBase = (string) ($rutaBase ?? '');
$pagina = (string) ($pagina ?? '');
?>
<a class="skip-link" href="#contenido-principal">Saltar al contenido principal</a>
<header>
    <nav class="navbar navbar-expand-md container-fluid px-4 py-3" aria-label="Navegación principal">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= htmlspecialchars($rutaBase . 'index.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <svg width="40" height="40" viewBox="0 0 40 40" fill="none" aria-hidden="true" focusable="false">
                <rect width="40" height="40" rx="10" fill="#0B4A82"/>
                <path d="M17 10h6v7h7v6h-7v7h-6v-7h-7v-6h7v-7z" fill="#FFFFFF"/>
            </svg>
            <span class="logo-texto">MedicDate</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Mostrar menú">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="menuPrincipal">
            <ul class="navbar-nav align-items-md-center gap-1">
                <li class="nav-item"><a class="nav-link<?= $pagina === 'inicio' ? ' active' : '' ?>" href="<?= htmlspecialchars($rutaBase . 'index.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $pagina === 'inicio' ? ' aria-current="page"' : '' ?>>Inicio</a></li>
                <li class="nav-item"><a class="nav-link<?= $pagina === 'especialidades' ? ' active' : '' ?>" href="<?= htmlspecialchars($rutaBase . 'pages/public/especialidades.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $pagina === 'especialidades' ? ' aria-current="page"' : '' ?>>Especialidades</a></li>
                <li class="nav-item"><a class="nav-link<?= $pagina === 'servicios' ? ' active' : '' ?>" href="<?= htmlspecialchars($rutaBase . 'pages/public/servicios.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $pagina === 'servicios' ? ' aria-current="page"' : '' ?>>Servicios</a></li>
                <li class="nav-item"><a class="nav-link<?= $pagina === 'nosotros' ? ' active' : '' ?>" href="<?= htmlspecialchars($rutaBase . 'pages/public/nosotros.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $pagina === 'nosotros' ? ' aria-current="page"' : '' ?>>Quiénes somos</a></li>
                <li class="nav-item"><a class="nav-link<?= $pagina === 'consejos' ? ' active' : '' ?>" href="<?= htmlspecialchars($rutaBase . 'pages/public/consejos.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $pagina === 'consejos' ? ' aria-current="page"' : '' ?>>Consejos y noticias</a></li>
                <li class="nav-item ms-md-2"><a class="btn btn-outline-primary d-flex align-items-center" style="height: 44px" href="<?= htmlspecialchars($rutaBase . 'pages/public/login.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $pagina === 'login' ? ' aria-current="page"' : '' ?>>Acceso del personal</a></li>
            </ul>
        </div>
    </nav>
</header>
