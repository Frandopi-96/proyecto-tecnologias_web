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
 *   - gestor: además, "Modificar" -> form_acto con ?id=<id> (issue #10) y el botón
 *     "Borrar" (issue #11).
 * Ocultar un enlace no da seguridad: los permisos los comprueba portal.php ($permisos).
 *
 * Borrar (issue #11): al pulsar el botón (evento click) se pide confirmación con confirm(),
 * como en el listado de B3. Si se acepta, fetch envía el id por POST en un FormData a
 * api/borrar_acto.php (Tema 4: "Fetch con FormData"); PHP lo recibe en $_POST como si
 * viniera de un formulario. Después se vuelve a cargar la lista con el mensaje del servidor,
 * sin recargar la página. Si no se puede borrar (por ejemplo, tiene entradas vendidas),
 * se muestra el motivo que envía el servidor.
 *
 * Búsqueda (issue #13): el formulario #filtros-actos (desde, hasta y lugar) no se envía.
 * Sus eventos vuelven a pedir la lista con los filtros en la URL del fetch
 * (api/actos.php?desde=...&hasta=...&lugar=...), sin recargar la página:
 *   - "change" en las fechas: se busca en cuanto se elige el día;
 *   - "input" en el lugar: se espera a que se deje de escribir (ESPERA_LUGAR ms, con
 *     setTimeout/clearTimeout, Tema 4) para no hacer una petición por cada letra;
 *   - "submit" (Enter): se cancela el envío con preventDefault y se busca ya;
 *   - "reset" (Quitar filtros): se vacían los campos y se lista todo otra vez.
 * Si llegan respuestas desordenadas (una petición antigua tarda más que una nueva), solo
 * se pinta la de la última petición: cada una lleva un número y se descartan las viejas.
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
const formFiltros = document.querySelector("#filtros-actos");
const ESPERA_LUGAR = 300;       // ms sin escribir en "Lugar" antes de buscar
let temporizadorLugar = null;   // el setTimeout pendiente de "Lugar" (para poder cancelarlo)
let numPeticion = 0;            // número de la última petición de la lista
const rol = seccionActos.dataset.rol;                       // "anonimo", "client" o "gestor"
const conSesion = (rol === "client" || rol === "gestor");   // el gestor también puede comprar

/**
 * Pide una URL y devuelve su JSON ya convertido (como peticionJSON de B5, vista en teoría).
 * opciones es el segundo parámetro de fetch: vacío para un GET, o { method: "POST", body }.
 * Si el servidor responde con error (respuesta.ok es false), lanza un Error con el mensaje
 * {"error": "..."} que envían nuestras API, o con el código HTTP si no hay mensaje.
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

/** Texto para el usuario a partir de un error. TypeError: fetch no ha recibido respuesta */
function mensajeError(error) {
    return error instanceof TypeError ? "No se ha podido conectar con el servidor." : error.message;
}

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

/** Botón "Borrar" de un acto (solo se crea para el gestor) */
function crearBotonBorrar(acto) {
    const boton = crearElemento("button", "Borrar");
    boton.type = "button";   // no es un botón de formulario: solo lanza el evento click
    boton.classList.add("boton-borrar");
    boton.setAttribute("aria-label", "Borrar el acto " + acto.titulo);
    boton.addEventListener("click", () => borrarActo(acto, boton));
    return boton;
}

/**
 * Borra un acto: confirmación, fetch POST con el id en un FormData y lista otra vez.
 * Mientras se borra, el botón se desactiva para no enviar la petición dos veces.
 */
async function borrarActo(acto, boton) {
    if (!confirm("¿Borrar el acto «" + acto.titulo + "»? No se puede deshacer.")) {
        return;   // ha pulsado Cancelar
    }
    boton.disabled = true;

    const datos = new FormData();   // sin <form>: se añade a mano el único dato que hace falta
    datos.append("id", acto.id);
    try {
        const respuesta = await peticionJSON("api/borrar_acto.php", { method: "POST", body: datos });
        await cargarActos(respuesta.mensaje);   // lista sin el acto borrado, con "Acto ... borrado"
    } catch (error) {
        estadoActos.textContent = mensajeError(error);   // p. ej. "tiene 3 entradas vendidas"
        boton.disabled = false;
    }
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
                                   "Modificar el acto " + acto.titulo),
                       crearBotonBorrar(acto));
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

/** ¿Hay algún filtro escrito? (trim: unos espacios en "Lugar" no cuentan) */
function hayFiltros() {
    return formFiltros.desde.value !== "" || formFiltros.hasta.value !== ""
        || formFiltros.lugar.value.trim() !== "";
}

/**
 * URL de la API con los filtros que tengan valor, p. ej. "api/actos.php?desde=2027-01-01&lugar=teatre".
 * URLSearchParams (Tema 4) escribe los parámetros con el formato de una URL: si el lugar
 * lleva espacios, tildes o "&", los codifica para que no rompan la dirección.
 */
function urlActos() {
    const parametros = new URLSearchParams();
    if (formFiltros.desde.value !== "") parametros.append("desde", formFiltros.desde.value);
    if (formFiltros.hasta.value !== "") parametros.append("hasta", formFiltros.hasta.value);
    if (formFiltros.lugar.value.trim() !== "") parametros.append("lugar", formFiltros.lugar.value.trim());
    const consulta = parametros.toString();
    return consulta === "" ? "api/actos.php" : "api/actos.php?" + consulta;
}

/**
 * Las fechas "desde" y "hasta", ¿tienen sentido? Si "desde" es posterior a "hasta" no se
 * pregunta al servidor (que también lo comprueba): se marca el campo y se explica.
 */
function filtrosValidos() {
    const desde = formFiltros.desde.value;
    const hasta = formFiltros.hasta.value;
    const error = (desde !== "" && hasta !== "" && desde > hasta);   // AAAA-MM-DD: se comparan como texto
    formFiltros.hasta.setAttribute("aria-invalid", error ? "true" : "false");
    if (error) {
        estadoActos.textContent = "La fecha «hasta» no puede ser anterior a «desde».";
    }
    return !error;
}

/** Vacía la lista y la rellena con los actos recibidos */
function pintarActos(actos) {
    listaActos.replaceChildren();   // borra las tarjetas de una carga anterior

    if (actos.length === 0) {
        estadoActos.textContent = hayFiltros()
            ? "Ningún acto coincide con la búsqueda."
            : "Todavía no hay ningún acto.";
        return;
    }

    for (const acto of actos) {
        listaActos.append(crearTarjeta(acto));
    }
    if (hayFiltros()) {
        estadoActos.textContent = actos.length === 1
            ? "1 acto coincide con la búsqueda."
            : actos.length + " actos coinciden con la búsqueda.";
    } else {
        estadoActos.textContent = actos.length === 1 ? "1 acto." : actos.length + " actos.";
    }
}

/**
 * Pide los actos al servidor y los muestra; si algo falla, enseña el motivo.
 * mensaje (opcional): texto que se pone delante del número de actos, p. ej. "Acto ... borrado".
 */
async function cargarActos(mensaje = "") {
    if (!filtrosValidos()) {
        listaActos.replaceChildren();
        return;
    }
    numPeticion++;
    const estaPeticion = numPeticion;   // si al volver ya no es la última, se descarta

    estadoActos.textContent = "Cargando los actos...";
    botonActualizarActos.disabled = true;   // evita pedirlos dos veces a la vez
    try {
        const actos = await peticionJSON(urlActos());   // GET con los filtros: sin opciones
        if (estaPeticion !== numPeticion) return;      // ha llegado tarde: hay otra más nueva
        pintarActos(actos);
        if (mensaje !== "") {
            estadoActos.textContent = mensaje + ". " + estadoActos.textContent;
        }
    } catch (error) {
        if (estaPeticion !== numPeticion) return;
        listaActos.replaceChildren();
        estadoActos.textContent = mensajeError(error);
    } finally {
        botonActualizarActos.disabled = false;   // se ejecuta tanto si ha ido bien como si no
    }
}

// ---------- Eventos ----------

// Función flecha: si se pasara cargarActos directamente, recibiría el evento como "mensaje"
botonActualizarActos.addEventListener("click", () => cargarActos());

// Fechas: se busca en cuanto se elige un día (o se borra)
formFiltros.desde.addEventListener("change", () => cargarActos());
formFiltros.hasta.addEventListener("change", () => cargarActos());

// Lugar: cada letra cancela la espera anterior y empieza otra; se busca cuando pasan
// ESPERA_LUGAR ms sin escribir
formFiltros.lugar.addEventListener("input", () => {
    clearTimeout(temporizadorLugar);
    temporizadorLugar = setTimeout(() => cargarActos(), ESPERA_LUGAR);
});

// Enter en un campo: el formulario no se envía (recargaría la página); se busca ya
formFiltros.addEventListener("submit", (event) => {
    event.preventDefault();
    clearTimeout(temporizadorLugar);
    cargarActos();
});

// Quitar filtros: el evento "reset" llega ANTES de que el navegador vacíe los campos, así
// que la búsqueda se deja para justo después con setTimeout(..., 0)
formFiltros.addEventListener("reset", () => {
    clearTimeout(temporizadorLugar);
    setTimeout(() => cargarActos(), 0);
});

cargarActos();   // primera carga, nada más abrir la página
