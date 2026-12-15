# Memoria (PDF, máx. 10 páginas) — quién escribe qué

1. **Portada** — título del portal y autores.
2. **Diseño** — requisitos, casos de uso, colores, fuentes, software. _(C, con aportes de todos)_
   Incluir: XAMPP + WordPress, BD `wp_alxxxx` con tablas propias `portal_` (PDO), API REST de WordPress,
   y el esquema de tablas de `docs/BASE_DE_DATOS.md`.
3. **Prototipado** — arquitectura de la información y boceto. _(A)_
4. **Desarrollo e implementación** — cada uno su parte, citando los ficheros. _(A, B, C, D)_
   Cada uno explica: formulario (HTML/CSS, validación DOM, PHP + PDO), listado asíncrono (api + fetch),
   su Canvas y su página estática, indicando el tema o boletín en que se basa.
5. **Evaluación** — pruebas de roles (no registrado, client, gestor) y eventos, errores corregidos. _(todos; coordina B)_
   Cada uno apunta sus pruebas en [PRUEBAS.md](PRUEBAS.md) con la plantilla común.
6. **Bibliografía / webgrafía / consultas a ChatGPT** — no cuenta en las 10 páginas.
7. **Anexo** — capturas grandes; no cuenta en las 10 páginas.

## Errores corregidos (apuntad aquí mientras trabajáis: sirven para el capítulo 5)
| Fecha | Persona | Error | Cómo se corrigió |
|---|---|---|---|
| 2026-11-30 | Paco (D) | Aparecía un "+" suelto encima de la cabecera en todas las páginas | Había un carácter antes de `<?php` en `includedb/gestion_BD.php` (fichero local); se eliminó |
| 2026-12-14 | Paco (D) | El juego no arrancaba si no cargaba la imagen de fondo | Evento `error` de la imagen: se dibuja un fondo de color y el juego funciona igual (`js/juego.js`) |
| 2026-12-14 | Paco (D) | Los mensajes "Pulsa Empezar" y "¡Fin de la partida!" no se leían sobre el fondo | Recuadro oscuro semitransparente detrás del texto (`mostrarMensaje` en `js/juego.js`) |
| 2026-12-14 | Paco (D) | La entrada cambiaba de sitio cada segundo y el juego era demasiado difícil | Ahora cambia cada 2 segundos (`tiempo % 2` en `tictac`, `js/juego.js`) |
| 2026-12-14 | Paco (D) | El juego no se podía jugar con teclado | Mira que se mueve con las flechas (`keydown`) y disparo con Espacio/Enter; canvas con `tabindex="0"` |
| 2026-12-14 | Paco (D) | El aviso de cookies usaba `document.cookie` y `hidden`, que no se ven en la asignatura | Pasa a `localStorage` (B4) y `style.display` (tema 3) (`js/cookies.js`, `partials/footer.php`) |
| 2026-12-15 | Jeremy (B) | En Quiénes somos, con el tema oscuro, los títulos de los tipos de usuario («Si nos visitas sin cuenta»...) eran granates sobre fondo casi negro y no se leían | Regla `html.tema-oscuro .tipos-usuario dt` con el granate claro de los `h2` del tema oscuro (`css/qui_som.css`) |
