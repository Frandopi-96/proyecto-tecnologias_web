<?php
/**
 * API: borrar un acto (solo gestor). Issue #11. Como borrar_acti.php de B3, pero con PDO.
 *
 * Petición: POST api/borrar_acto.php con el campo "id" (la hace js/listado_actos.js con
 * fetch y un FormData, Tema 4: "Fetch con FormData"). Para PHP llega igual que un
 * formulario normal: el id está en $_POST["id"].
 * Se usa POST y no un enlace (GET) porque borrar cambia los datos: un GET no debería
 * cambiar nada (el navegador o un buscador pueden abrir un enlace sin que nadie lo pulse).
 *
 * Respuesta 200: {"mensaje": "Acto «...» borrado"}
 * Errores (con {"error": "..."}):
 *   403 si no hay sesión o no es gestor (api_exigir_acceso)
 *   405 si no es POST
 *   400 si el id no es un número
 *   404 si el acto no existe (por ejemplo, otro gestor lo acaba de borrar)
 *   409 si tiene entradas vendidas: no se borra (ver abajo)
 *   500 si falla la base de datos
 *
 * Actos con entradas vendidas: portal_entradas tiene la clave foránea con ON DELETE RESTRICT
 * (instalar.php), así que MySQL no deja borrarlos y se perderían las compras y las firmas.
 * Se comprueba antes con SUM(cantidad) para dar un mensaje claro; y si aun así MySQL lo
 * impide (alguien compra justo en ese momento), la PDOException con código 23000
 * (violación de una restricción) se responde también con 409.
 *
 * Si se borra, también se borra su imagen de media/actos (las de ejemplo de media/home no).
 *
 * @author Jeremy (persona B)
 */

$es_api = true;   // si falla la conexión, conexion.php también responde en JSON
require_once(dirname(__FILE__) . "/../includedb/sesion.php");
require_once(dirname(__FILE__) . "/../includedb/conexion.php");

api_exigir_acceso("gestor");   // sin permiso: 403 + {"error": ...} y termina

header("Content-Type: application/json; charset=UTF-8");

/** Responde con el código HTTP y {"error": $mensaje}, y termina */
function responder_error($codigo, $mensaje)
{
    http_response_code($codigo);
    echo json_encode(["error" => $mensaje]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responder_error(405, "Para borrar un acto hay que enviar la petición por POST");
}

$id = $_POST["id"] ?? "";
if (!ctype_digit($id)) {
    responder_error(400, "No se ha indicado qué acto borrar");
}

try {
    // 1. ¿Existe? Se lee el título (para el mensaje) y la imagen (para borrarla)
    $consulta = $pdo->prepare("SELECT titulo, imagen FROM portal_actos WHERE id = ?");
    $consulta->execute([(int) $id]);
    $acto = $consulta->fetch(PDO::FETCH_ASSOC);
    if ($acto === false) {
        responder_error(404, "El acto no existe: puede que ya se haya borrado");
    }

    // 2. ¿Tiene entradas vendidas? Entonces no se borra
    $consulta = $pdo->prepare("SELECT COALESCE(SUM(cantidad), 0) FROM portal_entradas WHERE acto_id = ?");
    $consulta->execute([(int) $id]);
    $vendidas = (int) $consulta->fetchColumn();
    if ($vendidas > 0) {
        responder_error(409, "No se puede borrar «" . $acto["titulo"] . "»: tiene "
                             . $vendidas . ($vendidas == 1 ? " entrada vendida" : " entradas vendidas"));
    }

    // 3. DELETE con prepare + execute (Tema 2, apartado 9)
    $consulta = $pdo->prepare("DELETE FROM portal_actos WHERE id = ?");
    $consulta->execute([(int) $id]);
} catch (PDOException $e) {
    if ($e->getCode() == "23000") {
        responder_error(409, "No se puede borrar el acto: tiene entradas vendidas");
    }
    // No se muestra $e->getMessage(): puede tener datos de la BD (como en conexion.php)
    responder_error(500, "No se ha podido borrar el acto. Inténtalo más tarde");
}

// 4. Su imagen, si es de las subidas por el gestor (media/actos/<id>.png o .jpg)
$fichero = dirname(__FILE__) . "/../" . $acto["imagen"];
if ($acto["imagen"] !== null && strpos($acto["imagen"], "media/actos/") === 0 && is_file($fichero)) {
    unlink($fichero);
}

echo json_encode(["mensaje" => "Acto «" . $acto["titulo"] . "» borrado"]);
