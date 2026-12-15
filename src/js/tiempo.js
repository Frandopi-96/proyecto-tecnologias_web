/*
 * Temperatura actual de Castelló en el aside. Issue #23, parte opcional (Tema 4: fetch + API pública).
 *
 * Pide los datos a Open-Meteo (https://open-meteo.com), una API pública y gratuita que no
 * necesita clave, con peticionJSON (B5 Paso 2), y escribe la temperatura en #dato-tiempo.
 * Si falla, avisa solo en ese párrafo: las noticias y el resto de la página siguen igual.
 *
 * - Solo se pide la temperatura (current=temperature_2m): Open-Meteo no da el estado del
 *   cielo en texto, solo un código numérico, así que no se muestra.
 * - La temperatura llega con un decimal (17.3): se redondea con Math.round.
 * - Licencia de los datos CC BY 4.0: la cita "Datos: Open-Meteo.com" está en partials/noticias.php.
 *
 * Se carga en el <head> con defer en todas las páginas (portal.php).
 *
 * @author Iker (persona C)
 */

// Coordenadas de Castelló de la Plana; hora de Madrid
const URL_TIEMPO = "https://api.open-meteo.com/v1/forecast?latitude=39.99&longitude=-0.05"
                 + "&current=temperature_2m&timezone=Europe/Madrid";

const datoTiempo = document.querySelector("#dato-tiempo");

/**
 * Pide una URL y devuelve su JSON ya convertido (peticionJSON de B5 Paso 2, vista en teoría).
 * Es la misma versión que js/noticias.js, js/clientes.js, js/listado_actos.js y js/perfil.js:
 * los scripts del aside van en todas las páginas, así que se declara varias veces, y por eso
 * tiene que ser idéntica y declararse con "function" (con const, el navegador daría error).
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

/** Pide la temperatura a Open-Meteo y la muestra; si algo falla, avisa */
async function cargarTiempo() {
    try {
        const datos = await peticionJSON(URL_TIEMPO);   // GET: sin opciones
        const temperatura = datos.current ? datos.current.temperature_2m : undefined;
        if (typeof temperatura !== "number") {
            throw new Error("La respuesta no trae la temperatura");
        }
        datoTiempo.textContent = "Ahora: " + Math.round(temperatura) + " °C";
    } catch (error) {
        datoTiempo.textContent = "No se ha podido consultar el tiempo.";
    }
}

cargarTiempo();
