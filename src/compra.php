<?php
/**
 * Compra de entradas con firma (portal.php?action=form_compra y ?action=comprar).
 * Issues #18 (formulario de compra) y #35 (firma en Canvas).
 *
 * Se incluye desde portal.php (ya existen $pdo, $error_msg, $exito_msg y $action):
 *   1. Siempre: carga los actos a la venta (fecha futura) con sus plazas libres
 *      = aforo - SUM(cantidad) de portal_entradas. Los usa el formulario.
 *   2. Solo con ?action=comprar y POST, valida en el servidor (aunque ya lo haga
 *      js/compra.js en el navegador):
 *      - el acto existe y no ha pasado;
 *      - la cantidad es un entero entre 1 y MAX_ENTRADAS y no supera las plazas libres;
 *      - la firma es una imagen PNG (DataURL del canvas, docs/BASE_DE_DATOS.md §7).
 *      Si todo es correcto: INSERT en portal_entradas con $_SESSION["id"], guarda
 *      la firma en media/firmas/<id_entrada>.png y su ruta en portal_entradas.firma.
 *
 * Limitación (se explica en la memoria): si dos personas compran las últimas
 * plazas a la vez, las dos podrían pasar la comprobación del aforo. Se evitaría
 * con una transacción, que no está en el temario.
 *
 * @author Iker (persona C)
 */

// Si se abre este fichero directamente por URL, se manda al portal (Tema 2: redirección)
if (!isset($error_msg)) {
    header("Location: portal.php");
    exit;
}

const MAX_ENTRADAS = 10;          // entradas como máximo en una compra
const MAX_FIRMA = 200 * 1024;     // tamaño máximo de la firma en bytes (200 KB)

/**
 * Actos a la venta (fecha futura), ordenados por fecha, con sus plazas libres.
 * Devuelve un array indexado por el id del acto.
 */
function actos_a_la_venta($pdo)
{
    $consulta = $pdo->prepare(
        "SELECT a.id, a.titulo, a.fecha, a.lugar, a.precio, a.aforo,
                a.aforo - (SELECT COALESCE(SUM(e.cantidad), 0)
                           FROM portal_entradas e WHERE e.acto_id = a.id) AS libres
         FROM portal_actos a
         WHERE a.fecha >= NOW()
         ORDER BY a.fecha");
    $consulta->execute();
    $actos = [];
    foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $fila) {
        $actos[$fila["id"]] = $fila;
    }
    return $actos;
}

$actos = [];
try {
    $actos = actos_a_la_venta($pdo);
} catch (PDOException $e) {
    array_push($error_msg, "No se han podido cargar los actos. Inténtalo más tarde");
}

// Acto elegido: el del formulario enviado o el del enlace ?acto=<id>
$acto_elegido = $_POST["acto"] ?? $_GET["acto"] ?? "";

if ($action == "comprar" && $_SERVER["REQUEST_METHOD"] === "POST" && count($error_msg) == 0) {
    $id_acto  = $_POST["acto"] ?? "";
    $cantidad = $_POST["cantidad"] ?? "";
    $firma    = $_POST["firma"] ?? "";

    // 1. Acto: tiene que estar entre los que están a la venta (existe y no ha pasado)
    if (!ctype_digit($id_acto) || !array_key_exists((int) $id_acto, $actos)) {
        array_push($error_msg, "Elige un acto de la lista");
        $acto = null;
    } else {
        $acto = $actos[(int) $id_acto];
    }

    // 2. Cantidad: entero entre 1 y MAX_ENTRADAS, y que queden plazas
    if (!ctype_digit($cantidad) || (int) $cantidad < 1 || (int) $cantidad > MAX_ENTRADAS) {
        array_push($error_msg, "El número de entradas debe estar entre 1 y " . MAX_ENTRADAS);
    } elseif ($acto !== null && (int) $cantidad > $acto["libres"]) {
        if ($acto["libres"] == 1) {
            array_push($error_msg, "Solo queda 1 entrada para este acto");
        } elseif ($acto["libres"] > 1) {
            array_push($error_msg, "Solo quedan " . $acto["libres"] . " entradas para este acto");
        } else {
            array_push($error_msg, "Las entradas para este acto están agotadas");
        }
    }

    // 3. Firma: "data:image/png;base64,<datos>" (canvas.toDataURL). Se quita la cabecera,
    //    se decodifica y getimagesizefromstring comprueba que de verdad es un PNG
    $cabecera = "data:image/png;base64,";
    $png = false;
    if (strpos($firma, $cabecera) === 0) {
        $png = base64_decode(substr($firma, strlen($cabecera)), true);
    }
    if ($png === false || $png === "") {
        array_push($error_msg, "Falta la firma: firma dentro del recuadro");
    } elseif (strlen($png) > MAX_FIRMA) {
        array_push($error_msg, "La firma ocupa demasiado. Bórrala y firma otra vez");
    } else {
        $info = getimagesizefromstring($png);
        if ($info === false || $info[2] !== IMAGETYPE_PNG) {
            array_push($error_msg, "La firma no es una imagen válida. Bórrala y firma otra vez");
        }
    }

    // 4. Guardar la compra y después la firma (su nombre lleva el id de la entrada)
    if (count($error_msg) == 0) {
        $carpeta = dirname(__FILE__) . "/media/firmas";
        try {
            $consulta = $pdo->prepare("INSERT INTO portal_entradas (acto_id, cliente_id, cantidad, fecha_compra)
                                       VALUES (?, ?, ?, NOW())");
            $consulta->execute([$acto["id"], $_SESSION["id"], (int) $cantidad]);
            $id_entrada = (int) $pdo->lastInsertId();

            $ruta = "media/firmas/" . $id_entrada . ".png";   // la que se guarda en la BD
            if ((!is_dir($carpeta) && !mkdir($carpeta, 0777, true))
                || file_put_contents($carpeta . "/" . $id_entrada . ".png", $png) === false) {
                // Sin firma no hay compra: se borra la entrada que acabamos de insertar
                $consulta = $pdo->prepare("DELETE FROM portal_entradas WHERE id = ?");
                $consulta->execute([$id_entrada]);
                array_push($error_msg, "No se ha podido guardar la firma. La compra no se ha realizado");
            } else {
                $consulta = $pdo->prepare("UPDATE portal_entradas SET firma = ? WHERE id = ?");
                $consulta->execute([$ruta, $id_entrada]);
            }
        } catch (PDOException $e) {
            array_push($error_msg, "No se ha podido completar la compra. Inténtalo más tarde");
        }
    }

    if (count($error_msg) == 0) {
        $exito_msg = "Compra realizada: " . (int) $cantidad
                   . ((int) $cantidad == 1 ? " entrada" : " entradas")
                   . " para «" . $acto["titulo"] . "»";
        // Formulario vacío otra vez, con las plazas libres ya actualizadas
        $acto_elegido = "";
        $_POST = [];
        try {
            $actos = actos_a_la_venta($pdo);
        } catch (PDOException $e) {
            $actos = [];
        }
    }
}
