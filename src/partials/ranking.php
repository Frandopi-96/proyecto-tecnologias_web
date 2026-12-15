<?php
/**
 * Descripción: Ranking con las 10 mejores partidas del juego (PHP + PDO al cargar la página)
 *
 * @author Paco (persona D)
 */

$ranking = [];
$error_ranking = "";
try {
    $consulta = $pdo->prepare("SELECT nombre, puntos, fecha FROM portal_puntuaciones
                               ORDER BY puntos DESC, fecha ASC LIMIT 10");
    $consulta->execute();
    $ranking = $consulta->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_ranking = "No se ha podido cargar el ranking";
}
?>
<section class="ranking">
    <h2>Ranking</h2>
    <p id="mensaje-ranking"><?php
        if ($error_ranking != "") {
            print($error_ranking);
        } elseif (count($ranking) == 0) {
            print("Todavía no hay puntuaciones. ¡Sé el primero!");
        }
    ?></p>

    <table id="tabla-ranking" <?php if (count($ranking) == 0) { print('style="display: none"'); } ?>>
        <caption>Las 10 mejores partidas</caption>
        <thead>
            <tr>
                <th>Posición</th>
                <th>Nombre</th>
                <th>Puntos</th>
                <th>Fecha</th>
            </tr>
        </thead>
        <tbody>
<?php
foreach ($ranking as $i => $fila) {
    print("<tr>");
    print("<td>" . ($i + 1) . "</td>");
    print("<td>" . htmlspecialchars($fila["nombre"]) . "</td>");
    print("<td>" . $fila["puntos"] . "</td>");
    print("<td>" . $fila["fecha"] . "</td>");
    print("</tr>");
}
?>
        </tbody>
    </table>
</section>
