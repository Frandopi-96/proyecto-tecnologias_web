/**
 * Descripción: Aviso de cookies
 *
 * @author Paco (persona D)
 */

const avisoCookies = document.getElementById("aviso-cookies");
const botonAceptar = document.getElementById("aceptar-cookies");

if (localStorage.getItem("cookies_aceptadas") != "1") {
    avisoCookies.style.display = "";
}

botonAceptar.addEventListener("click", function () {
    localStorage.setItem("cookies_aceptadas", "1");
    avisoCookies.style.display = "none";
});
