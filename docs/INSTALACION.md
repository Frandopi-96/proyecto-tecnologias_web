# Instalación del entorno (cada persona en su ordenador)

Basado en los Seminarios 1 y 2 y en el Tema 2 (apartado 9, PDO). Ejemplos con XAMPP en Linux
(`/opt/lampp`). En Windows la carpeta equivalente es `C:\xampp\htdocs`.

## 1. XAMPP (Seminario 1)
1. Arranca XAMPP: `sudo /opt/lampp/lampp start` (o desde el panel, "Start" en Apache y MySQL).
2. Comprueba <http://localhost> y <http://localhost/phpmyadmin>.

## 2. WordPress (Seminario 2)
1. Descomprime WordPress en `htdocs/EI1036_42/wordpress`.
2. En phpMyAdmin crea la BD `wp_alxxxx` y el usuario `alxxxx` / contraseña `uji` con todos los
   permisos sobre localhost (`alxxxx` = tu usuario de la UJI).
3. Copia `wp-config-sample.php` como `wp-config.php` y rellena `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_HOST`.
4. Abre <http://localhost/EI1036_42/wordpress/> y completa la instalación.
5. Para el aside y la galería (API REST, Tema 4), desde el escritorio de WordPress:
   - Crea las **3 entradas** de la tabla «Noticias del aside» (abajo), cada una con su **imagen destacada**.
   - Sube a Medios las **8 imágenes de la galería** que están en `src/media/galeria/`, cada una
     con su **texto alternativo** (tabla de abajo). Así todos veis la misma galería.
     Antes, deja que Apache pueda guardarlas:
     ```bash
     mkdir -p /opt/lampp/htdocs/EI1036_42/wordpress/wp-content/uploads
     chmod 777 /opt/lampp/htdocs/EI1036_42/wordpress/wp-content/uploads
     ```
   - Comprueba: <http://localhost/EI1036_42/wordpress/?rest_route=/wp/v2/posts> devuelve JSON.

### Imágenes de la galería
Fotos de Unsplash (licencia Unsplash: uso gratuito). Citarlas en la bibliografía de la memoria.

| Fichero | Texto alternativo | Autor | Original |
|---|---|---|---|
| `concierto-publico.jpg` | Público en un concierto | Evgeniy Smersh | <https://unsplash.com/es/fotos/una-gran-multitud-de-personas-en-un-concierto-SA79HCaxNeM> |
| `concierto-rock.jpg` | Banda de rock tocando en el escenario | Sebastian Ervi | <https://unsplash.com/es/fotos/banda-de-rock-en-el-escenario-uCZVEo8iT9Q> |
| `teatro.jpg` | Escenario de teatro con telón rojo | nooooodles 1337 | <https://unsplash.com/es/fotos/escenario-de-cortina-roja-m3th3rIQ9-w> |
| `opera.jpg` | Escenario de ópera con decoración dorada | Alexandr Istomin | <https://unsplash.com/es/fotos/un-escenario-adornado-de-oro-y-rojo-con-cortinas-rojas-f78PJNzR0bs> |
| `orquesta.jpg` | Orquesta ensayando en el escenario | Myznik Egor | <https://unsplash.com/es/fotos/musicos-tocando-instrumentos-en-el-escenario-durante-los-ensayos-h31H2oCMQQo> |
| `danza.jpg` | Bailarina de ballet | Hudson Hintze | <https://unsplash.com/es/fotos/fotografia-de-bailarina-bailando-pzgn0feLJwg> |
| `cine.jpg` | Sala de cine vacía con pantalla | Peter Herrmann | <https://unsplash.com/es/fotos/sala-de-cine-vintage-vacia-con-pantalla-R5afJZi-NvY> |
| `cantante.jpg` | Cantante con micrófono en un concierto | Austin Neill | <https://unsplash.com/es/fotos/persona-que-sostiene-el-microfono-kd5OtJ-ubIE> |


### Noticias del aside
El aside muestra el título, la fecha y la imagen destacada de las 3 últimas entradas. Las imágenes
están en `src/media/galeria/` (las dos primeras) y en `src/media/noticias/`.

