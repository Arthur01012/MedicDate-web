<?php
$title    = 'Consejos de salud y noticias | MedicDate';
$pagina   = 'consejos';
$rutaBase = '../../';
require __DIR__ . '/../../includes/head.php';
?>
<link href="../../styles/consejos.css" rel="stylesheet">
<?php require __DIR__ . '/../../includes/header.php'; ?>

<main class="flex-grow-1">
    <section class="consejos-banda">
        <div class="contenedor">
            <h1 id="cabeceraTituloConsejos">Consejos de salud y noticias</h1>
            <p id="cabeceraSubtituloConsejos">Información útil para cuidarte y novedades del centro.</p>
        </div>
    </section>

    <!-- Vista de listado con filtro por tipo -->
    <section class="contenedor py-5" id="seccionListaConsejos">
        <div class="consejos-filtros" role="group" aria-label="Filtrar por tipo">
            <button type="button" class="consejos-fbtn on" data-filtro-tipo="Todos">Todos</button>
            <button type="button" class="consejos-fbtn" data-filtro-tipo="Consejo">Consejos</button>
            <button type="button" class="consejos-fbtn" data-filtro-tipo="Noticia">Noticias</button>
        </div>

        <div class="consejos-grid" id="gridConsejosPublicos"></div>
        <p class="consejos-vacio d-none" id="vacioConsejosPublicos">No hay publicaciones.</p>
    </section>

    <!-- Vista de detalle de consejo o noticia -->
    <section class="contenedor py-5 d-none" id="seccionDetalleConsejo">
        <a class="consejo-volver" href="consejos.php" id="btnVolverConsejos">← Consejos y noticias</a>
        <div class="consejo-articulo" id="cuerpoDetalleConsejo"></div>
    </section>
</main>

<script src="../../service/api_config.js"></script>
<script src="../../service/consejos_service.js"></script>
<script src="../../scripts/public/consejos.js"></script>
<?php require __DIR__ . '/../../includes/pie_esp.php'; ?>
