<?php
/**
 * Pie común de todas las páginas. Cierra <body> y <html>.
 * Los enlaces a Qui som y Cookies se añaden cuando existan esas páginas.
 *
 * @author Juan (persona A)
 */
?>
    <footer>
        <p>Portal de actos culturales · EI1042 Tecnologías y Aplicaciones Web · UJI ·
            <time datetime="<?php print(date('Y')); ?>"><?php print(date('Y')); ?></time></p>
        <p><a href="portal.php?action=politica_legal">Política legal</a></p>
	<p><a href="portal.php?action=cookies">Política de cookies</a></p>
    </footer>
    <aside id="aviso-cookies" class="aviso-cookies" style="display: none">
        <p>Este portal usa cookies para mantener tu sesión. <a href="portal.php?action=cookies">Más información</a></p>
        <button type="button" id="aceptar-cookies">Aceptar</button>
    </aside>
</body>

</html>
