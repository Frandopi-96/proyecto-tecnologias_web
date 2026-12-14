<?php
/**
 * Aside de noticias del WordPress, en todas las páginas. Issue #23 (Tema 4: API REST).
 * portal.php lo incluye DESPUÉS de </main>: así va en la columna derecha del <body>
 * (estilos de aside.noticias en css/estilo.css).
 *
 * La lista llega vacía y la rellena js/noticias.js con las 3 últimas entradas del
 * WordPress (fetch a su API REST). El párrafo #estado-noticias (aria-live) anuncia
 * "Cargando..." o el error, también a los lectores de pantalla.
 *
 * El WordPress está en htdocs/EI1036_42/wordpress, dos carpetas por encima de src/:
 * la ruta relativa ../../wordpress/ funciona sea cual sea la raíz de Apache.
 *
 * @author Iker (persona C)
 */
?>
<aside class="noticias" aria-labelledby="titulo-noticias">
    <h2 id="titulo-noticias">Noticias</h2>
    <p id="estado-noticias" role="status" aria-live="polite">Cargando noticias...</p>
    <ul id="lista-noticias" hidden></ul>
    <p class="todas-noticias"><a href="../../wordpress/">Ver todas las noticias</a></p>
</aside>
