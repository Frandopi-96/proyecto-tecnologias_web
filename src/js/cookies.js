/**
 * Descripción: Aviso de cookies
 *
 * @author Paco (persona D)
 */

const avisoCookies = document.getElementById("aviso-cookies");
const botonAceptar = document.getElementById("aceptar-cookies");

if (!document.cookie.includes("cookies_aceptadas=1")) {
    avisoCookies.hidden = false;
}

botonAceptar.addEventListener("click", function () {
    document.cookie = "cookies_aceptadas=1; max-age=31536000; path=/";
    avisoCookies.hidden = true;
});
