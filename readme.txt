=== MTF Radio ===
Contributors: miltonbass
Tags: radio, streaming, icecast, audio player, live radio
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Live radio player with several servers: it switches on its own if one fails, reconnects and shows the song that is playing. No cookies.

== Description ==

MTF Radio adds a live player for your radio station to your site, built to stay stable even when the listener's internet is poor or a server fails.

* **Several servers**: if one fails it moves to another one that is broadcasting, and returns to the main server when it recovers.
* **Automatic reconnection**: without internet it waits and reconnects on its own; on a slow connection it retries without the listener touching anything.
* **Detects "filler"**: if a server is left mounted without a real signal, it switches to another one so no noise is heard.
* **Now playing** from a JSON address or from the Icecast/AzuraCast status page.
* **Team notice** shown above the player.
* Optional **central configuration** (Firebase document or JSON): the station's app and website update together.
* **Theme design or custom design**, with a live preview. The block supports the editor's color, typography, spacing and border controls.
* **Block, shortcode, widget, sticky bar and separate window** (keeps playing while browsing).
* **Configurable sticky bar**: its own design, size, what it shows and a phone version; it doesn't cover the site's floating buttons. It can be minimized to a bubble, expanded into a large panel and, on computers, has a volume control.
* Optional **autoplay**, following each browser's rules.
* **Audience statistics** (optional, on by default) counted by the player itself, with any server: each listen is stored anonymously in your own database (start, duration, server, where on the site), plus listening now, peaks, hours listened, by server and by place, a day-and-hour heat map and CSV download. No cookies, no IP addresses and no personal data. They can be turned off in MTF Radio → Statistics.
* **Phone lock screen controls** (Media Session), keyboard and screen reader accessible.
* **Privacy-friendly and lightweight**: no cookies and no third-party analytics. The listener's browser connects only to your own site and, when they press play, to the streaming servers you configure. Audio is not downloaded until the listener presses play.

Includes a complete **user guide** in MTF Radio → User guide.

Spanish translation included (any Spanish locale). Translation ready: all texts can be translated at translate.wordpress.org.

== External services ==

This plugin connects to external services that **the site administrator sets up**. None of them are contacted until the administrator enters their addresses. Requests made by the WordPress server use the WordPress HTTP API and refuse local or private network addresses.

1. **The station's streaming servers** (Icecast, AzuraCast, Shoutcast or other). The listener's browser connects to the stream address only when they press play, to receive the audio; like any web request, the streaming server receives the listener's IP address and browser details. The WordPress server also checks the `status-json.xsl` status page of those servers (at most every 30 seconds, cached) to know whether they are broadcasting; that request sends no visitor data. Terms and privacy depend on whoever provides the station's streaming server.
2. **Central configuration (optional)**. If the administrator enters an address (for example a public Firebase Firestore document: `https://firestore.googleapis.com/...`), the WordPress server reads it every 5 minutes to get the server list, the titles address and the notice. No visitor data is sent. Firebase/Google Cloud: terms https://firebase.google.com/terms and privacy https://policies.google.com/privacy
3. **Titles address (optional)**. If the administrator enters it, the WordPress server reads it every 15 seconds (cached) to show the song that is playing. No visitor data is sent. Terms depend on whoever publishes that address (usually the station itself).

== Installation ==

1. In Plugins → Add New, search for "MTF Radio", install and activate it. Or upload the `mtf-radio` folder to `/wp-content/plugins/`.
2. In MTF Radio → Settings, enter the station name and your server addresses (https), one per line.
3. Add the "MTF Radio" block to a page, or the `[mtf_radio]` shortcode.

== Frequently Asked Questions ==

= Does it work with any radio server? =

It works with any stream the browser can play (MP3 or AAC) served over https. Smart server switching uses the Icecast/AzuraCast status page; with other servers it still reconnects, but without knowing in advance whether they are on the air.

= Why does the audio stop when I change pages? =

When another page loads, the browser stops everything. Use "Listen in a separate window": it opens a small player that keeps playing while browsing.

= Does it store data about listeners? =

Only anonymous listening statistics, in your own database, and only while statistics are turned on (MTF Radio → Statistics). Each listen stores its start time, duration, server, where on the site it was played and server changes, identified only by a random code that exists in that browser tab while it plays. No cookies, no IP addresses, no personal data, and nothing is sent to third parties. Records are deleted after 400 days. The plugin adds a suggested text to Settings → Privacy for your privacy policy.

When a listener presses play, their browser connects to the station's streaming servers to receive the audio, so those servers receive the listener's IP address, as with any website or app that plays the radio.

= Can I change the colors? =

Yes: in MTF Radio → Settings → Appearance (with a preview) or, for a single block, in the editor's Styles tab. It can also use your theme's design.

= Does it work with caching plugins? =

