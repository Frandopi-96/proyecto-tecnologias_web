<?php
/**
 * API: entradas compradas por el cliente con sesión. Issue #19 (Tema 4: petición asíncrona).
 *
 * Petición: GET api/mis_entradas.php (la hace js/mis_entradas.js con fetch).
 * Respuesta 200: [{"id": 3, "titulo": "...", "fecha": "12/12/2026, 20:00 h",
 *                  "fecha_iso": "2026-12-12T20:00", "lugar": "...", "entradas": 2,
 *                  "total": "24,00 €", "comprada": "28/11/2026", "celebrado": false}, ...]
 * Errores (con {"error": "..."}):
 *   403 si no hay sesión (api_exigir_acceso)
 *   500 si falla la base de datos
 *
 * - Solo se devuelven las entradas de $_SESSION["id"]: el id del cliente sale de la
 *   sesión, nunca de la petición, así nadie puede pedir las entradas de otro.
 * - JOIN con portal_actos para tener el título, la fecha, el lugar y el precio del acto.
 * - Las fechas y el total se preparan aquí con date() y number_format(), con el mismo
 *   formato que el formulario de compra; el JavaScript solo los pinta.
 * - La ruta de la firma no se envía: de momento no se muestra en la tabla.
 *
 * @author Iker (persona C)
 */

$es_api = true;   // si falla la conexión, conexion.php también responde en JSON
require_once(dirname(__FILE__) . "/../includedb/sesion.php");
require_once(dirname(__FILE__) . "/../includedb/conexion.php");

api_exigir_acceso("logueado");   // sin sesión: 403 + {"error": ...} y termina

header("Content-Type: application/json; charset=UTF-8");

try {
    // Primero los actos más lejanos en el tiempo; los ya celebrados quedan al final
    $consulta = $pdo->prepare("SELECT e.id, e.cantidad, e.fecha_compra,
                                      a.titulo, a.fecha, a.lugar, a.precio
                               FROM portal_entradas e
                               JOIN portal_actos a ON a.id = e.acto_id
                               WHERE e.cliente_id = ?
                               ORDER BY a.fecha DESC, e.fecha_compra DESC");
    $consulta->execute([$_SESSION["id"]]);
    $filas = $consulta->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "No se han podido leer tus entradas"]);
    exit;
}

$ahora = time();
$entradas = [];
foreach ($filas as $fila) {
    $fecha_acto = strtotime($fila["fecha"]);
    $total = $fila["precio"] * $fila["cantidad"];

    array_push($entradas, [
        "id"        => (int) $fila["id"],
        "titulo"    => $fila["titulo"],
        "fecha"     => date("j/n/Y, H:i", $fecha_acto) . " h",
        "fecha_iso" => date("Y-m-d\TH:i", $fecha_acto),   // para el atributo datetime de <time>
        "lugar"     => $fila["lugar"],
        "entradas"  => (int) $fila["cantidad"],
        "total"     => $total > 0 ? number_format($total, 2, ",", ".") . " €" : "Entrada libre",
        "comprada"  => date("j/n/Y", strtotime($fila["fecha_compra"])),
        "celebrado" => $fecha_acto < $ahora,
    ]);
}

echo json_encode($entradas);