| Título de la entrada | Imagen destacada | Texto alternativo | Autor y original |
|---|---|---|---|
| Vuelve el ciclo de cine clásico con «Casablanca» | `galeria/cine.jpg` | Sala de cine vacía con pantalla | (tabla de la galería) |
| «La casa de Bernarda Alba» llega en enero | `galeria/opera.jpg` | Escenario de ópera con decoración dorada | (tabla de la galería) |
| Cuentacuentos de invierno para toda la familia | `noticias/cuentacuentos.jpg` | Libros infantiles al lado de un peluche | kaboompics (Pexels, licencia Pexels): <https://www.pexels.com/es-es/foto/libros-oso-de-peluche-osito-de-peluche-juguetes-4887203/> |

### Dónde tiene que estar WordPress
El aside y la galería piden los datos con la ruta relativa `../../wordpress/` desde `src/`:
WordPress tiene que estar **en la misma carpeta que el repositorio** (como en el esquema del paso 3).
Si lo tienes en otro sitio, crea un enlace en la carpeta que contiene el repo, por ejemplo:
`ln -s /ruta/a/tu/wordpress wordpress`.

## 3. El portal (este repositorio)
Apache solo sirve lo que está dentro de `htdocs`, así que clona el repo ahí:
```bash
sudo chown -R $USER /opt/lampp/htdocs/EI1036_42      # para poder escribir sin sudo
cd /opt/lampp/htdocs/EI1036_42
git clone https://github.com/Frandopi-96/proyecto-tecnologias_web.git
```
Resultado:
```
htdocs/EI1036_42/
  wordpress/                  ← WordPress (Seminario 2)
  proyecto-tecnologias_web/   ← nuestro portal
```

## 4. Datos de la base de datos (como gestion_BD.php del Tema 2)
```bash
cd /opt/lampp/htdocs/EI1036_42/proyecto-tecnologias_web/src/includedb
cp gestion_BD.example.php gestion_BD.php
```
Pon en `gestion_BD.php` **los mismos datos que en tu `wp-config.php`** (`wp_alxxxx`, `alxxxx`, `uji`).
Este fichero tiene contraseñas: **no se sube** (está en `.gitignore`).

Para que el portal pueda guardar las imágenes de Canvas (firmas y avatares) y las de los actos:
```bash
mkdir -p ../media/firmas ../media/avatares ../media/actos
chmod 777 ../media/firmas ../media/avatares ../media/actos
```

## 5. Crear las tablas
Abre una vez <http://localhost/EI1036_42/proyecto-tecnologias_web/src/instalar.php>.
Crea las tablas `portal_...` dentro de `wp_alxxxx` (la BD ya existe: es la de WordPress) e inserta
actos de ejemplo. La página dice qué tablas ha creado y cuántos actos ha insertado.
- Se puede volver a ejecutar sin problema: no toca las tablas que ya existen ni duplica los actos.
  Pero una vez instalado **solo lo puede abrir el gestor** (la primera vez no hay usuarios, así que lo abre cualquiera).
- Los datos son de tu ordenador: lo que hagas en tu BD no lo ven los demás.
- **Si cambia el esquema de alguna tabla**, `CREATE TABLE IF NOT EXISTS` no la modifica: en phpMyAdmin
  borra las tablas `portal_...` (primero `portal_entradas`, que depende de las otras) y vuelve a abrir `instalar.php`.

## 6. Crear un gestor (como en B3)
1. Regístrate en el portal con el formulario de registro (queda con rol `client`).
2. En phpMyAdmin → `wp_alxxxx` → tabla `portal_clientes`, cambia el `rol` de ese usuario a `gestor`.
3. Ten también otro usuario `client` para probar ese rol.

## 7. Abrir el portal
<http://localhost/EI1036_42/proyecto-tecnologias_web/src/portal.php>

## Problemas típicos
| Síntoma | Causa |
|---|---|
| "Error al acceder a la base de datos" | MySQL parado o datos de `gestion_BD.php` incorrectos |
| `Table 'wp_alxxxx.portal_...' doesn't exist` | Falta ejecutar `instalar.php` |
| Página en blanco | Activa `ini_set('display_errors', 1);` y mira el error |
| El aside o la galería no cargan | WordPress sin entradas/imágenes o URL de la API REST mal escrita |
| No se guardan firmas/avatares/imágenes de actos | Faltan permisos en `media/firmas`, `media/avatares` o `media/actos` |
| WordPress: "Unable to create directory wp-content/uploads/..." al subir una imagen | Falta la carpeta `wp-content/uploads` con permisos de escritura (ver el paso 5 de WordPress) |
