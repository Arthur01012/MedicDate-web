<aside class="lat">
    <a class="marca" href="../../../index.php" style="padding:4px 12px 16px"><i>+</i>MedicDate</a>
    <a class="<?= ($activo ?? '') === 'agenda' ? 'on' : '' ?>" href="./agenda_general.php">Agenda general</a>
    <a class="<?= ($activo ?? '') === 'listado' ? 'on' : '' ?>" href="./listado_citas.php">Listado de citas</a>
    <a class="<?= ($activo ?? '') === 'pacientes' ? 'on' : '' ?>" href="./pacientes.php">Pacientes</a>
    <div class="tit">Cuenta</div>
    <a class="<?= ($activo ?? '') === 'perfil' ? 'on' : '' ?>" href="./mi_perfil.php">Mi perfil</a>
    <div class="tit">Portal</div>
    <a href="../../../index.php">Ver portal público</a>
    <a href="../../public/logout.php">Cerrar sesión</a>
</aside>
