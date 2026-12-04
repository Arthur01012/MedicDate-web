<?php
/** Vista compartida de "Mi perfil" / "Mi cuenta": tres pestañas. Usa las variables de perfil_logica.php */
$urlPerfil = escaparHtml($paginaPerfil);
?>
      <?php if ($mensaje !== ''): ?>
        <div class="panel" style="background:#CDE9D6;color:#0B3D22"><?= escaparHtml($mensaje) ?></div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="panel" style="background:#F6D5D2;color:#5F130E"><?= escaparHtml($error) ?></div>
      <?php endif; ?>

      <div class="filtro">
        <a class="fbtn <?= $tab === 'datos' ? 'on' : '' ?>" href="<?= $urlPerfil ?>?tab=datos">Datos personales</a>
        <a class="fbtn <?= $tab === 'clave' ? 'on' : '' ?>" href="<?= $urlPerfil ?>?tab=clave">Contraseña</a>
        <a class="fbtn <?= $tab === 'pregunta' ? 'on' : '' ?>" href="<?= $urlPerfil ?>?tab=pregunta">Pregunta secreta</a>
      </div>

      <?php if ($tab === 'datos'): ?>
        <div class="panel">
          <div class="kv">
            <b>Correo de acceso</b><span><?= escaparHtml($correoCuenta) ?></span>
            <b>Perfil</b><span><?= escaparHtml((string) $etiquetaRol) ?></span>
          </div>
        </div>

        <div class="panel">
          <h3 style="font-size:18px;margin-bottom:16px">Datos personales</h3>
          <form method="post" action="<?= $urlPerfil ?>?tab=datos">
            <input type="hidden" name="csrf_token" value="<?= escaparHtml($csrf) ?>">
            <input type="hidden" name="accion" value="datos">
            <div class="form-grid-2">
              <div class="campo">
                <label for="datNombres">Nombre(s)</label>
                <input id="datNombres" name="nombres" type="text" minlength="2" maxlength="80" value="<?= escaparHtml((string) ($datos['nombres'] ?? '')) ?>" required>
              </div>
              <div class="campo">
                <label for="datPaterno">Apellido paterno</label>
                <input id="datPaterno" name="apellido_paterno" type="text" maxlength="80" value="<?= escaparHtml((string) ($datos['apellido_paterno'] ?? '')) ?>" required>
              </div>
            </div>
            <div class="form-grid-2">
              <div class="campo">
                <label for="datMaterno">Apellido materno</label>
                <input id="datMaterno" name="apellido_materno" type="text" maxlength="80" value="<?= escaparHtml((string) ($datos['apellido_materno'] ?? '')) ?>">
              </div>
              <div class="campo">
                <label for="datCorreo">Correo de contacto</label>
                <input id="datCorreo" name="correo_contacto" type="email" maxlength="120" value="<?= escaparHtml((string) ($datos['correo_contacto'] ?? '')) ?>">
              </div>
            </div>
            <div class="form-grid-2">
              <div class="campo">
                <label for="datTel1">Teléfono principal</label>
                <input id="datTel1" name="telefono_principal" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" placeholder="10 dígitos" value="<?= escaparHtml((string) ($datos['telefono_principal'] ?? '')) ?>">
              </div>
              <div class="campo">
                <label for="datTel2">Teléfono secundario</label>
                <input id="datTel2" name="telefono_secundario" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" placeholder="10 dígitos" value="<?= escaparHtml((string) ($datos['telefono_secundario'] ?? '')) ?>">
              </div>
            </div>
            <button type="submit" class="btn btn-p">Guardar datos</button>
          </form>
        </div>
      <?php endif; ?>

      <?php if ($tab === 'clave'): ?>
        <div class="panel">
          <h3 style="font-size:18px;margin-bottom:16px">Cambiar contraseña</h3>
          <form method="post" action="<?= $urlPerfil ?>?tab=clave">
            <input type="hidden" name="csrf_token" value="<?= escaparHtml($csrf) ?>">
            <input type="hidden" name="accion" value="clave">
            <div class="campo">
              <label for="claveActual">Contraseña actual</label>
              <div class="campo-clave">
                <input id="claveActual" name="clave_actual" type="password" autocomplete="current-password" required>
                <button class="boton-ojo js-ver-clave" type="button" data-clave="claveActual" aria-pressed="false" aria-controls="claveActual" aria-label="Mostrar contraseña">
                  <svg class="ojo-ver" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="ojo-ocultar" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </button>
              </div>
            </div>
            <div class="campo">
              <label for="claveNueva">Contraseña nueva (mínimo 8 caracteres)</label>
              <div class="campo-clave">
                <input id="claveNueva" name="clave_nueva" type="password" minlength="8" autocomplete="new-password" required>
                <button class="boton-ojo js-ver-clave" type="button" data-clave="claveNueva" aria-pressed="false" aria-controls="claveNueva" aria-label="Mostrar contraseña">
                  <svg class="ojo-ver" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="ojo-ocultar" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </button>
              </div>
            </div>
            <div class="campo">
              <label for="claveRepetir">Repite la contraseña nueva</label>
              <div class="campo-clave">
                <input id="claveRepetir" name="clave_repetir" type="password" minlength="8" autocomplete="new-password" required>
                <button class="boton-ojo js-ver-clave" type="button" data-clave="claveRepetir" aria-pressed="false" aria-controls="claveRepetir" aria-label="Mostrar contraseña">
                  <svg class="ojo-ver" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="ojo-ocultar" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </button>
              </div>
            </div>
            <button type="submit" class="btn btn-p">Guardar contraseña</button>
          </form>
        </div>
      <?php endif; ?>

      <?php if ($tab === 'pregunta'): ?>
        <div class="panel">
          <h3 style="font-size:18px;margin-bottom:16px">Pregunta secreta</h3>
          <p style="margin:0 0 16px;color:var(--suave)">Se usa para recuperar tu acceso si olvidas tu contraseña. Para cambiarla, confirma tu contraseña actual.</p>
          <form method="post" action="<?= $urlPerfil ?>?tab=pregunta">
            <input type="hidden" name="csrf_token" value="<?= escaparHtml($csrf) ?>">
            <input type="hidden" name="accion" value="pregunta">
            <div class="campo">
              <label for="claveActualPregunta">Contraseña actual</label>
              <div class="campo-clave">
                <input id="claveActualPregunta" name="clave_actual" type="password" autocomplete="current-password" required>
                <button class="boton-ojo js-ver-clave" type="button" data-clave="claveActualPregunta" aria-pressed="false" aria-controls="claveActualPregunta" aria-label="Mostrar contraseña">
                  <svg class="ojo-ver" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="ojo-ocultar" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </button>
              </div>
            </div>
            <div class="campo">
              <label for="preguntaSecreta">Pregunta secreta</label>
              <select id="preguntaSecreta" name="id_pregunta">
                <?php foreach ($preguntas as $pregunta): ?>
                  <option value="<?= (int) $pregunta['id_pregunta_secreta'] ?>" <?= $pregunta['id_pregunta_secreta'] == $preguntaActual ? 'selected' : '' ?>>
                    <?= escaparHtml($pregunta['texto']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="campo">
              <label for="respuestaSecreta">Respuesta nueva</label>
              <input id="respuestaSecreta" name="respuesta" type="text" autocomplete="off" required>
            </div>
            <button type="submit" class="btn btn-p">Guardar pregunta secreta</button>
          </form>
        </div>
      <?php endif; ?>

      <script src="../../../scripts/common/ver_clave.js"></script>
