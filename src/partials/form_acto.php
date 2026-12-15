<?php
/**
 * Formulario de alta y modificación de actos (portal.php?action=form_acto). Issue #10.
 * Como form_acti.php y form_update.php de B3, pero un solo formulario para las dos cosas:
 *   - Sin id: alta de un acto nuevo (campos vacíos).
 *   - Con id: modificación (campos rellenos con los datos del acto).
 * Envía los datos por POST a portal.php?action=guardar_acto (actos.php).
 *
 * Variables que prepara actos.php antes de incluir este fichero:
 *   $acto     -> array con id (null en el alta), titulo, descripcion, fecha (AAAA-MM-DD),
 *                hora (HH:MM), lugar, precio, aforo e imagen (ruta actual o null)
 *   $vendidas -> entradas ya vendidas del acto (0 en el alta): el aforo no puede ser menor
 *
 * - enctype="multipart/form-data" porque se sube un fichero (la imagen), como en B3.
 * - Atributos HTML (required, maxlength, min, step, accept) para validar aunque no haya
 *   JavaScript (Tema 1). js/actos.js valida con eventos del DOM (Tema 3) y escribe el
 *   mensaje en el <span class="error-campo"> de cada campo. actos.php lo vuelve a validar.
 * - Todo lo que viene de la BD o del usuario se escapa con htmlspecialchars (Tema 2).
 * - <canvas id="vista-imagen">: vista previa de la imagen antes de enviar el formulario
 *   (B4 Pas 4). Solo se ve en el navegador: al servidor se sube el fichero original.
 *
 * @author Jeremy (persona B)
 */

$es_modificacion = ($acto["id"] !== null);

// Fecha mínima del calendario: hoy. Si se modifica un acto que ya pasó, su fecha
// (si no, el navegador no dejaría guardar sin cambiarla). Las fechas "AAAA-MM-DD"
// se pueden comparar como texto.
$fecha_minima = date("Y-m-d");
$fecha_guardada = substr($acto["fecha_hora"], 0, 10);   // "" en el alta
if ($es_modificacion && $fecha_guardada < $fecha_minima) {
    $fecha_minima = $fecha_guardada;
}
?>
<section class="form-acto" aria-labelledby="titulo-form-acto">
<?php if ($es_modificacion) { ?>
    <h2 id="titulo-form-acto">Modificar acto: <?php print(htmlspecialchars($acto["titulo"])); ?></h2>
<?php } else { ?>
    <h2 id="titulo-form-acto">Nuevo acto</h2>
<?php } ?>
    <p>Los campos marcados con * son obligatorios.</p>

    <form id="form_acto" action="portal.php?action=guardar_acto" method="POST"
          enctype="multipart/form-data">
