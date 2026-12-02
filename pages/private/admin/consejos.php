<?php
declare(strict_types=1);

$rolesPermitidos = ['administrador'];
require __DIR__ . '/../../../includes/guardia.php';
require_once __DIR__ . '/../../../includes/helpers_vista.php';

$tokenApi       = obtenerTokenSesionWeb();
$error          = '';
$abrirModalForm = false;
$enviado        = null;

function colorBadgeClase(string $color): string
{
    $mapa = [
        'verde' => 'b-ok',
        'azul'  => 'b-azul',
        'ambar' => 'b-ambar',
        'rojo'  => 'b-rojo',
        'gris'  => 'b-gris',
    ];
    return $mapa[strtolower(trim($color))] ?? 'b-azul';
}

function badgeEstadoPublicacionHtml(string $estadoBd, string $etiqueta): string
{
    $clave = strtolower(trim($estadoBd));
    $cls = 'b-gris';
    if ($clave === 'publicado') {
        $cls = 'b-ok';
    } elseif ($clave === 'programado') {
        $cls = 'b-ambar';
    } elseif ($clave === 'archivado') {
        $cls = 'b-rojo';
    }
    return '<span class="badge ' . $cls . '">' . e($etiqueta) . '</span>';
}

// =========================================================================
// PROCESAMIENTO POST (CSRF + PRG)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = strtolower(trim((string) ($_POST['accion'] ?? '')));

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } elseif ($accion === 'crear_tipo') {
        $nombreTipo = trim((string) ($_POST['nombre_tipo'] ?? ''));
        $colorBadge = trim((string) ($_POST['color_badge'] ?? 'azul'));
        $resp = consumirEndpointApi('consejos/gestionar_consejos.php', 'POST', [], [
            'accion'      => 'crear_tipo',
            'nombre'      => $nombreTipo,
            'color_badge' => $colorBadge,
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: consejos.php?ok=tipo_creado#modalTipos', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo agregar el tipo de publicación.';
    } elseif ($accion === 'eliminar_tipo') {
        $idTipo = (int) ($_POST['id_tipo_publicacion'] ?? 0);
        $resp = consumirEndpointApi('consejos/gestionar_consejos.php', 'POST', [], [
            'accion'              => 'eliminar_tipo',
            'id_tipo_publicacion' => $idTipo,
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: consejos.php?ok=tipo_eliminado#modalTipos', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo desactivar el tipo de publicación.';
    } elseif ($accion === 'activar_tipo') {
        $idTipo = (int) ($_POST['id_tipo_publicacion'] ?? 0);
        $resp = consumirEndpointApi('consejos/gestionar_consejos.php', 'POST', [], [
            'accion'              => 'activar_tipo',
            'id_tipo_publicacion' => $idTipo,
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: consejos.php?ok=tipo_activado#modalTipos', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo activar el tipo de publicación.';
    } elseif ($accion === 'eliminar') {
        $idContenido = (int) ($_POST['id_contenido'] ?? 0);
        $resp = consumirEndpointApi('consejos/gestionar_consejos.php', 'POST', [], [
            'accion'       => 'eliminar',
            'id_contenido' => $idContenido,
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: consejos.php?ok=eliminado', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo eliminar la publicación.';
    } elseif ($accion === 'guardar') {
        $idContenido       = (int) ($_POST['id_contenido'] ?? 0);
        $idTipoPublicacion = (int) ($_POST['id_tipo_publicacion'] ?? 0);
        $tituloPub         = trim((string) ($_POST['titulo'] ?? ''));
        $resumenPub        = trim((string) ($_POST['resumen'] ?? ''));
        $contenidoPub      = trim((string) ($_POST['contenido'] ?? ''));
        $fechaPub          = trim((string) ($_POST['fecha_publicacion'] ?? ''));
        $fechaBaja         = trim((string) ($_POST['fecha_baja'] ?? ''));
        $publicada         = isset($_POST['publicada']);
        $quitarImagen      = isset($_POST['quitar_imagen']);
        $imagenActual      = ltrim(trim((string) ($_POST['imagen_actual'] ?? '')), '/');
        $imagenRuta        = $quitarImagen ? '' : $imagenActual;

        if ($idTipoPublicacion <= 0) {
            $error = 'Selecciona un tipo de publicación.';
        } elseif ($tituloPub === '') {
            $error = 'Escribe el título de la publicación.';
        } elseif ($resumenPub === '') {
            $error = 'Escribe un resumen breve.';
        } elseif ($contenidoPub === '') {
            $error = 'Escribe el contenido de la publicación.';
        }

        // Subida segura de imagen en img/noticias/ (mismo nivel que img/hero/)
        $archivoSubidoNuevo = null;
        if ($error === '' && !empty($_FILES['imagen']['name'])) {
            $codigoErr = (int) ($_FILES['imagen']['error'] ?? UPLOAD_ERR_NO_FILE);
            $extension = strtolower(pathinfo((string) $_FILES['imagen']['name'], PATHINFO_EXTENSION));
            $mimesPermitidos = [
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png'  => 'image/png',
                'webp' => 'image/webp',
            ];

            if ($codigoErr !== UPLOAD_ERR_OK) {
                $error = 'Ocurrió un error al subir la imagen. Inténtalo nuevamente.';
            } elseif (!isset($mimesPermitidos[$extension])) {
                $error = 'La imagen debe ser JPG, PNG o WEBP.';
            } elseif ((int) ($_FILES['imagen']['size'] ?? 0) > 5 * 1024 * 1024) {
                $error = 'La imagen supera el límite de 5 MB.';
            } elseif (empty($_FILES['imagen']['tmp_name']) || !is_uploaded_file((string) $_FILES['imagen']['tmp_name'])) {
                $error = 'El archivo de imagen no se cargó correctamente.';
            } else {
                $tmpArchivo = (string) $_FILES['imagen']['tmp_name'];
                $mimeReal = '';
                if (function_exists('finfo_open')) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    if ($finfo !== false) {
                        $mimeReal = (string) finfo_file($finfo, $tmpArchivo);
                        finfo_close($finfo);
                    }
                }
                if ($mimeReal === '' && function_exists('getimagesize')) {
                    $infoImg = @getimagesize($tmpArchivo);
                    if (is_array($infoImg) && !empty($infoImg['mime'])) {
                        $mimeReal = (string) $infoImg['mime'];
                    }
                }
                if ($mimeReal === '' || !in_array($mimeReal, array_values($mimesPermitidos), true)) {
                    $error = 'El archivo seleccionado no es una imagen válida (JPG, PNG o WEBP).';
                } else {
                    $carpeta = __DIR__ . '/../../../img/noticias/';
                    if (!is_dir($carpeta)) {
                        mkdir($carpeta, 0755, true);
                    }
                    $nombreArchivo = 'noticia_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
                    $destinoAbs = $carpeta . $nombreArchivo;
                    if (move_uploaded_file($tmpArchivo, $destinoAbs)) {
                        @chmod($destinoAbs, 0644);
                        $imagenRuta = 'img/noticias/' . $nombreArchivo;
                        $archivoSubidoNuevo = $destinoAbs;
                        $quitarImagen = false;
                    } else {
                        $error = 'No se pudo guardar la imagen en el servidor.';
                    }
                }
            }
        }

        if ($error === '') {
            $resp = consumirEndpointApi('consejos/gestionar_consejos.php', 'POST', [], [
                'accion'              => 'guardar',
                'id_contenido'        => $idContenido,
                'id_tipo_publicacion' => $idTipoPublicacion,
                'titulo'              => $tituloPub,
                'resumen'             => $resumenPub,
                'contenido'           => $contenidoPub,
                'imagen_ruta'         => $imagenRuta,
                'quitar_imagen'       => $quitarImagen,
                'fecha_publicacion'   => $fechaPub,
                'fecha_baja'          => $fechaBaja,
                'publicada'           => $publicada,
            ], $tokenApi);

            if ($resp['ok']) {
                $estadoRes = (string) ($resp['datos']['estado_bd'] ?? '');
                $okClave = $estadoRes === 'programado' ? 'programado' : 'guardado';
                header('Location: consejos.php?ok=' . $okClave, true, 303);
                exit;
            }
            if ($archivoSubidoNuevo !== null && is_file($archivoSubidoNuevo)) {
                @unlink($archivoSubidoNuevo);
            }
            $imagenRuta = $quitarImagen ? '' : $imagenActual;
            $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo guardar la publicación.';
        }

        // Conservar valores del formulario e imagen_actual ante cualquier error para no perder la ruta
        $abrirModalForm = true;
        $enviado = [
            'id_contenido'            => $idContenido,
            'id_tipo_publicacion'     => $idTipoPublicacion,
            'titulo'                  => $tituloPub,
            'resumen'                 => $resumenPub,
            'contenido'               => $contenidoPub,
            'imagen_ruta'             => $imagenRuta,
            'fecha_publicacion_input' => $fechaPub,
            'fecha_baja_input'        => $fechaBaja,
            'estado_bd'               => $publicada ? 'publicado' : 'borrador',
        ];
    }
}

// =========================================================================
// CARGA DE DATOS DESDE API (MODO ADMIN)
// =========================================================================
$filtroTipo = trim((string) ($_GET['tipo'] ?? ''));
$paginaSol  = max(1, (int) ($_GET['pag'] ?? 1));

$paramsApi = ['modo' => 'admin'];
if ($filtroTipo !== '') {
    $paramsApi['tipo'] = $filtroTipo;
}

$respLista = consumirEndpointApi('consejos/consejos.php', 'GET', $paramsApi, null, $tokenApi);
$publicaciones = ($respLista['ok'] && is_array($respLista['datos']['publicaciones'] ?? null))
    ? $respLista['datos']['publicaciones']
    : [];
$tiposPublicacion = ($respLista['ok'] && is_array($respLista['datos']['tipos_publicacion'] ?? null))
    ? $respLista['datos']['tipos_publicacion']
    : [];
$tiposPublicacionTodos = ($respLista['ok'] && is_array($respLista['datos']['tipos_publicacion_todos'] ?? null))
    ? $respLista['datos']['tipos_publicacion_todos']
    : $tiposPublicacion;

if (!$respLista['ok'] && $error === '') {
    $error = $respLista['error'] !== '' ? $respLista['error'] : 'No se pudieron cargar las publicaciones.';
}

$paginacion = paginarArreglo($publicaciones, $paginaSol, 20);

$editar = null;
if (isset($_GET['editar']) && (int) $_GET['editar'] > 0) {
    $respEd = consumirEndpointApi('consejos/consejos.php', 'GET', [
        'modo'         => 'admin',
        'id_contenido' => (int) $_GET['editar'],
    ], null, $tokenApi);
    if ($respEd['ok'] && is_array($respEd['datos']['publicacion'] ?? null)) {
        $editar = $respEd['datos']['publicacion'];
    }
}

$eliminar = null;
if (isset($_GET['eliminar']) && (int) $_GET['eliminar'] > 0) {
    $respEl = consumirEndpointApi('consejos/consejos.php', 'GET', [
        'modo'         => 'admin',
        'id_contenido' => (int) $_GET['eliminar'],
    ], null, $tokenApi);
    if ($respEl['ok'] && is_array($respEl['datos']['publicacion'] ?? null)) {
        $eliminar = $respEl['datos']['publicacion'];
    }
}

$activo = 'consejos';
$titulo = 'Consejos y noticias';
$avisosMapa = [
    'guardado'       => 'La publicación se guardó y ya es visible en el portal.',
    'programado'     => 'Publicación programada: se publicará automáticamente en la fecha y hora indicadas.',
    'eliminado'      => 'La publicación se eliminó correctamente.',
    'tipo_creado'    => 'Tipo de publicación agregado correctamente.',
    'tipo_eliminado' => 'Tipo de publicación desactivado correctamente.',
    'tipo_activado'  => 'Tipo de publicación reactivado correctamente.',
];
$aviso = $avisosMapa[(string) ($_GET['ok'] ?? '')] ?? '';

$ahoraLocal = date('Y-m-d\TH:i');
$form = $enviado ?? $editar ?? [
    'id_contenido'            => 0,
    'id_tipo_publicacion'     => $tiposPublicacion[0]['id_tipo_publicacion'] ?? 0,
    'titulo'                  => '',
    'resumen'                 => '',
    'contenido'               => '',
    'imagen_ruta'             => '',
    'fecha_publicacion_input' => $ahoraLocal,
    'fecha_baja_input'        => '',
    'estado_bd'               => 'publicado',
];
$checkedActiva = ($form['estado_bd'] ?? 'publicado') !== 'borrador';
$srcPreviewForm = urlImagenSitio((string) ($form['imagen_ruta'] ?? ''), '../../../', 'img/noticias');
$csrf = tokenCsrf();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Consejos y noticias</title>
    <link rel="stylesheet" href="<?= e(urlAssetVersionado('styles/panel_privado.css', '../../../')) ?>">
</head>
<body>
    <div class="priv">
        <?php require __DIR__ . '/../../../includes/menu_admin.php'; ?>

        <div class="pc">
            <?php require __DIR__ . '/../../../includes/barra_admin.php'; ?>

            <?php if ($aviso !== ''): ?>
                <div class="alerta-ok"><?= e($aviso) ?></div>
            <?php endif; ?>

            <?php if ($error !== '' && !$abrirModalForm): ?>
                <div class="alerta-err"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;gap:12px;flex-wrap:wrap">
                    <div>
                        <b><?= count($publicaciones) ?> <?= count($publicaciones) === 1 ? 'publicación' : 'publicaciones' ?></b>
                        <p style="margin:4px 0 0;font-size:14px;color:var(--suave)">
                            Administra tipos dinámicos, imágenes de portada, publicación programada y fecha de baja automática.
                        </p>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap">
                        <a class="btn btn-o btn-s" href="consejos.php#modalTipos">Gestionar tipos</a>
                        <a class="btn btn-p btn-s" href="consejos.php#modalPublicacion">+ Agregar publicación</a>
                    </div>
                </div>

                <!-- Filtros por tipo de publicación -->
                <div class="filtro" style="margin-bottom:16px">
                    <a class="fbtn <?= $filtroTipo === '' ? 'on' : '' ?>" href="consejos.php">Todos</a>
                    <?php foreach ($tiposPublicacionTodos as $tp): ?>
                        <a class="fbtn <?= $filtroTipo === $tp['slug'] ? 'on' : '' ?>" href="<?= e(construirUrlQuery('consejos.php', ['tipo' => $tp['slug']])) ?>">
                            <?= e($tp['nombre']) ?><?= empty($tp['activo']) ? ' (Inactivo)' : '' ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Imagen</th>
                                <th>Tipo</th>
                                <th>Título</th>
                                <th>Publicación</th>
                                <th>Fecha de baja</th>
                                <th>Estado</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paginacion['items'] as $pub):
                                $srcThumb = urlImagenSitio((string) ($pub['imagen_ruta'] ?? ''), '../../../', 'img/noticias');
                            ?>
                                <tr>
                                    <td>
                                        <?php if ($srcThumb !== ''): ?>
                                            <img class="thumb-noticia" src="<?= e($srcThumb) ?>" alt="<?= e($pub['titulo']) ?>">
                                        <?php else: ?>
                                            <span style="font-size:12px;color:var(--suave)">Sin imagen</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= colorBadgeClase((string) ($pub['color_badge'] ?? 'azul')) ?>">
                                            <?= e($pub['tipo']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?= e($pub['titulo']) ?></strong>
                                        <div style="font-size:13px;color:var(--suave)"><?= e($pub['resumen']) ?></div>
                                    </td>
                                    <td><?= e(fechaHoraCortaEs($pub['fecha_publicacion'] ?? null)) ?></td>
                                    <td><?= !empty($pub['fecha_baja']) ? e(fechaHoraCortaEs($pub['fecha_baja'])) : '<span style="color:var(--suave)">Sin baja</span>' ?></td>
                                    <td><?= badgeEstadoPublicacionHtml((string) ($pub['estado_bd'] ?? 'borrador'), (string) ($pub['estado_etiqueta'] ?? 'Borrador')) ?></td>
                                    <td class="acc">
                                        <a class="btn btn-o btn-s" href="<?= e(construirUrlQuery('consejos.php', ['tipo' => $filtroTipo, 'pag' => $paginacion['pagina'], 'editar' => (int) $pub['id_contenido']])) ?>#modalPublicacion">Editar</a>
                                        <a class="btn btn-r btn-s" href="<?= e(construirUrlQuery('consejos.php', ['tipo' => $filtroTipo, 'pag' => $paginacion['pagina'], 'eliminar' => (int) $pub['id_contenido']])) ?>#modalEliminar">Eliminar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (count($publicaciones) === 0): ?>
                        <div class="vacio">Todavía no hay publicaciones registradas con este filtro.</div>
                    <?php endif; ?>
                </div>

                <?= renderizarPaginacionPhp('consejos.php', $paginacion, ['tipo' => $filtroTipo], 'publicaciones') ?>
            </div>
        </div>
    </div>

    <!-- Modal: Agregar / Editar publicación -->
    <div class="modal-backdrop <?= ($editar !== null || $abrirModalForm) ? 'on' : '' ?>" id="modalPublicacion" role="dialog" aria-modal="true" aria-labelledby="tituloModalPublicacion">
        <div class="mc mc-lg">
            <h3 id="tituloModalPublicacion"><?= (int) $form['id_contenido'] > 0 ? 'Editar publicación' : 'Agregar publicación' ?></h3>

            <?php if ($error !== '' && $abrirModalForm): ?>
                <div class="alerta-err"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="consejos.php" enctype="multipart/form-data" id="formPublicacion">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="id_contenido" value="<?= (int) $form['id_contenido'] ?>">
                <input type="hidden" name="imagen_actual" value="<?= e($form['imagen_ruta'] ?? '') ?>">

                <div class="form-grid-2">
                    <div class="campo">
                        <label for="pubTipo">Tipo de publicación *</label>
                        <select id="pubTipo" name="id_tipo_publicacion" required>
                            <option value="">Selecciona…</option>
                            <?php foreach ($tiposPublicacionTodos as $tp):
                                $esSeleccionado = ((int) ($form['id_tipo_publicacion'] ?? 0) === (int) $tp['id_tipo_publicacion']);
                                if (empty($tp['activo']) && !$esSeleccionado) {
                                    continue;
                                }
                            ?>
                                <option value="<?= (int) $tp['id_tipo_publicacion'] ?>" <?= $esSeleccionado ? 'selected' : '' ?>>
                                    <?= e($tp['nombre']) ?><?= empty($tp['activo']) ? ' (Inactivo)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="pubTitulo">Título *</label>
                        <input id="pubTitulo" name="titulo" type="text" maxlength="200" value="<?= e($form['titulo']) ?>" required>
                    </div>
                </div>

                <div class="campo">
                    <label for="pubResumen">Resumen *</label>
                    <input id="pubResumen" name="resumen" type="text" maxlength="300" value="<?= e($form['resumen']) ?>" required>
                </div>

                <div class="campo">
                    <label for="pubContenido">Contenido completo *</label>
                    <textarea id="pubContenido" name="contenido" style="min-height:130px" required><?= e($form['contenido']) ?></textarea>
                </div>

                <div class="campo">
                    <label for="pubImagen">Imagen de portada (JPG, PNG o WEBP, máximo 5 MB — se guarda en img/noticias/)</label>
                    <input id="pubImagen" name="imagen" type="file" accept="image/jpeg,image/png,image/webp">
                    <div class="preview-img-box <?= $srcPreviewForm === '' ? 'oculto' : '' ?>" id="previewImagenWrap">
                        <img id="previewImagen" src="<?= e($srcPreviewForm) ?>" alt="Vista previa">
                    </div>
                    <?php if (!empty($form['imagen_ruta'])): ?>
                        <small style="color:var(--suave)">Actual: <?= e($form['imagen_ruta']) ?> (se conserva automáticamente al actualizar).</small>
                        <label style="display:flex;align-items:center;gap:8px;font-size:13px;margin-top:4px;font-weight:400">
                            <input type="checkbox" name="quitar_imagen" value="1" style="width:16px;height:16px">
                            Quitar imagen actual
                        </label>
                    <?php endif; ?>
                </div>

                <div class="form-grid-2">
                    <div class="campo">
                        <label for="pubFecha">Fecha y hora de publicación *</label>
                        <input id="pubFecha" name="fecha_publicacion" type="datetime-local" value="<?= e($form['fecha_publicacion_input'] ?: $ahoraLocal) ?>" required>
                        <small style="color:var(--suave)">Con la fecha/hora actual se publica al instante; una fecha futura la programa automáticamente.</small>
                    </div>
                    <div class="campo">
                        <label for="pubFechaBaja">Fecha y hora de baja (opcional)</label>
                        <input id="pubFechaBaja" name="fecha_baja" type="datetime-local" value="<?= e($form['fecha_baja_input'] ?? '') ?>">
                        <small style="color:var(--suave)">Al llegar esta fecha, se retirará del portal automáticamente.</small>
                    </div>
                </div>

                <p class="err oculto" id="avisoFechasPub"></p>

                <label style="display:flex;align-items:center;gap:8px;font-size:14px;color:var(--texto);margin-bottom:12px">
                    <input name="publicada" type="checkbox" value="1" <?= $checkedActiva ? 'checked' : '' ?> style="width:18px;height:18px">
                    Activa para publicación (desmarca para guardar como borrador)
                </label>

                <div class="pie">
                    <a class="btn btn-o" href="consejos.php">Cancelar</a>
                    <button type="submit" class="btn btn-p"><?= (int) $form['id_contenido'] > 0 ? 'Guardar cambios' : 'Guardar publicación' ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Gestionar tipos de publicación dinámicos (con opción de Desactivar y Reactivar) -->
    <div class="modal-backdrop" id="modalTipos" role="dialog" aria-modal="true" aria-labelledby="tituloModalTipos">
        <div class="mc">
            <h3 id="tituloModalTipos">Tipos de publicación</h3>
            <p style="margin:0 0 14px;font-size:14px;color:var(--suave)">
                Agrega nuevas categorías, desactiva las que no ocupes temporalmente o vuelve a activarlas en cualquier momento.
            </p>

            <form method="post" action="consejos.php" style="margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid var(--linea)">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="accion" value="crear_tipo">
                <div class="form-grid-2">
                    <div class="campo" style="margin-bottom:8px">
                        <label for="nuevoTipoNombre">Nombre del tipo *</label>
                        <input id="nuevoTipoNombre" name="nombre_tipo" type="text" maxlength="80" placeholder="Ej. Campaña de vacunación" required>
                    </div>
                    <div class="campo" style="margin-bottom:8px">
                        <label for="nuevoTipoColor">Color de etiqueta</label>
                        <select id="nuevoTipoColor" name="color_badge">
                            <option value="azul">Azul</option>
                            <option value="verde">Verde</option>
                            <option value="ambar">Ámbar</option>
                            <option value="gris">Gris</option>
                            <option value="rojo">Rojo</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-p btn-s">+ Agregar tipo</button>
            </form>

            <div class="hist-lista">
                <?php foreach ($tiposPublicacionTodos as $tp):
                    $tipoEstaActivo = !empty($tp['activo']);
                ?>
                    <div class="hist-item" style="display:flex;justify-content:space-between;align-items:center;gap:10px;<?= $tipoEstaActivo ? '' : 'opacity:.82' ?>">
                        <div>
                            <span class="badge <?= colorBadgeClase((string) ($tp['color_badge'] ?? 'azul')) ?>"><?= e($tp['nombre']) ?></span>
                            <small style="color:var(--suave);margin-left:6px">/<?= e($tp['slug']) ?></small>
                            <?php if (!$tipoEstaActivo): ?>
                                <span class="badge b-gris" style="margin-left:6px;font-size:11px">Inactivo</span>
                            <?php endif; ?>
                        </div>
                        <form method="post" action="consejos.php" style="margin:0">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="accion" value="<?= $tipoEstaActivo ? 'eliminar_tipo' : 'activar_tipo' ?>">
                            <input type="hidden" name="id_tipo_publicacion" value="<?= (int) $tp['id_tipo_publicacion'] ?>">
                            <button type="submit" class="btn <?= $tipoEstaActivo ? 'btn-r' : 'btn-o' ?> btn-s">
                                <?= $tipoEstaActivo ? 'Desactivar' : 'Activar' ?>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="pie" style="margin-top:16px">
                <a class="btn btn-o" href="consejos.php">Cerrar</a>
            </div>
        </div>
    </div>

    <!-- Modal: Confirmar eliminación -->
    <?php if ($eliminar): ?>
        <div class="modal-backdrop on" id="modalEliminar" role="dialog" aria-modal="true" aria-labelledby="tituloEliminarPub">
            <div class="mc" style="max-width:440px">
                <h3 id="tituloEliminarPub">¿Eliminar publicación?</h3>
                <p style="color:var(--suave)">
                    Se eliminará <strong>"<?= e($eliminar['titulo']) ?>"</strong>. Esta acción no se puede deshacer.
                </p>
                <form method="post" action="consejos.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id_contenido" value="<?= (int) $eliminar['id_contenido'] ?>">
                    <div class="pie">
                        <a class="btn btn-o" href="consejos.php">Cancelar</a>
                        <button type="submit" class="btn btn-r">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <script src="<?= e(urlAssetVersionado('scripts/admin/consejos.js', '../../../')) ?>"></script>
</body>
</html>
