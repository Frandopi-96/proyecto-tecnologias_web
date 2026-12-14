<?php
/**
 * Descripción: Página del juego "Caza la entrada" (Canvas)
 *
 * @author Paco
 */
?>
<section class="juego">
    <h2>Caza la entrada</h2>
    <p>Tienes 20 segundos. La entrada cambia de sitio cada 2 segundos: dispara sobre ella para sumar puntos.</p>
    <p>Con ratón: haz clic sobre la entrada. Con teclado: mueve la mira con las flechas y dispara con Espacio o Enter.</p>

    <canvas id="lienzo-juego" width="400" height="300" tabindex="0">
        Tu navegador no permite jugar en un canvas.
    </canvas>

    <p class="juego-controles">
        <label for="puntuacion">Puntuación</label>
        <input type="text" id="puntuacion" name="puntuacion" readonly>
    </p>
    <p class="juego-controles">
        <button type="button" id="empezar-juego">Empezar</button>
    </p>
</section>
