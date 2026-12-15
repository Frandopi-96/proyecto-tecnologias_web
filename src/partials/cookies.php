<?php
/**
 * Descripción: Página de política de cookies
 *
 * @author Paco (persona D)
 */
?>
<section>
    <h2>Política de cookies</h2>
    <p>Este portal es un proyecto académico de la asignatura EI1042. Solo guarda en tu navegador
        lo imprescindible para funcionar y no usa cookies de publicidad ni de terceros.</p>
</section>

<section>
    <h2>¿Qué son las cookies y el localStorage?</h2>
    <p>Una <strong>cookie</strong> es un pequeño dato que el servidor guarda en tu navegador y que
        este le devuelve en cada petición. El <strong>localStorage</strong> también guarda datos en
        tu navegador, pero no se envía al servidor: solo lo lee el JavaScript de la página.</p>
</section>

<section>
    <h2>Qué guarda este portal</h2>
    <table>
        <caption>Datos guardados en tu navegador</caption>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Tipo</th>
                <th>Para qué sirve</th>
                <th>Duración</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>PORTALCULTURAL</td>
                <td>Cookie de sesión</td>
                <td>Mantener tu sesión iniciada</td>
                <td>Hasta que cierras sesión o tras 20 minutos sin actividad</td>
            </tr>
            <tr>
                <td>cookies_aceptadas</td>
                <td>localStorage</td>
                <td>Recordar que has aceptado el aviso de cookies</td>
                <td>Hasta que la borres</td>
            </tr>
            <tr>
                <td>&lt;usuario&gt;Tema, &lt;usuario&gt;TamanoTexto</td>
                <td>localStorage</td>
                <td>Guardar tu personalización (tema y tamaño del texto)</td>
                <td>Hasta que la borres</td>
            </tr>
        </tbody>
    </table>
</section>

<section>
    <h2>Cómo verlas y borrarlas</h2>
    <p>Abre las herramientas de desarrollador del navegador (F12), pestaña <strong>Aplicación</strong>:
        en <em>Cookies</em> y <em>Local Storage</em> puedes verlas y borrarlas. Si borras la cookie
        de sesión, tendrás que volver a iniciar sesión.</p>
</section>
