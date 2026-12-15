/*
 * Validación del formulario de alta y modificación de actos en el navegador. Issue #10.
 * Tema 3: DOM y eventos. Mismo esquema que js/registro.js (A) y js/compra.js (C):
 *
 * - Evento "input": se valida el campo que cambia y se escribe el mensaje en su
 *   <span class="error-campo">; el campo se marca con aria-invalid (accesibilidad).
 * - Evento "submit": se validan todos; si alguno falla, preventDefault() cancela
 *   el envío y se pone el foco en el primer campo incorrecto.
 * - Evento "reset" (botón Deshacer): se borran los mensajes.
 * - Vista previa de la imagen en un <canvas> antes de enviar (B4 Pas 4): evento "change"
 *   del campo de imagen + FileReader + drawImage, sin deformar la imagen. En la
 *   modificación se dibuja al abrir la imagen que ya tiene el acto. Mientras no hay
 *   imagen, el canvas está oculto (hidden) para no dejar un recuadro vacío.
 * Las mismas reglas se comprueban otra vez en PHP (actos.php): la validación
 * del navegador se puede saltar, la del servidor no.
 *
 * Se carga en el <head> con defer: cuando se ejecuta, el DOM ya existe.
 *
 * @author Jeremy (persona B)
 */

const form = document.querySelector("#form_acto");

