<?php $rutaBase = $rutaBase ?? ''; ?>
<footer class="pie">
    <div class="contenedor pt-4 pb-3">
        <div class="row g-4 justify-content-between">
            <div class="col-md-4">
                <a class="d-flex align-items-center gap-2 mb-2" href="<?= $rutaBase ?>index.php" style="min-height: 0">
                    <svg width="36" height="36" viewBox="0 0 40 40" fill="none" aria-hidden="true" role="img">
                        <rect width="40" height="40" rx="10" fill="#0B4A82"/>
                        <path d="M17 10h6v7h7v6h-7v7h-6v-7h-7v-6h7v-7z" fill="#FFFFFF"/>
                    </svg>
                    <span class="logo-texto" style="font-size: 18px">MedicDate</span>
                </a>
                <p class="m-0" style="font-size: 14px; color: var(--texto-suave)">Centro Médico Sagrado Corazón. Gestión de citas médicas.</p>
            </div>
            <div class="col-6 col-md-auto">
                <h2>Explorar</h2>
                <a href="<?= $rutaBase ?>index.php">Inicio</a>
                <a href="<?= $rutaBase ?>pages/public/especialidades.php">Especialidades</a>
                <a href="<?= $rutaBase ?>index.php#medicos">Médicos</a>
                <a href="<?= $rutaBase ?>index.php#servicios">Servicios</a>
            </div>
            <div class="col-6 col-md-auto">
                <h2>Información</h2>
                <a href="<?= $rutaBase ?>index.php#ubicacion">Quiénes somos</a>
                <a href="<?= $rutaBase ?>pages/public/consejos.php">Consejos y noticias</a>
                <a href="<?= $rutaBase ?>pages/public/faq.php">Preguntas frecuentes</a>
                <a href="<?= $rutaBase ?>pages/public/aviso.php">Aviso de privacidad</a>
            </div>
            <div class="col-12 col-md-4">
                <h2>Contacto</h2>
                <span class="dato">A un lado de maderería "El Pino", Adolfo López Mateos S/N, Tepoxtequito, 43000 Huejutla de Reyes, Hgo.</span>
                <span class="dato"><a href="tel:+527717293074">771 729 3074</a></span>
                <span class="dato">Abierto las 24 horas, todos los días</span>
            </div>
            <div class="col-6 col-md-auto">
                <h2>Personal</h2>
                <a class="destacado" href="<?= $rutaBase ?>pages/public/login.php">Acceso del personal</a>
            </div>
        </div>
    </div>
    <div class="contenedor pie-final">© 2026 Centro Médico Sagrado Corazón · MedicDate</div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
