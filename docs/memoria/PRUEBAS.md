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
_Pendiente de rellenar._

## D — Juego, ranking, galería y cookies (Paco)
_Pendiente de rellenar._
