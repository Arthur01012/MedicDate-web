<aside class="lat">
    <a class="marca" href="../../../index.php" style="padding:4px 12px 16px"><i>+</i>MedicDate</a>
    <a class="<?= ($activo ?? '') === 'resumen' ? 'on' : '' ?>" href="./resumen.php">Resumen</a>
    <a class="<?= ($activo ?? '') === 'agenda' ? 'on' : '' ?>" href="./mi_agenda.php">Mi agenda</a>
    <a class="<?= ($activo ?? '') === 'horarios' ? 'on' : '' ?>" href="./horarios.php">Horarios y bloqueos</a>
    <a class="<?= ($activo ?? '') === 'pacientes' ? 'on' : '' ?>" href="./mis_pasientes.php">Mis pacientes</a>
    <div class="tit">Cuenta</div>
    <a class="<?= ($activo ?? '') === 'perfil' ? 'on' : '' ?>" href="./mi_perfil.php">Mi perfil</a>
    <div class="tit">Portal</div>
    <a href="../../../index.php">Ver portal público</a>
    <a href="../../public/logout.php">Cerrar sesión</a>
</aside>
