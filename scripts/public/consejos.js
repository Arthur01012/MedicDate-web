(function initPublicConsejosUi() {
  'use strict';

  const imagenes = document.querySelectorAll('.consejo-img, .consejo-img-detalle');
  imagenes.forEach(function (img) {
    img.addEventListener('error', function () {
      if (img.classList.contains('consejo-img')) {
        const banda = document.createElement('div');
        banda.className = 'consejo-top ' + (img.getAttribute('data-banda') || 'es-consejo');
        img.replaceWith(banda);
      } else {
        img.style.display = 'none';
      }
    });
  });
})();