<?php if ($es_modificacion) { ?>
        <!-- Qué acto se modifica: actos.php lo usa en el UPDATE ... WHERE id = ? -->
        <input type="hidden" name="id" value="<?php print((int) $acto["id"]); ?>">
<?php } ?>
        <p>
            <label for="titulo">Título *</label>
            <input type="text" id="titulo" name="titulo" required maxlength="150"
                   aria-describedby="error-titulo"
                   value="<?php print(htmlspecialchars($acto["titulo"])); ?>">
            <span class="error-campo" id="error-titulo" aria-live="polite"></span>
        </p>
        <p>
            <label for="descripcion">Descripción *</label>
            <textarea id="descripcion" name="descripcion" required rows="4"
                      aria-describedby="error-descripcion"><?php
                print(htmlspecialchars($acto["descripcion"])); ?></textarea>
            <span class="error-campo" id="error-descripcion" aria-live="polite"></span>
        </p>
        <p>
            <label for="fecha">Fecha *</label>
            <!-- data-guardada: fecha y hora que ya tenía el acto ("" en el alta). js/actos.js
                 la usa para permitir dejarla igual al modificar (la misma regla que actos.php) -->
            <input type="date" id="fecha" name="fecha" required min="<?php print($fecha_minima); ?>"
                   data-guardada="<?php print(htmlspecialchars(substr($acto["fecha_hora"], 0, 16))); ?>"
                   aria-describedby="error-fecha"
                   value="<?php print(htmlspecialchars($acto["fecha"])); ?>">
            <span class="error-campo" id="error-fecha" aria-live="polite"></span>
        </p>
        <p>
            <label for="hora">Hora *</label>
            <input type="time" id="hora" name="hora" required
                   aria-describedby="error-hora"
                   value="<?php print(htmlspecialchars($acto["hora"])); ?>">
            <span class="error-campo" id="error-hora" aria-live="polite"></span>
        </p>
        <p>
            <label for="lugar">Lugar *</label>
            <input type="text" id="lugar" name="lugar" required maxlength="150"
                   aria-describedby="error-lugar"
                   value="<?php print(htmlspecialchars($acto["lugar"])); ?>">
            <span class="error-campo" id="error-lugar" aria-live="polite"></span>
        </p>
        <p>
            <label for="precio">Precio (€) *</label>
            <input type="number" id="precio" name="precio" required min="0" max="9999.99" step="0.01"
                   aria-describedby="ayuda-precio error-precio"
                   value="<?php print(htmlspecialchars($acto["precio"])); ?>">
            <small id="ayuda-precio">0 si la entrada es libre</small>
            <span class="error-campo" id="error-precio" aria-live="polite"></span>
        </p>
        <p>
            <label for="aforo">Aforo *</label>
            <input type="number" id="aforo" name="aforo" required step="1"
                   min="<?php print(max(1, $vendidas)); ?>"
                   aria-describedby="ayuda-aforo error-aforo"
                   value="<?php print(htmlspecialchars($acto["aforo"])); ?>">
<?php if ($vendidas > 0) { ?>
            <small id="ayuda-aforo">Ya hay <?php print($vendidas); ?> entradas vendidas: el aforo no puede ser menor</small>
<?php } else { ?>
            <small id="ayuda-aforo">Número de plazas (1 o más)</small>
<?php } ?>
            <span class="error-campo" id="error-aforo" aria-live="polite"></span>
        </p>
        <p>
            <label for="imagen">Imagen *</label>
<?php if ($acto["imagen"] !== null) { ?>
            <!-- Modificación con imagen: si no se elige otra, se conserva la actual -->
            <input type="file" id="imagen" name="imagen" accept="image/png, image/jpeg"
                   aria-describedby="ayuda-imagen error-imagen">
            <small id="ayuda-imagen">PNG o JPEG, máximo 2 MB. Déjalo vacío para conservar la actual</small>
<?php } else { ?>
            <input type="file" id="imagen" name="imagen" accept="image/png, image/jpeg" required
                   aria-describedby="ayuda-imagen error-imagen">
            <small id="ayuda-imagen">PNG o JPEG, máximo 2 MB</small>
<?php } ?>
            <span class="error-campo" id="error-imagen" aria-live="polite"></span>
            <!-- Vista previa de la imagen (B4 Pas 4): la dibuja js/actos.js. data-actual es la
                 imagen que ya tiene el acto (vacío en el alta). role="img" + aria-label: el
                 lector de pantalla lo anuncia como una imagen y js/actos.js cambia el texto.
                 El texto y el canvas empiezan ocultos (hidden) y js/actos.js solo los muestra
                 cuando hay una imagen dibujada: así un recuadro vacío no ocupa sitio.
                 Es un <small> y no un <label>: <label> es solo para campos del formulario. -->
            <small id="texto-vista-previa" hidden>Vista previa:</small>
            <canvas id="vista-imagen" width="320" height="180" role="img" hidden
                    aria-label="Todavía no se ha elegido ninguna imagen"
                    data-actual="<?php print(htmlspecialchars($acto["imagen"] ?? "")); ?>">
                Vista previa de la imagen del acto
            </canvas>
        </p>
        <p class="botones">
            <input type="submit" value="<?php print($es_modificacion ? "Guardar cambios" : "Crear acto"); ?>">
            <input type="reset" value="Deshacer">
            <!-- Para no tener que subir al menú: un enlace normal (funciona sin JavaScript) -->
            <a href="portal.php?action=listado_actos" class="boton-secundario">Volver a los actos</a>
        </p>
    </form>
</section>
