/**
 * Descripción: Galería con imágenes del WordPress (API REST) que cambian solas con setInterval
 *
 * @author Paco (persona D)
 */

const URL_GALERIA = "../../wordpress/?rest_route=/wp/v2/media&media_type=image&per_page=20";
const MILISEGUNDOS = 4000;

const mensajeGaleria = document.querySelector("#mensaje-galeria");
const figuraGaleria = document.querySelector("#figura-galeria");
const imagenGaleria = document.querySelector("#imagen-galeria");
const pieGaleria = document.querySelector("#pie-galeria");
const botonAnterior = document.querySelector("#galeria-anterior");
const botonPausa = document.querySelector("#galeria-pausa");
const botonSiguiente = document.querySelector("#galeria-siguiente");

const imagenes = [];
let actual = 0;
let temporizadorGaleria = null;
let enPausa = false;

function mostrarImagen(i) {
    imagenGaleria.setAttribute("src", imagenes[i].url);
    imagenGaleria.setAttribute("alt", imagenes[i].alt);
    pieGaleria.textContent = imagenes[i].alt + " (" + (i + 1) + " de " + imagenes.length + ")";
}

function siguienteImagen() {
    actual = (actual + 1) % imagenes.length;
    mostrarImagen(actual);
}

function anteriorImagen() {
    actual = (actual - 1 + imagenes.length) % imagenes.length;
    mostrarImagen(actual);
}

function arrancarGaleria() {
    clearInterval(temporizadorGaleria);
    temporizadorGaleria = setInterval(siguienteImagen, MILISEGUNDOS);
}

async function cargarGaleria() {
    try {
        const respuesta = await fetch(URL_GALERIA);
        if (!respuesta.ok) {
            throw new Error("HTTP " + respuesta.status);
        }
        const datos = await respuesta.json();
        for (let i = 0; i < datos.length; i++) {
            let url = datos[i].source_url;
            const tamanos = datos[i].media_details.sizes;
            if (tamanos && tamanos.large) {
                url = tamanos.large.source_url;
            }
            let alt = datos[i].alt_text;
            if (alt == "") {
                alt = "Imagen de la galería";
            }
            imagenes.push({ url: url, alt: alt });
        }
        if (imagenes.length == 0) {
            mensajeGaleria.textContent = "Todavía no hay imágenes en la galería.";
            return;
        }
        mensajeGaleria.textContent = "";
        figuraGaleria.style.display = "";
        mostrarImagen(0);
        arrancarGaleria();
    } catch (error) {
        mensajeGaleria.textContent = "No se ha podido cargar la galería: " + error.message;
    }
}

botonSiguiente.addEventListener("click", function () {
    if (imagenes.length == 0) {
        return;
    }
    siguienteImagen();
    if (!enPausa) {
        arrancarGaleria();
    }
});

botonAnterior.addEventListener("click", function () {
    if (imagenes.length == 0) {
        return;
    }
    anteriorImagen();
    if (!enPausa) {
        arrancarGaleria();
    }
});

botonPausa.addEventListener("click", function () {
    if (imagenes.length == 0) {
        return;
    }
    if (enPausa) {
        enPausa = false;
        botonPausa.textContent = "Pausa";
        arrancarGaleria();
    } else {
        enPausa = true;
        botonPausa.textContent = "Reanudar";
        clearInterval(temporizadorGaleria);
    }
});

cargarGaleria();
