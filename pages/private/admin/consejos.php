<?php
$rolesPermitidos = ['administrador'];
require __DIR__ . '/../../../includes/guardia.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MedicDate | Consejos y noticias</title>
  <link rel="stylesheet" href="../../../styles/panel_privado.css">
</head>
<body>
  <div class="priv">
    <div id="slotLateral"></div>

    <div class="pc">
      <div class="bar">
        <h1>Consejos y noticias</h1>
        <div class="u">
          <a style="display:flex;align-items:center;gap:10px;text-decoration:none;color:inherit" href="./cuenta.php">
            <span class="av" id="topbarAvatar">AD</span>
            <span id="topbarUsuario">Administrador</span>
          </a>
          <a class="btn btn-o btn-s" href="../../../index.php">Ver portal</a>
          <button type="button" class="btn btn-o btn-s" id="btnCerrarSesion">Cerrar sesión</button>
        </div>
      </div>

      <div class="panel">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;gap:12px;flex-wrap:wrap">
          <b id="contadorPublicaciones">0 registros</b>
          <button type="button" class="btn btn-p btn-s" id="btnAgregarPublicacion">+ Agregar publicación</button>
        </div>

        <div class="tw">
          <table>
            <thead>
              <tr>
                <th>Tipo</th>
                <th>Título</th>
                <th>Fecha</th>
                <th>Estado</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="tbodyConsejos"></tbody>
          </table>
          <div id="estadoVacioConsejos" class="vacio oculto">Todavía no hay registros. Agrega el primero.</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: Agregar / Editar publicación -->
  <div class="modal-backdrop" id="modalFormularioConsejo" role="dialog" aria-modal="true" aria-labelledby="tituloModalConsejo">
    <div class="mc">
      <h3 id="tituloModalConsejo">Agregar publicación</h3>
      <div class="err" id="errorModalConsejo" style="display:none"></div>

      <form id="formConsejo" novalidate>
        <input type="hidden" id="f_id_contenido" value="0">

        <div class="campo">
          <label for="f_tipo">Tipo *</label>
          <select id="f_tipo">
            <option value="">Selecciona…</option>
            <option value="Consejo">Consejo de salud</option>
            <option value="Noticia">Noticia</option>
          </select>
        </div>

        <div class="campo">
          <label for="f_titulo">Título *</label>
          <input id="f_titulo" type="text" maxlength="200">
        </div>

        <div class="campo">
          <label for="f_resumen">Resumen *</label>
          <input id="f_resumen" type="text" maxlength="300">
        </div>

        <div class="campo">
          <label for="f_contenido">Contenido *</label>
          <textarea id="f_contenido"></textarea>
        </div>

        <div class="campo">
          <label for="f_fecha">Fecha *</label>
          <input id="f_fecha" type="date">
        </div>

        <div class="campo" style="flex-direction:row;align-items:center;gap:10px">
          <input id="f_publicada" type="checkbox" style="width:20px;height:20px" checked>
          <label for="f_publicada" style="margin:0;color:var(--texto);font-weight:400">Publicada en el portal</label>
        </div>

        <div class="pie">
          <button type="button" class="btn btn-o" id="btnCancelarModalConsejo">Cancelar</button>
          <button type="submit" class="btn btn-p" id="btnGuardarModalConsejo">Guardar</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal: Confirmar eliminación -->
  <div class="modal-backdrop" id="modalEliminarConsejo" role="dialog" aria-modal="true" aria-labelledby="tituloEliminarConsejo">
    <div class="mc">
      <h3 id="tituloEliminarConsejo">¿Eliminar publicación?</h3>
      <p style="margin:0 0 16px">Se eliminará <b id="nombreEliminarConsejo"></b>. Esta acción no se puede deshacer.</p>
      <div class="pie">
        <button type="button" class="btn btn-o" id="btnCancelarEliminarConsejo">Cancelar</button>
        <button type="button" class="btn btn-r" id="btnConfirmarEliminarConsejo">Eliminar</button>
      </div>
    </div>
  </div>

  <div id="toast"></div>

  <script src="../../../service/api_config.js"></script>
  <script src="../../../service/consejos_service.js"></script>
  <script src="../../../scripts/common/ui_common.js"></script>
  <script src="../../../scripts/admin/consejos.js"></script>
</body>
</html>