// Si actos.php ha mostrado la portada (por ejemplo, el acto no existe) no hay formulario
if (form !== null) {
    const MAX_IMAGEN = 2 * 1024 * 1024;   // 2 MB, como MAX_IMAGEN en actos.php

    // Con JavaScript mostramos nuestros mensajes; sin JavaScript actúan los
    // atributos HTML (required, min, maxlength...). noValidate desactiva los del navegador.
    form.noValidate = true;

    // Reglas de cada campo: devuelven el mensaje de error o "" si es correcto.
    // Las claves son el name de cada campo del formulario.
    const reglas = {
        titulo: () => {
            const valor = form.titulo.value.trim();
            if (valor === "") return "Escribe el título";
            if (valor.length > 150) return "Como máximo 150 caracteres";
            return "";
        },
        descripcion: () => {
            if (form.descripcion.value.trim() === "") return "Escribe una descripción";
            return "";
        },
        fecha: () => {
            if (form.fecha.value === "") return "Elige la fecha";
            if (form.hora.value === "") return "";   // sin hora todavía no se sabe si ha pasado
            // Fecha y hora juntas: "2026-12-19T19:00" lo entiende new Date (hora local).
            // No pueden haber pasado, salvo que sean las que ya tenía el acto (modificación).
            const elegida = form.fecha.value + " " + form.hora.value;
            const momento = new Date(form.fecha.value + "T" + form.hora.value);
            if (momento < new Date() && elegida !== form.fecha.dataset.guardada)
                return "La fecha y la hora ya han pasado";
            return "";
        },
        hora: () => {
            if (form.hora.value === "") return "Elige la hora";
            return "";
        },
        lugar: () => {
            const valor = form.lugar.value.trim();
            if (valor === "") return "Escribe el lugar";
            if (valor.length > 150) return "Como máximo 150 caracteres";
            return "";
        },
        precio: () => {
            const valor = form.precio.value.trim();
            if (valor === "") return "Escribe el precio (0 si es gratis)";
            const precio = Number(valor);
            if (isNaN(precio) || precio < 0 || precio > 9999.99) return "Entre 0 y 9999,99 €";
            return "";
        },
        aforo: () => {
            const valor = form.aforo.value.trim();
            if (!/^\d+$/.test(valor) || Number(valor) < 1) return "Escribe un número entero mayor que 0";
            // min del campo = entradas ya vendidas (si hay): el aforo no puede ser menor
            const minimo = Number(form.aforo.min);
            if (Number(valor) < minimo) return "Ya hay " + minimo + " entradas vendidas: no puede ser menor";
            return "";
        },
        imagen: () => {
            // files: lista de ficheros elegidos (como en canvas_File.js de B4)
            if (form.imagen.files.length === 0) {
                // required solo en el alta o si el acto no tiene imagen; si no, se conserva la actual
                return form.imagen.required ? "Elige una imagen" : "";
            }
            const fichero = form.imagen.files[0];
            if (fichero.type !== "image/png" && fichero.type !== "image/jpeg") return "La imagen debe ser PNG o JPEG";
            if (fichero.size > MAX_IMAGEN) return "La imagen ocupa más de 2 MB";
            return "";
        },
    };

    /** Valida un campo, escribe su mensaje y devuelve true si es correcto */
    function validarCampo(nombre) {
        const mensaje = reglas[nombre]();
        document.querySelector("#error-" + nombre).textContent = mensaje;
        form.elements[nombre].setAttribute("aria-invalid", mensaje === "" ? "false" : "true");
        return mensaje === "";
    }

    // Mientras se rellena: se valida el campo que ha cambiado
    form.addEventListener("input", (event) => {
        const nombre = event.target.name;
        if (nombre in reglas) {
            validarCampo(nombre);
            // si cambia la hora, la regla de la fecha (¿ya ha pasado?) puede cambiar
            if (nombre === "hora" && form.fecha.value !== "") validarCampo("fecha");
        }
    });

    // Al enviar: se validan todos los campos
    form.addEventListener("submit", (event) => {
        let primerError = null;
        for (const nombre in reglas) {
            if (!validarCampo(nombre) && primerError === null) primerError = form.elements[nombre];
        }
        if (primerError !== null) {
            event.preventDefault();   // no se envía el formulario
            primerError.focus();
        }
    });

    // ---------- Vista previa de la imagen en el canvas (B4 Pas 4) ----------
    const canvas = document.querySelector("#vista-imagen");
    const ctx = canvas.getContext("2d");
    const textoVistaPrevia = document.querySelector("#texto-vista-previa");

    /**
     * Muestra u oculta el canvas y su texto «Vista previa:». Empiezan ocultos (atributo
     * hidden en form_acto.php): sin imagen, el recuadro vacío no ocupa sitio.
     */
    function mostrarCanvas(visible) {
        canvas.hidden = !visible;
        textoVistaPrevia.hidden = !visible;
    }

    /**
     * Dibuja la imagen en el canvas sin deformarla: se escala para que quepa entera
     * (Math.min de las dos proporciones) y se centra. Los huecos que quedan a los lados
     * o arriba y abajo se ven con el fondo del canvas (css/actos.css).
     */
    function dibujarVistaPrevia(imagen, descripcion) {
        mostrarCanvas(true);
        const escala = Math.min(canvas.width / imagen.width, canvas.height / imagen.height);
        const ancho = imagen.width * escala;
        const alto = imagen.height * escala;
        ctx.clearRect(0, 0, canvas.width, canvas.height);   // borra la imagen anterior
        ctx.drawImage(imagen, (canvas.width - ancho) / 2, (canvas.height - alto) / 2, ancho, alto);
        canvas.setAttribute("aria-label", descripcion);
    }

    /** Borra el canvas y lo oculta; el motivo queda en su aria-label */
    function vaciarVistaPrevia(descripcion) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        canvas.setAttribute("aria-label", descripcion);
        mostrarCanvas(false);
    }

    /**
     * Carga una imagen a partir de su dirección (una ruta o un data URL) y la dibuja cuando
     * ha terminado de cargar: drawImage no puede dibujar una imagen que aún no ha llegado
     * (por eso se espera al evento "load", como en paso8.js de B4).
     */
    function cargarEnVistaPrevia(direccion, descripcion) {
        const imagen = new Image();
        imagen.addEventListener("load", () => dibujarVistaPrevia(imagen, descripcion));
        imagen.addEventListener("error", () => vaciarVistaPrevia("No se ha podido mostrar la imagen"));
        imagen.src = direccion;
    }

    /** Lo que se ve sin elegir fichero: la imagen actual (modificación) o nada (alta) */
    function mostrarImagenActual() {
        if (canvas.dataset.actual !== "") {
            cargarEnVistaPrevia(canvas.dataset.actual, "Imagen actual del acto");
        } else {
            vaciarVistaPrevia("Todavía no se ha elegido ninguna imagen");
        }
    }

    // Al elegir un fichero (evento "change", como en canvas_File.js de B4). Solo se
    // muestra si pasa la regla de la imagen (PNG o JPEG de hasta 2 MB); si no, el canvas
    // se queda vacío y el error ya sale junto al campo (lo escribe el evento "input").
    // FileReader lee el fichero en el navegador, sin enviarlo: readAsDataURL lo convierte
    // en un texto "data:image/png;base64,..." que sirve como src de una imagen.
    form.imagen.addEventListener("change", () => {
        if (form.imagen.files.length === 0) {
            mostrarImagenActual();   // se ha cancelado la elección del fichero
            return;
        }
        if (reglas.imagen() !== "") {
            vaciarVistaPrevia("La imagen elegida no es válida");
            return;
        }
        const fichero = form.imagen.files[0];
        const lector = new FileReader();
        lector.addEventListener("load", () => {
            cargarEnVistaPrevia(lector.result, "Vista previa de la imagen elegida: " + fichero.name);
        });
        lector.readAsDataURL(fichero);
    });

    // Al deshacer (reset): se borran los mensajes y vuelve la imagen de antes
    form.addEventListener("reset", () => {
        for (const nombre in reglas) {
            document.querySelector("#error-" + nombre).textContent = "";
            form.elements[nombre].removeAttribute("aria-invalid");
        }
        mostrarImagenActual();
    });

    mostrarImagenActual();   // al abrir el formulario
}
