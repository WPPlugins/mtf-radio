<?php
/**
 * User guide in English ("User guide" tab of the settings).
 *
 * @package MTF_Radio
 */

defined( 'ABSPATH' ) || exit;

$mtf_radio_rest = rest_url( MTF_Radio_Rest::NS . '/' );
?>
<div class="mtfr-manual">

	<p><strong>MTF Radio</strong> adds a live player for your radio station to your site. It uses several servers: if one fails, it switches by itself to another one that is broadcasting, reconnects when the listener's internet drops, and returns to the main server when it recovers. It shows the song that is playing and a team notice, can be shown as a sticky bar across the site, can start playing when the page opens, and keeps anonymous audience statistics. It uses no cookies and stores no personal data about listeners.</p>

	<ol class="mtfr-toc">
		<li><a href="#mtfr-inicio">Getting started</a></li>
		<li><a href="#mtfr-mostrar">Where to show the player</a></li>
		<li><a href="#mtfr-apariencia">Appearance</a></li>
		<li><a href="#mtfr-fallas">How it handles failures</a></li>
		<li><a href="#mtfr-titulos">Now playing</a></li>
		<li><a href="#mtfr-central">Central configuration (app and website together)</a></li>
		<li><a href="#mtfr-cache">Caching and performance</a></li>
		<li><a href="#mtfr-estadisticas">Statistics</a></li>
		<li><a href="#mtfr-privacidad">Privacy</a></li>
		<li><a href="#mtfr-problemas">Troubleshooting</a></li>
		<li><a href="#mtfr-tecnico">Technical details</a></li>
		<li><a href="#mtfr-creditos">Credits</a></li>
	</ol>

	<h2 id="mtfr-inicio">1. Getting started</h2>
	<p><strong>Installing:</strong> in the WordPress dashboard go to <strong>Plugins → Add New</strong>, search for <em>MTF Radio</em>, then click <em>Install Now</em> and <em>Activate</em>. You can also upload the <code>mtf-radio.zip</code> file with <strong>Upload Plugin</strong>. Settings and statistics are kept when you update.</p>
	<p>Then, in 3 steps:</p>
	<ol>
		<li>In <strong>MTF Radio → Settings → General</strong>, enter the <strong>station name</strong> and choose the <strong>logo</strong> (square, ideally 512 × 512 px).</li>
		<li>In <strong>Servers</strong>, paste your stream addresses, <strong>one per line, in order of preference</strong> (the first one is the main server). They must start with <code>https://</code>. Examples: <code>https://server.com:8000/stream</code>, <code>https://server.com/listen/myradio/radio.mp3</code>.</li>
		<li>Save, then add the player to a page with the <strong>MTF Radio</strong> block or the <code>[mtf_radio]</code> shortcode.</li>
	</ol>
	<p class="mtfr-tip">If your station has an app that reads its configuration from Firebase or another address, enter it in <strong>Central configuration</strong>: when you change a server, the app and the website update together (section 6).</p>

	<h2 id="mtfr-mostrar">2. Where to show the player</h2>
	<table>
		<tr><th>Option</th><th>How</th></tr>
		<tr><td><strong>Block</strong></td><td>In the editor, click <strong>+</strong> and search for <em>MTF Radio</em>. In the sidebar choose the style; in the <em>Styles</em> tab set the colors, font size, spacing and borders of that player.</td></tr>
		<tr><td><strong>Shortcode</strong></td><td><code>[mtf_radio]</code> in any page or post. Optional: <code>[mtf_radio style="compact"]</code> or <code>[mtf_radio style="card"]</code>.</td></tr>
		<tr><td><strong>Widget</strong></td><td>Appearance → Widgets → <em>MTF Radio</em> (in themes that use widgets).</td></tr>
		<tr><td><strong>Sticky bar</strong></td><td>MTF Radio → Settings → Appearance → <em>Sticky bar</em>. It appears at the bottom (or top) of every page. If the site has floating buttons at the bottom (WhatsApp, chat, "back to top"), the bar moves them up so they stay visible.</td></tr>
		<tr><td><strong>Separate window</strong></td><td>The <em>Listen in a separate window</em> link opens a small player that <strong>keeps playing while the listener browses</strong> the site (the regular player stops when the page changes). You can also link to it directly: <code><?php echo esc_html( add_query_arg( 'mtf_radio', 'popup', home_url( '/' ) ) ); ?></code></td></tr>
	</table>
	<p>If there are several players on the same page (for example the block and the sticky bar), they all control the same audio. When the separate window opens, the player on the page pauses so two don't play at once.</p>

	<h2 id="mtfr-apariencia">3. Appearance</h2>
	<p>In <strong>MTF Radio → Settings → Appearance</strong>, with a live preview:</p>
	<ul>
		<li><strong>Use the theme design</strong>: uses your site's fonts and colors (in block themes its primary color; in other themes the color of its links and buttons). Ideal if you want it to look like part of the page. With <em>Accent color</em> you can pick the button color yourself and keep the theme design.</li>
		<li><strong>Custom</strong>: choose the colors of the button, accent, background, surface, secondary text and error. <em>Restore default colors</em> brings back the original ones.</li>
		<li><strong>Style</strong>: <em>Card</em> (large) or <em>Compact</em>.</li>
		<li><strong>Corners</strong>: rounded or square.</li>
	</ul>
	<p><strong>Sticky bar</strong> (same tab, further down):</p>
	<ul>
		<li><strong>Bar design</strong>: same as the player, theme design, or its own colors (background, text, button and accent).</li>
		<li><strong>Size</strong>: normal or slim.</li>
		<li><strong>What it shows</strong>: logo, now playing and <em>Listen in a separate window</em>; each one can be hidden.</li>
		<li><strong>On phones</strong>: full bar, or only the button and the name so it takes less space.</li>
		<li><strong>Play button</strong>: on the right or on the left of the bar.</li>
		<li><strong>Minimize</strong>: a button turns the bar into a round bubble with the logo in the bottom right corner. While it plays, a ring spins and a red dot pulses so it is clear the audio continues. Tapping it brings the bar back. Minimizing does not stop the audio, and it is remembered only while the tab is open (no cookies).</li>
		<li><strong>Expand</strong>: a button opens a large panel with the logo, the name, <em>LIVE</em>, the song and a big button; its background is the station logo, blurred. It closes with the arrow, the Esc key or by tapping outside. Opening or closing it does not interrupt the audio.</li>
		<li><strong>Volume control</strong>: computers only. It is hidden on phones and tablets, which use their own buttons (on iPhone and iPad the browser does not even allow changing it). It is remembered only while the tab is open.</li>
	</ul>
	<p>The bar runs edge to edge with square corners and uses the theme colors or the ones you choose. While it plays, a light runs along the top line and the button gives off a soft ripple. If the visitor asked their device to reduce motion, these animations are turned off.</p>
	<p>The <em>Card</em>, <em>Compact</em> and <em>Bar</em> buttons of the preview change what you see; <em>View as phone</em> shows it narrow. Nothing is applied to the site until you click <em>Save Changes</em>.</p>
	<h3>Autoplay</h3>
	<p>In <strong>General → When the page opens</strong> you can make the radio start on its own. Browsers (Chrome, Safari, Firefox) almost always <strong>block automatic sound</strong> until the visitor interacts with the page: in that case the notice <em>Tap anywhere on the page to start listening</em> appears and the radio starts on the first tap, click or key press. If the visitor pauses it, it won't start again on its own while they keep browsing (this is remembered only in their browser, in that tab). If it is already playing in the separate window or in another tab of the site, it doesn't interrupt it.</p>
	<p>Each <strong>MTF Radio</strong> block can also be adjusted separately in the editor (<em>Styles</em> tab): background and text color, font size, margin, padding and borders.</p>

	<h2 id="mtfr-fallas">4. How it handles failures</h2>
	<p>Nothing to do: the player recovers on its own.</p>
	<ul>
		<li>Every time ▶ is pressed it opens a <strong>new connection</strong>: you hear the live signal even after a long pause.</li>
		<li>If there is no sound within 15 seconds, or it stays "loading" for more than 15 seconds, it retries. After <strong>2 failures</strong> on a server it checks which ones are broadcasting and moves to the first available one.</li>
		<li>If the listener <strong>loses their internet connection</strong>, it waits for it to return and reconnects on its own (the server is not blamed).</li>
		<li>If it has tried them all, it retries every 30 seconds for 15 minutes; after that it asks the listener to tap ▶.</li>
		<li>While a backup server is playing, it checks the main server every 2 minutes and returns to it once it sees it broadcasting twice in a row.</li>
		<li>If a server is left "with filler" (mounted but without a real signal), it detects it and switches servers so no noise is heard.</li>
	</ul>
	<p>Messages the listener may see (none of them blames anyone without knowing where the problem is):</p>
	<table>
		<tr><th>Situation</th><th>Message</th></tr>
		<tr><td>No internet</td><td>Your internet connection is unavailable. The radio will resume on its own when it comes back.</td></tr>
		<tr><td>The station is broadcasting but the connection is poor</td><td>The station is on the air, but the connection is slow or unstable. Still trying.</td></tr>
		<tr><td>The station is not broadcasting</td><td>The station is not broadcasting right now. The radio will resume on its own as soon as the signal returns.</td></tr>
		<tr><td>No server responds</td><td>The station's server is not responding right now. The radio will resume on its own as soon as it is back.</td></tr>
		<tr><td>Unknown</td><td>Reconnecting to the station…</td></tr>
	</table>

	<h2 id="mtfr-titulos">5. Now playing</h2>
	<p>In <strong>General → Now playing</strong> choose where the title comes from:</p>
	<ul>
		<li><strong>Automatic</strong> (recommended): uses the <em>titles address</em> if set; otherwise it reads it from the streaming server (Icecast/AzuraCast).</li>
		<li><strong>Titles address</strong>: a JSON file published by your broadcast computer, in this format:
			<pre>{ "titulo": "Song - Artist", "actualizado": 1795450000 }</pre>
			<code>actualizado</code> is the Unix time (seconds) of the last update. If more than <strong>60 minutes</strong> pass without an update, the title is no longer shown (the updates stopped).</li>
		<li>The player asks for the song every 20 seconds and right away when the listener returns to the tab or unlocks the phone; each request carries a different mark so no cache along the way can serve an old answer. If 1 minute passes without a fresh answer, the title is hidden until it is confirmed, so a song never gets stuck.</li>
		<li><strong>Server (Icecast)</strong>: the title the server publishes on its status page.</li>
	</ul>
	<p>The title is shown in full, exactly as received, and is refreshed every 20 seconds while playing. It also appears on the phone's lock screen.</p>

	<h2 id="mtfr-central">6. Central configuration (app and website together)</h2>
	<p>In <strong>General → Central configuration</strong> you can enter an address the plugin reads every 5 minutes. If set, it <strong>takes priority over the server list</strong> in the settings, which stays as a backup. If that address doesn't respond, the last good configuration is used.</p>
	<p><strong>Firebase (Firestore) document</strong>, public read-only address:</p>
	<pre>https://firestore.googleapis.com/v1/projects/PROJECT/databases/(default)/documents/COLLECTION/DOCUMENT</pre>
	<p><strong>Or a simple JSON file</strong>:</p>
	<pre>{
  "servers": ["https://server1.com/stream", "https://server2.com:8000/stream"],
  "titles_url": "https://mysite.com/titles.php",
  "notice": "Special broadcast today at 7 p.m."
}</pre>
	<table>
		<tr><th>Field</th><th>Accepted names</th><th>Use</th></tr>
		<tr><td>Servers</td><td><code>servers</code>, <code>stream_urls</code> (or <code>stream_url</code> with a single one)</td><td>List in order of preference. https only.</td></tr>
		<tr><td>Titles</td><td><code>titles_url</code>, <code>titulos_url</code></td><td>Address of the titles JSON.</td></tr>
		<tr><td>Notice</td><td><code>notice</code>, <code>aviso</code></td><td>Text shown above the player. Empty = not shown.</td></tr>
	</table>
	<p>Names are compared ignoring case and leading or trailing spaces (a field written as <code>"notice "</code> also works).</p>

	<h2 id="mtfr-cache">7. Caching and performance</h2>
	<ul>
		<li>Audio is not downloaded until the listener presses ▶ (no wasted data and no fake listeners).</li>
		<li>The player files are only loaded on pages that have it (or on every page when the sticky bar is on).</li>
		<li>The WordPress server caches the server status check for 30 seconds: with 100 listeners, each server gets one request every 30 seconds, not 100.</li>
		<li>The <code>/wp-json/mtf-radio/</code> addresses are marked so caching plugins (LiteSpeed, WP Rocket, etc.) don't store them. If your caching plugin requires it, exclude them manually.</li>
	</ul>

	<h2 id="mtfr-estadisticas">8. Statistics</h2>
	<p>In <strong>MTF Radio → Statistics</strong>. They are counted by the player itself, so they work with <strong>any</strong> streaming server (Icecast, Shoutcast, AzuraCast, Zeno, etc.).</p>
	<p><strong>How they are counted.</strong> Each listen becomes a record: when someone presses ▶ the time, server and where they listen from are saved; while it plays, the player sends a "still listening" signal every 2 minutes (that is how it knows who is listening now and how long it lasts); a server switch due to a failure is noted; and the end is recorded when pausing or closing the page. <strong>There are no cookies, and no IP address or personal data is stored</strong>: each listen is recognized only by a random code that exists in that browser tab while it plays.</p>
	<ul>
		<li><strong>Now and today</strong>: listening now, today's peak, listens started, hours listened and average listen time.</li>
		<li><strong>Last 24 hours</strong>: listeners every 5 minutes; hover to see each moment.</li>
		<li><strong>Last 30 days</strong>: each day's peak; also as a table with average, listens, hours and server changes.</li>
		<li><strong>When people listen most</strong>: average by weekday and hour (darker = more listeners). Useful to decide when to air your most important shows.</li>
		<li><strong>By server</strong>: what share of listening went through each server and how many times the player had to switch servers. If a backup server shows up a lot, the main one is failing.</li>
		<li><strong>Where they listen from</strong>: sticky bar, player on a page, separate window or autoplay.</li>
		<li><strong>Latest listens</strong>: the 30 most recent, with start time, duration, server, where from and server changes. Those still playing say "listening now".</li>
		<li><strong>Download data</strong>: a CSV file that opens in Excel. Choose the <em>summary every 5 minutes</em> or <em>one row per listen</em>.</li>
	</ul>
	<p><strong>Optional: what the servers report.</strong> If your servers are Icecast or AzuraCast with a status page, you can turn on <em>Also record the listeners reported by the servers</em>. That number includes people listening through the app or other players. If two addresses lead to the same server (the direct port and a proxy), they are counted only once. WordPress reads it every 5 minutes with its scheduled tasks, which run when someone visits the site; to avoid gaps, add this every 5 minutes in your hosting panel (cPanel → <em>Cron Jobs</em>): <code>wget -q -O - <?php echo esc_html( site_url( 'wp-cron.php?doing_wp_cron' ) ); ?> &gt;/dev/null 2&gt;&amp;1</code></p>
	<p class="mtfr-tip">The site figures only count people listening from this website. Someone who blocks scripts or closes the page within a few seconds may not be counted.</p>
	<p>Data is kept for 400 days in your own database and is deleted when the plugin is deleted. Statistics can be turned off in the same tab.</p>

	<h2 id="mtfr-privacidad">9. Privacy</h2>
	<p>MTF Radio uses no cookies, analytics or pixels, and sends nothing to third parties. The listener's browser connects only to your own site and, when they press play, to your streaming servers (like any player, those servers receive the listener's IP address). Requests to the central configuration, the status pages and the titles address are made by your WordPress server, through the WordPress HTTP API in safe mode (local or private network addresses are refused).</p>
	<p>If statistics are on, each listen is stored anonymously in your own database: start time, duration, server, where on the site it was played and server changes, identified only by a random code that exists in that browser tab while it plays. No cookies, IP addresses or personal data. Records are deleted after 400 days. A suggested text for your privacy policy is available in Settings → Privacy.</p>

	<h2 id="mtfr-problemas">10. Troubleshooting</h2>
	<p><strong>It says "The station's servers have not been set up yet".</strong> There are no servers in the settings or in the central configuration. Check the General tab.</p>
	<p><strong>A server is not accepted when saving.</strong> It must start with <code>https://</code>. Browsers don't allow <code>http://</code> audio on secure sites.</p>
	<p><strong>I changed something and the site looks the same.</strong> Clear your caching plugin's cache (for example <em>LiteSpeed Cache → Purge All</em>) and reload the page.</p>
	<p><strong>The radio doesn't start on its own even though autoplay is on.</strong> That's the browser: almost all of them require the visitor to interact with the page before playing sound. The player shows the notice and starts on the first tap. If the visitor paused it, it won't start on its own again in that tab.</p>
	<p><strong>The sticky bar covers a button on the site.</strong> The bar moves up floating buttons attached to the bottom. If one doesn't move (for example a chat that loads very late), put the bar at the <em>Top</em> or use the <em>Slim</em> bar.</p>
	<p><strong>Statistics stay at zero.</strong> They only count people listening from the site. After installing or updating, clear the cache so visitors get the new player, and check that <em>Save player statistics</em> is ticked.</p>
	<p><strong>Audio stops when changing pages.</strong> That's normal on the web: use the <em>separate window</em>, which keeps playing while browsing.</p>
	<p><strong>The title doesn't show.</strong> Check the title source. With a <em>titles address</em>, the JSON must be updated at least every 60 minutes.</p>
	<p><strong>The notice doesn't change.</strong> It refreshes every 5 minutes. If you use a caching plugin, clear it.</p>
	<p><strong>On iPhone there is no volume control in the player.</strong> iOS doesn't allow changing it from a web page; use the phone's volume buttons.</p>

	<h2 id="mtfr-tecnico">11. Technical details</h2>
	<p>Public read-only addresses used by the player (useful to check that everything works):</p>
	<table>
		<tr><th>Address</th><th>Returns</th></tr>
		<tr><td><a href="<?php echo esc_url( $mtf_radio_rest . 'config' ); ?>" target="_blank" rel="noopener"><code>/wp-json/mtf-radio/v1/config</code></a></td><td>Servers in use and notice.</td></tr>
		<tr><td><a href="<?php echo esc_url( $mtf_radio_rest . 'estado' ); ?>" target="_blank" rel="noopener"><code>/wp-json/mtf-radio/v1/estado</code></a></td><td>Status of each server: <code>live</code> (broadcasting), <code>offAir</code> (no signal), <code>down</code> (not responding), <code>unknown</code> (could not tell).</td></tr>
		<tr><td><a href="<?php echo esc_url( $mtf_radio_rest . 'titulo' ); ?>" target="_blank" rel="noopener"><code>/wp-json/mtf-radio/v1/titulo</code></a></td><td>Now playing.</td></tr>
		<tr><td><code>/wp-json/mtf-radio/v1/evento</code> (POST)</td><td>Receives the player's anonymous signals for statistics (<code>inicio</code> = start, <code>latido</code> = still listening, <code>cambio</code> = server change). It accepts a limited number of new listens every 5 minutes and never adds more time than really passed.</td></tr>
	</table>
	<p>Each server's status is read from its <code>status-json.xsl</code> page (Icecast/AzuraCast), first next to the stream and then at the server root.</p>
	<p>Requirements: WordPress 6.2 or later and PHP 7.4 or later. Installed version: <strong><?php echo esc_html( MTF_RADIO_VERSION ); ?></strong>.</p>

	<h2 id="mtfr-creditos">12. Credits</h2>
	<p><strong>MTF Radio</strong> was created by <strong>Milton Triviño Fuquen</strong>.<br>
	Contact: <a href="mailto:miltonbass@gmail.com">miltonbass@gmail.com</a></p>
	<p>Free software licensed under the <a href="https://www.gnu.org/licenses/gpl-2.0.html" target="_blank" rel="noopener">GPL version 2 or later</a>: you may use, copy and modify it, keeping these credits and the same license.</p>
</div>
