<?php
/**
 * API: listado de actos para todos (con o sin sesión). Issue #12 (Tema 4: petición asíncrona).
 *
 * Petición: GET api/actos.php (la hace js/listado_actos.js con fetch).
 * Filtros opcionales (issue #13), en la URL: api/actos.php?desde=2027-01-01&hasta=2027-01-31&lugar=teatre
 *   desde, hasta -> AAAA-MM-DD (lo que envía <input type="date">); los dos incluidos
 *   lugar        -> texto: actos cuyo lugar lo contenga (LIKE '%texto%', sin distinguir mayúsculas)
 * Los que no llegan (o llegan vacíos) no filtran. Sin ninguno, salen todos los actos.
 * Respuesta 200: [{"id": 1, "titulo": "...", "descripcion": "...",
 *                  "fecha": "19 de diciembre de 2026, 19:00 h", "fecha_iso": "2026-12-19T19:00",
 *                  "lugar": "...", "precio": "15,00 €", "libres": 400,
 *                  "imagen": "media/actos/1.jpg", "celebrado": false}, ...]
 * Errores (con {"error": "..."}):
 *   400 si una fecha no es válida, si "desde" es posterior a "hasta" o si el lugar es muy largo
 *   500 si falla la base de datos
 *
 * - Orden: primero los actos que aún no se han celebrado, del más cercano al más lejano;
 *   después los ya celebrados. (fecha < NOW()) vale 0 para los próximos y 1 para los
 *   pasados, así que ORDER BY por esa expresión los separa en dos grupos.
 * - Plazas libres = aforo - entradas vendidas (SUM(cantidad) de portal_entradas, como en
 *   compra.php). COALESCE pone 0 cuando un acto todavía no tiene ninguna entrada.
 * - La fecha y el precio se preparan aquí, con el mismo formato que la portada
 *   (partials/home.php): el JavaScript solo los pinta.
 * - No se envía nada privado (ni compradores ni firmas): por eso no hace falta sesión.
 * - El WHERE se construye solo con los filtros que llegan. Las condiciones son textos fijos
 *   escritos aquí ("DATE(a.fecha) >= ?"...) y los valores del usuario van SIEMPRE aparte, en
 *   el array de execute (Tema 2, apartado 9): así no puede haber inyección SQL.
 *
 * @author Jeremy (persona B)
 */

$es_api = true;   // si falla la conexión, conexion.php también responde en JSON
require_once(dirname(__FILE__) . "/../includedb/sesion.php");
require_once(dirname(__FILE__) . "/../includedb/conexion.php");

header("Content-Type: application/json; charset=UTF-8");

/** Responde con el código HTTP y {"error": $mensaje}, y termina */
function responder_error($codigo, $mensaje)
{
    http_response_code($codigo);
    echo json_encode(["error" => $mensaje]);
    exit;
}

/**
 * ¿$fecha es una fecha real con el formato AAAA-MM-DD? Como fecha_valida() de actos.php:
 * explode la separa, ctype_digit comprueba que son cifras y checkdate que existe.
 */
function fecha_valida($fecha)
{
    $partes = explode("-", $fecha);
    if (count($partes) != 3) {
        return false;
    }
    foreach ($partes as $parte) {
        if (!ctype_digit($parte)) {
            return false;
        }
    }
    return checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0]);
}

// ---------- Filtros (issue #13) ----------
$desde = trim($_GET["desde"] ?? "");
$hasta = trim($_GET["hasta"] ?? "");
$lugar = trim($_GET["lugar"] ?? "");

if ($desde !== "" && !fecha_valida($desde)) {
    responder_error(400, "La fecha «desde» no es válida");
}
if ($hasta !== "" && !fecha_valida($hasta)) {
    responder_error(400, "La fecha «hasta» no es válida");
}
// Las fechas AAAA-MM-DD se pueden comparar como texto
if ($desde !== "" && $hasta !== "" && $desde > $hasta) {
    responder_error(400, "La fecha «desde» no puede ser posterior a «hasta»");
}
if (mb_strlen($lugar) > 150) {
    responder_error(400, "El lugar puede tener como máximo 150 caracteres");
}

// Cada filtro añade su condición (texto fijo con ?) y su valor (en el mismo orden)
$condiciones = [];
$valores = [];
if ($desde !== "") {
    array_push($condiciones, "DATE(a.fecha) >= ?");   // DATE() quita la hora: "2027-01-16 20:30" -> "2027-01-16"
    array_push($valores, $desde);
}
if ($hasta !== "") {
    array_push($condiciones, "DATE(a.fecha) <= ?");   // así el día "hasta" también se incluye entero
    array_push($valores, $hasta);
}
if ($lugar !== "") {
    array_push($condiciones, "a.lugar LIKE ?");       // % = cualquier texto delante o detrás
    array_push($valores, "%" . $lugar . "%");
}
$where = (count($condiciones) > 0) ? "WHERE " . implode(" AND ", $condiciones) : "";

try {
    $consulta = $pdo->prepare("SELECT a.id, a.titulo, a.descripcion, a.fecha, a.lugar, a.precio, a.imagen,
                                      a.aforo - (SELECT COALESCE(SUM(e.cantidad), 0)
                                                 FROM portal_entradas e WHERE e.acto_id = a.id) AS libres
                               FROM portal_actos a
                               $where
                               ORDER BY (a.fecha < NOW()), a.fecha");
    $consulta->execute($valores);
    $filas = $consulta->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // No se muestra $e->getMessage(): puede tener datos de la BD (como en conexion.php)
    responder_error(500, "No se han podido leer los actos");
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
