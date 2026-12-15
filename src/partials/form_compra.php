<?php
/**
 * Formulario de compra de entradas con firma (portal.php?action=form_compra).
 * Issues #18 y #35. Envía los datos por POST a portal.php?action=comprar (compra.php).
 *
 * - Desplegable con los actos a la venta ($actos, lo prepara compra.php): título,
 *   fecha, lugar, precio y plazas libres. Los agotados salen desactivados.
 *   Con ?acto=<id> el acto ya sale elegido (para el enlace "Comprar" del listado de actos).
 * - Atributos HTML (required, min, max) para validar aunque no haya JavaScript (Tema 1).
 * - js/compra.js valida con eventos del DOM, calcula el total y gestiona la firma
 *   en el <canvas> (B4); al enviar, la firma va en el campo oculto "firma".
 * - Si PHP encuentra errores, se vuelve a mostrar con el acto y la cantidad escritos,
 *   escapados con htmlspecialchars (Tema 2). La firma hay que repetirla.
 * - Enlace «Volver a los actos» (clase .boton-secundario de estilo.css) junto a «Comprar»,
 *   para volver al listado sin subir al menú (lo añadió Jeremy, persona B).
 *
 * @author Iker (persona C)
 */
?>
<section class="form-compra" aria-labelledby="titulo-compra">
    <h2 id="titulo-compra">Comprar entradas</h2>
<?php if (count($actos) == 0): ?>
    <p>Ahora mismo no hay actos a la venta.</p>
    <p><a href="portal.php?action=listado_actos" class="boton-secundario">Volver a los actos</a></p>
<?php else: ?>
    <p>Los campos marcados con * son obligatorios.</p>
    <form id="form_compra" action="portal.php?action=comprar" method="POST">
        <p>
            <label for="acto">Acto *</label>
            <select id="acto" name="acto" required aria-describedby="error-acto">
                <option value="">Elige un acto</option>
<?php foreach ($actos as $acto):
    $precio = $acto["precio"] > 0 ? number_format($acto["precio"], 2, ",", ".") . " €" : "entrada libre";
    $plazas = $acto["libres"] > 0 ? "" : " (agotado)";
    $texto  = $acto["titulo"] . " · " . date("j/n/Y, H:i", strtotime($acto["fecha"])) . " h · "
            . $acto["lugar"] . " · " . $precio . $plazas;
?>
                <option value="<?php print($acto["id"]); ?>"
                        data-precio="<?php print($acto["precio"]); ?>"
                        data-libres="<?php print($acto["libres"]); ?>"<?php
                    if ($acto["libres"] <= 0) print(" disabled");
                    if ((string) $acto["id"] === (string) $acto_elegido) print(" selected"); ?>><?php
                    print(htmlspecialchars($texto)); ?></option>
<?php endforeach; ?>
            </select>
            <span class="error-campo" id="error-acto" aria-live="polite"></span>
        </p>
        <p>
            <label for="cantidad">Número de entradas *</label>
            <input type="number" id="cantidad" name="cantidad" required min="1"
                   max="<?php print(MAX_ENTRADAS); ?>" step="1"
                   aria-describedby="ayuda-cantidad error-cantidad"
                   value="<?php print(htmlspecialchars($_POST["cantidad"] ?? "1")); ?>">
            <small id="ayuda-cantidad">Máximo <?php print(MAX_ENTRADAS); ?> por compra</small>
            <span class="error-campo" id="error-cantidad" aria-live="polite"></span>
        </p>
        <p class="total">
            Total: <output id="total" for="acto cantidad" aria-live="polite">elige un acto</output>
        </p>

        <fieldset class="firma">
            <legend>Firma *</legend>
            <p id="ayuda-firma">Firma con el ratón dentro del recuadro.</p>
            <canvas id="lienzo-firma" width="400" height="150" tabindex="-1"
                    aria-label="Recuadro para firmar con el ratón"
                    aria-describedby="ayuda-firma error-firma">
                Tu navegador no permite firmar en un canvas.
            </canvas>
            <input type="hidden" id="firma" name="firma">
            <p><button type="button" id="limpiar-firma">Borrar firma</button></p>
            <span class="error-campo" id="error-firma" aria-live="polite"></span>
        </fieldset>

        <p class="botones">
            <input type="submit" value="Comprar">
            <!-- Para no tener que subir al menú: un enlace normal (funciona sin JavaScript).
                 Sale siempre, también después de un error o de una compra -->
            <a href="portal.php?action=listado_actos" class="boton-secundario">Volver a los actos</a>
        </p>
    </form>
<?php endif; ?>
</section>
