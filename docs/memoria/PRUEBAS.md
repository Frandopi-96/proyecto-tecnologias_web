# Pruebas del portal (capítulo 5 de la memoria: Evaluación)

El enunciado pide en la Evaluación *"les proves que heu realitzat per a comprovar el correcte
funcionament dels rols d'usuaris i/o accions associades a events"* y *"els errors corregits més
rellevants"*. Este fichero reúne las pruebas de las cuatro partes con el mismo formato, para pasarlas
a la memoria. Coordina B (Jeremy).

## Cómo rellenar vuestra parte
1. Copiad la plantilla de abajo en la sección de vuestra parte.
2. Una fila por prueba, agrupadas por rol: **anónimo** (sin sesión), **cliente** y **gestor**.
   Probad también lo que **no** debe poder hacer cada rol (escribir la URL a mano, llamar a la API).
3. Incluid los errores de validación (en el servidor, no solo en el navegador), los eventos del DOM
   y la accesibilidad (teclado, foco, `label`, tema oscuro, lector de pantalla).
4. Resultado: **OK**, **Fallo** o **Pendiente**. Si algo falla y lo corregís, apuntadlo en la tabla
   «Errores corregidos» de [INDICE.md](INDICE.md) y poned la prueba como **OK (corregido)**.

Cuentas de prueba: cada uno en su BD local. Hace falta un usuario con rol `client` y otro con rol
`gestor` (cómo crearlo: `docs/INSTALACION.md`, apartado 6).

### Plantilla
| Nº | Rol | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|---|
| X1 | Anónimo | … | … | OK |

---

## A — Usuarios, perfil y portada (Juan)
_Pendiente de rellenar._

## B — Actos (Jeremy)
Páginas y ficheros: formulario de alta y modificación (`actos.php`, `partials/form_acto.php`,
`js/actos.js`), borrado (`api/borrar_acto.php`), listado y búsqueda (`partials/listado_actos.php`,
`js/listado_actos.js`, `api/actos.php`), instalación (`instalar.php`) y Quiénes somos
(`partials/qui_som.php`).

**Cómo se ha probado:** en el navegador y con peticiones directas al servidor (`curl`). Las peticiones
directas envían el formulario o llaman a la API **sin pasar por el JavaScript**, que es lo que haría
alguien que quisiera saltarse la validación o los permisos: así se comprueba que el servidor también
los aplica. Las pruebas de navegador (eventos, teclado, tema oscuro, móvil) se han hecho con Chrome,
también de forma automática, y revisando capturas de pantalla.

### Anónimo (sin sesión)
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| B-A1 | Abrir el listado de actos | El menú no tiene «Nuevo acto» | OK |
| B-A1b | Mirar las tarjetas del listado | Ofrecen «Inicia sesión para comprar»; no hay «Modificar» ni «Borrar» | OK |
| B-A2 | Escribir a mano `portal.php?action=form_acto` | Formulario de login con «Debes iniciar sesión para acceder a esa página»; no se ve el formulario de actos | OK |
| B-A3 | Enviar el formulario de actos (`guardar_acto`) por POST | Se pide iniciar sesión y no se crea ningún acto | OK |
| B-A4 | Llamar a `api/actos.php` | 200 con la lista de actos en JSON (es pública) | OK |
| B-A5 | Llamar a `api/borrar_acto.php` por POST | 403 «Debes iniciar sesión»; no se borra nada | OK |
| B-A6 | Abrir `instalar.php` con el portal ya instalado | 403 «solo el gestor puede volver a ejecutar la instalación» | OK |
| B-A7 | Abrir una acción con un enlace desde otra web (sin referer del portal) | «Acceso no permitido» y se muestra la portada | OK |

### Cliente
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| B-C1 | Abrir el listado de actos | El menú no tiene «Nuevo acto» | OK |
| B-C1b | Mirar las tarjetas del listado | Tienen «Comprar» (si quedan plazas) pero no «Modificar» ni «Borrar» | OK |
| B-C2 | Escribir a mano `portal.php?action=form_acto` | «Autorización no permitida» y se muestra la portada | OK |
| B-C3 | Enviar el formulario de actos (`guardar_acto`) por POST | «Autorización no permitida» y no se crea ningún acto | OK |
| B-C4 | Llamar a `api/borrar_acto.php` por POST | 403 «No tienes permiso para esta consulta»; no se borra nada | OK |
| B-C5 | Abrir `instalar.php` | 403 | OK |

