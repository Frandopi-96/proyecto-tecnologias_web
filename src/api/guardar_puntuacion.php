<?php
/**
 * Descripción: API que guarda en la BD la puntuación del juego (POST con FormData)
 *
 * @author Paco (persona D)
 */

$es_api = true;
require_once(dirname(__FILE__) . "/../includedb/sesion.php");
require_once(dirname(__FILE__) . "/../includedb/conexion.php");

header("Content-Type: application/json; charset=UTF-8");

function responder_error($codigo, $mensaje)
{
    http_response_code($codigo);
    echo json_encode(["error" => $mensaje]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responder_error(405, "La puntuación se envía con POST");
}

$nombre = isset($_POST["nombre"]) ? trim($_POST["nombre"]) : "";
$puntos = isset($_POST["puntuacion"]) ? trim($_POST["puntuacion"]) : "";

if ($nombre == "" || strlen($nombre) > 30) {
    responder_error(400, "El nombre debe tener entre 1 y 30 caracteres");
}
if (!ctype_digit($puntos) || (int) $puntos > 100) {
    responder_error(400, "La puntuación no es válida");
}

$cliente_id = esta_logueado() ? $_SESSION["id"] : null;

try {
    $consulta = $pdo->prepare("INSERT INTO portal_puntuaciones (cliente_id, nombre, puntos, fecha)
                               VALUES (?, ?, ?, NOW())");
    $consulta->execute([$cliente_id, $nombre, (int) $puntos]);
} catch (PDOException $e) {
    responder_error(500, "No se ha podido guardar la puntuación");
}

echo json_encode(["mensaje" => "Puntuación guardada"]);
