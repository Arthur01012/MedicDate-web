<?php
$rolesPermitidos = ['administrador'];
require __DIR__ . '/../../../includes/guardia.php';
require_once __DIR__ . '/../../../includes/helpers_vista.php';

$tokenApi = obtenerTokenSesionWeb();
$error    = '';
$enviado  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardar') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } else {
        $id          = (int) ($_POST['id_slide'] ?? 0);
        $tituloSlide = trim((string) ($_POST['titulo'] ?? ''));
        $texto       = trim((string) ($_POST['texto'] ?? ''));
        $botonTexto  = trim((string) ($_POST['boton_texto'] ?? ''));
        $enlace      = trim((string) ($_POST['enlace'] ?? ''));
        $colorFondo  = (string) ($_POST['color_fondo'] ?? '#004085');
        $orden       = (int) ($_POST['orden'] ?? 1);
        $activoSlide = isset($_POST['activo']) ? 1 : 0;
        $imagenRuta  = trim((string) ($_POST['imagen_actual'] ?? ''));

        if ($tituloSlide === '') {
            $error = 'Escribe el título.';
        } elseif (mb_strlen($tituloSlide) < 5) {
            $error = 'El título debe tener al menos 5 caracteres.';
        } elseif (mb_strlen($texto) < 10) {
            $error = 'El texto debe tener al menos 10 caracteres.';
        }

        $archivoSubidoNuevo = null;
        if ($error === '' && !empty($_FILES['imagen']['name'])) {
            $codigoErrorArchivo = (int) ($_FILES['imagen']['error'] ?? UPLOAD_ERR_NO_FILE);
            $extension = strtolower(pathinfo((string) $_FILES['imagen']['name'], PATHINFO_EXTENSION));
            $mimesPermitidos = [
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png'  => 'image/png',
                'webp' => 'image/webp',
            ];

            if ($codigoErrorArchivo !== UPLOAD_ERR_OK) {
                $error = 'Ocurrió un error al subir la imagen. Inténtalo nuevamente.';
            } elseif (!isset($mimesPermitidos[$extension])) {
                $error = 'La imagen debe ser JPG, PNG o WEBP.';
            } elseif ((int) ($_FILES['imagen']['size'] ?? 0) > 5 * 1024 * 1024) {
                $error = 'La imagen pesa más de 5 MB.';
            } elseif (empty($_FILES['imagen']['tmp_name']) || !is_uploaded_file((string) $_FILES['imagen']['tmp_name'])) {
                $error = 'El archivo de imagen no se subió correctamente.';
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
                    $carpeta = __DIR__ . '/../../../img/hero/';
                    if (!is_dir($carpeta)) {
                        mkdir($carpeta, 0755, true);
                    }
                    $nombre = 'hero_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
                    $destinoAbsoluto = $carpeta . $nombre;
                    if (move_uploaded_file($tmpArchivo, $destinoAbsoluto)) {
                        $imagenRuta = 'img/hero/' . $nombre;
                        $archivoSubidoNuevo = $destinoAbsoluto;
                    } else {
                        $error = 'No se pudo guardar la imagen.';
                    }
                }
            }
        }

        if ($error === '' && $imagenRuta === '') {
            $error = 'Elige una imagen.';
        }

        if ($error === '') {
            $resp = consumirEndpointApi('portal/hero.php', 'POST', [], [
                'accion'      => 'guardar',
                'id_slide'    => $id,
                'titulo'      => $tituloSlide,
                'texto'       => $texto,
                'boton_texto' => $botonTexto,
                'enlace'      => $enlace,
                'imagen_ruta' => $imagenRuta,
                'color_fondo' => $colorFondo,
                'orden'       => $orden,
                'activo'      => $activoSlide,
            ], $tokenApi);

            if ($resp['ok']) {
                header('Location: hero.php?ok=guardado', true, 303);
                exit;
            }
            if ($archivoSubidoNuevo !== null && is_file($archivoSubidoNuevo)) {
                @unlink($archivoSubidoNuevo);
                $imagenRuta = trim((string) ($_POST['imagen_actual'] ?? ''));
            }
            $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo guardar la imagen del hero.';
        }

        $enviado = [
            'id_slide'    => $id,
            'titulo'      => $tituloSlide,
            'texto'       => $texto,
            'boton_texto' => $botonTexto,
            'enlace'      => $enlace,
            'imagen_ruta' => $imagenRuta,
            'color_fondo' => $colorFondo,
            'orden'       => $orden,
            'activo'      => $activoSlide,
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } else {
        $id = (int) ($_POST['id_slide'] ?? 0);
        $resp = consumirEndpointApi('portal/hero.php', 'POST', [], [
            'accion'   => 'eliminar',
            'id_slide' => $id,
        ], $tokenApi);

        if ($resp['ok']) {
            header('Location: hero.php?ok=eliminado', true, 303);
            exit;
        }
        $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudo eliminar la imagen.';
    }
}

