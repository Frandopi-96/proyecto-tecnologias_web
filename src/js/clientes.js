/*
 * Listado asíncrono de clientes (solo gestor). Tema 4: fetch + JSON + DOM.
 *
 * Pide api/clientes.php con peticionJSON (B5 Paso 2), que comprueba respuesta.ok,
 * y pinta cada cliente como una fila de la tabla. Los datos se escriben con textContent (nunca innerHTML),
 * así un login o un correo con HTML no se interpreta como código.
 * Mensajes: lista vacía, sin permiso (403) o error de red / servidor.
 *
 * Se carga en el <head> con defer: cuando se ejecuta, el DOM ya existe.
 *
 * Autor: Juan (persona A)
 */

const tablaClientes = document.querySelector("#tabla-clientes");
const cuerpoTabla = tablaClientes.querySelector("tbody");
const estadoClientes = document.querySelector("#estado-clientes");
const botonActualizar = document.querySelector("#actualizar-clientes");

/**
 * Pide una URL y devuelve su JSON ya convertido (peticionJSON de B5 Paso 2, vista en teoría).
 * opciones es el segundo parámetro de fetch: vacío para un GET, o { method: "POST", body }.
 * Si el servidor responde con error (respuesta.ok es false), lanza un Error con el mensaje
 * {"error": "..."} que envían nuestras API, o con el código HTTP si no hay mensaje.
 * Es la misma versión que usa js/listado_actos.js (persona B).
 */
async function peticionJSON(url, opciones = {}) {
    const respuesta = await fetch(url, opciones);
    let datos = null;
    try {
        datos = await respuesta.json();
    } catch (e) {
        // la respuesta no era JSON: datos se queda en null
    }
    if (!respuesta.ok) {
        throw new Error(datos !== null && datos.error ? datos.error : "Error " + respuesta.status + " del servidor");
    }
    if (datos === null) {
        throw new Error("La respuesta del servidor no es válida");
    }
    return datos;
}

/** Crea una celda <td> con el texto indicado */
function crearCelda(texto) {
    const celda = document.createElement("td");
    celda.textContent = texto;
    return celda;
}

/** Vacía la tabla y la rellena con la lista de clientes */
function pintarClientes(clientes) {
    cuerpoTabla.replaceChildren();   // borra las filas de una carga anterior

    if (clientes.length === 0) {
        tablaClientes.hidden = true;
        estadoClientes.textContent = "Todavía no hay clientes registrados.";
        return;
    }

    for (const cliente of clientes) {
        const fila = document.createElement("tr");
        fila.append(
            crearCelda(cliente.login),
            crearCelda(cliente.email),
            crearCelda(cliente.rol === "gestor" ? "Gestor" : "Cliente"),
            crearCelda(cliente.suscrito ? "Sí" : "No")
        );
        cuerpoTabla.append(fila);
    }
    tablaClientes.hidden = false;
    estadoClientes.textContent = clientes.length === 1
        ? "1 cliente registrado."
        : clientes.length + " clientes registrados.";
}

/** Pide la lista al servidor y la muestra; si algo falla, enseña el motivo */
async function cargarClientes() {
    estadoClientes.textContent = "Cargando clientes...";
    botonActualizar.disabled = true;
    try {
        // Con 403 o 500 la API responde {"error": "..."} y peticionJSON lanza ese mensaje
        const clientes = await peticionJSON("api/clientes.php");
        pintarClientes(clientes);
    } catch (error) {
        cuerpoTabla.replaceChildren();
        tablaClientes.hidden = true;
        // TypeError = no se ha podido conectar con el servidor
        estadoClientes.textContent = error instanceof TypeError
            ? "No se ha podido conectar con el servidor."
            : error.message;
    } finally {
        botonActualizar.disabled = false;
    }
}

botonActualizar.addEventListener("click", cargarClientes);
cargarClientes();
