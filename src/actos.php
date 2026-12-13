<?php
/**
 * Alta y modificación de actos (portal.php?action=form_acto y ?action=guardar_acto). Issue #10.
 * Como reg_acti.php y update_acti.php de B3, pero guardando en la tabla portal_actos con PDO.
 *
 * Se incluye desde portal.php (ya existen $pdo, $error_msg, $exito_msg, $action, $js y $css).
 *   - form_acto (GET):         formulario vacío (alta) o, con ?id=N, relleno con el acto N (modificación).
 *   - guardar_acto (POST):     valida en el servidor y hace INSERT (sin id) o UPDATE (con id).
 * Prepara las variables que usa partials/form_acto.php y decide $central:
 *   $acto      -> datos del acto que se muestran en el formulario
 *   $vendidas  -> entradas ya vendidas del acto (0 en el alta): el aforo no puede ser menor
 *
 * Si se guarda bien, redirige al listado de actos (issue #12) con volver_al_listado():
 * así la última página cargada es un GET y al pulsar F5 no se reenvía el formulario
 * (no se duplica el acto). Si hay errores, se vuelve a mostrar el formulario.
 *
 * Solo lo puede usar el gestor: lo comprueba $permisos en portal.php antes de llegar aquí.
 *
 * @author Jeremy (persona B)
 */

// Si se abre este fichero directamente por URL, se manda al portal (Tema 2: redirección)
if (!isset($error_msg)) {
    header("Location: portal.php");
    exit;
}

const MAX_IMAGEN = 2 * 1024 * 1024;   // tamaño máximo de la imagen en bytes (2 MB)

/** Acto vacío: es lo que se muestra en el alta (id = null significa "acto nuevo") */
function acto_vacio()
{
    return [
        "id"          => null,
        "titulo"      => "",
        "descripcion" => "",
        "fecha"       => "",
        "hora"        => "",
        "lugar"       => "",
        "precio"      => "",
        "aforo"       => "",
        "imagen"      => null,
        "fecha_hora"  => "",
    ];
}

/**
 * Lee el acto $id de la BD (SELECT con prepare + execute). Devuelve null si no existe.
 * La columna fecha es un DATETIME ("2026-12-19 19:00:00"): se separa en fecha y hora
 * con substr, porque el formulario tiene un campo para cada una (como en B3).
 */
