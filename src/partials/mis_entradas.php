<?php
/**
 * Mis entradas (portal.php?action=mis_entradas, solo con sesión). Issue #19.
 * La tabla llega vacía y la rellena js/mis_entradas.js con los datos de
 * api/mis_entradas.php (Tema 4: fetch + DOM), igual que el listado de clientes.
 *
 * - El párrafo #estado-entradas (aria-live) anuncia "Cargando...", el resumen,
 *   la lista vacía o el error, también a los lectores de pantalla.
 * - La tabla está oculta (hidden) hasta que hay datos que mostrar.
 *
 * @author Iker (persona C)
 */
?>
<section class="mis-entradas" aria-labelledby="titulo-mis-entradas">
    <h2 id="titulo-mis-entradas">Mis entradas</h2>

    <p><button type="button" id="actualizar-entradas">Actualizar lista</button></p>
    <p id="estado-entradas" role="status" aria-live="polite">Cargando tus entradas...</p>

    <table id="tabla-entradas" hidden>
        <caption>Entradas que has comprado, de la fecha más lejana a la más antigua</caption>
        <thead>
            <tr>
                <th scope="col">Acto</th>
                <th scope="col">Fecha</th>
                <th scope="col">Lugar</th>
                <th scope="col">Entradas</th>
                <th scope="col">Total</th>
                <th scope="col">Comprada el</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</section>