$respSlides = consumirEndpointApi('portal/hero.php', 'GET', ['modo' => 'admin'], null, $tokenApi);
$slides = ($respSlides['ok'] && is_array($respSlides['datos']['slides'] ?? null))
    ? $respSlides['datos']['slides']
    : [];

$editar = null;
if (isset($_GET['editar'])) {
    $idEditar = (int) $_GET['editar'];
    if ($idEditar > 0) {
        $respEd = consumirEndpointApi('portal/hero.php', 'GET', [
            'modo'     => 'admin',
            'id_slide' => $idEditar,
        ], null, $tokenApi);
        if ($respEd['ok'] && is_array($respEd['datos']['slide'] ?? null)) {
            $editar = $respEd['datos']['slide'];
        }
    }
}

$eliminar = null;
if (isset($_GET['eliminar'])) {
    $idEliminar = (int) $_GET['eliminar'];
    if ($idEliminar > 0) {
        $respEl = consumirEndpointApi('portal/hero.php', 'GET', [
            'modo'     => 'admin',
            'id_slide' => $idEliminar,
        ], null, $tokenApi);
        if ($respEl['ok'] && is_array($respEl['datos']['slide'] ?? null)) {
            $eliminar = $respEl['datos']['slide'];
        }
    }
}

$activo = 'hero';
$titulo = 'Imágenes del hero';
$aviso  = ['guardado' => 'La imagen se guardó.', 'eliminado' => 'La imagen se eliminó.'][$_GET['ok'] ?? ''] ?? '';

$form = $enviado ?? $editar ?? [
    'id_slide'    => 0,
    'titulo'      => '',
    'texto'       => '',
    'boton_texto' => '',
    'enlace'      => '',
    'imagen_ruta' => '',
    'color_fondo' => '#004085',
    'orden'       => count($slides) + 1,
    'activo'      => 1,
];
$csrf = tokenCsrf();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Imágenes del hero</title>
    <link rel="stylesheet" href="<?= e(urlAssetVersionado('styles/panel_privado.css', '../../../')) ?>">
