<?php
declare(strict_types=1);

$rolesPermitidos = ['asistente', 'administrador'];
require __DIR__ . '/../../../includes/guardia.php';
require_once __DIR__ . '/../../../includes/helpers_vista.php';

$tokenApi = obtenerTokenSesionWeb();
$error    = '';

$busqueda     = trim((string) ($_GET['busqueda'] ?? ''));
$estadoFiltro = strtolower(trim((string) ($_GET['estado'] ?? 'activo')));
$paginaSol    = max(1, (int) ($_GET['pag'] ?? 1));

$filtrosBase = [
    'busqueda' => $busqueda,
    'estado'   => $estadoFiltro,
];

// =========================================================================
// PROCESAMIENTO POST (GUARDAR PACIENTE / MARCAR CANCELÓ O NO ASISTIÓ)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = strtolower(trim((string) ($_POST['accion'] ?? '')));

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } elseif ($accion === 'guardar_paciente') {
        $idPac = (int) ($_POST['id_paciente'] ?? 0);
        $payload = [
            'accion'              => 'guardar',
            'id_paciente'         => $idPac > 0 ? $idPac : null,
            'nombres'             => trim((string) ($_POST['nombres'] ?? '')),
            'apellido_paterno'    => trim((string) ($_POST['apellido_paterno'] ?? '')),
            'apellido_materno'    => trim((string) ($_POST['apellido_materno'] ?? '')),
            'curp'                => strtoupper(trim((string) ($_POST['curp'] ?? ''))),
            'fecha_nacimiento'    => trim((string) ($_POST['fecha_nacimiento'] ?? '')),
            'telefono_principal'  => trim((string) ($_POST['telefono_principal'] ?? '')),
            'telefono_secundario' => trim((string) ($_POST['telefono_secundario'] ?? '')),
            'correo_contacto'     => trim((string) ($_POST['correo_contacto'] ?? '')),
            'calle'               => trim((string) ($_POST['calle'] ?? '')),
            'numero'              => trim((string) ($_POST['numero'] ?? '')),
            'colonia'             => trim((string) ($_POST['colonia'] ?? '')),
            'localidad'           => trim((string) ($_POST['localidad'] ?? '')),
            'id_municipio'        => (int) ($_POST['id_municipio'] ?? 0) ?: null,
            'codigo_postal'       => trim((string) ($_POST['codigo_postal'] ?? '')),
            'referencia'          => trim((string) ($_POST['referencia'] ?? '')),
            'alergias'            => trim((string) ($_POST['alergias'] ?? '')),
            'notas_medicas'       => trim((string) ($_POST['notas_medicas'] ?? '')),
            'estado'              => trim((string) ($_POST['estado_pac'] ?? 'activo')),
        ];

        $resp = consumirEndpointApi('apis_asist/gestionar_paciente.php', 'POST', [], $payload, $tokenApi);
        if ($resp['ok']) {
            $okClave = $idPac > 0 ? 'actualizado' : 'registrado';
            header('Location: ' . construirUrlQuery('pacientes.php', array_merge($filtrosBase, ['ok' => $okClave])), true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudieron guardar los datos del paciente.';
    } elseif ($accion === 'cambiar_estado_cita') {
        $idCita = (int) ($_POST['id_cita'] ?? 0);
        $idPacVer = (int) ($_POST['id_paciente_ver'] ?? 0);
        $estadoCita = trim((string) ($_POST['estado_cita'] ?? ''));
        $obs = trim((string) ($_POST['observacion'] ?? ''));

        $resp = consumirEndpointApi('apis_asist/gestionar_cita.php', 'POST', [], [
            'accion'      => 'cambiar_estado',
            'id_cita'     => $idCita,
            'estado'      => $estadoCita,
            'observacion' => $obs,
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: ' . construirUrlQuery('pacientes.php', array_merge($filtrosBase, ['ver' => $idPacVer, 'ok' => 'cita_' . $estadoCita])) . '#modalHistorial', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo actualizar el estado de la cita.';
    }
}

// =========================================================================
// CARGA DE LISTADO Y CATÁLOGO DE MUNICIPIOS
// =========================================================================
$respLista = consumirEndpointApi('apis_asist/ficha_pacientes.php', 'GET', [
    'busqueda' => $busqueda,
    'estado'   => $estadoFiltro,
], null, $tokenApi);

$pacientes  = ($respLista['ok'] && is_array($respLista['datos']['pacientes'] ?? null)) ? $respLista['datos']['pacientes'] : [];
$municipios = ($respLista['ok'] && is_array($respLista['datos']['municipios'] ?? null)) ? $respLista['datos']['municipios'] : [];

if (!$respLista['ok'] && $error === '') {
    $error = $respLista['error'] !== '' ? $respLista['error'] : 'No se pudieron consultar los pacientes.';
}

$paginacion = paginarArreglo($pacientes, $paginaSol, 20);

// Modo edición (?editar=ID)
$editarPac = null;
$idEditar = (int) ($_GET['editar'] ?? 0);
if ($idEditar > 0) {
    $respEd = consumirEndpointApi('apis_asist/ficha_pacientes.php', 'GET', ['id_paciente' => $idEditar], null, $tokenApi);
    if ($respEd['ok'] && is_array($respEd['datos']['paciente'] ?? null)) {
        $editarPac = $respEd['datos']['paciente'];
    }
}

// Modo historial (?ver=ID)
$verPac = null;
$verCitas = [];
$verResumen = [];
$idVer = (int) ($_GET['ver'] ?? 0);
if ($idVer > 0) {
    $respVer = consumirEndpointApi('apis_asist/ficha_pacientes.php', 'GET', ['id_paciente' => $idVer], null, $tokenApi);
    if ($respVer['ok'] && is_array($respVer['datos']['paciente'] ?? null)) {
        $verPac = $respVer['datos']['paciente'];
        $verCitas = is_array($respVer['datos']['citas'] ?? null) ? $respVer['datos']['citas'] : [];
        $verResumen = is_array($respVer['datos']['resumen_citas'] ?? null) ? $respVer['datos']['resumen_citas'] : [];
    }
}

$form = $editarPac ?? [
    'id_paciente'         => 0,
    'nombres'             => '',
    'apellido_paterno'    => '',
    'apellido_materno'    => '',
    'curp'                => '',
    'fecha_nacimiento'    => '',
    'telefono'            => '',
    'telefono_secundario' => '',
    'correo_contacto'     => '',
    'alergias'            => '',
    'notas_medicas'       => '',
    'estado'              => 'activo',
    'direccion'           => [
        'calle'         => '',
        'numero'        => '',
        'colonia'       => '',
        'localidad'     => '',
        'id_municipio'  => null,
        'codigo_postal' => '',
        'referencia'    => '',
    ],
];
$dirForm = is_array($form['direccion'] ?? null) ? $form['direccion'] : [];

$activo      = 'pacientes';
$titulo      = 'Pacientes';
$etiquetaRol = 'Asistente';
$avisosMapa  = [
    'registrado'        => 'Paciente registrado correctamente con todos sus datos generales y domicilio.',
    'actualizado'       => 'Datos del paciente actualizados correctamente.',
    'cita_cancelada'    => 'La cita fue marcada como Cancelada en el historial.',
    'cita_inasistencia' => 'La cita fue marcada como No asistió (inasistencia) en el historial.',
];
$aviso = $avisosMapa[(string) ($_GET['ok'] ?? '')] ?? '';
$csrf  = tokenCsrf();
$urlBaseTabla = construirUrlQuery('pacientes.php', array_merge($filtrosBase, ['pag' => $paginacion['pagina']]));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Pacientes</title>
    <script>document.documentElement.classList.add('js-activo');</script>
    <link rel="stylesheet" href="<?= e(urlAssetVersionado('styles/panel_privado.css', '../../../')) ?>">
</head>
<body>
    <div class="priv">
        <?php require __DIR__ . '/../../../includes/menu_asistente.php'; ?>

        <div class="pc">
            <?php require __DIR__ . '/../../../includes/barra_privada.php'; ?>

            <?php if ($aviso !== ''): ?>
                <div class="alerta-ok"><?= e($aviso) ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alerta-err"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px">
                    <div>
                        <b><?= count($pacientes) ?> pacientes encontrados</b>
                        <p style="margin:4px 0 0;font-size:14px;color:var(--suave)">
                            Busca por CURP, nombre o municipio. Registra y actualiza los datos generales del paciente o consulta su historial de citas.
                        </p>
                    </div>
                    <a class="btn btn-p btn-s" href="<?= e($urlBaseTabla) ?>#modalFormPaciente">+ Registrar paciente</a>
                </div>

                <form method="get" action="pacientes.php" class="filt" id="formBuscarPacientes">
                    <div class="campo" style="flex:1;min-width:240px">
                        <label for="busqPac">Buscar por CURP, nombre, teléfono o municipio</label>
                        <input id="busqPac" name="busqueda" type="search" autocomplete="off" value="<?= e($busqueda) ?>" placeholder="Ej. CURP de 18 caracteres, nombre o Huejutla…">
                    </div>
                    <div class="campo" style="min-width:150px">
                        <label for="estPac">Estado</label>
                        <select id="estPac" name="estado">
                            <option value="activo" <?= $estadoFiltro === 'activo' ? 'selected' : '' ?>>Activos</option>
                            <option value="inactivo" <?= $estadoFiltro === 'inactivo' ? 'selected' : '' ?>>Inactivos</option>
                            <option value="todos" <?= $estadoFiltro === 'todos' ? 'selected' : '' ?>>Todos</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-p btn-s js-submit-manual" style="height:44px">Buscar</button>
                    <?php if ($busqueda !== '' || $estadoFiltro !== 'activo'): ?>
                        <a class="btn btn-o btn-s" style="height:44px" href="pacientes.php">Limpiar</a>
                    <?php endif; ?>
                </form>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Paciente</th>
                                <th>CURP</th>
                                <th>Edad</th>
                                <th>Municipio / Localidad</th>
                                <th>Citas</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paginacion['items'] as $p): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($p['nombre']) ?></strong>
                                        <?php if ($p['estado'] !== 'activo'): ?>
                                            <span class="badge b-gris" style="margin-left:6px">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($p['curp'])): ?>
                                            <span class="curp-code"><?= e($p['curp']) ?></span>
                                        <?php else: ?>
                                            <span style="color:var(--suave);font-size:13px">Sin CURP</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $p['edad'] !== null ? ((int) $p['edad'] . ' años') : '—' ?></td>
                                    <td>
                                        <?= e(($p['municipio'] ?? '') ?: ($p['localidad'] ?? '') ?: 'Sin domicilio') ?>
                                    </td>
                                    <td>
                                        <b><?= (int) $p['total_citas'] ?></b>
                                        <?php if ((int) ($p['citas_canceladas'] ?? 0) > 0): ?>
                                            <span class="badge b-rojo" style="font-size:11px;margin-left:4px"><?= (int) $p['citas_canceladas'] ?> canc.</span>
                                        <?php endif; ?>
                                        <?php if ((int) ($p['citas_inasistencia'] ?? 0) > 0): ?>
                                            <span class="badge b-ambar" style="font-size:11px;margin-left:4px"><?= (int) $p['citas_inasistencia'] ?> falta</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="acc">
                                        <a class="btn btn-o btn-s" href="<?= e(construirUrlQuery('pacientes.php', array_merge($filtrosBase, ['pag' => $paginacion['pagina'], 'ver' => (int) $p['id_paciente']]))) ?>#modalHistorial">Historial</a>
                                        <a class="btn btn-o btn-s" href="<?= e(construirUrlQuery('pacientes.php', array_merge($filtrosBase, ['pag' => $paginacion['pagina'], 'editar' => (int) $p['id_paciente']]))) ?>#modalFormPaciente">Editar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (count($pacientes) === 0): ?>
                        <div class="vacio">No se encontraron pacientes con ese criterio.</div>
                    <?php endif; ?>
                </div>

                <?= renderizarPaginacionPhp('pacientes.php', $paginacion, $filtrosBase, 'pacientes') ?>
            </div>
        </div>
    </div>

    <!-- MODAL: REGISTRAR / EDITAR PACIENTE (PARIDAD ESCRITORIO V1) -->
    <div class="modal-backdrop <?= $editarPac ? 'on' : '' ?>" id="modalFormPaciente" role="dialog" aria-modal="true" aria-labelledby="tituloFormPac">
        <div class="mc mc-lg">
            <h3 id="tituloFormPac"><?= $editarPac ? 'Editar datos del paciente' : 'Registrar nuevo paciente' ?></h3>

            <form method="post" action="pacientes.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="accion" value="guardar_paciente">
                <input type="hidden" name="id_paciente" value="<?= (int) $form['id_paciente'] ?>">

                <div class="sec-form" style="border-top:0;padding-top:0;margin-top:0">Datos generales</div>
                <div class="form-grid-3">
                    <div class="campo">
                        <label for="pNombres">Nombres *</label>
                        <input id="pNombres" name="nombres" type="text" maxlength="100" value="<?= e($form['nombres']) ?>" required>
                    </div>
                    <div class="campo">
                        <label for="pApPat">Apellido paterno *</label>
                        <input id="pApPat" name="apellido_paterno" type="text" maxlength="80" value="<?= e($form['apellido_paterno']) ?>" required>
                    </div>
                    <div class="campo">
                        <label for="pApMat">Apellido materno</label>
                        <input id="pApMat" name="apellido_materno" type="text" maxlength="80" value="<?= e($form['apellido_materno']) ?>">
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="campo">
                        <label for="pCurp">CURP (18 caracteres)</label>
                        <input id="pCurp" name="curp" type="text" maxlength="18" pattern="[A-Za-z0-9]{18}" value="<?= e($form['curp']) ?>" placeholder="ABCD000101HHGXYZ01" style="text-transform:uppercase">
                    </div>
                    <div class="campo">
                        <label for="pFechaNac">Fecha de nacimiento</label>
                        <input id="pFechaNac" name="fecha_nacimiento" type="date" value="<?= e($form['fecha_nacimiento'] ?? '') ?>">
                    </div>
                    <div class="campo">
                        <label for="pEstado">Estado</label>
                        <select id="pEstado" name="estado_pac">
                            <option value="activo" <?= ($form['estado'] ?? 'activo') === 'activo' ? 'selected' : '' ?>>Activo</option>
                            <option value="inactivo" <?= ($form['estado'] ?? '') === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                        </select>
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="campo">
                        <label for="pTel1">Teléfono principal</label>
                        <input id="pTel1" name="telefono_principal" type="tel" maxlength="25" value="<?= e($form['telefono'] ?? '') ?>" placeholder="771 000 0000">
                    </div>
                    <div class="campo">
                        <label for="pTel2">Teléfono secundario</label>
                        <input id="pTel2" name="telefono_secundario" type="tel" maxlength="25" value="<?= e($form['telefono_secundario'] ?? '') ?>">
                    </div>
                    <div class="campo">
                        <label for="pCorreo">Correo de contacto</label>
                        <input id="pCorreo" name="correo_contacto" type="email" maxlength="254" value="<?= e($form['correo_contacto'] ?? '') ?>">
                    </div>
                </div>

                <div class="sec-form">Domicilio</div>
                <div class="form-grid-3">
                    <div class="campo">
                        <label for="pCalle">Calle</label>
                        <input id="pCalle" name="calle" type="text" maxlength="120" value="<?= e($dirForm['calle'] ?? '') ?>">
                    </div>
                    <div class="campo">
                        <label for="pNum">Número</label>
                        <input id="pNum" name="numero" type="text" maxlength="30" value="<?= e($dirForm['numero'] ?? '') ?>" placeholder="S/N o #">
                    </div>
                    <div class="campo">
                        <label for="pCol">Colonia</label>
                        <input id="pCol" name="colonia" type="text" maxlength="100" value="<?= e($dirForm['colonia'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="campo">
                        <label for="pLoc">Localidad / Comunidad</label>
                        <input id="pLoc" name="localidad" type="text" maxlength="100" value="<?= e($dirForm['localidad'] ?? '') ?>">
                    </div>
                    <div class="campo">
                        <label for="pMun">Municipio (Hidalgo)</label>
                        <select id="pMun" name="id_municipio">
                            <option value="">Selecciona municipio…</option>
                            <?php foreach ($municipios as $mun): ?>
                                <option value="<?= (int) $mun['id_municipio'] ?>" <?= ((int) ($dirForm['id_municipio'] ?? 0) === (int) $mun['id_municipio']) ? 'selected' : '' ?>>
                                    <?= e($mun['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="pCp">Código postal</label>
                        <input id="pCp" name="codigo_postal" type="text" maxlength="10" value="<?= e($dirForm['codigo_postal'] ?? '') ?>" placeholder="43000">
                    </div>
                </div>

                <div class="campo">
                    <label for="pRef">Referencia del domicilio</label>
                    <input id="pRef" name="referencia" type="text" maxlength="255" value="<?= e($dirForm['referencia'] ?? '') ?>" placeholder="Entre calles o punto de referencia">
                </div>

                <div class="sec-form">Antecedentes básicos</div>
                <div class="form-grid-2">
                    <div class="campo">
                        <label for="pAlergias">Alergias conocidas</label>
                        <textarea id="pAlergias" name="alergias" style="min-height:70px"><?= e($form['alergias'] ?? '') ?></textarea>
                    </div>
                    <div class="campo">
                        <label for="pNotas">Notas médicas generales</label>
                        <textarea id="pNotas" name="notas_medicas" style="min-height:70px"><?= e($form['notas_medicas'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="pie">
                    <a class="btn btn-o" href="<?= e($urlBaseTabla) ?>">Cancelar</a>
                    <button type="submit" class="btn btn-p"><?= $editarPac ? 'Guardar cambios' : 'Registrar paciente' ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: FICHA E HISTORIAL DE CITAS DEL PACIENTE -->
    <?php if ($verPac): ?>
        <div class="modal-backdrop on" id="modalHistorial" role="dialog" aria-modal="true" aria-labelledby="tituloHistPac">
            <div class="mc mc-lg">
                <h3 id="tituloHistPac"><?= e($verPac['nombre']) ?></h3>

                <div class="kv" style="margin-bottom:14px">
                    <b>CURP</b><span class="curp-code"><?= e(($verPac['curp'] ?? '') ?: 'Sin CURP registrada') ?></span>
                    <b>Edad</b><span><?= $verPac['edad'] !== null ? ((int) $verPac['edad'] . ' años') : '—' ?> <?= !empty($verPac['fecha_nacimiento']) ? ('(' . e($verPac['fecha_nacimiento']) . ')') : '' ?></span>
                    <b>Teléfono</b><span><?= e(($verPac['telefono'] ?? '') ?: '—') ?><?= !empty($verPac['telefono_secundario']) ? (' / ' . e($verPac['telefono_secundario'])) : '' ?></span>
                    <b>Correo</b><span><?= e(($verPac['correo'] ?? '') ?: '—') ?></span>
                    <b>Domicilio</b><span><?= e(($verPac['direccion']['resumen'] ?? '') ?: 'Sin domicilio registrado') ?></span>
                    <b>Alergias</b><span><?= e(($verPac['alergias'] ?? '') ?: 'Ninguna registrada') ?></span>
                </div>

                <div class="disp-resumen" style="margin-top:0">
                    <span class="badge b-azul">Total: <?= (int) ($verResumen['total'] ?? count($verCitas)) ?></span>
                    <span class="badge b-ok">Atendidas: <?= (int) ($verResumen['completadas'] ?? 0) ?></span>
                    <span class="badge b-rojo">Canceladas: <?= (int) ($verResumen['canceladas'] ?? 0) ?></span>
                    <span class="badge b-ambar">No asistió: <?= (int) ($verResumen['inasistencias'] ?? 0) ?></span>
                </div>

                <div class="sec-form">Historial de citas</div>
                <?php if (count($verCitas) === 0): ?>
                    <p style="font-size:14px;color:var(--suave)">Este paciente todavía no tiene citas registradas.</p>
                <?php else: ?>
                    <div class="hist-lista">
                        <?php foreach ($verCitas as $c): ?>
                            <?php $esActiva = in_array($c['estado'], ['pendiente', 'confirmada', 'en_progreso'], true); ?>
                            <div class="hist-item">
                                <div class="hist-item-cab">
                                    <strong><?= e(fechaCortaEs($c['fecha'] ?? null)) ?> · <?= e($c['hora']) ?> — <?= e($c['medico']) ?></strong>
                                    <div>
                                        <?= badgeEstadoCitaHtml((string) $c['estado'], (string) ($c['estado_etiqueta'] ?? ''), !empty($c['reagendada']), (int) ($c['veces_reagendada'] ?? 0)) ?>
                                    </div>
                                </div>
                                <div style="font-size:13px;color:var(--suave)">
                                    <?= e($c['tipo_atencion']) ?> · <?= e($c['consultorio'] ?? 'Por asignar') ?>
                                    <?php if (!empty($c['motivo'])): ?> — <?= e($c['motivo']) ?><?php endif; ?>
                                </div>
                                <?php if (!empty($c['reagendada']) && !empty($c['inicio_anterior'])): ?>
                                    <div style="font-size:12px;color:#4E1D94;margin-top:4px">
                                        Reagendada (antes: <?= e(fechaHoraCortaEs($c['inicio_anterior'])) ?>)
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($c['motivo_cancelacion'])): ?>
                                    <div style="font-size:12px;color:#8C1D18;margin-top:4px">Motivo: <?= e($c['motivo_cancelacion']) ?></div>
                                <?php endif; ?>

                                <?php if ($esActiva): ?>
                                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
                                        <form method="post" action="pacientes.php" style="margin:0" data-confirm="¿Marcar esta cita como Cancelada?">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="accion" value="cambiar_estado_cita">
                                            <input type="hidden" name="id_cita" value="<?= (int) $c['id_cita'] ?>">
                                            <input type="hidden" name="id_paciente_ver" value="<?= (int) $verPac['id_paciente'] ?>">
                                            <input type="hidden" name="estado_cita" value="cancelada">
                                            <input type="hidden" name="observacion" value="Cancelada desde historial del paciente por recepción.">
                                            <button type="submit" class="btn btn-r btn-s">Marcar canceló</button>
                                        </form>
                                        <form method="post" action="pacientes.php" style="margin:0" data-confirm="¿Marcar que el paciente NO asistió a esta cita?">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="accion" value="cambiar_estado_cita">
                                            <input type="hidden" name="id_cita" value="<?= (int) $c['id_cita'] ?>">
                                            <input type="hidden" name="id_paciente_ver" value="<?= (int) $verPac['id_paciente'] ?>">
                                            <input type="hidden" name="estado_cita" value="inasistencia">
                                            <input type="hidden" name="observacion" value="Paciente no asistió a su cita programada.">
                                            <button type="submit" class="btn btn-warn btn-s">No asistió</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="pie" style="margin-top:16px">
                    <a class="btn btn-o" href="<?= e(construirUrlQuery('pacientes.php', array_merge($filtrosBase, ['pag' => $paginacion['pagina'], 'editar' => (int) $verPac['id_paciente']]))) ?>#modalFormPaciente">Editar paciente</a>
                    <a class="btn btn-p" href="<?= e($urlBaseTabla) ?>">Cerrar</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script src="<?= e(urlAssetVersionado('scripts/asistente/pacientes.js', '../../../')) ?>"></script>
</body>
</html>
