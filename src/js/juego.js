/**
 * Descripción: Juego "Caza la entrada" en Canvas
 *
 * @author Paco
 */

const CLICS_MAX = 10;

const lienzo = document.querySelector("#lienzo-juego");
const ctx = lienzo.getContext("2d");
const salida = document.querySelector("#puntuacion");
const botonReiniciar = document.querySelector("#reiniciar-juego");

const entrada = { x: 0, y: 0, ancho: 80, alto: 40 };
let clics = 0;
let puntos = 0;

const fondo = new Image();
fondo.src = "media/home/teatro.svg";

function dentroDe(r, x, y) {
    return x >= r.x && x <= r.x + r.ancho &&
           y >= r.y && y <= r.y + r.alto;
}

function moverEntrada() {
    entrada.x = Math.floor(Math.random() * (lienzo.width - entrada.ancho));
    entrada.y = Math.floor(Math.random() * (lienzo.height - entrada.alto));
}

function dibujar() {
    ctx.drawImage(fondo, 0, 0, lienzo.width, lienzo.height);

    ctx.fillStyle = "white";
    ctx.font = "16px sans-serif";
    ctx.fillText("Clics: " + clics + "/" + CLICS_MAX + "   Puntos: " + puntos, 10, 20);

    if (clics < CLICS_MAX) {
        ctx.fillStyle = "gold";
        ctx.fillRect(entrada.x, entrada.y, entrada.ancho, entrada.alto);
        ctx.strokeStyle = "black";
        ctx.strokeRect(entrada.x, entrada.y, entrada.ancho, entrada.alto);
        ctx.fillStyle = "black";
        ctx.fillText("ENTRADA", entrada.x + 6, entrada.y + 26);
    } else {
        ctx.fillStyle = "white";
        ctx.font = "28px sans-serif";
        ctx.fillText("¡Fin de la partida!", 85, 160);
    }
}

function empezar() {
    clics = 0;
    puntos = 0;
    salida.value = "";
    moverEntrada();
    dibujar();
}

lienzo.addEventListener("click", function (event) {
    if (clics < CLICS_MAX) {
        if (dentroDe(entrada, event.offsetX, event.offsetY)) {
            puntos++;
        }
        clics++;
        if (clics == CLICS_MAX) {
            salida.value = puntos + " de " + CLICS_MAX;
        } else {
            moverEntrada();
        }
        dibujar();
    }
});

botonReiniciar.addEventListener("click", empezar);
fondo.addEventListener("load", empezar);
