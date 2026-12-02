/**
 * Lógica de interfaz exclusiva para Administración de Consejos y Noticias (PHP-First).
 * Solo maneja vista previa local de imagen, validación visual de fechas y cierre con Escape.
 */
(function initAdminConsejosUi() {
  'use strict';

  const inputImagen = document.getElementById('pubImagen');
  const previewWrap = document.getElementById('previewImagenWrap');
  const previewImg = document.getElementById('previewImagen');
  const inputPub = document.getElementById('pubFecha');
  const inputBaja = document.getElementById('pubFechaBaja');
  const avisoFechas = document.getElementById('avisoFechasPub');
  const formPub = document.getElementById('formPublicacion');

  if (inputImagen && previewWrap && previewImg) {
    inputImagen.addEventListener('change', function () {
      const archivo = inputImagen.files && inputImagen.files[0];
      if (!archivo) {
        return;
      }
      const lector = new FileReader();
      lector.onload = function (ev) {
        if (ev.target && typeof ev.target.result === 'string') {
          previewImg.src = ev.target.result;
          previewWrap.classList.remove('oculto');
        }
      };
      lector.readAsDataURL(archivo);
    });
  }

  function validarFechas() {
    if (!inputPub || !inputBaja || !avisoFechas) return true;
    const fPub = inputPub.value;
    const fBaja = inputBaja.value;
    if (fPub && fBaja && fBaja <= fPub) {
      avisoFechas.textContent = 'La fecha de baja debe ser posterior a la fecha de publicación.';
      avisoFechas.classList.remove('oculto');
      return false;
    }
    avisoFechas.textContent = '';
    avisoFechas.classList.add('oculto');
    return true;
  }

  if (inputPub) inputPub.addEventListener('change', validarFechas);
  if (inputBaja) inputBaja.addEventListener('change', validarFechas);

  if (formPub) {
    formPub.addEventListener('submit', function (ev) {
      if (!validarFechas()) {
        ev.preventDefault();
      }
    });
  }

  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && window.location.hash) {
      window.location.href = 'consejos.php';
    }
  });
})();
