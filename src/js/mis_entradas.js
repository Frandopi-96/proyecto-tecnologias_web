/*
 * Listado asíncrono de Mis entradas. Issue #19 (Tema 4: fetch + JSON + DOM).
 *
 * Pide api/mis_entradas.php, comprueba respuesta.ok y pinta cada compra como una
 * fila de la tabla (misma estructura que js/clientes.js). Los datos se escriben
 * con textContent (nunca innerHTML), así un título con HTML no se interpreta como código.
 * Los actos ya celebrados llevan la clase "celebrado" y el aviso "Ya celebrado".
 * Mensajes: sin entradas (con enlace a la compra), sin sesión (403) o error de red / servidor.
 *
 * Las fechas y el total llegan ya con formato desde PHP: aquí solo se pintan.
 *
 * Se carga en el <head> con defer: cuando se ejecuta, el DOM ya existe.
 *
 * @author Iker (persona C)
 */

const tablaEntradas = document.querySelector("#tabla-entradas");
const cuerpoEntradas = tablaEntradas.querySelector("tbody");
const estadoEntradas = document.querySelector("#estado-entradas");
const botonActualizarEntradas = document.querySelector("#actualizar-entradas");

/** Crea una celda <td> con el texto indicado */
function crearCeldaEntrada(texto) {
    const celda = document.createElement("td");
    celda.textContent = texto;
    return celda;
}

/** Celda de la fecha: <time datetime="..."> y, si ya pasó, el aviso "Ya celebrado" */
function crearCeldaFecha(entrada) {
    const celda = document.createElement("td");
    const tiempo = document.createElement("time");
    tiempo.dateTime = entrada.fecha_iso;
    tiempo.textContent = entrada.fecha;
    celda.append(tiempo);

    if (entrada.celebrado) {
        const aviso = document.createElement("small");
        aviso.textContent = "Ya celebrado";
        celda.append(document.createElement("br"), aviso);
    }
    return celda;
}

/** Mensaje de lista vacía con un enlace a la página de compra */
function mostrarSinEntradas() {
    const enlace = document.createElement("a");
    enlace.href = "portal.php?action=form_compra";
    enlace.textContent = "Comprar entradas";
    estadoEntradas.replaceChildren("Todavía no has comprado entradas. ", enlace);
}

/** Vacía la tabla y la rellena con las compras del cliente */
function pintarEntradas(entradas) {
    cuerpoEntradas.replaceChildren();   // borra las filas de una carga anterior

    if (entradas.length === 0) {
        tablaEntradas.hidden = true;
        mostrarSinEntradas();
        return;
    }

    let numEntradas = 0;
    for (const entrada of entradas) {
        const fila = document.createElement("tr");
        if (entrada.celebrado) {
            fila.classList.add("celebrado");
        }
        fila.append(
            crearCeldaEntrada(entrada.titulo),
            crearCeldaFecha(entrada),
            crearCeldaEntrada(entrada.lugar),
            crearCeldaEntrada(entrada.entradas),
            crearCeldaEntrada(entrada.total),
            crearCeldaEntrada(entrada.comprada)
        );
        cuerpoEntradas.append(fila);
        numEntradas += entrada.entradas;
    }
    tablaEntradas.hidden = false;

    const compras = entradas.length === 1 ? "1 compra" : entradas.length + " compras";
    const total = numEntradas === 1 ? "1 entrada" : numEntradas + " entradas";
    estadoEntradas.textContent = "Tienes " + compras + " (" + total + " en total).";
}

/** Pide las entradas al servidor y las muestra; si algo falla, enseña el motivo */
async function cargarEntradas() {
    estadoEntradas.textContent = "Cargando tus entradas...";
    botonActualizarEntradas.disabled = true;
    try {
        const respuesta = await fetch("api/mis_entradas.php");
        if (!respuesta.ok) {
            // La API responde {"error": "..."} con 403 o 500
            let mensaje = "Error " + respuesta.status + " al cargar tus entradas";
            try {
                const datos = await respuesta.json();
                if (datos.error) mensaje = datos.error;
            } catch (e) {
                // la respuesta no era JSON: se deja el mensaje con el código
            }
            throw new Error(mensaje);
        }
        const entradas = await respuesta.json();
        pintarEntradas(entradas);
    } catch (error) {
        cuerpoEntradas.replaceChildren();
        tablaEntradas.hidden = true;
        // TypeError = no se ha podido conectar con el servidor
        estadoEntradas.textContent = error instanceof TypeError
            ? "No se ha podido conectar con el servidor."
            : error.message;
    } finally {
        botonActualizarEntradas.disabled = false;
    }
}

botonActualizarEntradas.addEventListener("click", cargarEntradas);
cargarEntradas();
