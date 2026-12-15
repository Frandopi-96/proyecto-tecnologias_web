<?php
/**
 * Página Qui som: presentación del portal y del grupo (página estática, Tema 1). Issue #34.
 *
 * - Texto pensado para el público: qué es el portal, qué puede hacer cada tipo de usuario
 *   (no registrado, registrado y gestor, los 3 roles del enunciado), quién lo ha hecho y
 *   cómo contactar. Sin detalles técnicos: esos van en la memoria.
 * - HTML semántico: <section> por bloque con aria-labelledby (el lector de pantalla anuncia
 *   cada zona con su título), <dl> para los tipos de usuario (término + descripción),
 *   una lista <ul> con un <article> por persona del grupo y <address> para el contacto.
 * - Accesible: un único <h1> (en header.php) y después <h2>/<h3> en orden. Los enlaces
 *   dicen adónde llevan ("Ver los actos", no "pulsa aquí").
 * - Los enlaces a Registrarse e Iniciar sesión solo salen sin sesión: con sesión,
 *   portal.php los rechazaría ("Ya has iniciado sesión").
 * - Estilos en css/qui_som.css, con las variables de css/estilo.css (también en tema oscuro).
 *
 * @author Jeremy (persona B)
 */

// Grupo: nombre y qué ha hecho cada uno, contado para el público
$equipo = [
    ["nombre" => "Jeremy Diaz",
     "parte"  => "Gestión de los actos",
     "texto"  => "El alta, la modificación y el borrado de actos, y el listado con la búsqueda por fecha y lugar."],
    ["nombre" => "Juan Carmona",
     "parte"  => "Cuentas de usuario",
     "texto"  => "El registro, el inicio de sesión, el perfil con tu avatar y la página principal."],
    ["nombre" => "Iker Figols",
     "parte"  => "Compra de entradas",
     "texto"  => "La compra con firma, tus entradas, la política legal y el aspecto visual del portal."],
    ["nombre" => "Francisco Doñate",
     "parte"  => "Juego y galería",
     "texto"  => "El juego con su ranking de puntuaciones, la galería de imágenes y la política de cookies."],
];
?>
<section class="qui-som" aria-labelledby="titulo-qui-som">
    <h2 id="titulo-qui-som">Quiénes somos</h2>
    <p>Somos un grupo de cuatro estudiantes de la <strong>Universitat Jaume I</strong> y este portal
        es nuestro proyecto de la asignatura <strong>EI1042 Tecnologías y Aplicaciones Web</strong>.</p>
    <p>Queríamos reunir en un solo sitio la oferta cultural de Castelló: conciertos, teatro, danza,
        cine y exposiciones. Aquí puedes encontrar los actos por fecha o por lugar, ver el precio y
        las plazas que quedan y comprar tus entradas sin moverte de casa.</p>
    <p>Es un proyecto académico: los actos y las entradas son ficticios y no se cobra nada.</p>
</section>

<section class="qui-som" aria-labelledby="titulo-que-puedes-hacer">
    <h2 id="titulo-que-puedes-hacer">Qué puedes hacer en el portal</h2>
    <dl class="tipos-usuario">
        <dt>Si nos visitas sin cuenta</dt>
        <dd>Consulta todos los actos y búscalos por fecha o por lugar, mira la galería y juega a
            nuestro juego. <a href="portal.php?action=listado_actos">Ver los actos</a></dd>

        <dt>Si te registras</dt>
        <dd>Además, puedes comprar entradas, consultarlas cuando quieras y personalizar tu perfil
            (tema claro u oscuro, tamaño del texto y tu propio avatar).
<?php if (!esta_logueado()) { ?>
            <a href="portal.php?action=form_user">Crear una cuenta</a>
<?php } ?>
        </dd>

        <dt>Si eres gestor del portal</dt>
        <dd>Das de alta los actos, los modificas o los borras, y ves la lista de clientes registrados.</dd>
    </dl>
</section>

<section class="qui-som" aria-labelledby="titulo-equipo">
    <h2 id="titulo-equipo">El equipo</h2>
    <ul class="equipo">
<?php foreach ($equipo as $persona) { ?>
        <li>
            <article>
                <h3><?php print(htmlspecialchars($persona["nombre"])); ?></h3>
                <p class="parte"><?php print(htmlspecialchars($persona["parte"])); ?></p>
                <p><?php print(htmlspecialchars($persona["texto"])); ?></p>
            </article>
        </li>
<?php } ?>
    </ul>
</section>

<section class="qui-som" aria-labelledby="titulo-contacto">
    <h2 id="titulo-contacto">Contacto</h2>
    <p>¿Tienes alguna duda o sugerencia sobre el portal? Escríbenos:</p>
    <address>
        <!-- PENDIENTE: el mismo correo de contacto que partials/politica_legal.php, cuando lo decida el grupo -->
        <a href="mailto:contacto@portalcultural.example">contacto@portalcultural.example</a>
    </address>
    <p>Para saber qué datos guardamos y cómo los tratamos, consulta la
        <a href="portal.php?action=politica_legal">política legal</a>.</p>
</section>