</head>
<body>
    <div class="priv">
        <?php require __DIR__ . '/../../../includes/menu_admin.php'; ?>

        <div class="pc">
            <?php require __DIR__ . '/../../../includes/barra_admin.php'; ?>

            <?php if ($aviso !== ''): ?>
                <div class="panel" style="background:#CDE9D6;color:#0B3D22"><?= e($aviso) ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="panel" style="background:#F6D5D2;color:#5F130E"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
                    <p style="margin:0;color:var(--suave)">Estas son las imágenes que se muestran en el carrusel del portal público, en el orden indicado.</p>
                    <a class="btn btn-p btn-s" href="hero.php#modalSlide">+ Agregar imagen</a>
                </div>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Orden</th>
                                <th>Imagen</th>
                                <th>Título</th>
                                <th>Texto</th>
                                <th>Botón</th>
                                <th>Enlace</th>
                                <th>Estado</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($slides as $slide):
                                $srcThumb = urlImagenSitio((string) ($slide['imagen_ruta'] ?? ''), '../../../', 'img/hero');
                            ?>
                                <tr>
                                    <td><?= (int) $slide['orden'] ?></td>
                                    <td>
                                        <?php if ($srcThumb !== ''): ?>
                                            <img class="thumb-noticia" src="<?= e($srcThumb) ?>" alt="<?= e($slide['titulo']) ?>">
                                        <?php else: ?>
                                            <span class="miniatura" style="background:<?= e($slide['color_fondo']) ?>"></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($slide['titulo']) ?></td>
                                    <td><?= e($slide['texto']) ?></td>
                                    <td><?= e($slide['boton_texto']) ?></td>
                                    <td><?= e($slide['enlace']) ?></td>
                                    <td>
                                        <?php if (!empty($slide['activo'])): ?>
                                            <span class="badge b-ok">Activo</span>
                                        <?php else: ?>
                                            <span class="badge b-gris">Oculto</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="acc">
                                        <a class="btn btn-o btn-s" href="hero.php?editar=<?= (int) $slide['id_slide'] ?>#modalSlide">Editar</a>
                                        <a class="btn btn-r btn-s" href="hero.php?eliminar=<?= (int) $slide['id_slide'] ?>#modalEliminar">Eliminar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (count($slides) === 0): ?>
                        <div class="vacio">Todavía no hay imágenes en el carrusel.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="modal-backdrop" id="modalSlide" role="dialog" aria-modal="true" aria-labelledby="modalSlideTitulo">
        <div class="mc">
            <h3 id="modalSlideTitulo"><?= $editar ? 'Editar imagen del hero' : 'Agregar imagen del hero' ?></h3>

            <form method="post" action="hero.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="id_slide" value="<?= (int) $form['id_slide'] ?>">
                <input type="hidden" name="imagen_actual" value="<?= e($form['imagen_ruta']) ?>">

                <div class="campo">
                    <label for="slideTitulo">Título</label>
                    <input id="slideTitulo" name="titulo" type="text" minlength="5" maxlength="80" value="<?= e($form['titulo']) ?>" placeholder="Cuidamos de tu Salud" required>
                </div>
                <div class="campo">
                    <label for="slideTexto">Texto</label>
                    <textarea id="slideTexto" name="texto" minlength="10" maxlength="255" required placeholder="Atención médica integral con tecnología avanzada..."><?= e($form['texto']) ?></textarea>
                </div>
                <div class="campo">
                    <label for="slideBoton">Texto del botón</label>
                    <input id="slideBoton" name="boton_texto" type="text" maxlength="30" value="<?= e($form['boton_texto']) ?>" placeholder="Agendar Cita">
                </div>
                <div class="campo">
                    <label for="slideEnlace">Enlace</label>
                    <input id="slideEnlace" name="enlace" type="text" maxlength="120" value="<?= e($form['enlace']) ?>" placeholder="#servicios">
                </div>
                <div class="campo">
                    <label for="slideImagen">Imagen (JPG, PNG o WEBP, máximo 5 MB)</label>
                    <input id="slideImagen" name="imagen" type="file" accept="image/jpeg,image/png,image/webp">
                    <?php if ($form['imagen_ruta'] !== ''): ?>
                        <small style="color:var(--suave)">Imagen actual: <?= e($form['imagen_ruta']) ?>. Si no eliges otra, se conserva.</small>
                    <?php endif; ?>
                </div>
                <div style="display:flex;gap:16px">
                    <div class="campo" style="flex:1">
                        <label for="slideColor">Color de fondo</label>
                        <input id="slideColor" name="color_fondo" type="color" value="<?= e($form['color_fondo']) ?>" style="height:44px;padding:4px">
                    </div>
                    <div class="campo" style="flex:1">
                        <label for="slideOrden">Orden</label>
                        <input id="slideOrden" name="orden" type="number" min="1" value="<?= (int) $form['orden'] ?>">
                    </div>
                </div>
                <label style="display:flex;align-items:center;gap:8px;font-size:14px;color:var(--suave);margin-bottom:8px">
                    <input name="activo" type="checkbox" <?= !empty($form['activo']) ? 'checked' : '' ?>>
                    Mostrar en el carrusel
                </label>

                <div class="pie">
                    <a class="btn btn-o" href="hero.php">Cancelar</a>
                    <button type="submit" class="btn btn-p"><?= $editar ? 'Guardar cambios' : 'Guardar' ?></button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($eliminar): ?>
        <div class="modal-backdrop" id="modalEliminar" role="dialog" aria-modal="true" aria-labelledby="modalEliminarTitulo">
            <div class="mc" style="max-width:420px">
                <h3 id="modalEliminarTitulo">Eliminar imagen del hero</h3>
                <p style="color:var(--suave)">
                    ¿Seguro que quieres eliminar <strong>"<?= e($eliminar['titulo']) ?>"</strong> del carrusel?
                    No se puede deshacer.
                </p>
                <form method="post" action="hero.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id_slide" value="<?= (int) $eliminar['id_slide'] ?>">
                    <div class="pie">
                        <a class="btn btn-o" href="hero.php">Cancelar</a>
                        <button type="submit" class="btn btn-r">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</body>
</html>
