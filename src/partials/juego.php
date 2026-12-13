<?php
/**
 * Descripción: Página del juego "Caza la entrada" (Canvas)
 *
 * @author Paco
 */
?>
<section class="juego">
    <h2>Caza la entrada</h2>
    <p>Tienes 10 clics. Cada vez que hagas clic dentro de la entrada sumas un punto.
        Aciertes o falles, la entrada cambia de sitio.</p>

    <canvas id="lienzo-juego" width="400" height="300">
        Tu navegador no permite jugar en un canvas.
    </canvas>

    <p>
        <label for="puntuacion">Puntuación</label>
        <input type="text" id="puntuacion" name="puntuacion" readonly>
    </p>
    <p>
        <button type="button" id="reiniciar-juego">Jugar otra vez</button>
    </p>
</section>
