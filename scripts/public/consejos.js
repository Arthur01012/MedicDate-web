/**
 * Lógica ligera de interfaz para la página pública de Consejos y Noticias (PHP-First).
 * Maneja fallback visual si una imagen de portada no está disponible localmente.
 */
(function initPublicConsejosUi() {
  'use strict';

  const imagenes = document.querySelectorAll('.consejo-img, .consejo-img-detalle');
  imagenes.forEach(function (img) {
    img.addEventListener('error', function () {
      img.style.display = 'none';
    });
  });
})();