Yes. Its `/wp-json/mtf-radio/` addresses are marked so they are not cached.

== Screenshots ==

1. Player (card) playing live with the current song.
2. Separate window.
3. Appearance settings with live preview.
4. User guide inside the admin.

== Changelog ==

= 1.6.6 =
* The complete Spanish translation is included in the plugin again, for every Spanish locale. A translation downloaded from WordPress.org takes precedence when there is one.

= 1.6.5 =
* Older browsers (smart TVs without Android, older devices): the sticky bar, panel and separate window get solid fallback colors when the browser does not support color-mix(), so the bar no longer looks transparent or invisible.
* All front-end code is now added through WordPress functions: the small script that keeps the sticky bar minimized uses wp_add_inline_script() and the theme colors in the separate window use wp_add_inline_style().

= 1.6.4 =
* Security: every request made by the WordPress server (server status pages, central configuration and titles address) now goes through the WordPress HTTP API in safe mode, which refuses local or private network addresses and checks redirects. Only the port of the configured address is allowed for that request.
* Server addresses pointing to local or private hosts are no longer accepted.
* Clearer description of what the statistics store and of the connections the listener's browser makes.
* Adds a suggested text for the site's privacy policy (Settings → Privacy).
* Database: every query on the statistics tables uses $wpdb->prepare() with the %i identifier placeholder.
* Uninstall now also removes the listens table and the plugin's cached data.

= 1.6.3 =
* Autoplay: when the browser blocks it, the radio now starts with the next tap, click or key anywhere on the page, also on phones (it used to react too early on touch screens and then stop waiting). A click on the player outside its buttons also starts it.
* Settings: the autoplay checkbox now shows a clear warning that browsers usually block sound until the visitor taps the page.

= 1.6.2 =
* Song titles can no longer get stuck for some listeners: each title request carries a unique mark (no cache along the way can reuse an old answer), the title is requested again when the listener returns to the tab or unlocks the phone, and it is hidden if it has not been confirmed for 1 minute.
* Sticky bar: the volume and the buttons stay next to the play button when a notice or message is shown; the message goes below in a thin line.
* The volume control ignores field styles added by some themes (border, padding, background).

= 1.6.1 =
* Sticky bar redesigned: edge to edge with square corners, glass effect, a light that runs along the top line while playing and a ripple on the play button. It uses the theme colors or your own.
* Minimize button: the bar becomes a round bubble with the logo; a ring and a red dot show that the audio continues. Remembered only for the tab (sessionStorage), no cookies.
* Expand button: a large panel (dialog) with the logo, the song and a big button, over the station logo blurred. Closes with the arrow, Esc or by tapping outside; focus returns to the button that opened it.
* Volume control on computers (hidden on phones and tablets), with an option to turn it off.
* Option to place the play button on the right or on the left.
* The separate window is readable with the theme design and has the same look as the panel; no scrollbar.
* The plugin has its own "MTF Radio" admin menu (Settings, Statistics, User guide). Old addresses under Settings redirect to the new ones.

= 1.5.0 =
* Statistics: one anonymous record per listen (start, duration, server, where from, server changes), with a "Latest listens" table, average listen time and a per-listen CSV download.
* More accurate "listening now" (a light signal every 2 minutes while playing; the end is recorded when pausing or closing the page).
* The public statistics endpoint accepts a limited number of new listens per 5 minutes and only adds time that really passed.
* Charts are output through wp_kses; CSV cells that look like spreadsheet formulas are escaped.

= 1.4.1 =
* Statistics: the width of the share bars is escaped before output.

= 1.4.0 =
* The plugin is now in English with a complete Spanish translation included, ready for translation into other languages.
* User guide in English and Spanish, shown in the user's language.
* The shortcode also accepts `style="card"` and `style="compact"`.

= 1.3.1 =
* Updated user guide (installation, troubleshooting and credits).

= 1.3.0 =
* Audience statistics counted by the player itself (any server, no cookies or identifiers): listeners every 5 minutes, listens, hours, by server and by place, 24-hour and 30-day charts, day-and-hour heat map, and CSV.
* Optional: also record the listeners reported by Icecast servers.

= 1.1.0 =
* Sticky bar with its own options: design (same, theme or own colors), size, what it shows and phone view.
* Preview with Card, Compact and Bar, plus phone view.
* Optional accent color in the theme design.
* Optional autoplay (follows browser rules).

= 1.0.2 =
* The bottom sticky bar moves the site's floating buttons up (WhatsApp, chat) so it doesn't cover them.

= 1.0.1 =
* Theme design: also picks up the site's accent color in classic themes.

= 1.0.0 =
* First version: several servers with automatic switching, reconnection, titles, notice, central configuration, theme or custom design, block, shortcode, widget, sticky bar, separate window and user guide.

== Credits ==

Created by Milton Triviño Fuquen — miltonbass@gmail.com