### Gestor: alta de actos
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| B-G1 | Abrir el listado | El menú tiene «Nuevo acto» | OK |
| B-G1b | Mirar las tarjetas del listado | Cada tarjeta tiene «Modificar» y «Borrar» | OK |
| B-G2 | Abrir «Nuevo acto» | Formulario vacío con el botón «Crear acto» | OK |
| B-G3 | Crear un acto con datos correctos e imagen PNG | Va al listado con «Acto «…» creado»; la imagen queda en `media/actos/<id>.png` | OK |
| B-G4 | Recargar (F5) el listado después de crear | No se crea otro acto (el alta redirige al listado) y el mensaje no se repite | OK |
| B-G5 | Enviar sin título (saltándose el JavaScript) | «El título es obligatorio» | OK |
| B-G6 | Fecha ya pasada | «La fecha y la hora del acto ya han pasado» | OK |
| B-G7 | Fecha que no existe (31 de febrero) | «La fecha no es válida» | OK |
| B-G8 | Hora 25:00 | «La hora no es válida» | OK |
| B-G9 | Precio negativo o con letras | «El precio debe ser un número entre 0 y 9999,99» | OK |
| B-G10 | Aforo 0 o con decimales (2.5) | «El aforo debe ser un número entero mayor que 0» | OK |
| B-G11 | Alta sin imagen | «La imagen es obligatoria» | OK |
| B-G12 | Un fichero de texto renombrado a `.png` | «La imagen debe ser PNG o JPEG» (se mira el contenido, no la extensión) | OK |
| B-G13 | Enviar con errores | El formulario vuelve a salir con lo escrito; no se crea ningún acto | OK |

### Gestor: modificación
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| B-G14 | Pulsar «Modificar» en un acto | Formulario con sus datos y el botón «Guardar cambios» | OK |
| B-G15 | Cambiar datos sin elegir imagen nueva | «Acto «…» modificado»; se conserva la imagen anterior | OK |
| B-G16 | `form_acto&id=99999` o `id=abc` | «El acto que quieres modificar no existe» | OK |
| B-G17 | Bajar el aforo por debajo de las entradas vendidas | «Ya se han vendido N entradas: el aforo no puede ser menor» | OK |
| B-G18 | Título con HTML (`<script>alert(1)</script>`) | Se ve como texto en el listado y en el formulario; no se ejecuta | OK |

### Gestor: vista previa de la imagen en Canvas (B4 Pas 4)
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| B-V1 | Abrir «Nuevo acto» | No sale la vista previa: un recuadro vacío no ocupa sitio | OK |
| B-V2 | Elegir una foto vertical (`change`) | Aparece «Vista previa:» con la foto entera y centrada, con huecos a los lados: no se deforma | OK |
| B-V3 | Elegir otra imagen | Sustituye a la anterior, sin restos | OK |
| B-V4 | Elegir un fichero que no es una imagen | La vista previa se oculta y sale el error junto al campo | OK |
| B-V5 | «Deshacer» en el alta | La vista previa se vuelve a ocultar | OK |
| B-V6 | Abrir «Modificar» en un acto con imagen | Se dibuja la imagen actual del acto | OK |
| B-V7 | Elegir otra imagen y pulsar «Deshacer» en la modificación | Vuelve la imagen actual | OK |
| B-V7b | Abrir «Modificar» en un acto sin imagen guardada | No sale la vista previa hasta elegir una imagen | OK |
| B-V8 | Pantalla de móvil | La vista previa cabe y mantiene la proporción | OK |

