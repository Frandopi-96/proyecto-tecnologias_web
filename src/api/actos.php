<?php
/**
 * API: listado de actos para todos (con o sin sesión). Issue #12 (Tema 4: petición asíncrona).
 *
 * Petición: GET api/actos.php (la hace js/listado_actos.js con fetch).
 * Respuesta 200: [{"id": 1, "titulo": "...", "descripcion": "...",
 *                  "fecha": "19 de diciembre de 2026, 19:00 h", "fecha_iso": "2026-12-19T19:00",
 *                  "lugar": "...", "precio": "15,00 €", "libres": 400,
 *                  "imagen": "media/actos/1.jpg", "celebrado": false}, ...]
 * Error 500 (con {"error": "..."}) si falla la base de datos.
 *
 * - Orden: primero los actos que aún no se han celebrado, del más cercano al más lejano;
 *   después los ya celebrados. (fecha < NOW()) vale 0 para los próximos y 1 para los
 *   pasados, así que ORDER BY por esa expresión los separa en dos grupos.
 * - Plazas libres = aforo - entradas vendidas (SUM(cantidad) de portal_entradas, como en
 *   compra.php). COALESCE pone 0 cuando un acto todavía no tiene ninguna entrada.
 * - La fecha y el precio se preparan aquí, con el mismo formato que la portada
 *   (partials/home.php): el JavaScript solo los pinta.
 * - No se envía nada privado (ni compradores ni firmas): por eso no hace falta sesión.
 *
 * @author Jeremy (persona B)
 */

$es_api = true;   // si falla la conexión, conexion.php también responde en JSON
require_once(dirname(__FILE__) . "/../includedb/sesion.php");
require_once(dirname(__FILE__) . "/../includedb/conexion.php");

header("Content-Type: application/json; charset=UTF-8");

try {
    $consulta = $pdo->prepare("SELECT a.id, a.titulo, a.descripcion, a.fecha, a.lugar, a.precio, a.imagen,
                                      a.aforo - (SELECT COALESCE(SUM(e.cantidad), 0)
                                                 FROM portal_entradas e WHERE e.acto_id = a.id) AS libres
                               FROM portal_actos a
                               ORDER BY (a.fecha < NOW()), a.fecha");
    $consulta->execute();
    $filas = $consulta->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // No se muestra $e->getMessage(): puede tener datos de la BD (como en conexion.php)
    http_response_code(500);
    echo json_encode(["error" => "No se han podido leer los actos"]);
    exit;
}

$meses = ["enero", "febrero", "marzo", "abril", "mayo", "junio", "julio",
          "agosto", "septiembre", "octubre", "noviembre", "diciembre"];
$ahora = time();
$actos = [];
foreach ($filas as $fila) {
    $momento = strtotime($fila["fecha"]);

    array_push($actos, [
        "id"          => (int) $fila["id"],
        "titulo"      => $fila["titulo"],
        "descripcion" => $fila["descripcion"],
        "fecha"       => date("j", $momento) . " de " . $meses[date("n", $momento) - 1]
                         . " de " . date("Y, H:i", $momento) . " h",
        "fecha_iso"   => date("Y-m-d\TH:i", $momento),   // para el atributo datetime de <time>
        "lugar"       => $fila["lugar"],
        "precio"      => $fila["precio"] > 0
                         ? number_format($fila["precio"], 2, ",", ".") . " €"
                         : "Entrada libre",
        "libres"      => max(0, (int) $fila["libres"]),
        // Sin imagen propia (algunos actos de ejemplo) se usa la genérica, como en la portada
        "imagen"      => $fila["imagen"] ? $fila["imagen"] : "media/home/generico.svg",
        "celebrado"   => $momento < $ahora,
    ]);
}

echo json_encode($actos);
