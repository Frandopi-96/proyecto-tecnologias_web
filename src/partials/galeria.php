<?php
/**
 * Descripción: Galería con imágenes del WordPress que cambian asíncronamente
 *
 * @author Paco (persona D)
 */
?>
<section class="galeria">
    <h2>Galería</h2>
    <p id="mensaje-galeria">Cargando imágenes...</p>

    <figure id="figura-galeria" style="display: none">
        <img id="imagen-galeria" src="media/home/generico.svg" alt="">
        <figcaption id="pie-galeria"></figcaption>
    </figure>

    <p class="galeria-controles">
        <button type="button" id="galeria-anterior">Anterior</button>
        <button type="button" id="galeria-pausa">Pausa</button>
        <button type="button" id="galeria-siguiente">Siguiente</button>
    </p>
</section>
