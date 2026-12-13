/*
 * Listado asíncrono de actos. Issue #12 (Tema 4: fetch + JSON + DOM).
 *
 * Pide api/actos.php con fetch, comprueba respuesta.ok y crea con el DOM una tarjeta
 * <article class="acto"> por acto (la misma estructura que los destacados de la portada).
 * Los datos se escriben con textContent (nunca innerHTML): así un título con HTML se
 * muestra como texto y no se ejecuta.
 * Mensajes en #estado-actos: cargando, cuántos actos hay, lista vacía o error.
 *
 * Errores (Tema 4, "¿Cuándo se rechaza la promesa de fetch?"):
 *   - Un 404 o un 500 es una respuesta válida: la promesa se cumple, así que hay que
 *     mirar respuesta.ok y lanzar nosotros el error (throw new Error).
 *   - Si no hay respuesta (servidor caído, sin red), fetch se rechaza con un TypeError.
 *
 * Enlaces de cada tarjeta según quién mira (data-rol de la <section>, lo pone PHP):
 *   - con sesión (client o gestor): "Comprar" -> form_compra con ?acto=<id>, si el acto
 *     no se ha celebrado y quedan plazas (el formulario de compra sale con ese acto elegido);
 *   - sin sesión: "Inicia sesión para comprar" -> login;
 *   - gestor: además, "Modificar" -> form_acto con ?id=<id> (issue #10).
 * Ocultar un enlace no da seguridad: los permisos los comprueba portal.php ($permisos).
 *
 * Las fechas, el precio y la imagen llegan ya preparados desde PHP: aquí solo se pintan.
 * Se carga en el <head> con defer: cuando se ejecuta, el DOM ya existe.
 *
 * @author Jeremy (persona B)
 */

const seccionActos = document.querySelector(".listado-actos");
const listaActos = document.querySelector("#lista-actos");
const estadoActos = document.querySelector("#estado-actos");
const botonActualizarActos = document.querySelector("#actualizar-actos");
const rol = seccionActos.dataset.rol;                       // "anonimo", "client" o "gestor"
const conSesion = (rol === "client" || rol === "gestor");   // el gestor también puede comprar

/** Crea un elemento con su texto (textContent: el texto nunca se interpreta como HTML) */
function crearElemento(etiqueta, texto) {
    const elemento = document.createElement(etiqueta);
    elemento.textContent = texto;
    return elemento;
}

/** Añade a la lista <dl> una pareja <dt>nombre</dt><dd>valor</dd> */
function anadirDato(lista, nombre, valor) {
    const dd = document.createElement("dd");
    dd.append(valor);   // valor puede ser un texto o un elemento (por ejemplo, un <time>)
    lista.append(crearElemento("dt", nombre), dd);
}

/**
 * Crea un enlace con aspecto de botón (clase .boton de estilo.css).
 * aria-label da el texto completo al lector de pantalla: en la lista hay muchos
 * "Comprar" iguales y así se sabe de qué acto es cada uno.
 */
function crearEnlace(texto, url, descripcion) {
    const enlace = crearElemento("a", texto);
    enlace.href = url;
    enlace.classList.add("boton");
    enlace.setAttribute("aria-label", descripcion);
    return enlace;
}

/** Párrafo con los enlaces de la tarjeta según el rol, o null si no le toca ninguno */
function crearEnlaces(acto) {
    const enlaces = document.createElement("p");
    enlaces.classList.add("enlaces-acto");

    const sePuedeComprar = !acto.celebrado && acto.libres > 0;
    if (sePuedeComprar && conSesion) {
        enlaces.append(crearEnlace("Comprar", "portal.php?action=form_compra&acto=" + acto.id,
                                   "Comprar entradas para " + acto.titulo));
    } else if (sePuedeComprar) {
        enlaces.append(crearEnlace("Inicia sesión para comprar", "portal.php?action=login_user",
                                   "Inicia sesión para comprar entradas para " + acto.titulo));
    }
    if (rol === "gestor") {
        enlaces.append(crearEnlace("Modificar", "portal.php?action=form_acto&id=" + acto.id,
                                   "Modificar el acto " + acto.titulo));
    }
    return enlaces.children.length > 0 ? enlaces : null;
}

/** Crea la tarjeta <article class="acto"> de un acto */
function crearTarjeta(acto) {
    const tarjeta = document.createElement("article");
    tarjeta.classList.add("acto");
    if (acto.celebrado) {
        tarjeta.classList.add("celebrado");
    }

    const imagen = document.createElement("img");
    imagen.src = acto.imagen;
    imagen.width = 320;
    imagen.height = 180;
    imagen.alt = "Imagen del acto " + acto.titulo;

    // Fecha dentro de <time datetime="..."> (HTML semántico, como en la portada)
    const fecha = crearElemento("time", acto.fecha);
    fecha.dateTime = acto.fecha_iso;

    const datos = document.createElement("dl");
    anadirDato(datos, "Fecha", fecha);
    anadirDato(datos, "Lugar", acto.lugar);
    anadirDato(datos, "Precio", acto.precio);
    if (!acto.celebrado) {
        anadirDato(datos, "Plazas libres", acto.libres > 0 ? String(acto.libres) : "Agotado");
    }

    tarjeta.append(imagen, crearElemento("h3", acto.titulo));
    if (acto.celebrado) {
        const aviso = crearElemento("p", "Ya celebrado");
        aviso.classList.add("aviso-celebrado");
        tarjeta.append(aviso);
    }
    const descripcion = crearElemento("p", acto.descripcion);
    descripcion.classList.add("descripcion");
    tarjeta.append(descripcion, datos);

    const enlaces = crearEnlaces(acto);
    if (enlaces !== null) {
        tarjeta.append(enlaces);
    }
    return tarjeta;
}

/** Vacía la lista y la rellena con los actos recibidos */
function pintarActos(actos) {
    listaActos.replaceChildren();   // borra las tarjetas de una carga anterior

    if (actos.length === 0) {
        estadoActos.textContent = "Todavía no hay ningún acto.";
        return;
    }

    for (const acto of actos) {
        listaActos.append(crearTarjeta(acto));
    }
    estadoActos.textContent = actos.length === 1 ? "1 acto." : actos.length + " actos.";
}

/** Pide los actos al servidor y los muestra; si algo falla, enseña el motivo */
async function cargarActos() {
    estadoActos.textContent = "Cargando los actos...";
    botonActualizarActos.disabled = true;   // evita pedirlos dos veces a la vez
    try {
        const respuesta = await fetch("api/actos.php");
        if (!respuesta.ok) {
            // La API responde {"error": "..."} con 500; si no es JSON, se deja el código
            let mensaje = "Error " + respuesta.status + " al cargar los actos";
            try {
                const datos = await respuesta.json();
                if (datos.error) mensaje = datos.error;
            } catch (e) {
                // la respuesta no era JSON: se queda el mensaje con el código
            }
            throw new Error(mensaje);
        }
        const actos = await respuesta.json();
        pintarActos(actos);
    } catch (error) {
        listaActos.replaceChildren();
        // TypeError: fetch no ha recibido respuesta (servidor caído o sin red)
        estadoActos.textContent = error instanceof TypeError
            ? "No se ha podido conectar con el servidor."
            : error.message;
    } finally {
        botonActualizarActos.disabled = false;   // se ejecuta tanto si ha ido bien como si no
    }
}

botonActualizarActos.addEventListener("click", cargarActos);
cargarActos();   // primera carga, nada más abrir la página
