<?php
/**
 * Manual de uso en español (pestaña "Manual de uso" de los ajustes).
 *
 * @package MTF_Radio
 */

defined( 'ABSPATH' ) || exit;

$mtf_radio_rest = rest_url( MTF_Radio_Rest::NS . '/' );
?>
<div class="mtfr-manual">

	<p><strong>MTF Radio</strong> pone en tu sitio un reproductor de tu emisora en vivo. Usa varios servidores: si uno falla, pasa solo a otro que esté transmitiendo, reconecta cuando el internet del oyente se corta y vuelve al servidor principal cuando se recupera. Muestra la canción que suena y un aviso del equipo, puede ir como barra fija en todo el sitio, arrancar sola al abrir la página y lleva estadísticas de audiencia anónimas. No usa cookies ni guarda datos personales de los oyentes.</p>

	<ol class="mtfr-toc">
		<li><a href="#mtfr-inicio">Puesta en marcha</a></li>
		<li><a href="#mtfr-mostrar">Dónde mostrar el reproductor</a></li>
		<li><a href="#mtfr-apariencia">Apariencia</a></li>
		<li><a href="#mtfr-fallas">Cómo reacciona ante fallas</a></li>
		<li><a href="#mtfr-titulos">Canción que suena</a></li>
		<li><a href="#mtfr-central">Configuración central (app y web juntas)</a></li>
		<li><a href="#mtfr-cache">Caché y rendimiento</a></li>
		<li><a href="#mtfr-estadisticas">Estadísticas</a></li>
		<li><a href="#mtfr-privacidad">Privacidad</a></li>
		<li><a href="#mtfr-problemas">Problemas frecuentes</a></li>
		<li><a href="#mtfr-tecnico">Datos técnicos</a></li>
		<li><a href="#mtfr-creditos">Créditos</a></li>
	</ol>

	<h2 id="mtfr-inicio">1. Puesta en marcha</h2>
	<p><strong>Instalar en otro sitio:</strong> en el escritorio de WordPress ve a <strong>Plugins → Añadir nuevo → Subir plugin</strong>, elige el archivo <code>mtf-radio.zip</code>, pulsa <em>Instalar ahora</em> y luego <em>Activar</em>. Para actualizar a una versión nueva se hace igual: WordPress pregunta si quieres reemplazar la versión instalada; los ajustes y las estadísticas se conservan.</p>
	<p>Después, en 3 pasos:</p>
	<ol>
		<li>En <strong>MTF Radio → Configuración → General</strong> escribe el <strong>nombre de la emisora</strong> y elige el <strong>logo</strong> (cuadrado, ideal 512 × 512 px).</li>
		<li>En <strong>Servidores</strong> pega las direcciones de tus streams, <strong>una por línea y en orden de preferencia</strong> (el primero es el principal). Deben empezar por <code>https://</code>. Ejemplos: <code>https://servidor.com:8000/stream</code>, <code>https://servidor.com/listen/miradio/radio.mp3</code>.</li>
		<li>Guarda y agrega el reproductor a una página con el bloque <strong>MTF Radio</strong> o el código <code>[mtf_radio]</code>.</li>
	</ol>
	<p class="mtfr-tip">Si tu emisora tiene una app que lee su configuración de Firebase u otra dirección, ponla en <strong>Configuración central</strong>: así, al cambiar un servidor, se actualizan la app y la web a la vez (sección 6).</p>

	<h2 id="mtfr-mostrar">2. Dónde mostrar el reproductor</h2>
	<table>
		<tr><th>Forma</th><th>Cómo</th></tr>
		<tr><td><strong>Bloque</strong></td><td>En el editor, botón <strong>+</strong> → busca <em>MTF Radio</em>. En la barra lateral eliges el estilo y, en la pestaña <em>Estilos</em>, colores, tamaño de letra, márgenes y bordes de ese reproductor.</td></tr>
		<tr><td><strong>Código corto</strong></td><td><code>[mtf_radio]</code> en cualquier página o entrada. Opcional: <code>[mtf_radio estilo="compacto"]</code> o <code>[mtf_radio estilo="tarjeta"]</code>.</td></tr>
		<tr><td><strong>Widget</strong></td><td>Apariencia → Widgets → <em>MTF Radio</em> (en temas que usan widgets).</td></tr>
		<tr><td><strong>Barra fija</strong></td><td>MTF Radio → Configuración → Apariencia → <em>Barra fija</em>. Aparece abajo (o arriba) en todas las páginas. Si el sitio tiene botones flotantes abajo (WhatsApp, chat, "volver arriba"), la barra los sube para no taparlos.</td></tr>
		<tr><td><strong>Ventana aparte</strong></td><td>El enlace <em>Escuchar en ventana aparte</em> abre un reproductor pequeño que <strong>sigue sonando mientras el oyente navega</strong> por el sitio (al cambiar de página, el reproductor normal se detiene). También se puede enlazar directo: <code><?php echo esc_html( add_query_arg( 'mtf_radio', 'popup', home_url( '/' ) ) ); ?></code></td></tr>
	</table>
	<p>Si hay varios reproductores en la misma página (por ejemplo el bloque y la barra fija), todos controlan el mismo audio. Si se abre la ventana aparte, el de la página se pausa solo para que no suenen dos a la vez.</p>

	<h2 id="mtfr-apariencia">3. Apariencia</h2>
	<p>En <strong>MTF Radio → Configuración → Apariencia</strong>, con vista previa en vivo:</p>
	<ul>
		<li><strong>Usar el diseño del tema</strong>: toma la letra y los colores de tu sitio (en temas de bloques usa su color principal; en los demás, el color de sus enlaces y botones). Ideal si quieres que se vea como parte de la página. Con <em>Color de acento</em> puedes escoger tú el color del botón sin dejar el diseño del tema.</li>
		<li><strong>Personalizado</strong>: eliges los colores del botón, acento, fondo, superficie, texto secundario y error. <em>Restaurar colores iniciales</em> vuelve a los de fábrica.</li>
		<li><strong>Estilo</strong>: <em>Tarjeta</em> (grande) o <em>Compacto</em>.</li>
		<li><strong>Esquinas</strong>: redondeadas o rectas.</li>
	</ul>
	<p><strong>Barra fija</strong> (misma pestaña, más abajo):</p>
	<ul>
		<li><strong>Diseño de la barra</strong>: igual que el reproductor, diseño del tema, o colores propios (fondo, texto, botón y acento).</li>
		<li><strong>Tamaño</strong>: normal o delgada.</li>
		<li><strong>Qué muestra</strong>: logo, canción que suena y <em>Escuchar en ventana aparte</em>, cada uno se puede quitar.</li>
		<li><strong>En el celular</strong>: barra completa, o solo el botón y el nombre para que ocupe menos.</li>
		<li><strong>Botón de reproducir</strong>: a la derecha o a la izquierda de la barra.</li>
		<li><strong>Minimizar</strong>: un botón convierte la barra en una burbuja redonda con el logo, en la esquina de abajo a la derecha. Si está sonando, un anillo gira y un punto rojo late, para que se note que el audio sigue. Al tocarla vuelve la barra. Minimizar no detiene el audio, y se recuerda solo mientras la pestaña está abierta (sin cookies).</li>
		<li><strong>Ampliar</strong>: un botón abre un panel grande con el logo, el nombre, <em>EN VIVO</em>, la canción y un botón grande; de fondo usa el logo de la emisora difuminado. Se cierra con la flecha, con la tecla Esc o tocando fuera. Abrirlo o cerrarlo no corta el audio.</li>
		<li><strong>Control de volumen</strong>: solo en computadores. En celulares y tabletas no aparece, porque ahí se usan los botones del aparato (en iPhone y iPad el navegador ni siquiera permite cambiarlo). Se recuerda solo mientras la pestaña está abierta.</li>
	</ul>
	<p>La barra va de borde a borde, con esquinas rectas, y toma los colores del tema o los que elijas. Mientras suena, una luz recorre la línea de arriba y el botón suelta una onda suave. Si el visitante pidió reducir el movimiento en su aparato, estas animaciones se apagan.</p>
	<p>Los botones <em>Tarjeta</em>, <em>Compacto</em> y <em>Barra</em> de la vista previa cambian lo que ves; <em>Ver como celular</em> la muestra angosta. Nada se aplica al sitio hasta que pulsas <em>Guardar cambios</em>.</p>
	<h3>Reproducción automática</h3>
	<p>En <strong>General → Al abrir la página</strong> puedes hacer que la radio empiece sola. Los navegadores (Chrome, Safari, Firefox) casi siempre <strong>bloquean el sonido automático</strong> hasta que el visitante toca la página: en ese caso aparece el aviso <em>Toca cualquier parte de la página para empezar a escuchar</em> y la radio arranca con el primer toque, clic o tecla. Si el visitante la pausa, no vuelve a arrancar sola mientras sigue navegando (se recuerda solo en su navegador, en esa pestaña). Si ya suena en la ventana aparte o en otra pestaña del sitio, no la interrumpe.</p>
	<p>Además, cada bloque <strong>MTF Radio</strong> se puede ajustar por separado en el editor (pestaña <em>Estilos</em>): color de fondo y de texto, tamaño de letra, márgenes, relleno y bordes.</p>

	<h2 id="mtfr-fallas">4. Cómo reacciona ante fallas</h2>
	<p>No hay que tocar nada: el reproductor se recupera solo.</p>
	<ul>
		<li>Cada vez que se da ▶ abre una <strong>conexión nueva</strong>: se escucha en vivo aunque haya estado mucho rato en pausa.</li>
		<li>Si no suena en 15 segundos, o se queda “cargando” más de 15 segundos, reintenta. Tras <strong>2 fallos</strong> en un servidor consulta cuáles están transmitiendo y pasa al primero disponible.</li>
		<li>Si el oyente <strong>se queda sin internet</strong>, espera a que vuelva y reconecta solo (no se culpa al servidor).</li>
		<li>Si ya probó todos, reintenta cada 30 segundos durante 15 minutos; después pide tocar ▶.</li>
		<li>Mientras suena un servidor de respaldo, revisa el principal cada 2 minutos y vuelve a él cuando lo ve transmitiendo dos veces seguidas.</li>
		<li>Si el servidor queda “con relleno” (publicado pero sin señal real), lo detecta y cambia de servidor para que no se oiga ruido.</li>
	</ul>
	<p>Mensajes que puede ver el oyente (ninguno culpa a nadie sin saber dónde está la falla):</p>
	<table>
		<tr><th>Situación</th><th>Mensaje</th></tr>
		<tr><td>Sin internet</td><td>Tu conexión a internet no está disponible. La radio vuelve sola cuando regrese.</td></tr>
		<tr><td>La emisora transmite pero la conexión es mala</td><td>La emisora está al aire, pero la conexión está lenta o inestable. Seguimos intentando.</td></tr>
		<tr><td>La emisora no transmite</td><td>La emisora no está transmitiendo en este momento. La radio vuelve sola apenas regrese la señal.</td></tr>
		<tr><td>Ningún servidor responde</td><td>El servidor de la emisora no responde en este momento. La radio vuelve sola apenas se restablezca.</td></tr>
		<tr><td>No se sabe</td><td>Reconectando con la emisora…</td></tr>
	</table>

	<h2 id="mtfr-titulos">5. Canción que suena</h2>
	<p>En <strong>General → Canción que suena</strong> eliges de dónde sale el título:</p>
	<ul>
		<li><strong>Automático</strong> (recomendado): usa la <em>dirección de títulos</em> si existe; si no, lo lee del servidor de streaming (Icecast/AzuraCast).</li>
		<li><strong>Dirección de títulos</strong>: un JSON que publica tu computador de emisión, con este formato:
			<pre>{ "titulo": "Canción - Artista", "actualizado": 1795450000 }</pre>
			<code>actualizado</code> son los segundos Unix del último envío. Si pasan más de <strong>60 minutos</strong> sin actualizarse, el título deja de mostrarse (el envío se detuvo).</li>
		<li>El reproductor pregunta la canción cada 20 segundos, apenas el oyente vuelve a la pestaña o desbloquea el celular, y cada consulta va con una marca distinta para que ningún caché del camino entregue una respuesta vieja. Si pasa 1 minuto sin una respuesta nueva, oculta el título hasta confirmarlo, para que nunca quede una canción pegada.</li>
		<li><strong>Servidor (Icecast)</strong>: el título que publica el servidor en su página de estado.</li>
	</ul>
	<p>El título se muestra completo, tal como llega, y se actualiza cada 20 segundos mientras suena. También aparece en la pantalla de bloqueo del celular.</p>

	<h2 id="mtfr-central">6. Configuración central (app y web juntas)</h2>
	<p>En <strong>General → Configuración central</strong> puedes poner una dirección que el plugin lee cada 5 minutos. Si se escribe, <strong>manda sobre la lista de servidores</strong> de los ajustes, que queda como respaldo. Si esa dirección no responde, se usa la última configuración buena que se leyó.</p>
	<p><strong>Documento de Firebase (Firestore)</strong>, dirección pública de solo lectura:</p>
	<pre>https://firestore.googleapis.com/v1/projects/PROYECTO/databases/(default)/documents/COLECCION/DOCUMENTO</pre>
	<p><strong>O un JSON simple</strong>:</p>
	<pre>{
  "servers": ["https://servidor1.com/stream", "https://servidor2.com:8000/stream"],
  "titles_url": "https://misitio.com/titulo.php",
  "notice": "Hoy a las 7 p.m. transmisión especial"
}</pre>
	<table>
		<tr><th>Campo</th><th>Nombres aceptados</th><th>Uso</th></tr>
		<tr><td>Servidores</td><td><code>servers</code>, <code>stream_urls</code> (o <code>stream_url</code> con uno solo)</td><td>Lista en orden de preferencia. Solo https.</td></tr>
		<tr><td>Títulos</td><td><code>titles_url</code>, <code>titulos_url</code></td><td>Dirección del JSON de títulos.</td></tr>
		<tr><td>Aviso</td><td><code>notice</code>, <code>aviso</code></td><td>Texto que aparece sobre el reproductor. Vacío = no se muestra.</td></tr>
	</table>
	<p>Los nombres se comparan sin mayúsculas ni espacios al inicio o al final (un campo escrito <code>"aviso "</code> también sirve).</p>

	<h2 id="mtfr-cache">7. Caché y rendimiento</h2>
	<ul>
		<li>El audio no se descarga hasta que el oyente da ▶ (no gasta datos ni cuenta oyentes falsos).</li>
		<li>Los archivos del reproductor solo se cargan en las páginas que lo tienen (o en todas si la barra fija está activa).</li>
		<li>El servidor de WordPress guarda en caché la consulta a los servidores (30 segundos): con 100 oyentes, cada servidor recibe una consulta cada 30 segundos, no 100.</li>
		<li>Las direcciones <code>/wp-json/mtf-radio/</code> se marcan para que los plugins de caché (LiteSpeed, WP Rocket, etc.) no las guarden. Si tu plugin de caché lo pide, exclúyelas manualmente.</li>
	</ul>

	<h2 id="mtfr-estadisticas">8. Estadísticas</h2>
	<p>En <strong>MTF Radio → Estadísticas</strong>. Las cuenta el propio reproductor, así que funcionan con <strong>cualquier</strong> servidor de streaming (Icecast, Shoutcast, AzuraCast, Zeno, etc.).</p>
	<p><strong>Cómo se cuentan.</strong> Cada escucha queda como un registro: cuando alguien le da ▶ se anota la hora, el servidor y desde dónde escucha; mientras suena, el reproductor avisa cada 2 minutos “sigo escuchando” (así se sabe quién escucha ahora y cuánto dura); si cambia de servidor por una falla, se anota; y al pausar o cerrar la página se registra el final. <strong>No hay cookies ni se guarda la dirección IP ni ningún dato de la persona</strong>: cada escucha se reconoce solo con un código al azar que existe en esa pestaña mientras suena.</p>
	<ul>
		<li><strong>Ahora y hoy</strong>: escuchando ahora, pico de hoy, escuchas iniciadas, horas escuchadas y duración promedio de una escucha.</li>
		<li><strong>Últimas 24 horas</strong>: oyentes cada 5 minutos; al pasar el cursor se ve cada momento.</li>
		<li><strong>Últimos 30 días</strong>: el pico de cada día; también como tabla con promedio, escuchas, horas y cambios de servidor.</li>
		<li><strong>Cuándo escuchan más</strong>: promedio por día de la semana y hora (más oscuro = más oyentes). Sirve para decidir a qué hora poner los programas importantes.</li>
		<li><strong>Por servidor</strong>: qué parte de la escucha pasó por cada servidor y cuántas veces hubo que cambiar de servidor. Si un servidor de respaldo aparece mucho, el principal está fallando.</li>
		<li><strong>Desde dónde escuchan</strong>: barra fija, reproductor en una página, ventana aparte o reproducción automática.</li>
		<li><strong>Últimas escuchas</strong>: las 30 más recientes, con hora de inicio, duración, servidor, desde dónde y cambios de servidor. Las que siguen sonando dicen “escuchando ahora”.</li>
		<li><strong>Descargar datos</strong>: archivo CSV que abre en Excel. Puedes elegir el <em>resumen cada 5 minutos</em> o <em>una fila por escucha</em>.</li>
	</ul>
	<p><strong>Opcional — lo que reportan los servidores.</strong> Si tus servidores son Icecast o AzuraCast con página de estado, puedes activar <em>Anotar también los oyentes que reportan los servidores</em>. Ese número incluye a quienes escuchan por la app u otros reproductores. Si dos direcciones llevan al mismo servidor (el puerto directo y un proxy), se cuentan una sola vez. Esta lectura la hace WordPress cada 5 minutos con sus tareas programadas, que corren cuando alguien visita el sitio; para que no queden huecos, en el panel del hosting (cPanel → <em>Cron Jobs</em>) agrega cada 5 minutos: <code>wget -q -O - <?php echo esc_html( site_url( 'wp-cron.php?doing_wp_cron' ) ); ?> &gt;/dev/null 2&gt;&amp;1</code></p>
	<p class="mtfr-tip">Las cifras del sitio solo cuentan a quienes escuchan desde esta página web. Quien bloquea scripts o cierra la página en menos de unos segundos puede no contarse.</p>
	<p>Los datos se guardan 400 días en tu propia base de datos y se borran al borrar el plugin. Las estadísticas se pueden apagar en la misma pestaña.</p>

	<h2 id="mtfr-privacidad">9. Privacidad</h2>
	<p>MTF Radio no usa cookies, analítica ni píxeles, y no envía nada a terceros. El navegador del oyente solo se conecta a tu propio sitio y, cuando le da play, a tus servidores de streaming (como con cualquier reproductor, esos servidores reciben la dirección IP del oyente). Las consultas a la configuración central, a las páginas de estado y a la dirección de títulos las hace tu servidor de WordPress, por la API HTTP de WordPress en modo seguro (no acepta direcciones locales ni de redes privadas).</p>
	<p>Si las estadísticas están encendidas, cada escucha se guarda de forma anónima en tu propia base de datos: hora de inicio, duración, servidor, desde dónde del sitio se escuchó y cambios de servidor, reconocida solo por un código al azar que existe en esa pestaña mientras suena. Sin cookies, sin direcciones IP y sin datos personales. Los registros se borran a los 400 días. En Ajustes → Privacidad hay un texto sugerido para tu política de privacidad.</p>

	<h2 id="mtfr-problemas">10. Problemas frecuentes</h2>
	<p><strong>Dice “Falta configurar los servidores de la emisora”.</strong> No hay servidores en los ajustes ni en la configuración central. Revisa la pestaña General.</p>
	<p><strong>Un servidor no se acepta al guardar.</strong> Debe empezar por <code>https://</code>. Los navegadores no permiten audio <code>http://</code> en sitios seguros.</p>
	<p><strong>Cambié algo y en el sitio se ve igual.</strong> Vacía la caché de tu plugin de caché (por ejemplo <em>LiteSpeed Cache → Purgar todo</em>) y recarga la página.</p>
	<p><strong>La radio no arranca sola aunque activé la reproducción automática.</strong> Es el navegador: casi todos exigen que el visitante toque la página antes de sonar. El reproductor muestra el aviso y empieza con el primer toque. Si el visitante la pausó, no vuelve a arrancar sola en esa pestaña.</p>
	<p><strong>La barra fija tapa un botón del sitio.</strong> La barra sube los botones flotantes pegados abajo. Si alguno no se mueve (por ejemplo, un chat que aparece muy tarde), pon la barra <em>Arriba</em> o usa la barra <em>Delgada</em>.</p>
	<p><strong>Las estadísticas siguen en cero.</strong> Solo cuentan a quienes escuchan desde el sitio. Tras instalar o actualizar, vacía la caché para que los visitantes reciban el reproductor nuevo; revisa que <em>Guardar estadísticas del reproductor</em> esté marcado.</p>
	<p><strong>Al cambiar de página se corta el audio.</strong> Es normal en la web: usa la <em>ventana aparte</em>, que sigue sonando mientras se navega.</p>
	<p><strong>No aparece el título.</strong> Revisa la fuente de títulos. Con <em>Dirección de títulos</em>, el JSON debe actualizarse al menos cada 60 minutos.</p>
	<p><strong>El aviso no cambia.</strong> Se actualiza cada 5 minutos. Si usas un plugin de caché, vacíalo.</p>
	<p><strong>En iPhone no hay control de volumen en el reproductor.</strong> iOS no permite cambiarlo desde una página; se usa el volumen del teléfono.</p>

	<h2 id="mtfr-tecnico">11. Datos técnicos</h2>
	<p>Direcciones públicas de solo lectura que usa el reproductor (útiles para revisar que todo funcione):</p>
	<table>
		<tr><th>Dirección</th><th>Devuelve</th></tr>
		<tr><td><a href="<?php echo esc_url( $mtf_radio_rest . 'config' ); ?>" target="_blank" rel="noopener"><code>/wp-json/mtf-radio/v1/config</code></a></td><td>Servidores en uso y aviso.</td></tr>
		<tr><td><a href="<?php echo esc_url( $mtf_radio_rest . 'estado' ); ?>" target="_blank" rel="noopener"><code>/wp-json/mtf-radio/v1/estado</code></a></td><td>Estado de cada servidor: <code>live</code> (transmitiendo), <code>offAir</code> (sin señal), <code>down</code> (no responde), <code>unknown</code> (no se pudo saber).</td></tr>
		<tr><td><a href="<?php echo esc_url( $mtf_radio_rest . 'titulo' ); ?>" target="_blank" rel="noopener"><code>/wp-json/mtf-radio/v1/titulo</code></a></td><td>Canción que suena.</td></tr>
		<tr><td><code>/wp-json/mtf-radio/v1/evento</code> (POST)</td><td>Recibe los avisos anónimos del reproductor para las estadísticas (<code>inicio</code>, <code>latido</code>, <code>cambio</code>, <code>fin</code>). Acepta un número limitado de escuchas nuevas cada 5 minutos y nunca suma más tiempo del que pasó de verdad.</td></tr>
	</table>
	<p>El estado de cada servidor se lee de su página <code>status-json.xsl</code> (Icecast/AzuraCast), primero junto al stream y luego en la raíz del servidor.</p>
	<p>Requisitos: WordPress 6.2 o superior y PHP 7.4 o superior. Versión instalada: <strong><?php echo esc_html( MTF_RADIO_VERSION ); ?></strong>.</p>

	<h2 id="mtfr-creditos">12. Créditos</h2>
	<p><strong>MTF Radio</strong> fue creado por <strong>Milton Triviño Fuquen</strong>.<br>
	Contacto: <a href="mailto:miltonbass@gmail.com">miltonbass@gmail.com</a></p>
	<p>Software libre con licencia <a href="https://www.gnu.org/licenses/gpl-2.0.html" target="_blank" rel="noopener">GPL versión 2 o posterior</a>: puedes usarlo, copiarlo y modificarlo, conservando estos créditos y la misma licencia.</p>
</div>