### Gestor: borrado
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| B-G19 | Pulsar «Borrar» y luego «Cancelar» | Sale la confirmación y no se borra nada | OK |
| B-G20 | Borrar un acto sin entradas | Desaparece de la lista sin recargar la página, con «Acto «…» borrado»; se borra su imagen | OK |
| B-G21 | Borrar un acto con entradas vendidas | No se borra; mensaje «No se puede borrar «…»: tiene N entradas vendidas» (409) | OK |
| B-G22 | Llamar a `api/borrar_acto.php` por GET | 405: borrar solo se acepta por POST | OK |
| B-G23 | Borrar con `id=abc` / con un id que no existe | 400 / 404 con su mensaje | OK |
| B-G24 | Abrir `instalar.php` como gestor | 200; dice que las tablas ya existían y no duplica los actos | OK |

### Enlace «Volver a los actos» (formulario de actos y compra de entradas)
| Nº | Rol | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|---|
| B-N1 | Cliente | En Actos, «Comprar» en una tarjeta | El formulario de compra tiene «Volver a los actos» a continuación de «Comprar», algo más separado | OK |
| B-N2 | Cliente | Entrar en «Comprar entradas» desde el menú y pulsar el enlace | También sale, y lleva al listado de actos (no a la página anterior) | OK |
| B-N3 | Gestor | «Nuevo acto» y «Modificar» | Sale a continuación de «Guardar cambios» y «Deshacer», algo más separado, y lleva al listado | OK |
| B-N4 | Gestor | Llegar al enlace con Tab y pulsar Enter | El foco se ve y lleva al listado | OK |
| B-N5 | Gestor | Tema oscuro | Contorno granate claro, igual que «Deshacer» | OK |
| B-N6 | Cliente / gestor | Pantalla de móvil | Los botones no se salen: si no caben, «Volver a los actos» baja a otra línea, alineado a la izquierda | OK |

### Búsqueda (cualquier rol)
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| B-B1 | Desde 01/01/2027 hasta 31/01/2027 | Solo los actos de enero de 2027 | OK |
| B-B2 | Lugar «TEATRE principal» | Los actos del Teatre Principal (no distingue mayúsculas) | OK |
| B-B3 | El mismo día en «Desde» y «Hasta» | Salen los actos de ese día | OK |
| B-B4 | Fecha inexistente en la URL de la API | 400 «La fecha «desde» no es válida» | OK |
| B-B5 | «Desde» posterior a «Hasta» | En el navegador se marca el campo y no se pregunta al servidor; la API responde 400 | OK |
| B-B6 | Lugar de más de 150 caracteres | 400 | OK |
| B-B7 | Inyección SQL en el lugar (`' OR 1=1 -- `) | Ningún acto y ningún error: el texto se busca tal cual | OK |
| B-B8 | Lista sin filtros | Primero los próximos, del más cercano al más lejano; al final los ya celebrados | OK |

### Eventos del DOM (navegador)
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| B-E1 | Escribir en un campo del formulario de actos (`input`) | El mensaje de error aparece o desaparece mientras se escribe | OK |
| B-E2 | Pulsar «Crear acto» con campos mal (`submit`) | No se envía; el foco va al primer campo incorrecto | OK |
| B-E3 | Pulsar «Deshacer» (`reset`) | Se vacían los campos y desaparecen los mensajes | OK |
| B-E4 | Elegir una fecha en los filtros (`change`) | La lista se actualiza sin recargar la página | OK |
| B-E5 | Escribir en «Lugar» (`input` con espera) | La lista se actualiza al dejar de escribir, no con cada letra | OK |
| B-E6 | Pulsar Enter en un filtro (`submit`) | Busca sin recargar la página | OK |
| B-E7 | «Quitar filtros» (`reset`) | Se vacían los filtros y vuelve la lista completa | OK |
| B-E8 | «Actualizar lista» (`click`) | Se vuelve a pedir la lista | OK |
| B-E9 | Apagar Apache y pulsar «Actualizar lista» | «No se ha podido conectar con el servidor.» | OK (sin conexión simulada en Chrome) |

### Accesibilidad (navegador)
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| B-X1 | Recorrer el formulario, los filtros y el listado solo con el teclado (Tab, Enter, Espacio) | Se llega a todo y se ve dónde está el foco | OK |
| B-X2 | Pulsar en el texto de cada `label` | El cursor va a su campo | OK |
| B-X3 | Activar el tema oscuro y el texto grande (Mi perfil) | Formulario, listado y Quiénes somos se leen bien y no se descolocan | OK (corregido, ver INDICE.md) |
| B-X4 | Lector de pantalla (Orca) en el listado | Anuncia «Cargando…», el número de actos y los errores (`role="status"`); cada botón dice de qué acto es | OK (árbol de accesibilidad de Chrome; con Orca no se ha probado) |
| B-X5 | Ventana estrecha (móvil) | Las tarjetas se colocan en una columna | OK |

