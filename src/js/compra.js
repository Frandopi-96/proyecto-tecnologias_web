/*
 * Formulario de compra de entradas: validación, total y firma en Canvas.
 * Issues #18 (Tema 3: DOM y eventos) y #35 (B4: firma en canvas, Pas_7 y Pas_8).
 *
 * Validación (como js/registro.js):
 * - Evento "input": se valida el campo que cambia, con el mensaje en su
 *   <span class="error-campo">, y se recalcula el total (precio x cantidad).
 * - Evento "submit": se validan todos; si alguno falla, preventDefault() cancela
 *   el envío y se pone el foco en el primer campo incorrecto. Si todo es correcto,
 *   la firma se copia al campo oculto con canvas.toDataURL("image/png").
 * Las mismas reglas se comprueban otra vez en PHP (compra.php): la validación
 * del navegador se puede saltar, la del servidor no.
 *
 * Firma (como la firma en canvas de B4):
 * - mousedown empieza el trazo, mousemove lo sigue y mouseup o mouseleave lo terminan.
 * - Si el canvas se ve más pequeño que su tamaño real (móvil), offsetX/offsetY se
 *   escalan para que el trazo salga justo debajo del ratón.
 * - El fondo es blanco y el trazo negro en los dos temas: la firma es un documento.
 *
 * Se carga en el <head> con defer: cuando se ejecuta, el DOM ya existe.
 *
 * @author Iker (persona C)
 */

const form = document.querySelector("#form_compra");

// Sin actos a la venta no hay formulario: no hay nada que hacer
if (form !== null) {
    const MAX_ENTRADAS = Number(form.cantidad.max);
    const lienzo = document.querySelector("#lienzo-firma");
    const ctx = lienzo.getContext("2d");
    const salidaTotal = document.querySelector("#total");

    let dibujando = false;   // true mientras el botón del ratón está pulsado
    let hayFirma = false;    // para no enviar una firma en blanco

    // Con JavaScript mostramos nuestros mensajes; sin JavaScript actúan los
    // atributos HTML (required, min, max). noValidate desactiva los del navegador.
    form.noValidate = true;

    /** Opción del acto elegido, o null si no hay ninguno */
    function actoElegido() {
        const opcion = form.acto.selectedOptions[0];
        return (opcion && opcion.value !== "") ? opcion : null;
    }

    // Reglas de cada campo: devuelven el mensaje de error o "" si es correcto
    const reglas = {
        acto: () => {
            const opcion = actoElegido();
            if (opcion === null) return "Elige un acto";
            if (Number(opcion.dataset.libres) <= 0) return "Las entradas para este acto están agotadas";
            return "";
        },
        cantidad: () => {
            const valor = form.cantidad.value.trim();
            if (!/^\d+$/.test(valor)) return "Escribe un número entero";
            const cantidad = Number(valor);
            if (cantidad < 1 || cantidad > MAX_ENTRADAS) return "Entre 1 y " + MAX_ENTRADAS + " entradas";
            const opcion = actoElegido();
            if (opcion !== null && cantidad > Number(opcion.dataset.libres))
                return "Solo quedan " + opcion.dataset.libres + " entradas para este acto";
            return "";
        },
        firma: () => hayFirma ? "" : "Firma dentro del recuadro",
    };

    // Elemento al que se pone el foco y se marca como incorrecto en cada regla
    const campos = { acto: form.acto, cantidad: form.cantidad, firma: lienzo };

    /** Valida un campo, escribe su mensaje y devuelve true si es correcto */
    function validarCampo(nombre) {
        const mensaje = reglas[nombre]();
        document.querySelector("#error-" + nombre).textContent = mensaje;
        campos[nombre].setAttribute("aria-invalid", mensaje === "" ? "false" : "true");
        return mensaje === "";
    }

    /** Escribe el total: precio del acto x número de entradas */
    function actualizarTotal() {
        const opcion = actoElegido();
        const cantidad = Number(form.cantidad.value);
        if (opcion === null) {
            salidaTotal.textContent = "elige un acto";
        } else if (Number(opcion.dataset.precio) === 0) {
            salidaTotal.textContent = "entrada libre";
        } else if (!Number.isInteger(cantidad) || cantidad < 1) {
            salidaTotal.textContent = "elige cuántas entradas";
        } else {
            const total = Number(opcion.dataset.precio) * cantidad;
            salidaTotal.textContent = total.toLocaleString("es-ES", { style: "currency", currency: "EUR" });
        }
    }

    // Mientras se rellena: se valida el campo que ha cambiado y se recalcula el total
    form.addEventListener("input", (event) => {
        const nombre = event.target.name;
        if (nombre === "acto" || nombre === "cantidad") {
            validarCampo(nombre);
            // al cambiar de acto, las plazas libres cambian: se revisa la cantidad
            if (nombre === "acto" && form.cantidad.value !== "") validarCampo("cantidad");
            actualizarTotal();
        }
    });

    // Al enviar: se validan todos los campos y se copia la firma al campo oculto
    form.addEventListener("submit", (event) => {
        let primerError = null;
        for (const nombre in reglas) {
            if (!validarCampo(nombre) && primerError === null) primerError = campos[nombre];
        }
        if (primerError !== null) {
            event.preventDefault();   // no se envía el formulario
            primerError.focus();
        } else {
            form.firma.value = lienzo.toDataURL("image/png");
        }
    });

    // ---------- Firma en el canvas ----------

    /** Deja el lienzo en blanco (la firma se guarda con fondo blanco) */
    function limpiarLienzo() {
        ctx.fillStyle = "#ffffff";
        ctx.fillRect(0, 0, lienzo.width, lienzo.height);
        hayFirma = false;
    }

    /** Posición del ratón en píxeles del canvas (puede verse más pequeño en el móvil) */
    function posicion(event) {
        return {
            x: event.offsetX * lienzo.width / lienzo.clientWidth,
            y: event.offsetY * lienzo.height / lienzo.clientHeight,
        };
    }

    lienzo.addEventListener("mousedown", (event) => {
        dibujando = true;
        const p = posicion(event);
        ctx.strokeStyle = "#000000";
        ctx.lineWidth = 2;
        ctx.lineCap = "round";
        ctx.lineJoin = "round";
        ctx.beginPath();
        ctx.moveTo(p.x, p.y);
        ctx.lineTo(p.x, p.y);   // un clic sin mover también deja un punto
        ctx.stroke();
        hayFirma = true;
    });

    lienzo.addEventListener("mousemove", (event) => {
        if (!dibujando) return;
        const p = posicion(event);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
    });

    // Al soltar el botón o salir del lienzo se acaba el trazo (y se quita el error si lo había)
    lienzo.addEventListener("mouseup", () => {
        dibujando = false;
        validarCampo("firma");
    });
    lienzo.addEventListener("mouseleave", () => { dibujando = false; });

    document.querySelector("#limpiar-firma").addEventListener("click", () => {
        limpiarLienzo();
        document.querySelector("#error-firma").textContent = "";
        lienzo.removeAttribute("aria-invalid");
    });

    // Estado inicial: lienzo en blanco y total del acto que venga ya elegido
    limpiarLienzo();
    actualizarTotal();
}
