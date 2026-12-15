/*
 * Aside asíncrono con las noticias del WordPress. Issue #23 (Tema 4: fetch + API REST).
 *
 * Pide las 3 últimas entradas a la API REST de WordPress con peticionJSON (B5 Paso 2),
 * que comprueba respuesta.ok, y pinta cada una como un <li> con el título enlazado y
 * la fecha en un <time> (misma estructura que js/clientes.js) y, debajo, su imagen
 * destacada si la tiene.
 * Mensajes: "Cargando...", sin noticias o error de red / servidor.
 *
 * - Los títulos llegan como HTML (title.rendered), con entidades como &#8220;.
 *   Se pasan a texto con DOMParser (no ejecuta scripts) y se pintan con
 *   textContent, nunca con innerHTML.
 * - La imagen destacada llega en la misma petición gracias a _embed=wp:featuredmedia
 *   (sin él, WordPress solo da su número y haría falta un fetch más por noticia).
 *   Lleva alt="" porque es decorativa: el título de la noticia ya está al lado y el
 *   lector de pantalla lo leería dos veces.
 * - La fecha llega como "2026-12-14T10:30:00": se pasa a "14/12/2026" partiendo
 *   el texto con split, el mismo formato que usa PHP en el resto del portal.
 *
 * Se carga en el <head> con defer en todas las páginas (portal.php).
 *
 * @author Iker (persona C)
 */

// Relativa a src/portal.php: el WordPress está en htdocs/EI1036_42/wordpress
const URL_NOTICIAS = "../../wordpress/?rest_route=/wp/v2/posts&per_page=3&_embed=wp:featuredmedia";

const listaNoticias = document.querySelector("#lista-noticias");
const estadoNoticias = document.querySelector("#estado-noticias");

/**
 * Pide una URL y devuelve su JSON ya convertido (peticionJSON de B5 Paso 2, vista en teoría).
 * Es la misma versión que js/clientes.js, js/listado_actos.js y js/perfil.js: este script
 * va en todas las páginas, así que en esas se declara dos veces, y por eso tiene que ser
 * idéntica y declararse con "function" (con const, el navegador daría error al repetirla).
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

/** Convierte el HTML del título de WordPress en texto plano (&#8220; -> “) */
function textoPlano(html) {
    const documento = new DOMParser().parseFromString(html, "text/html");
    return documento.body.textContent;
}

/** "2026-12-04T10:30:00" -> "4/12/2026" */
function formatearFecha(fechaWordpress) {
    const dia = fechaWordpress.split("T")[0];          // "2026-12-04"
    const partes = dia.split("-");                     // ["2026", "12", "04"]
    return Number(partes[2]) + "/" + Number(partes[1]) + "/" + partes[0];
}

/**
 * Datos de la imagen destacada de una noticia, o null si no tiene.
 * Se usa la copia "medium_large" (768 px de ancho) o "large" que genera WordPress,
 * que se ve nítida a todo el ancho del aside; si no existen (imagen pequeña), la original.
 */
function imagenDestacada(noticia) {
    if (!noticia._embedded || !noticia._embedded["wp:featuredmedia"]) {
        return null;
    }
    const medio = noticia._embedded["wp:featuredmedia"][0];
    if (!medio || !medio.source_url) {
        return null;   // imagen borrada o privada: WordPress envía un error en su lugar
    }
    const detalles = medio.media_details || {};
    const tamanos = detalles.sizes || {};
    const copia = tamanos.medium_large || tamanos.large;
    if (copia) {
        return { url: copia.source_url, ancho: copia.width, alto: copia.height };
    }
    return { url: medio.source_url, ancho: detalles.width, alto: detalles.height };
}

/** Crea el <li> de una noticia: título enlazado, fecha y, si tiene, su imagen */
function crearNoticia(noticia) {
    const elemento = document.createElement("li");

    const enlace = document.createElement("a");
    enlace.href = noticia.link;
    enlace.textContent = textoPlano(noticia.title.rendered) || "(Sin título)";

    const fecha = document.createElement("time");
    fecha.dateTime = noticia.date;
    fecha.textContent = formatearFecha(noticia.date);

    elemento.append(enlace, fecha);

    const imagen = imagenDestacada(noticia);
    if (imagen !== null) {
        const img = document.createElement("img");
        img.src = imagen.url;
        img.alt = "";                  // decorativa: el título ya dice de qué va
        if (imagen.ancho && imagen.alto) {
            img.width = imagen.ancho;  // con width y height la página no salta al cargarla
            img.height = imagen.alto;
        }
        img.loading = "lazy";
        elemento.append(img);
    }
    return elemento;
}

/** Vacía la lista y la rellena con las noticias recibidas */
function pintarNoticias(noticias) {
    listaNoticias.replaceChildren();

    if (noticias.length === 0) {
        listaNoticias.hidden = true;
        estadoNoticias.textContent = "Todavía no hay noticias.";
        return;
    }

    for (const noticia of noticias) {
        listaNoticias.append(crearNoticia(noticia));
    }
    listaNoticias.hidden = false;
    estadoNoticias.textContent = "";   // ya no hace falta: se ven las noticias
    estadoNoticias.hidden = true;
}

/** Pide las noticias al WordPress y las muestra; si algo falla, avisa */
async function cargarNoticias() {
    try {
        const noticias = await peticionJSON(URL_NOTICIAS);   // GET: sin opciones
        if (!Array.isArray(noticias)) {
            throw new Error("La respuesta no es una lista de noticias");
        }
        pintarNoticias(noticias);
    } catch (error) {
        // Red caída, WordPress no instalado o respuesta que no es JSON:
        // el resto de la página sigue funcionando, solo se avisa aquí
        listaNoticias.hidden = true;
        estadoNoticias.textContent = "No se han podido cargar las noticias.";
    }
}

cargarNoticias();