### Quiénes somos
| Nº | Rol | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|---|
| B-Q1 | Anónimo | Abrir «Quiénes somos» desde el enlace del pie | La página se ve, con el enlace «Crear una cuenta» | OK |
| B-Q2 | Cliente / gestor | Abrir «Quiénes somos» | Igual, pero sin «Crear una cuenta» | OK |

## C — Compra de entradas y diseño (Iker)
Páginas y ficheros: compra con firma (`compra.php`, `partials/form_compra.php`, `js/compra.js`),
Mis entradas (`partials/mis_entradas.php`, `js/mis_entradas.js`, `api/mis_entradas.php`), aside con
el tiempo y las noticias (`partials/noticias.php`, `js/tiempo.js`, `js/noticias.js`), política legal
(`partials/politica_legal.php`) y hoja de estilos común (`css/estilo.css`).

**Cómo se ha probado:** las pruebas de servidor, con peticiones directas (un script de Python que
hace de navegador sin JavaScript): así se comprueba que PHP valida y aplica los permisos aunque alguien
se salte el JavaScript. Se ha usado un cliente de prueba creado con el formulario de registro y la
cuenta de gestor; al terminar se borraron las compras, las firmas y el cliente de prueba.
Los casos de error del aside (WordPress u Open-Meteo caídos) se han simulado ejecutando el JavaScript
con Node. Las pruebas de navegador (eventos, teclado, tema oscuro, ventana estrecha) se han hecho en Zen (Firefox).

### Anónimo (sin sesión)
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| C-A1 | Mirar el menú | No tiene «Comprar entradas» ni «Mis entradas» | OK |
| C-A2 | Escribir a mano `portal.php?action=form_compra` | Login con «Debes iniciar sesión para acceder a esa página» | OK |
| C-A3 | Enviar una compra (`comprar`) por POST | Se pide iniciar sesión y no se guarda ninguna compra | OK |
| C-A4 | Escribir a mano `portal.php?action=mis_entradas` | Login con «Debes iniciar sesión…» | OK |
| C-A5 | Llamar a `api/mis_entradas.php` | 403 `{"error": "Debes iniciar sesión"}` | OK |
| C-A6 | Abrir la política legal desde el pie | Se ve, con los enlaces a la política de cookies y a Open-Meteo | OK |

### Cliente: compra y firma
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| C-C1 | Mirar el menú | Tiene «Comprar entradas» y «Mis entradas» | OK |
| C-C2 | Abrir el formulario de compra | Solo salen los actos que no se han celebrado | OK |
| C-C3 | Pulsar «Comprar» en el listado de actos (`?acto=<id>`) | El formulario sale con ese acto elegido | OK |
| C-C4 | Comprar 2 entradas con firma | «Compra realizada: 2 entradas para «…»»; la firma queda en `media/firmas/<id>.png` (PNG de 400×150) | OK |
| C-C5 | Cantidad 0, 11, 1.5 o «abc» (saltándose el JavaScript) | «El número de entradas debe estar entre 1 y 10» | OK |
| C-C6 | Pedir más entradas de las que quedan | «Solo quedan N entradas para este acto» / «Solo queda 1 entrada…» | OK (corregido, ver INDICE.md) |
| C-C7 | Comprar las últimas plazas y volver a comprar | «Las entradas para este acto están agotadas» | OK |
| C-C8 | Mirar un acto agotado en el formulario | Sale desactivado y con «(agotado)» | OK |
| C-C9 | Enviar sin firma | «Falta la firma: firma dentro del recuadro» | OK |
| C-C10 | Enviar como firma un texto que no es una imagen | «La firma no es una imagen válida…» (se mira el contenido, no la cabecera) | OK |
| C-C11 | Enviar una firma de más de 200 KB | «La firma ocupa demasiado…» | OK |
| C-C12 | Comprar un acto ya celebrado, uno que no existe o `2 OR 1=1` | «Elige un acto de la lista»; no se guarda nada | OK |
| C-C13 | Cantidad con HTML (`"><script>alert(1)</script>`) | Al volver a mostrar el formulario sale escapada; no se ejecuta | OK |
| C-C14 | Enviar la compra desde otra web (referer de fuera) | «Acceso no permitido» y se muestra la portada | OK |
| C-C15 | Escribir a mano `portal.php?action=listado_clientes` | «Autorización no permitida» | OK |

