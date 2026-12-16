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
| 2026-11-24 | Iker (C) | En la revisión de `estilo.css`: el foco y el borde de los campos no llegaban al contraste 3:1 | Variables nuevas más oscuras (`--color-borde-campo`, `--color-acento-texto`) en `css/estilo.css` |
| 2026-11-24 | Iker (C) | Los estilos del menú (`nav`) también se aplicaban al índice de la política legal | Las reglas del menú pasan a `body > nav` en `css/estilo.css` |
| 2026-11-30 | Paco (D) | Aparecía un "+" suelto encima de la cabecera en todas las páginas | Había un carácter antes de `<?php` en `includedb/gestion_BD.php` (fichero local); se eliminó |
| 2026-12-01 | Iker (C) | En la compra, los actos agotados salían pegados al precio («12,00 €(agotado)») | Espacio delante de «(agotado)» en `partials/form_compra.php` |
| 2026-12-01 | Iker (C) | La política legal hablaba de una cookie de preferencias que ya no existía (pasaron a `localStorage`) | Se actualiza el apartado de cookies de `partials/politica_legal.php` |
| 2026-12-14 | Iker (C) | WordPress no dejaba subir imágenes («Unable to create directory wp-content/uploads») | Crear `wp-content/uploads` con permisos de escritura; documentado en `docs/INSTALACION.md` |
| 2026-12-14 | Paco (D) | El juego no arrancaba si no cargaba la imagen de fondo | Evento `error` de la imagen: se dibuja un fondo de color y el juego funciona igual (`js/juego.js`) |
| 2026-12-14 | Paco (D) | Los mensajes "Pulsa Empezar" y "¡Fin de la partida!" no se leían sobre el fondo | Recuadro oscuro semitransparente detrás del texto (`mostrarMensaje` en `js/juego.js`) |
| 2026-12-14 | Paco (D) | La entrada cambiaba de sitio cada segundo y el juego era demasiado difícil | Ahora cambia cada 2 segundos (`tiempo % 2` en `tictac`, `js/juego.js`) |
| 2026-12-14 | Paco (D) | El juego no se podía jugar con teclado | Mira que se mueve con las flechas (`keydown`) y disparo con Espacio/Enter; canvas con `tabindex="0"` |
| 2026-12-14 | Paco (D) | El aviso de cookies usaba `document.cookie` y `hidden`, que no se ven en la asignatura | Pasa a `localStorage` (B4) y `style.display` (tema 3) (`js/cookies.js`, `partials/footer.php`) |
| 2026-12-15 | Iker (C) | La política legal y el listado de clientes hablaban de una suscripción que se descartó (#20) | Se quita la fila de la política legal y la columna «Suscrito» del listado (con permiso de Juan) |
| 2026-12-15 | Iker (C) | Al pedir más entradas de las que quedaban, con una libre decía «Solo quedan 1 entradas» | Mensaje en singular cuando queda una (`compra.php`) |
| 2026-12-15 | Jeremy (B) | En Quiénes somos, con el tema oscuro, los títulos de los tipos de usuario («Si nos visitas sin cuenta»...) eran granates sobre fondo casi negro y no se leían | Regla `html.tema-oscuro .tipos-usuario dt` con el granate claro de los `h2` del tema oscuro (`css/qui_som.css`) |
| 2026-12-15 | Paco (D) | El validador del W3C daba error en la galería: `<img>` con `src=""` (vacío) | `src` con una imagen provisional (`media/home/generico.svg`), que `js/galeria.js` cambia por la primera foto (`partials/galeria.php`) |
| 2026-12-16 | Paco (D), revisado por Juan (A) | El validador del W3C daba error en Mi perfil: botón «Editar mi avatar» dentro de `<figure>` después del `<figcaption>`, y `<img>` con `src=""` si no hay avatar | El botón sale de la figura (`<div class="avatar-actual">` con la `<figure>` y el botón) y el `src` usa `media/home/generico.svg` (`partials/form_perfil.php`, `css/usuarios.css`) |
| 2026-12-16 | Paco (D), para Iker (C) | La imagen de la noticia del cuentacuentos estaba en `media/galeria/` y pesaba 4,5 MB: al subirla a Medios salía también en la galería | Movida a `media/noticias/` y reducida a 1024 px (161 KB); las 3 noticias del aside, documentadas en `docs/INSTALACION.md` |
