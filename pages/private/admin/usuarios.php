<?php
declare(strict_types=1);

$rolesPermitidos = ['administrador'];
require __DIR__ . '/../../../includes/guardia.php';
require_once __DIR__ . '/../../../includes/helpers_vista.php';

$tokenApi   = obtenerTokenSesionWeb();
$error      = '';
$abrirModal = false;
$enviado    = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = strtolower(trim((string) ($_POST['accion'] ?? '')));

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } elseif ($accion === 'guardar') {
        $id        = (int) ($_POST['id_usuario'] ?? 0);
        $rol       = strtolower(trim((string) ($_POST['rol'] ?? '')));
        $nombres   = trim((string) ($_POST['nombres'] ?? ''));
        $apPaterno = trim((string) ($_POST['apellido_paterno'] ?? ''));
        $apMaterno = trim((string) ($_POST['apellido_materno'] ?? ''));
        $tel1      = trim((string) ($_POST['telefono_principal'] ?? ''));
        $tel2      = trim((string) ($_POST['telefono_secundario'] ?? ''));
        $correoCon = trim((string) ($_POST['correo_contacto'] ?? ''));
        $correoAcc = strtolower(trim((string) ($_POST['correo_acceso'] ?? '')));
        $clave     = (string) ($_POST['clave'] ?? '');
        $cedula    = trim((string) ($_POST['cedula_profesional'] ?? ''));
        $idEsp     = (int) ($_POST['id_especialidad'] ?? 0);

        if ($id === 0 && !in_array($rol, ['administrador', 'asistente', 'medico'], true)) {
            $error = 'Elige el rol del usuario.';
        } elseif ($nombres === '' || $apPaterno === '' || $correoAcc === '') {
            $error = 'Completa nombre, apellido paterno y correo de acceso.';
        } elseif (mb_strlen($nombres) < 2 || mb_strlen($nombres) > 80 || mb_strlen($apPaterno) > 80 || mb_strlen($apMaterno) > 80) {
            $error = 'Nombre y apellidos: máximo 80 caracteres.';
        } elseif (!filter_var($correoAcc, FILTER_VALIDATE_EMAIL)) {
            $error = 'El correo de acceso no es válido.';
        } elseif ($correoCon !== '' && !filter_var($correoCon, FILTER_VALIDATE_EMAIL)) {
            $error = 'El correo de contacto no es válido.';
        } elseif ($tel1 !== '' && preg_match('/^[0-9]{10}$/', $tel1) !== 1) {
            $error = 'El teléfono principal debe tener 10 dígitos.';
        } elseif ($tel2 !== '' && preg_match('/^[0-9]{10}$/', $tel2) !== 1) {
            $error = 'El teléfono secundario debe tener 10 dígitos.';
        } elseif ($id === 0 && strlen($clave) < 8) {
            $error = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif ($id > 0 && $clave !== '' && strlen($clave) < 8) {
            $error = 'La nueva contraseña debe tener al menos 8 caracteres.';
        } elseif ($rol === 'medico' && preg_match('/^[A-Za-z0-9]{7,12}$/', $cedula) !== 1) {
            $error = 'La cédula debe tener de 7 a 12 letras o números.';
        } elseif ($rol === 'medico' && $idEsp <= 0) {
            $error = 'Elige la especialidad del médico.';
        }

        if ($error === '') {
            $resp = consumirEndpointApi('apis_admin/usuarios.php', 'POST', [], [
                'accion'              => 'guardar',
                'id_usuario'          => $id,
                'rol'                 => $rol,
                'nombres'             => $nombres,
                'apellido_paterno'    => $apPaterno,
                'apellido_materno'    => $apMaterno,
                'telefono_principal'  => $tel1,
                'telefono_secundario' => $tel2,
                'correo_contacto'     => $correoCon,
                'correo_acceso'       => $correoAcc,
                'clave'               => $clave,
                'cedula_profesional'  => $cedula,
                'id_especialidad'     => $idEsp,
            ], $tokenApi);

            if ($resp['ok']) {
                header('Location: usuarios.php?ok=' . ($id > 0 ? 'editado' : 'creado'), true, 303);
                exit;
            }
            $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo guardar el usuario.';
        }

        $abrirModal = true;
        $enviado = [
            'id_usuario'          => $id,
            'rol'                 => $rol,
            'nombres'             => $nombres,
            'apellido_paterno'    => $apPaterno,
            'apellido_materno'    => $apMaterno,
            'telefono_principal'  => $tel1,
            'telefono_secundario' => $tel2,
            'correo_contacto'     => $correoCon,
            'correo_acceso'       => $correoAcc,
            'cedula_profesional'  => $cedula,
            'id_especialidad'     => $idEsp,
        ];
    } elseif ($accion === 'activar' || $accion === 'desactivar') {
        $id = (int) ($_POST['id_usuario'] ?? 0);
        $eraPendiente = (string) ($_POST['era_pendiente'] ?? '') === '1';
        $resp = consumirEndpointApi('apis_admin/usuarios.php', 'POST', [], [
            'accion'     => $accion,
            'id_usuario' => $id,
        ], $tokenApi);

        if ($resp['ok']) {
            if ($eraPendiente) {
                $claveAviso = $accion === 'activar' ? 'aprobado' : 'rechazado';
            } else {
                $claveAviso = $accion === 'activar' ? 'activado' : 'desactivado';
            }
            header('Location: usuarios.php?ok=' . $claveAviso, true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo actualizar el estado del usuario.';
    }
}

$respLista = consumirEndpointApi('apis_admin/usuarios.php', 'GET', [], null, $tokenApi);
$usuarios = ($respLista['ok'] && is_array($respLista['datos']['usuarios'] ?? null))
    ? $respLista['datos']['usuarios']
    : [];
$especialidades = ($respLista['ok'] && is_array($respLista['datos']['especialidades'] ?? null))
    ? $respLista['datos']['especialidades']
    : [];

$editar = null;
$idEditar = (int) ($_GET['editar'] ?? 0);
if ($idEditar > 0) {
    $respEd = consumirEndpointApi('apis_admin/usuarios.php', 'GET', ['id_usuario' => $idEditar], null, $tokenApi);
    if ($respEd['ok'] && is_array($respEd['datos']['usuario'] ?? null)) {
        $editar = $respEd['datos']['usuario'];
    }
}

$filtroEstado = (string) ($_GET['estado'] ?? '');
if (!in_array($filtroEstado, ['pendiente', 'activa', 'inactiva'], true)) {
    $filtroEstado = '';
}
$filtroRol = (string) ($_GET['rol'] ?? '');
if (!in_array($filtroRol, ['administrador', 'asistente', 'medico'], true)) {
    $filtroRol = '';
}
if ($filtroEstado !== '' || $filtroRol !== '') {
    $usuarios = array_values(array_filter($usuarios, static function ($u) use ($filtroEstado, $filtroRol) {
        if ($filtroEstado !== '') {
            $esActiva = ($u['estado'] ?? '') === 'activa';
            if (($filtroEstado === 'activa') !== $esActiva) {
                return false;
            }
        }
        return $filtroRol === '' || ($u['rol'] ?? '') === $filtroRol;
    }));
}

$totalPendientes = count(array_filter($usuarios, static function ($u) {
    return ($u['estado'] ?? '') === 'pendiente';
}));

$paginacion = paginarArreglo($usuarios, max(1, (int) ($_GET['pag'] ?? 1)), 6);
$total = $paginacion['total'];

$activo = 'usuarios';
$titulo = 'Usuarios';
$aviso  = [
    'creado'      => 'El usuario se creó correctamente.',
    'editado'     => 'Los datos del usuario se guardaron.',
    'activado'    => 'El usuario fue activado y ya puede iniciar sesión.',
    'desactivado' => 'El usuario fue desactivado y ya no puede iniciar sesión.',
    'aprobado'    => 'La cuenta fue aprobada y el usuario ya puede iniciar sesión.',
    'rechazado'   => 'La solicitud fue rechazada. La cuenta queda inactiva.',
][$_GET['ok'] ?? ''] ?? '';

$form = $enviado ?? $editar ?? [
    'id_usuario'          => 0,
    'rol'                 => '',
    'nombres'             => '',
    'apellido_paterno'    => '',
    'apellido_materno'    => '',
    'telefono_principal'  => '',
    'telefono_secundario' => '',
    'correo_contacto'     => '',
    'correo_acceso'       => '',
    'cedula_profesional'  => '',
    'id_especialidad'     => 0,
];
$esEdicion    = (int) $form['id_usuario'] > 0;
$modalAbierto = $abrirModal || ($editar !== null);
$csrf = tokenCsrf();
$rutaAssets = '../../../';
$queryFiltros = ['estado' => $filtroEstado, 'rol' => $filtroRol];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Usuarios</title>
    <link rel="stylesheet" href="<?= e(urlAssetVersionado('styles/panel_privado.css', $rutaAssets)) ?>">
</head>
<body>
    <div class="priv">
        <?php require __DIR__ . '/../../../includes/menu_admin.php'; ?>

        <div class="pc">
            <?php require __DIR__ . '/../../../includes/barra_admin.php'; ?>

            <?php if ($aviso !== ''): ?>
                <div class="alerta-ok"><?= e($aviso) ?></div>
            <?php endif; ?>

            <?php if ($error !== '' && !$abrirModal): ?>
                <div class="alerta-err"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($totalPendientes > 0): ?>
                <div class="alerta-ok" style="background:#FFF4D6;color:#6B4E00;border-color:#E8C766">
                    Hay <strong><?= $totalPendientes ?></strong> <?= $totalPendientes === 1 ? 'solicitud pendiente' : 'solicitudes pendientes' ?> de aprobación.
                    <?php if ($filtroEstado !== 'pendiente'): ?>
                        <a href="usuarios.php?estado=pendiente">Verlas</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;gap:12px;flex-wrap:wrap">
                    <div>
                        <strong><?= $total ?> <?= $total === 1 ? 'usuario' : 'usuarios' ?></strong>
                        <p style="margin:4px 0 0;font-size:14px;color:var(--suave)">
                            Cuentas del personal. Las solicitudes nuevas llegan como pendientes y no pueden entrar hasta que las apruebes. Al desactivar una cuenta ya no puede iniciar sesión, pero se conserva su historial.
                        </p>
                    </div>
                    <a class="btn btn-p btn-s" href="usuarios.php#modalUsuario">+ Agregar usuario</a>
                </div>

                <form method="get" action="usuarios.php" class="filtro-estado">
                    <label for="filtroRol">Rol</label>
                    <select id="filtroRol" name="rol" onchange="this.form.submit()">
                        <option value="">Todos</option>
                        <option value="administrador" <?= $filtroRol === 'administrador' ? 'selected' : '' ?>>Administradores</option>
                        <option value="asistente" <?= $filtroRol === 'asistente' ? 'selected' : '' ?>>Asistentes</option>
                        <option value="medico" <?= $filtroRol === 'medico' ? 'selected' : '' ?>>Médicos</option>
                    </select>
                    <label for="filtroEstado">Estado</label>
                    <select id="filtroEstado" name="estado" onchange="this.form.submit()">
                        <option value="">Todos</option>
                        <option value="pendiente" <?= $filtroEstado === 'pendiente' ? 'selected' : '' ?>>Pendientes</option>
                        <option value="activa" <?= $filtroEstado === 'activa' ? 'selected' : '' ?>>Activos</option>
                        <option value="inactiva" <?= $filtroEstado === 'inactiva' ? 'selected' : '' ?>>Inactivos</option>
                    </select>
                    <noscript><button type="submit" class="btn btn-o btn-s">Filtrar</button></noscript>
                    <?php if ($filtroEstado !== '' || $filtroRol !== ''): ?>
                        <a class="btn btn-o btn-s" href="usuarios.php">Quitar filtros</a>
                    <?php endif; ?>
                </form>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Rol</th>
                                <th>Teléfono</th>
                                <th>Estado</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paginacion['items'] as $u):
                                $estaActivo = ($u['estado'] ?? '') === 'activa';
                                $estaPendiente = ($u['estado'] ?? '') === 'pendiente';
                                $etiquetasRol = ['administrador' => 'Administrador', 'medico' => 'Médico', 'asistente' => 'Asistente'];
                                $nombreCompleto = trim($u['nombres'] . ' ' . $u['apellido_paterno'] . ' ' . ($u['apellido_materno'] ?? ''));
                            ?>
                                <tr>
                                    <td>
                                        <strong><?= e($nombreCompleto) ?></strong>
                                        <div style="font-size:13px;color:var(--suave)"><?= e($u['correo_acceso']) ?></div>
                                    </td>
                                    <td>
                                        <?= e($etiquetasRol[$u['rol']] ?? $u['rol']) ?>
                                        <?php if ($u['rol'] === 'medico' && ($u['especialidad'] ?? '') !== ''): ?>
                                            <div style="font-size:13px;color:var(--suave)"><?= e($u['especialidad']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e(($u['telefono_principal'] ?? '') !== '' ? $u['telefono_principal'] : '—') ?></td>
                                    <td>
                                        <?php if ($estaActivo): ?>
                                            <span class="badge b-ok">Activo</span>
                                        <?php elseif ($estaPendiente): ?>
                                            <span class="badge" style="background:#FFF4D6;color:#6B4E00">Pendiente</span>
                                        <?php else: ?>
                                            <span class="badge b-gris"><?= ($u['estado'] ?? '') === 'bloqueada' ? 'Bloqueado' : 'Inactivo' ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="acc">
                                        <a class="btn btn-o btn-s" href="usuarios.php?editar=<?= (int) $u['id_usuario'] ?>#modalUsuario">Editar</a>
                                        <?php if ($estaPendiente): ?>
                                            <form method="post" action="usuarios.php" style="display:inline">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="accion" value="activar">
                                                <input type="hidden" name="era_pendiente" value="1">
                                                <input type="hidden" name="id_usuario" value="<?= (int) $u['id_usuario'] ?>">
                                                <button type="submit" class="btn btn-p btn-s">Aprobar</button>
                                            </form>
                                            <form method="post" action="usuarios.php" style="display:inline">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="accion" value="desactivar">
                                                <input type="hidden" name="era_pendiente" value="1">
                                                <input type="hidden" name="id_usuario" value="<?= (int) $u['id_usuario'] ?>">
                                                <button type="submit" class="btn btn-warn btn-s">Rechazar</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="post" action="usuarios.php" style="display:inline">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="accion" value="<?= $estaActivo ? 'desactivar' : 'activar' ?>">
                                                <input type="hidden" name="id_usuario" value="<?= (int) $u['id_usuario'] ?>">
                                                <button type="submit" class="btn <?= $estaActivo ? 'btn-warn' : 'btn-o' ?> btn-s">
                                                    <?= $estaActivo ? 'Desactivar' : 'Activar' ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if ($total === 0): ?>
                        <div class="vacio"><?= ($filtroEstado !== '' || $filtroRol !== '') ? 'No hay usuarios con esos filtros.' : 'Todavía no hay usuarios registrados.' ?></div>
                    <?php endif; ?>
                </div>

                <?= renderizarPaginacionPhp('usuarios.php', $paginacion, $queryFiltros, 'usuarios') ?>
            </div>
        </div>
    </div>

    <div class="modal-backdrop<?= $modalAbierto ? ' on' : '' ?>" id="modalUsuario" role="dialog" aria-modal="true" aria-labelledby="modalUsrTitulo">
        <div class="mc">
            <h3 id="modalUsrTitulo"><?= $esEdicion ? 'Editar usuario' : 'Agregar usuario' ?></h3>

            <?php if ($error !== '' && $abrirModal): ?>
                <div class="alerta-err"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="usuarios.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="id_usuario" value="<?= (int) $form['id_usuario'] ?>">

                <div class="campo">
                    <label for="usrRol">Rol *</label>
                    <?php if ($esEdicion): ?>
                        <input type="hidden" name="rol" value="<?= e($form['rol']) ?>">
                        <input id="usrRol" type="text" value="<?= e(['administrador' => 'Administrador', 'medico' => 'Médico', 'asistente' => 'Asistente'][$form['rol']] ?? $form['rol']) ?>" disabled>
                    <?php else: ?>
                        <select id="usrRol" name="rol" required>
                            <option value="">Elige un rol</option>
                            <option value="asistente" <?= $form['rol'] === 'asistente' ? 'selected' : '' ?>>Asistente</option>
                            <option value="medico" <?= $form['rol'] === 'medico' ? 'selected' : '' ?>>Médico</option>
                            <option value="administrador" <?= $form['rol'] === 'administrador' ? 'selected' : '' ?>>Administrador</option>
                        </select>
                    <?php endif; ?>
                </div>

                <div class="form-grid-2">
                    <div class="campo">
                        <label for="usrNombres">Nombre(s) *</label>
                        <input id="usrNombres" name="nombres" type="text" minlength="2" maxlength="80" value="<?= e($form['nombres']) ?>" required>
                    </div>
                    <div class="campo">
                        <label for="usrPaterno">Apellido paterno *</label>
                        <input id="usrPaterno" name="apellido_paterno" type="text" maxlength="80" value="<?= e($form['apellido_paterno']) ?>" required>
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="campo">
                        <label for="usrMaterno">Apellido materno</label>
                        <input id="usrMaterno" name="apellido_materno" type="text" maxlength="80" value="<?= e($form['apellido_materno'] ?? '') ?>">
                    </div>
                    <div class="campo">
                        <label for="usrTel1">Teléfono principal</label>
                        <input id="usrTel1" name="telefono_principal" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" value="<?= e($form['telefono_principal'] ?? '') ?>" placeholder="10 dígitos">
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="campo">
                        <label for="usrTel2">Teléfono secundario</label>
                        <input id="usrTel2" name="telefono_secundario" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" value="<?= e($form['telefono_secundario'] ?? '') ?>" placeholder="10 dígitos">
                    </div>
                    <div class="campo">
                        <label for="usrCorreoCon">Correo de contacto</label>
                        <input id="usrCorreoCon" name="correo_contacto" type="email" maxlength="254" value="<?= e($form['correo_contacto'] ?? '') ?>">
                    </div>
                </div>

                <div id="bloqueMedico" style="display:<?= $form['rol'] === 'medico' ? 'block' : 'none' ?>">
                    <div class="form-grid-2">
                        <div class="campo">
                            <label for="usrCedula">Cédula profesional *</label>
                            <input id="usrCedula" name="cedula_profesional" type="text" minlength="7" maxlength="12" value="<?= e($form['cedula_profesional'] ?? '') ?>">
                        </div>
                        <div class="campo">
                            <label for="usrEsp">Especialidad *</label>
                            <select id="usrEsp" name="id_especialidad">
                                <option value="0">Elige una especialidad</option>
                                <?php foreach ($especialidades as $esp): ?>
                                    <option value="<?= (int) $esp['id_especialidad'] ?>" <?= (int) ($form['id_especialidad'] ?? 0) === (int) $esp['id_especialidad'] ? 'selected' : '' ?>>
                                        <?= e($esp['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="campo">
                    <label for="usrCorreoAcc">Correo de acceso *</label>
                    <input id="usrCorreoAcc" name="correo_acceso" type="email" maxlength="254" value="<?= e($form['correo_acceso']) ?>" autocomplete="off" required>
                </div>
                <div class="campo">
                    <label for="usrClave"><?= $esEdicion ? 'Nueva contraseña (déjala vacía para no cambiarla)' : 'Contraseña temporal * (mínimo 8 caracteres)' ?></label>
                    <div class="campo-clave">
                        <input id="usrClave" name="clave" type="password" minlength="8" autocomplete="new-password" <?= $esEdicion ? '' : 'required' ?>>
                        <button class="boton-ojo js-ver-clave" type="button" data-clave="usrClave" aria-pressed="false" aria-controls="usrClave" aria-label="Mostrar contraseña">
                            <svg class="ojo-ver" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="ojo-ocultar" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>

                <div class="pie">
                    <a class="btn btn-o" href="usuarios.php">Cancelar</a>
                    <button type="submit" class="btn btn-p">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?= e(urlAssetVersionado('scripts/common/ver_clave.js', $rutaAssets)) ?>"></script>
    <script>
        (function () {
            var rol = document.getElementById('usrRol');
            var bloque = document.getElementById('bloqueMedico');
            if (rol && bloque && rol.tagName === 'SELECT') {
                rol.addEventListener('change', function () {
                    bloque.style.display = rol.value === 'medico' ? 'block' : 'none';
                });
            }
        })();
    </script>
</body>
</html>
