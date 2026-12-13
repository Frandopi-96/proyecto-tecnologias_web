<?php
/**
 * Listado de actos (portal.php?action=listado_actos, para todos). Issue #12.
 * La lista llega vacía y la rellena js/listado_actos.js con los datos de
 * api/actos.php (Tema 4: fetch + DOM), igual que Mis entradas y el listado de clientes.
 *
 * - data-rol dice al JavaScript quién está viendo la página ("anonimo", "client" o
 *   "gestor") para poner los enlaces Comprar y Modificar (como data-user en el <body>,
 *   B4). Es solo para enseñar o no los enlaces: los permisos los comprueba portal.php.
 * - El párrafo #estado-actos (role="status", aria-live) anuncia "Cargando...", cuántos
 *   actos hay, la lista vacía o el error, también a los lectores de pantalla.
 * - <noscript>: sin JavaScript no se puede cargar la lista, así que se avisa.
 * - Las tarjetas usan las clases .lista-actos y .acto de css/home.css, las mismas que
 *   los destacados de la portada, para que el portal se vea igual en las dos páginas.
 *
 * @author Jeremy (persona B)
 */

$rol = esta_logueado() ? $_SESSION["rol"] : "anonimo";
?>
<section class="listado-actos" aria-labelledby="titulo-listado-actos"
         data-rol="<?php print(htmlspecialchars($rol)); ?>">
    <h2 id="titulo-listado-actos">Actos</h2>

    <p><button type="button" id="actualizar-actos">Actualizar lista</button></p>
    <p id="estado-actos" role="status" aria-live="polite">Cargando los actos...</p>
    <noscript>
        <p>Para ver el listado de actos hace falta tener JavaScript activado.</p>
    </noscript>

    <!-- Aquí js/listado_actos.js añade un <article class="acto"> por cada acto -->
    <div id="lista-actos" class="lista-actos"></div>
</section>