### Cliente: Mis entradas
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| C-C16 | Abrir Mis entradas sin compras | `api/mis_entradas.php` devuelve `[]`; la página dice «Todavía no has comprado entradas» con enlace a la compra | OK |
| C-C17 | Abrir Mis entradas después de comprar | Cada compra con su acto, fecha, lugar, número y total (2 × 12 € = «24,00 €») | OK |
| C-C18 | Compra de un acto gratis | Total «Entrada libre» | OK |
| C-C19 | Compra de un acto ya celebrado | Sale en gris con «Ya celebrado» | OK |

### Gestor
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| C-G1 | Mirar el menú y abrir el formulario de compra | El gestor también puede comprar | OK |
| C-G2 | Comprar 1 entrada | «Compra realizada…» | OK |
| C-G3 | Abrir Mis entradas | Solo sus compras, no las de los clientes | OK |
| C-G4 | El cliente abre Mis entradas | No ve la compra del gestor (el id del cliente sale de la sesión, no de la petición) | OK |

### Aside: el tiempo y las noticias
| Nº | Rol | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|---|
| C-N1 | Los tres | Abrir 14 páginas (portada, actos, juego, galería, compra, Mis entradas, perfil, clientes…) | El aside sale una vez, después del contenido y antes del pie | OK |
| C-N2 | Cualquiera | Abrir cualquier página | 3 noticias con título enlazado, fecha e imagen destacada; «Ahora: N °C» | OK |
| C-N3 | Cualquiera | WordPress sin entradas | «Todavía no hay noticias.» | OK (simulado) |
| C-N4 | Cualquiera | WordPress no responde, 404 o respuesta que no es una lista | «No se han podido cargar las noticias.»; el resto de la página funciona | OK (simulado) |
| C-N5 | Cualquiera | Noticia sin imagen o con la imagen borrada | La noticia sale sin imagen | OK (simulado) |
| C-N6 | Cualquiera | Título de WordPress con entidades (`&#8220;`) | Se ve el carácter (“), no el código | OK (simulado) |
| C-N7 | Cualquiera | Open-Meteo no responde o no trae la temperatura | «No se ha podido consultar el tiempo.»; las noticias siguen saliendo | OK (simulado) |

### Eventos del DOM (navegador)
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| C-E1 | Cambiar el acto o la cantidad (`input`) | El total se recalcula; el error del campo aparece o desaparece | OK |
| C-E2 | Pulsar «Comprar» con campos mal o sin firmar (`submit`) | No se envía; el foco va al primer campo incorrecto | OK |
| C-E3 | Firmar con el ratón (`mousedown`, `mousemove`, `mouseup`, `mouseleave`) | Se dibuja el trazo; al soltar desaparece el error de la firma | OK |
| C-E4 | Pulsar «Borrar firma» (`click`) | El recuadro queda en blanco | OK |
| C-E5 | Firmar con la ventana estrecha (canvas más pequeño) | El trazo sale donde está el ratón | OK |
| C-E6 | «Actualizar lista» en Mis entradas (`click`) | Se vuelve a pedir la lista | OK |

### Accesibilidad (navegador)
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| C-X1 | Recorrer la compra, Mis entradas y el aside con el teclado | Se llega a todo y se ve el foco (la firma necesita ratón: limitación conocida) | OK |
| C-X2 | Pulsar en el texto de cada `label` | El cursor va a su campo | OK |
| C-X3 | Tema oscuro y texto grande (Mi perfil) en todas las páginas de C | Se lee bien y no se descoloca; la firma sigue sobre fondo blanco | OK |
| C-X4 | Contraste de los colores de `estilo.css` | Texto AA (4,5:1) y elementos no textuales 3:1 | OK (corregido, ver INDICE.md) |

