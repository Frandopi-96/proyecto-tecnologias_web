<?php
/**
 * Descripción: Página del juego "Caza la entrada" (Canvas) y formulario para guardar la puntuación
 *
 * @author Paco (persona D)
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
        <button type="button" id="empezar-juego">Empezar</button>
    </p>

    <form id="form-puntuacion" class="juego-controles" action="api/guardar_puntuacion.php" method="post">
        <p>
            <label for="puntuacion">Puntuación</label>
            <input type="text" id="puntuacion" name="puntuacion" readonly>
        </p>
        <p>
            <label for="nombre-jugador">Tu nombre</label>
            <input type="text" id="nombre-jugador" name="nombre" maxlength="30" required>
            <span id="error-nombre" class="error-campo"></span>
        </p>
        <p>
            <button type="submit">Guardar puntuación</button>
        </p>
        <p id="mensaje-puntuacion"></p>
    </form>
</section>

<?php require_once(dirname(__FILE__) . "/ranking.php"); ?>
