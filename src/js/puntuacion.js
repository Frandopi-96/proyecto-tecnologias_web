/**
 * Descripción: Validación y envío asíncrono del formulario de puntuación del juego
 *
 * @author Paco (persona D)
 */

const formPuntuacion = document.querySelector("#form-puntuacion");
const campoPuntuacion = document.querySelector("#puntuacion");
const campoNombre = document.querySelector("#nombre-jugador");
const errorNombre = document.querySelector("#error-nombre");
const mensajePuntuacion = document.querySelector("#mensaje-puntuacion");
const tablaRanking = document.querySelector("#tabla-ranking");
const cuerpoRanking = tablaRanking.querySelector("tbody");
const mensajeRanking = document.querySelector("#mensaje-ranking");

if (document.body.dataset.user) {
    campoNombre.value = document.body.dataset.user;
}

function avisarPuntuacion(texto, clase) {
    mensajePuntuacion.textContent = texto;
    mensajePuntuacion.className = clase;
}

function validarNombre() {
    const nombre = campoNombre.value.trim();
    if (nombre == "") {
        errorNombre.textContent = "Escribe tu nombre";
        return false;
    }
    if (nombre.length > 30) {
        errorNombre.textContent = "Máximo 30 caracteres";
        return false;
    }
    errorNombre.textContent = "";
    return true;
}

function pintarRanking(ranking) {
    cuerpoRanking.replaceChildren();
    if (ranking.length == 0) {
        tablaRanking.style.display = "none";
        mensajeRanking.textContent = "Todavía no hay puntuaciones. ¡Sé el primero!";
        return;
    }
    for (let i = 0; i < ranking.length; i++) {
        const fila = cuerpoRanking.insertRow();
        fila.insertCell().textContent = i + 1;
        fila.insertCell().textContent = ranking[i].nombre;
        fila.insertCell().textContent = ranking[i].puntos;
        fila.insertCell().textContent = ranking[i].fecha;
    }
    tablaRanking.style.display = "";
    mensajeRanking.textContent = "";
}

async function actualizarRanking() {
    try {
        const respuesta = await fetch("api/ranking.php");
        const datos = await respuesta.json();
        if (!respuesta.ok) {
            throw new Error(datos.error);
        }
        pintarRanking(datos);
    } catch (error) {
        mensajeRanking.textContent = "No se ha podido actualizar el ranking: " + error.message;
    }
}

async function enviarPuntuacion(evento) {
    evento.preventDefault();

    if (campoPuntuacion.value == "") {
        avisarPuntuacion("Juega una partida antes de guardar", "error");
        return;
    }
    if (!validarNombre()) {
        return;
    }

    const init = {
        method: "POST",
        body: new FormData(formPuntuacion)
    };

    try {
        const respuesta = await fetch(formPuntuacion.getAttribute("action"), init);
        const datos = await respuesta.json();
        if (!respuesta.ok) {
            throw new Error(datos.error);
        }
        avisarPuntuacion(datos.mensaje, "exito");
        campoPuntuacion.value = "";
        actualizarRanking();
    } catch (error) {
        avisarPuntuacion("No se ha podido guardar: " + error.message, "error");
    }
}

campoNombre.addEventListener("input", validarNombre);
formPuntuacion.addEventListener("submit", enviarPuntuacion);
