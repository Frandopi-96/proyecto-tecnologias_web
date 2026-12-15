<?php
/**
 * Aside del portal, en todas las páginas: el tiempo en Castelló y las noticias del WordPress.
 * Issue #23 (Tema 4: API REST). portal.php lo incluye DESPUÉS de </main>: así va en la
 * columna derecha del <body> (estilos de aside.noticias en css/estilo.css).
 *
 * - Tiempo: js/tiempo.js escribe la temperatura actual en #dato-tiempo (API pública de
 *   Open-Meteo). Su licencia (CC BY 4.0) pide citar la fuente: "Datos: Open-Meteo.com".
 * - Noticias: la lista llega vacía y la rellena js/noticias.js con las 3 últimas entradas
 *   del WordPress (fetch a su API REST).
 * Los párrafos de estado llevan aria-live: "Cargando..." y los errores también llegan a
 * los lectores de pantalla.
 *
 * El WordPress está en htdocs/EI1036_42/wordpress, dos carpetas por encima de src/:
 * la ruta relativa ../../wordpress/ funciona sea cual sea la raíz de Apache.
 *
 * @author Iker (persona C)
 */
?>
<aside class="noticias" aria-label="El tiempo y noticias">
    <section class="tiempo" aria-labelledby="titulo-tiempo">
        <h2 id="titulo-tiempo">El tiempo en Castelló</h2>
        <p id="dato-tiempo" role="status" aria-live="polite">Consultando el tiempo...</p>
        <p class="fuente-tiempo">Datos: <a href="https://open-meteo.com/">Open-Meteo.com</a></p>
    </section>

    <section aria-labelledby="titulo-noticias">
        <h2 id="titulo-noticias">Noticias</h2>
        <p id="estado-noticias" role="status" aria-live="polite">Cargando noticias...</p>
        <ul id="lista-noticias" hidden></ul>
        <p class="todas-noticias"><a href="../../wordpress/">Ver todas las noticias</a></p>
    </section>
</aside>
