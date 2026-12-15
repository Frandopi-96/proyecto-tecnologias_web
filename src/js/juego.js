/**
 * Descripción: Juego "Caza la entrada" en Canvas
 *
 * @author Paco (persona D)
 */

const DURACION = 20;
const PASO_MIRA = 20;

const lienzo = document.querySelector("#lienzo-juego");
const ctx = lienzo.getContext("2d");
const salida = document.querySelector("#puntuacion");
const botonEmpezar = document.querySelector("#empezar-juego");

const entrada = { x: 0, y: 0, ancho: 80, alto: 40 };
const mira = { x: 200, y: 150 };
let puntos = 0;
let tiempo = DURACION;
let jugando = false;
let temporizador = null;
let fondoCargado = false;

const fondo = new Image();

function dentroDe(r, x, y) {
    return x >= r.x && x <= r.x + r.ancho &&
           y >= r.y && y <= r.y + r.alto;
}

function moverEntrada() {
    entrada.x = Math.floor(Math.random() * (lienzo.width - entrada.ancho));
    entrada.y = Math.floor(Math.random() * (lienzo.height - entrada.alto));
}

function dibujarFondo() {
    if (fondoCargado) {
        ctx.drawImage(fondo, 0, 0, lienzo.width, lienzo.height);
    } else {
        ctx.fillStyle = "#2b1a1a";
        ctx.fillRect(0, 0, lienzo.width, lienzo.height);
    }
}

function dibujarMira() {
    ctx.strokeStyle = "white";
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.arc(mira.x, mira.y, 10, 0, Math.PI * 2);
    ctx.moveTo(mira.x - 15, mira.y);
    ctx.lineTo(mira.x + 15, mira.y);
    ctx.moveTo(mira.x, mira.y - 15);
    ctx.lineTo(mira.x, mira.y + 15);
    ctx.stroke();
}

function mostrarMensaje(texto, x) {
    ctx.fillStyle = "rgba(0, 0, 0, 0.7)";
    ctx.fillRect(50, 120, 300, 60);
    ctx.fillStyle = "white";
    ctx.font = "26px sans-serif";
    ctx.fillText(texto, x, 160);
}

function dibujar() {
    dibujarFondo();

    ctx.fillStyle = "white";
    ctx.font = "16px sans-serif";
    ctx.fillText("Tiempo: " + tiempo + " s   Puntos: " + puntos, 10, 20);

    if (jugando) {
        ctx.fillStyle = "gold";
        ctx.fillRect(entrada.x, entrada.y, entrada.ancho, entrada.alto);
        ctx.strokeStyle = "black";
        ctx.lineWidth = 1;
        ctx.strokeRect(entrada.x, entrada.y, entrada.ancho, entrada.alto);
        ctx.fillStyle = "black";
        ctx.fillText("ENTRADA", entrada.x + 6, entrada.y + 26);
        dibujarMira();
    } else {
        if (tiempo == 0) {
            mostrarMensaje("¡Fin de la partida!", 95);
        } else {
            mostrarMensaje("Pulsa Empezar", 120);
        }
    }
}

function disparar(x, y) {
    if (!jugando) {
        return;
    }
    if (dentroDe(entrada, x, y)) {
        puntos++;
        moverEntrada();
    }
    dibujar();
}

function terminar() {
    clearInterval(temporizador);
    jugando = false;
    tiempo = 0;
    salida.value = puntos;
    dibujar();
}

function tictac() {
    tiempo--;
    if (tiempo <= 0) {
        terminar();
    } else {
        if (tiempo % 2 == 0) {
            moverEntrada();
        }
        dibujar();
    }
}

function empezar() {
    clearInterval(temporizador);
    puntos = 0;
    tiempo = DURACION;
    salida.value = "";
    jugando = true;
    moverEntrada();
    dibujar();
    temporizador = setInterval(tictac, 1000);
    lienzo.focus();
}

lienzo.addEventListener("mousemove", function (event) {
    mira.x = event.offsetX;
    mira.y = event.offsetY;
    if (jugando) {
        dibujar();
    }
});

lienzo.addEventListener("click", function (event) {
    disparar(event.offsetX, event.offsetY);
});

lienzo.addEventListener("keydown", function (event) {
    if (event.key == "ArrowLeft") {
        mira.x = Math.max(0, mira.x - PASO_MIRA);
    } else if (event.key == "ArrowRight") {
        mira.x = Math.min(lienzo.width, mira.x + PASO_MIRA);
    } else if (event.key == "ArrowUp") {
        mira.y = Math.max(0, mira.y - PASO_MIRA);
    } else if (event.key == "ArrowDown") {
        mira.y = Math.min(lienzo.height, mira.y + PASO_MIRA);
    } else if (event.key == " " || event.key == "Enter") {
        disparar(mira.x, mira.y);
    } else {
        return;
    }
    event.preventDefault();
    if (jugando) {
        dibujar();
    }
});

botonEmpezar.addEventListener("click", empezar);

fondo.addEventListener("load", function () {
    fondoCargado = true;
    dibujar();
});
fondo.addEventListener("error", function () {
    fondoCargado = false;
    dibujar();
});
fondo.src = "media/home/teatro.svg";
