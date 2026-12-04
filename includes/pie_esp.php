<?php
$rutaBase = (string) ($rutaBase ?? '');
$pagina = (string) ($pagina ?? '');
$scriptsExtra = isset($scriptsExtra) && is_array($scriptsExtra) ? $scriptsExtra : [];
?>
<footer class="pie">
    <div class="contenedor pt-4 pb-3">
        <div class="row g-4 justify-content-between">
            <div class="col-md-4">
                <a class="d-flex align-items-center gap-2 mb-2" href="<?= htmlspecialchars($rutaBase . 'index.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" style="min-height: 0">
                    <svg width="36" height="36" viewBox="0 0 40 40" fill="none" aria-hidden="true" focusable="false">
                        <rect width="40" height="40" rx="10" fill="#0B4A82"/>
                        <path d="M17 10h6v7h7v6h-7v7h-6v-7h-7v-6h7v-7z" fill="#FFFFFF"/>
                    </svg>
                    <span class="logo-texto" style="font-size: 18px">MedicDate</span>
                </a>
                <p class="m-0" style="font-size: 14px; color: var(--texto-suave)">Centro Médico Sagrado Corazón. Gestión de citas médicas.</p>
            </div>
            <div class="col-6 col-md-auto">
                <h2>Explorar</h2>
                <a href="<?= htmlspecialchars($rutaBase . 'index.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $pagina === 'inicio' ? ' aria-current="page"' : '' ?>>Inicio</a>
                <a href="<?= htmlspecialchars($rutaBase . 'pages/public/especialidades.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $pagina === 'especialidades' ? ' aria-current="page"' : '' ?>>Especialidades</a>
                <a href="<?= htmlspecialchars($rutaBase . 'pages/public/servicios.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Servicios</a>
            </div>
            <div class="col-6 col-md-auto">
                <h2>Información</h2>
                <a href="<?= htmlspecialchars($rutaBase . 'pages/public/nosotros.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Quiénes somos</a>
                <a href="<?= htmlspecialchars($rutaBase . 'pages/public/consejos.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $pagina === 'consejos' ? ' aria-current="page"' : '' ?>>Consejos y noticias</a>
                <a href="<?= htmlspecialchars($rutaBase . 'pages/public/faq.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $pagina === 'faq' ? ' aria-current="page"' : '' ?>>Preguntas frecuentes</a>
                <a href="<?= htmlspecialchars($rutaBase . 'pages/public/aviso.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $pagina === 'aviso' ? ' aria-current="page"' : '' ?>>Aviso de privacidad</a>
            </div>
            <div class="col-12 col-md-4">
                <h2>Contacto</h2>
                <span class="dato">A un lado de maderería "El Pino", Adolfo López Mateos S/N, Tepoxtequito, 43000 Huejutla de Reyes, Hgo.</span>
                <span class="dato"><a href="tel:+527717293074">771 729 3074</a></span>
                <span class="dato">Abierto las 24 horas, todos los días</span>
            </div>
            <div class="col-6 col-md-auto">
                <h2>Personal</h2>
                <a class="destacado" href="<?= htmlspecialchars($rutaBase . 'pages/public/login.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $pagina === 'login' ? ' aria-current="page"' : '' ?>>Acceso del personal</a>
            </div>
        </div>
    </div>
    <div class="contenedor pie-final">© 2026 Centro Médico Sagrado Corazón · MedicDate</div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php foreach ($scriptsExtra as $jsExtra): ?>
    <script src="<?= htmlspecialchars(function_exists('urlAssetVersionado') ? urlAssetVersionado((string) $jsExtra, $rutaBase) : ($rutaBase . ltrim((string) $jsExtra, '/')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></script>
<?php endforeach; ?>
</body>
</html>
