<aside class="lat">
    <a class="marca" href="../../../index.php" style="padding:4px 12px 16px"><i>+</i>MedicDate</a>
    <a class="<?= ($activo ?? '') === 'panel' ? 'on' : '' ?>" href="./panel.php">Panel general</a>
    <div class="tit">Contenido del portal</div>
    <a class="<?= ($activo ?? '') === 'hero' ? 'on' : '' ?>" href="./hero.php">Imágenes del hero</a>
    <a href="../../../index.php#servicios">Servicios</a>
    <a class="<?= ($activo ?? '') === 'especialidades' ? 'on' : '' ?>" href="./especialidades.php">Especialidades</a>
    <a href="../../../index.php#medicos">Médicos</a>
    <a class="<?= ($activo ?? '') === 'resenas' ? 'on' : '' ?>" href="./resenas.php">Reseñas</a>
    <a class="<?= ($activo ?? '') === 'faq' ? 'on' : '' ?>" href="./faq.php">Preguntas frecuentes</a>
    <a class="<?= ($activo ?? '') === 'consejos' ? 'on' : '' ?>" href="./consejos.php">Consejos y noticias</a>
    <a href="../../../index.php#ubicacion">Datos del centro</a>
    <a class="<?= ($activo ?? '') === 'aviso' ? 'on' : '' ?>" href="./aviso.php">Aviso de privacidad</a>
    <div class="tit">Cuenta</div>
    <a class="<?= ($activo ?? '') === 'cuenta' ? 'on' : '' ?>" href="./cuenta.php">Mi cuenta</a>
</aside>
