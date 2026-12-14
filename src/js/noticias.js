/*
 * Aside asíncrono con las noticias del WordPress. Issue #23 (Tema 4: fetch + API REST).
 *
 * Pide las 3 últimas entradas a la API REST de WordPress, comprueba respuesta.ok
 * y pinta cada una como un <li> con el título enlazado y la fecha en un <time>
 * (misma estructura que js/clientes.js y js/mis_entradas.js).
 * Mensajes: "Cargando...", sin noticias o error de red / servidor.
 *
 * - Los títulos llegan como HTML (title.rendered), con entidades como &#8220;.
 *   Se pasan a texto con DOMParser (no ejecuta scripts) y se pintan con
 *   textContent, nunca con innerHTML.
 * - La fecha llega como "2026-12-14T10:30:00": se pasa a "14/12/2026" partiendo
 *   el texto con split, el mismo formato que usa PHP en el resto del portal.
 *
 * Se carga en el <head> con defer en todas las páginas (portal.php).
 *
 * @author Iker (persona C)
 */

// Relativa a src/portal.php: el WordPress está en htdocs/EI1036_42/wordpress
const URL_NOTICIAS = "../../wordpress/?rest_route=/wp/v2/posts&per_page=3";

const listaNoticias = document.querySelector("#lista-noticias");
const estadoNoticias = document.querySelector("#estado-noticias");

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

/** Crea el <li> de una noticia: título enlazado y fecha */
function crearNoticia(noticia) {
    const elemento = document.createElement("li");

    const enlace = document.createElement("a");
    enlace.href = noticia.link;
    enlace.textContent = textoPlano(noticia.title.rendered) || "(Sin título)";

    const fecha = document.createElement("time");
    fecha.dateTime = noticia.date;
    fecha.textContent = formatearFecha(noticia.date);

    elemento.append(enlace, fecha);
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
        const respuesta = await fetch(URL_NOTICIAS);
        if (!respuesta.ok) {
            throw new Error("Error " + respuesta.status);
        }
        const noticias = await respuesta.json();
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