function cargar_acto($pdo, $id)
{
    $consulta = $pdo->prepare("SELECT id, titulo, descripcion, fecha, lugar, precio, aforo, imagen
                               FROM portal_actos WHERE id = ?");
    $consulta->execute([$id]);
    $fila = $consulta->fetch(PDO::FETCH_ASSOC);   // una sola fila, o false si no hay
    if ($fila === false) {
        return null;
    }
    $fila["fecha_hora"] = $fila["fecha"];               // "2026-12-19 19:00:00"
    $fila["fecha"]      = substr($fila["fecha_hora"], 0, 10);   // "2026-12-19"
    $fila["hora"]       = substr($fila["fecha_hora"], 11, 5);   // "19:00"
    return $fila;
}

/** Entradas vendidas del acto $id: SUM(cantidad) de portal_entradas (0 si no hay ninguna) */
function entradas_vendidas($pdo, $id)
{
    $consulta = $pdo->prepare("SELECT COALESCE(SUM(cantidad), 0) FROM portal_entradas WHERE acto_id = ?");
    $consulta->execute([$id]);
    return (int) $consulta->fetchColumn();
}

/**
 * ¿$fecha es una fecha real con el formato AAAA-MM-DD (el que envía <input type="date">)?
 * explode la separa en año, mes y día; ctype_digit comprueba que son solo cifras
 * y checkdate que existe (por ejemplo, el 31-02 no existe).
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

/** ¿$hora es una hora real con el formato HH:MM (el que envía <input type="time">)? */
function hora_valida($hora)
{
    $partes = explode(":", $hora);
    if (count($partes) != 2 || !ctype_digit($partes[0]) || !ctype_digit($partes[1])) {
        return false;
    }
    return (int) $partes[0] <= 23 && (int) $partes[1] <= 59;
}

/**
 * Guarda el mensaje de éxito en la sesión y redirige al listado de actos (Tema 2: redirección).
 * header("Location: ...") solo funciona si todavía no se ha impreso nada: por eso actos.php
 * se ejecuta en portal.php antes de cargar header.php. exit termina aquí la petición.
 * portal.php lee $_SESSION["exito_msg"] en la página siguiente, lo muestra una vez y lo borra.
 */
function volver_al_listado($mensaje)
{
    $_SESSION["exito_msg"] = $mensaje;
    header("Location: portal.php?action=listado_actos");
    exit;
}

$acto = acto_vacio();
$vendidas = 0;
$central = "/partials/form_acto.php";   // por defecto se muestra el formulario

// ---------- ¿Alta o modificación? ----------
// El id llega en la URL (enlace "Modificar": ?id=N) o en el campo oculto del formulario.
// Sin id es un alta. Con id se carga el acto de la BD: si no existe, se vuelve a la portada.
$id = $_POST["id"] ?? $_GET["id"] ?? "";
if ($id !== "") {
    $acto_bd = null;
    if (ctype_digit($id)) {
        try {
            $acto_bd = cargar_acto($pdo, (int) $id);
            if ($acto_bd !== null) {
                $vendidas = entradas_vendidas($pdo, (int) $id);
            }
        } catch (PDOException $e) {
            array_push($error_msg, "No se ha podido cargar el acto. Inténtalo más tarde");
        }
    }
    if ($acto_bd === null) {
        if (count($error_msg) == 0) {
            array_push($error_msg, "El acto que quieres modificar no existe");
        }
        $central = "/partials/home.php";
    } else {
        $acto = $acto_bd;
    }
}

// ---------- Formulario enviado: validar y guardar ----------
if ($action == "guardar_acto" && $_SERVER["REQUEST_METHOD"] === "POST" && count($error_msg) == 0) {

    // 1. Recoger lo que ha escrito el gestor. Se guarda en $acto para que, si hay
    //    errores, el formulario vuelva a salir con lo escrito y no tenga que repetirlo.
    //    trim quita los espacios del principio y del final.
    //    $acto["id"] y $acto["imagen"] no cambian: vienen de la BD (o son null en el alta).
    $acto["titulo"]      = trim($_POST["titulo"] ?? "");
    $acto["descripcion"] = trim($_POST["descripcion"] ?? "");
    $acto["fecha"]       = trim($_POST["fecha"] ?? "");
    $acto["hora"]        = trim($_POST["hora"] ?? "");
    $acto["lugar"]       = trim($_POST["lugar"] ?? "");
    $acto["precio"]      = trim($_POST["precio"] ?? "");
    $acto["aforo"]       = trim($_POST["aforo"] ?? "");
    $es_alta = ($acto["id"] === null);

    // 2. Validar en el servidor (aunque ya lo haga js/actos.js: la validación del
    //    navegador se puede saltar). Cada error se añade a $error_msg, como en B3.
    //    mb_strlen cuenta caracteres (una "á" es 1), no bytes como strlen.
    if ($acto["titulo"] === "") {
        array_push($error_msg, "El título es obligatorio");
    } elseif (mb_strlen($acto["titulo"]) > 150) {
        array_push($error_msg, "El título puede tener como máximo 150 caracteres");
    }

    if ($acto["descripcion"] === "") {
        array_push($error_msg, "La descripción es obligatoria");
    }

    if (!fecha_valida($acto["fecha"])) {
        array_push($error_msg, "La fecha no es válida");
    }
    if (!hora_valida($acto["hora"])) {
        array_push($error_msg, "La hora no es válida");
    }
    // Fecha y hora juntas en el formato de la columna DATETIME: "2026-12-19 19:00:00".
    // No puede estar en el pasado. Al modificar se permite dejar la fecha que ya tenía
    // (para poder corregir, por ejemplo, la descripción de un acto ya celebrado).
    $fecha_hora = $acto["fecha"] . " " . $acto["hora"] . ":00";
    if (fecha_valida($acto["fecha"]) && hora_valida($acto["hora"]) && strtotime($fecha_hora) < time()
        && ($es_alta || $fecha_hora != $acto["fecha_hora"])) {
        array_push($error_msg, "La fecha y la hora del acto ya han pasado");
    }

    if ($acto["lugar"] === "") {
        array_push($error_msg, "El lugar es obligatorio");
    } elseif (mb_strlen($acto["lugar"]) > 150) {
        array_push($error_msg, "El lugar puede tener como máximo 150 caracteres");
    }

    // is_numeric acepta "12" y "12.50"; la columna es DECIMAL(6,2): como máximo 9999.99
    if (!is_numeric($acto["precio"]) || $acto["precio"] < 0 || $acto["precio"] > 9999.99) {
        array_push($error_msg, "El precio debe ser un número entre 0 y 9999,99");
    }

    // ctype_digit: solo cifras, así no se aceptan "-5" ni "2.5".
    // Al modificar, el aforo no puede ser menor que las entradas ya vendidas.
    if (!ctype_digit($acto["aforo"]) || (int) $acto["aforo"] < 1) {
        array_push($error_msg, "El aforo debe ser un número entero mayor que 0");
    } elseif ((int) $acto["aforo"] < $vendidas) {
        array_push($error_msg, "Ya se han vendido $vendidas entradas: el aforo no puede ser menor");
    }

    // Imagen, como en reg_acti.php de B3. PHP deja el fichero subido en una carpeta
    // temporal y en $_FILES["imagen"] guarda: name, tmp_name (dónde está), size y error.
    // El tipo NO se mira en $imagen["type"]: lo envía el navegador y se puede falsear.
    // getimagesize abre el fichero y devuelve su tipo real (o false si no es una imagen).
    // Obligatoria en el alta; al modificar, si no se elige otra se conserva la actual.
    $imagen = $_FILES["imagen"] ?? null;
    $extension = null;   // "png" o "jpg" cuando se ha subido una imagen correcta
    if ($imagen === null || $imagen["error"] == UPLOAD_ERR_NO_FILE) {
        if ($acto["imagen"] === null) {
            array_push($error_msg, "La imagen es obligatoria");
        }
    } elseif ($imagen["error"] != UPLOAD_ERR_OK) {
        array_push($error_msg, "No se ha podido subir la imagen. Inténtalo otra vez");
    } elseif ($imagen["size"] > MAX_IMAGEN) {
        array_push($error_msg, "La imagen ocupa más de 2 MB");
    } else {
        $info = getimagesize($imagen["tmp_name"]);
        if ($info !== false && $info[2] == IMAGETYPE_PNG) {
            $extension = "png";
        } elseif ($info !== false && $info[2] == IMAGETYPE_JPEG) {
            $extension = "jpg";
        } else {
            array_push($error_msg, "La imagen debe ser PNG o JPEG");
        }
    }

    // 3. Sin errores: guardar con PDO (prepare + execute, Tema 2 apartado 9).
    //    Los ? se sustituyen por los valores de execute: así no hay inyección SQL.
    //    La imagen se guarda en media/actos/<id>.<extensión>: el nombre lleva el id del
    //    acto, así dos imágenes con el mismo nombre no se pisan (en B3 se usaba el original).
    if (count($error_msg) == 0) {
        $carpeta = dirname(__FILE__) . "/media/actos";
        $datos = [
            $acto["titulo"],
            $acto["descripcion"],
            $fecha_hora,
            $acto["lugar"],
            round((float) $acto["precio"], 2),
            (int) $acto["aforo"],
        ];
        try {
            if ($es_alta) {
                // ALTA: primero el INSERT, porque el nombre de la imagen necesita el id nuevo
                $consulta = $pdo->prepare("INSERT INTO portal_actos (titulo, descripcion, fecha, lugar, precio, aforo)
                                           VALUES (?, ?, ?, ?, ?, ?)");
                $consulta->execute($datos);
                $id_acto = (int) $pdo->lastInsertId();   // id que MySQL ha dado al acto nuevo

                $ruta = "media/actos/" . $id_acto . "." . $extension;   // la que se guarda en la BD
                if ((!is_dir($carpeta) && !mkdir($carpeta, 0777, true))
                    || !move_uploaded_file($imagen["tmp_name"], dirname(__FILE__) . "/" . $ruta)) {
                    // Sin imagen no hay acto: se borra el que acabamos de insertar
                    $consulta = $pdo->prepare("DELETE FROM portal_actos WHERE id = ?");
                    $consulta->execute([$id_acto]);
                    array_push($error_msg, "No se ha podido guardar la imagen. El acto no se ha creado");
                } else {
                    $consulta = $pdo->prepare("UPDATE portal_actos SET imagen = ? WHERE id = ?");
                    $consulta->execute([$ruta, $id_acto]);
                    volver_al_listado("Acto «" . $acto["titulo"] . "» creado");
                }
            } else {
                // MODIFICACIÓN: si hay imagen nueva, primero se mueve; si falla, no se cambia nada
                $ruta = $acto["imagen"];   // la actual, si no se ha elegido otra
                if ($extension !== null) {
                    $ruta_nueva = "media/actos/" . $acto["id"] . "." . $extension;
                    if ((!is_dir($carpeta) && !mkdir($carpeta, 0777, true))
                        || !move_uploaded_file($imagen["tmp_name"], dirname(__FILE__) . "/" . $ruta_nueva)) {
                        array_push($error_msg, "No se ha podido guardar la imagen. El acto no se ha modificado");
                    } else {
                        // Si la anterior era de media/actos con otro nombre (p. ej. 9.png y ahora 9.jpg),
                        // se borra para no dejar ficheros sueltos. Las de ejemplo (media/home) no se tocan.
                        if ($ruta !== null && $ruta != $ruta_nueva && strpos($ruta, "media/actos/") === 0
                            && is_file(dirname(__FILE__) . "/" . $ruta)) {
                            unlink(dirname(__FILE__) . "/" . $ruta);
                        }
                        $ruta = $ruta_nueva;
                    }
                }
                if (count($error_msg) == 0) {
                    array_push($datos, $ruta, $acto["id"]);   // los dos últimos ? del UPDATE
                    $consulta = $pdo->prepare("UPDATE portal_actos
                                               SET titulo = ?, descripcion = ?, fecha = ?, lugar = ?,
                                                   precio = ?, aforo = ?, imagen = ?
                                               WHERE id = ?");
                    $consulta->execute($datos);
                    volver_al_listado("Acto «" . $acto["titulo"] . "» modificado");
                }
            }
        } catch (PDOException $e) {
            // No se muestra $e->getMessage(): puede tener datos de la BD (como en conexion.php)
            array_push($error_msg, "No se ha podido guardar el acto. Inténtalo más tarde");
        }
    }
}
