<?php
/**
 * Descripción: API que devuelve en JSON las 10 mejores partidas del juego
 *
 * @author Paco (persona D)
 */

$es_api = true;
require_once(dirname(__FILE__) . "/../includedb/sesion.php");
require_once(dirname(__FILE__) . "/../includedb/conexion.php");

header("Content-Type: application/json; charset=UTF-8");

try {
    $consulta = $pdo->prepare("SELECT nombre, puntos, fecha FROM portal_puntuaciones
                               ORDER BY puntos DESC, fecha ASC LIMIT 10");
    $consulta->execute();
    $ranking = $consulta->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "No se ha podido cargar el ranking"]);
    exit;
}

echo json_encode($ranking);