## D — Juego, ranking, galería y cookies (Paco)
Páginas y ficheros: juego (`partials/juego.php`, `js/juego.js`, `css/juego.css`), puntuación y
ranking (`js/puntuacion.js`, `api/guardar_puntuacion.php`, `partials/ranking.php`, `api/ranking.php`),
galería (`partials/galeria.php`, `js/galeria.js`, `css/galeria.css`) y cookies (`partials/cookies.php`,
`js/cookies.js`, `css/cookies.css`, aviso en `partials/footer.php`).

**Cómo se ha probado:** en Firefox, con las cuentas de cliente y gestor y sin sesión. Las pruebas de
servidor se han hecho llamando a la API con `fetch` desde la consola, **sin pasar por el formulario
ni por su JavaScript**, para comprobar que PHP también valida. Los datos se han mirado en phpMyAdmin
y al terminar se borraron las puntuaciones de prueba.

### Anónimo (sin sesión)
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| D-A1 | Entrar por primera vez | Sale el aviso de cookies; al aceptarlo desaparece y no vuelve a salir | OK |
| D-A2 | Abrir «Política de cookies» desde el pie | Tabla con la cookie de sesión y lo guardado en `localStorage` | OK |
| D-A3 | Abrir el Juego y pulsar «Empezar» | Cuenta atrás de 20 s; la entrada cambia de sitio cada 2 s; acertar suma un punto | OK |
| D-A4 | Dejar que se acabe el tiempo | «¡Fin de la partida!» y los puntos en su campo | OK |
| D-A5 | Guardar sin jugar o con el nombre vacío | «Juega una partida antes de guardar» / error junto al nombre; no se envía | OK |
| D-A6 | Guardar con nombre | «Puntuación guardada»; `cliente_id` NULL; el ranking se actualiza sin recargar | OK |
| D-A7 | Llamar a `api/guardar_puntuacion.php` con puntos «abc» o 500, nombre vacío o de 31 caracteres | 400 con «La puntuación no es válida» / «El nombre debe tener entre 1 y 30 caracteres»; no se guarda nada | OK |
| D-A8 | Llamar a `api/guardar_puntuacion.php` con GET | 405 | OK |
| D-A9 | Guardar el nombre `<b>x</b>` | En el ranking se ve el texto tal cual, sin negrita | OK |
| D-A10 | Abrir la Galería | Imagen con su pie «(1 de 8)»; cambia sola cada 4 s y tras la última vuelve a la primera | OK |
| D-A11 | Pulsar «Anterior», «Siguiente» y «Pausa» | Cambia la imagen; «Pausa» la para y pasa a «Reanudar» | OK |
| D-A12 | Cambiar la URL de la API REST por una que no existe | «No se ha podido cargar la galería: HTTP 404» | OK (simulado) |

### Cliente
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| D-C1 | Abrir el Juego | El nombre ya sale escrito con su usuario | OK |
| D-C2 | Guardar una puntuación | La fila tiene en `cliente_id` el id del cliente (phpMyAdmin) | OK |

### Gestor
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| D-G1 | Jugar, guardar y abrir la Galería | Funciona igual; la fila tiene el id del gestor | OK |

### Eventos del DOM (navegador)
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| D-E1 | Mover el ratón y hacer clic en el canvas (`mousemove`, `click`) | La mira sigue al ratón y el clic dispara | OK |
| D-E2 | Bloquear la imagen de fondo del juego (evento `error`) | Sale un fondo liso y el juego funciona | OK (corregido, ver INDICE.md) |
| D-E3 | Escribir y borrar el nombre (`input`) | El error aparece y desaparece al momento | OK |

### Accesibilidad (navegador)
| Nº | Qué se hace | Resultado esperado | Resultado |
|---|---|---|---|
| D-X1 | Llegar al canvas con Tab y jugar con flechas y Espacio/Enter | Se ve el foco; la mira se mueve y dispara sin desplazar la página | OK (corregido, ver INDICE.md) |
| D-X2 | Tema oscuro (Mi perfil) en el juego, ranking, galería y cookies | Todo se lee bien | OK |
