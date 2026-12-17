/*
 * MTF Radio — reproductor en vivo.
 * Un solo <audio> para toda la página aunque haya varios reproductores (bloque, widget, barra fija).
 * Varios servidores, cambio automático, reconexión sola. Sin cookies ni envío de datos de los oyentes.
 */
( function () {
	'use strict';

	var CFG = window.MTFRadio || {};
	if ( ! CFG.rest || window.__mtfRadioListo ) { return; }
	window.__mtfRadioListo = true;
	var TX = CFG.i18n || {};

	/* Tiempos. */
	var T = {
		INICIO: 15000,                      // máximo para que un intento empiece a sonar
		CARGANDO: 15000,                    // cargando sin sonar antes de reconectar
		FALLOS_SERVIDOR: 2,                 // fallos en un servidor antes de cambiar
		RAPIDOS: [ 1000, 5000, 5000, 5000 ], // intentos rápidos
		LENTO: 30000,                       // reintento lento
		LENTO_MAX: 15 * 60000,              // tras esto, se detiene
		SALUD: 60000,                       // revisión del servidor en uso mientras suena
		PRINCIPAL: 120000,                  // revisión del principal mientras suena un respaldo
		TITULO: 20000,
		TITULO_VALIDO: 60000,               // sin una respuesta nueva en este tiempo, el título se oculta
		CONFIG: 300000
	};

	var players = Array.prototype.slice.call( document.querySelectorAll( '[data-mtfr-player]' ) );
	if ( ! players.length ) { return; }

	/*
	 * Diseño "del tema": si el tema no publica su color principal (temas clásicos), se toma
	 * el color de acento que ya usa el sitio en sus enlaces y botones.
	 */
	function esVivo( c ) {
		var m = String( c ).match( /[\d.]+/g );
		if ( ! m || m.length < 3 || ( m[ 3 ] !== undefined && +m[ 3 ] < 0.5 ) ) { return false; }
		var r = m[ 0 ] / 255, g = m[ 1 ] / 255, b = m[ 2 ] / 255;
		var max = Math.max( r, g, b ), min = Math.min( r, g, b ), l = ( max + min ) / 2;
		var s = max === min ? 0 : ( l > 0.5 ? ( max - min ) / ( 2 - max - min ) : ( max - min ) / ( max + min ) );
		return s > 0.35 && l > 0.15 && l < 0.85; // con color, ni casi blanco ni casi negro
	}
	function colorDeAcento() {
		var raiz = getComputedStyle( document.documentElement ).getPropertyValue( '--wp--preset--color--primary' ).trim();
		if ( raiz ) { return ''; } // El CSS ya lo usa.
		var candidatos = document.querySelectorAll( '.wp-element-button, .wp-block-button__link, button[class*="btn"], a[class*="btn"], .entry-content a, article a, main a, a' );
		var texto = getComputedStyle( document.body ).color;
		for ( var k = 0; k < candidatos.length && k < 60; k++ ) {
			var el = candidatos[ k ];
			if ( el.closest( '[data-mtfr-player]' ) ) { continue; }
			var cs = getComputedStyle( el );
			var opciones = [ cs.backgroundColor, cs.color ];
			for ( var j = 0; j < opciones.length; j++ ) {
				var c = opciones[ j ];
				if ( c && c !== texto && esVivo( c ) ) { return c; }
			}
		}
		return '';
	}
	var acento = '';
	players.forEach( function ( p ) {
		if ( ! p.classList.contains( 'mtfr-design--theme' ) || p.style.getPropertyValue( '--mtfr-primary' ) ) { return; } // ya tiene color elegido
		if ( acento === '' ) { acento = colorDeAcento() || 'ninguno'; }
		if ( acento !== 'ninguno' ) {
			[ '--mtfr-primary', '--mtfr-primary-2', '--mtfr-accent' ].forEach( function ( v ) { p.style.setProperty( v, acento ); } );
		}
	} );

	/*
	 * Barra fija: minimizar a una burbuja y volver. Minimizar no toca el audio.
	 * Se recuerda solo en esta pestaña (sessionStorage); no se guarda ni se envía nada más.
	 */
	function recordarMin( si ) {
		try { if ( si ) { sessionStorage.setItem( 'mtfr-min', '1' ); } else { sessionStorage.removeItem( 'mtfr-min' ); } } catch ( e ) {}
	}
	var acomodar = function () {};
	players.forEach( function ( p ) {
		if ( ! p.classList.contains( 'mtfr-player--bar' ) ) { return; }
		var min = p.querySelector( '[data-mtfr-min]' );
		var bur = p.querySelector( '[data-mtfr-bubble]' );
		if ( ! min || ! bur ) { return; }
		if ( p.classList.contains( 'mtfr-sin-minimizar' ) ) { p.classList.remove( 'mtfr-min' ); recordarMin( false ); return; }
		min.addEventListener( 'click', function () {
			p.classList.add( 'mtfr-min' );
			recordarMin( true );
			acomodar();
			bur.focus();
		} );
		bur.addEventListener( 'click', function () {
			p.classList.remove( 'mtfr-min' );
			recordarMin( false );
			acomodar();
			min.focus();
		} );
	} );

	/*
	 * Panel ampliado (diálogo). Se cierra con la flecha, con Esc o tocando fuera; el foco vuelve
	 * al botón que lo abrió. Abrir o cerrar no toca el audio.
	 */
	var dialogo = document.querySelector( '[data-mtfr-dialog]' );
	if ( dialogo ) {
		var abridor = null;
		var cerrarPanel = function () {
			if ( typeof dialogo.close === 'function' ) { dialogo.close(); } else { dialogo.removeAttribute( 'open' ); alCerrar(); }
		};
		var alCerrar = function () {
			document.documentElement.classList.remove( 'mtfr-panel-abierto' );
			if ( abridor && document.contains( abridor ) ) { abridor.focus(); }
		};
		dialogo.addEventListener( 'close', alCerrar );
		dialogo.addEventListener( 'click', function ( e ) { if ( e.target === dialogo ) { cerrarPanel(); } } ); // toque fuera de la caja
		dialogo.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Escape' && typeof dialogo.close !== 'function' ) { cerrarPanel(); } } );
		var cerrar = dialogo.querySelector( '[data-mtfr-close]' );
		if ( cerrar ) { cerrar.addEventListener( 'click', cerrarPanel ); }
		var popDialogo = dialogo.querySelector( '[data-mtfr-popup]' );
		if ( popDialogo ) { popDialogo.addEventListener( 'click', cerrarPanel ); }
		players.forEach( function ( p ) {
			var max = p.querySelector( '[data-mtfr-max]' );
			if ( ! max ) { return; }
			max.addEventListener( 'click', function () {
				abridor = max;
				document.documentElement.classList.add( 'mtfr-panel-abierto' );
				if ( typeof dialogo.showModal === 'function' ) { dialogo.showModal(); } else { dialogo.setAttribute( 'open', '' ); }
				var play = dialogo.querySelector( '[data-mtfr-toggle]' );
				if ( play ) { play.focus(); }
			} );
		} );
	}

	/*
	 * Barra fija abajo: sube los botones flotantes del sitio (WhatsApp, chat, "volver arriba")
	 * para que la barra no los tape. Minimizada, solo sube los que quedan encima de la burbuja.
	 * Se revisa también después de cargar, porque algunos chats aparecen unos segundos más tarde.
	 */
	var barra = players.filter( function ( p ) {
		return p.classList.contains( 'mtfr-player--bar' ) && ! p.classList.contains( 'mtfr-player--top' );
	} )[ 0 ];
	if ( barra ) {
		var movidos = [];
		acomodar = function () {
			var minimizada = barra.classList.contains( 'mtfr-min' );
			var caja = barra.getBoundingClientRect();
			// Alto que ocupa abajo (la barra flotante deja un espacio con el borde de la pantalla).
			var alto = barra.offsetHeight ? Math.max( 0, Math.round( window.innerHeight - caja.top ) ) : 0;
			document.documentElement.style.setProperty( '--mtfr-bar-h', ( minimizada ? 0 : alto ) + 'px' );
			var subir = function ( el ) {
				if ( ! minimizada ) { return alto; }
				var r = el.getBoundingClientRect();
				return ( r.right > caja.left - 8 && r.left < caja.right + 8 ) ? alto + 8 : 0; // solo si está encima de la burbuja
			};
			movidos.forEach( function ( m ) { m.el.style.bottom = ( m.base + subir( m.el ) ) + 'px'; } );
			var todos = document.body.querySelectorAll( 'body > *, body > * > *' );
			for ( var i = 0; i < todos.length; i++ ) {
				var el = todos[ i ];
				if ( el === barra || barra.contains( el ) || el.contains( barra ) || el.hasAttribute( 'data-mtfr-movido' ) ) { continue; }
				var cs = getComputedStyle( el );
				if ( cs.position !== 'fixed' || cs.display === 'none' ) { continue; }
				var abajo = parseFloat( cs.bottom );
				var r = el.getBoundingClientRect();
				// Solo elementos pequeños pegados abajo (no barras ni ventanas que ocupan toda la pantalla).
				if ( isNaN( abajo ) || abajo > 120 || r.height > window.innerHeight * 0.5 || r.width > window.innerWidth * 0.6 ) { continue; }
				el.setAttribute( 'data-mtfr-movido', '' );
				el.style.transition = ( cs.transition && cs.transition !== 'all 0s ease 0s' ? cs.transition + ', ' : '' ) + 'bottom .2s';
				movidos.push( { el: el, base: abajo } );
				el.style.bottom = ( abajo + subir( el ) ) + 'px';
			}
		};
		acomodar();
		window.addEventListener( 'load', acomodar );
		window.addEventListener( 'resize', acomodar );
		setTimeout( acomodar, 3000 );
		setTimeout( acomodar, 8000 );
	}

	var audio = document.createElement( 'audio' );
	audio.preload = 'none';

	/*
	 * Volumen: solo en computador. En celulares se usan los botones del aparato (en iPhone y iPad
	 * el navegador ni siquiera deja cambiarlo). Se recuerda solo en esta pestaña (sessionStorage).
	 */
	(function () {
		var vols = document.querySelectorAll( '[data-mtfr-vol]' );
		if ( ! vols.length ) { return; }
		var prueba = document.createElement( 'audio' );
		try { prueba.volume = 0.5; } catch ( e ) {}
		var tactil = window.matchMedia && window.matchMedia( '(hover: none), (pointer: coarse)' ).matches;
		if ( prueba.volume !== 0.5 || tactil ) { document.documentElement.classList.add( 'mtfr-sin-vol-aparato' ); return; }
		try {
			var g = ( sessionStorage.getItem( 'mtfr-vol' ) || '' ).split( '|' );
			if ( g[0] !== '' && ! isNaN( +g[0] ) ) { audio.volume = Math.min( 1, Math.max( 0, +g[0] ) ); }
			audio.muted = g[1] === '1';
		} catch ( e ) {}
		var guardar = function () { try { sessionStorage.setItem( 'mtfr-vol', audio.volume + '|' + ( audio.muted ? '1' : '0' ) ); } catch ( e ) {} };
		var pintarVol = function () {
			var mudo = audio.muted || audio.volume === 0;
			var pct = mudo ? 0 : Math.round( audio.volume * 100 );
			Array.prototype.forEach.call( vols, function ( v ) {
				v.classList.toggle( 'mtfr-vol--mudo', mudo );
				var r = v.querySelector( '[data-mtfr-vol-range]' );
				if ( r ) { r.value = pct; r.style.setProperty( '--mtfr-vol', pct + '%' ); r.setAttribute( 'aria-valuetext', pct + '%' ); }
				var b = v.querySelector( '[data-mtfr-mute]' );
				if ( b ) {
					var t = mudo ? ( TX.sonido || 'Unmute' ) : ( TX.silenciar || 'Mute' );
					b.setAttribute( 'aria-pressed', mudo ? 'true' : 'false' ); b.setAttribute( 'aria-label', t ); b.title = t;
				}
			} );
		};
		Array.prototype.forEach.call( vols, function ( v ) {
			var r = v.querySelector( '[data-mtfr-vol-range]' );
			var b = v.querySelector( '[data-mtfr-mute]' );
			if ( r ) {
				r.addEventListener( 'input', function () {
					audio.volume = Math.min( 1, Math.max( 0, r.value / 100 ) );
					audio.muted = audio.volume === 0;
					pintarVol(); guardar();
				} );
			}
			if ( b ) {
				b.addEventListener( 'click', function () {
					if ( audio.muted || audio.volume === 0 ) {
						audio.muted = false;
						if ( audio.volume === 0 ) { audio.volume = 0.5; }
					} else {
						audio.muted = true;
					}
					pintarVol(); guardar();
				} );
			}
		} );
		pintarVol();
	}());

	var S = {
		quiere: false,   // el oyente quiere escuchar
		estado: 'pausa', // pausa | conectando | vivo | esperando | rendido
		mensaje: '',
		servidores: [],
		i: 0,
		fallos: {},
		probados: {},
		rapidos: 0,
		inicioFalla: 0,
		lento: false,
		inicioSenal: '',
		principalVivo: 0,
		titulo: '',
		auto: false,     // el intento actual es la reproducción automática
		via: '',         // desde dónde se pidió escuchar (barra, bloque, ventana, auto)
		contado: false,  // ya se avisó el inicio de esta escucha
		sesion: ''       // código al azar de la escucha actual (solo vive en esta pestaña)
	};
	var tm = {};
	var yo = Math.random().toString( 36 ).slice( 2 );
	var canal = ( 'BroadcastChannel' in window ) ? new BroadcastChannel( 'mtf-radio' ) : null;

	/* ---------- Utilidades ---------- */
	function limpiar( n ) { if ( tm[ n ] ) { clearTimeout( tm[ n ] ); clearInterval( tm[ n ] ); tm[ n ] = null; } }
	function limpiarTodo() { Object.keys( tm ).forEach( limpiar ); }
	function url() { return S.servidores[ S.i ] || ''; }

	function pedir( ruta ) {
		var ctrl = ( 'AbortController' in window ) ? new AbortController() : null;
		var t = setTimeout( function () { if ( ctrl ) { ctrl.abort(); } }, 8000 );
		return fetch( CFG.rest + ruta, { cache: 'no-store', credentials: 'omit', signal: ctrl ? ctrl.signal : undefined } )
			.then( function ( r ) { clearTimeout( t ); return r.ok ? r.json() : null; } )
			.catch( function () { clearTimeout( t ); return null; } );
	}

	/*
	 * Estadísticas: avisos anónimos al propio sitio (sin cookies). Cada escucha lleva un código al
	 * azar que solo existe en esta pestaña mientras suena: "inicio" al empezar, "latido" cada
	 * 2 minutos sonando, "cambio" al pasar a otro servidor y "fin" al pausar o cerrar la página.
	 */
	function servidorCorto( u ) {
		var m = String( u || '' ).match( /^https?:\/\/([^\/?#]+)/i );
		if ( ! m ) { return ''; }
		return m[ 1 ].toLowerCase();
	}
	function nuevoCodigo() {
		var b = new Uint8Array( 8 );
		if ( window.crypto && crypto.getRandomValues ) { crypto.getRandomValues( b ); } else { for ( var i = 0; i < 8; i++ ) { b[ i ] = Math.floor( Math.random() * 256 ); } }
		return Array.prototype.map.call( b, function ( x ) { return ( '0' + x.toString( 16 ) ).slice( -2 ); } ).join( '' );
	}
	function avisar( e ) {
		if ( ! CFG.stats || ! S.sesion ) { return; }
		var datos = new URLSearchParams( { e: e, id: S.sesion, s: servidorCorto( url() ), v: S.via } );
		try {
			if ( e === 'fin' && navigator.sendBeacon ) { navigator.sendBeacon( CFG.rest + 'evento', datos ); return; }
			if ( ! window.fetch ) { return; }
			fetch( CFG.rest + 'evento', { method: 'POST', credentials: 'omit', keepalive: true, cache: 'no-store', body: datos } ).catch( function () {} );
		} catch ( err ) {}
	}
	function latido() {
		if ( S.estado === 'vivo' ) { avisar( 'latido' ); }
	}
	function terminarEscucha() {
		if ( S.sesion ) { avisar( 'fin' ); S.sesion = ''; }
	}
	function viaDe( p ) {
		if ( CFG.isPopup ) { return 'ventana'; }
		if ( ! p ) { return 'bloque'; }
		if ( p.classList.contains( 'mtfr-player--bar' ) || p.classList.contains( 'mtfr-player--panel' ) ) { return 'barra'; }
		return p.classList.contains( 'mtfr-player--popup' ) ? 'ventana' : 'bloque';
	}

	function detenerAudio() {
		try { audio.pause(); } catch ( e ) {}
		audio.removeAttribute( 'src' );
		try { audio.load(); } catch ( e ) {}
	}

	/* ---------- Pantalla ---------- */
	function pintar( estado, mensaje ) {
		S.estado = estado;
		S.mensaje = mensaje || '';
		players.forEach( function ( p ) {
			p.setAttribute( 'data-estado', estado );
			var st = p.querySelector( '[data-mtfr-status]' );
			if ( st ) { st.textContent = TX[ estado ] || ''; }
			var b = p.querySelector( '[data-mtfr-toggle]' );
			if ( b ) {
				var activo = S.quiere && estado !== 'rendido';
				b.setAttribute( 'aria-label', activo ? ( TX.pausar || 'Pausar' ) : ( TX.escuchar || 'Escuchar' ) );
				b.setAttribute( 'aria-pressed', activo ? 'true' : 'false' );
			}
			var m = p.querySelector( '[data-mtfr-msg]' );
			if ( m ) { m.textContent = S.mensaje; m.hidden = ! S.mensaje; }
		} );
		pintarTitulo( S.titulo );
		if ( 'mediaSession' in navigator ) {
			navigator.mediaSession.playbackState = ( estado === 'vivo' ) ? 'playing' : ( S.quiere ? 'paused' : 'none' );
		}
	}

	function pintarTitulo( t ) {
		S.titulo = ( CFG.title && t ) ? t : '';
		players.forEach( function ( p ) {
			var el = p.querySelector( '[data-mtfr-title]' );
			if ( el ) { el.textContent = S.titulo; el.hidden = ! S.titulo || S.estado !== 'vivo'; }
		} );
		sesionMedios();
	}

	function pintarAviso( t ) {
		var txt = ( t || '' ).trim();
		players.forEach( function ( p ) {
			var box = p.querySelector( '[data-mtfr-notice]' );
			var tx = p.querySelector( '[data-mtfr-notice-text]' );
			if ( box && tx ) { tx.textContent = txt; box.hidden = ! txt; }
		} );
	}

	function sesionMedios() {
		if ( ! ( 'mediaSession' in navigator ) || ! window.MediaMetadata ) { return; }
		navigator.mediaSession.metadata = new MediaMetadata( {
			title: S.titulo || CFG.name || '',
			artist: CFG.name || '',
			artwork: CFG.logo ? [ { src: CFG.logo, sizes: '512x512' } ] : []
		} );
	}

	/* ---------- Configuración y estado ---------- */
	function cargarConfig() {
		return pedir( 'config' ).then( function ( c ) {
			if ( ! c ) { return; }
			var actual = url();
			S.servidores = Array.isArray( c.servers ) ? c.servers : [];
			var j = actual ? S.servidores.indexOf( actual ) : -1;
			if ( j >= 0 ) { S.i = j; } else if ( ! S.quiere ) { S.i = 0; }
			pintarAviso( c.notice );
		} );
	}

	function estadoServidores() {
		return pedir( 'estado' ).then( function ( l ) { return Array.isArray( l ) ? l : null; } );
	}

	function estadoDe( lista, u ) {
		if ( ! lista ) { return null; }
		for ( var k = 0; k < lista.length; k++ ) { if ( lista[ k ].url === u ) { return lista[ k ]; } }
		return null;
	}

	/** Primer servidor "live"; si ninguno, el primero "unknown". Salta los ya probados. */
	function elegir( lista ) {
		var desconocido = -1;
		for ( var k = 0; k < S.servidores.length; k++ ) {
			var u = S.servidores[ k ];
			if ( S.probados[ u ] ) { continue; }
			var e = estadoDe( lista, u );
			var st = e ? e.state : 'unknown';
			if ( st === 'live' ) { return k; }
			if ( st === 'unknown' && desconocido < 0 ) { desconocido = k; }
		}
		return desconocido;
	}

	/** Mensaje según la causa más probable. No se culpa a nadie si no se sabe. */
	function diagnostico( lista ) {
		if ( navigator.onLine === false ) { return TX.sinInternet; }
		if ( ! lista || ! lista.length ) { return TX.noSe; }
		var n = { live: 0, offAir: 0, down: 0 };
		lista.forEach( function ( e ) { n[ e.state ] = ( n[ e.state ] || 0 ) + 1; } );
		if ( n.live ) { return TX.lenta; }
		if ( n.offAir ) { return TX.fueraAire; }
		if ( n.down === lista.length ) { return TX.caido; }
		return TX.noSe;
	}

	/* ---------- Conexión ---------- */
	function conectar( k ) {
		limpiar( 'inicio' ); limpiar( 'cargando' ); limpiar( 'reintento' );
		S.i = k;
		var u = url();
		if ( ! u ) { S.quiere = false; pintar( 'rendido', TX.sinConfig ); return; }
		// Siempre una conexión nueva: no se reanuda un búfer viejo y se escucha en vivo.
		audio.src = u + ( u.indexOf( '?' ) >= 0 ? '&' : '?' ) + 't=' + Date.now();
		pintar( 'conectando', S.estado === 'esperando' ? S.mensaje : '' );
		tm.inicio = setTimeout( falla, T.INICIO );
		var pr = audio.play();
		if ( pr && pr.catch ) {
			pr.catch( function ( err ) {
				if ( err && err.name === 'NotAllowedError' ) { // el navegador pidió un toque del oyente
					pausar();
					if ( S.auto ) { esperarToque(); }
					return;
				}
				if ( err && err.name === 'AbortError' ) { return; }                 // cambió la dirección: normal
				falla();
			} );
		}
	}

	function alSonar() {
		if ( ! S.quiere ) { return; }
		limpiar( 'inicio' ); limpiar( 'cargando' ); limpiar( 'reintento' );
		S.fallos = {}; S.probados = {}; S.rapidos = 0; S.inicioFalla = 0; S.lento = false; S.principalVivo = 0;
		pintar( 'vivo', '' );
		if ( ! S.contado ) { S.contado = true; S.sesion = nuevoCodigo(); avisar( 'inicio' ); }
		limpiar( 'latido' ); tm.latido = setInterval( latido, 120000 );
		estadoServidores().then( function ( lista ) {
			var e = estadoDe( lista, url() );
			S.inicioSenal = e ? ( e.stream_start || '' ) : '';
		} );
		limpiar( 'salud' ); tm.salud = setInterval( revisarSalud, T.SALUD );
		limpiar( 'principal' ); if ( S.i !== 0 ) { tm.principal = setInterval( revisarPrincipal, T.PRINCIPAL ); }
		limpiar( 'titulo' ); if ( CFG.title ) { leerTitulo(); tm.titulo = setInterval( leerTitulo, T.TITULO ); }
		if ( canal ) { canal.postMessage( { tipo: 'suena', de: yo } ); }
	}

	function falla() {
		if ( ! S.quiere ) { return; }
		limpiar( 'inicio' ); limpiar( 'cargando' ); limpiar( 'salud' ); limpiar( 'principal' ); limpiar( 'titulo' );
		detenerAudio();
		S.titulo = '';

		// Sin internet: esperar a que vuelva; no cuenta contra el servidor.
		if ( navigator.onLine === false ) { pintar( 'esperando', TX.sinInternet ); return; }
		if ( ! S.inicioFalla ) { S.inicioFalla = Date.now(); }
		if ( Date.now() - S.inicioFalla > T.LENTO_MAX ) { rendirse(); return; }

		var u = url();
		S.fallos[ u ] = ( S.fallos[ u ] || 0 ) + 1;
		if ( S.lento ) { reintentoLento(); return; }

		if ( S.fallos[ u ] < T.FALLOS_SERVIDOR && S.rapidos < T.RAPIDOS.length ) {
			var espera = T.RAPIDOS[ S.rapidos++ ];
			pintar( 'esperando', TX.noSe );
			tm.reintento = setTimeout( function () { conectar( S.i ); }, espera );
			return;
		}
		cambiarServidor();
	}

	function cambiarServidor() {
		S.probados[ url() ] = true;
		avisar( 'cambio' );
		pintar( 'esperando', TX.noSe );
		estadoServidores().then( function ( lista ) {
			if ( ! S.quiere ) { return; }
			var k = elegir( lista );
			if ( k >= 0 ) {
				S.rapidos = 0;
				S.fallos[ S.servidores[ k ] ] = 0;
				tm.reintento = setTimeout( function () { conectar( k ); }, 1000 );
				return;
			}
			// Ya se probaron todos: espera larga con el mensaje según la causa.
			S.lento = true;
			pintar( 'esperando', diagnostico( lista ) );
			reintentoLento();
		} );
	}

	function reintentoLento() {
		limpiar( 'reintento' );
		if ( Date.now() - S.inicioFalla > T.LENTO_MAX ) { rendirse(); return; }
		tm.reintento = setTimeout( function () {
			if ( ! S.quiere ) { return; }
			S.probados = {}; S.fallos = {};
			estadoServidores().then( function ( lista ) {
				if ( ! S.quiere ) { return; }
				var k = elegir( lista );
				if ( k >= 0 ) { conectar( k ); return; }
				pintar( 'esperando', diagnostico( lista ) );
				reintentoLento();
			} );
		}, T.LENTO );
	}

	function rendirse() {
		terminarEscucha();
		limpiarTodo();
		detenerAudio();
		S.lento = false; S.inicioFalla = 0; S.quiere = false;
		pintar( 'rendido', TX.rendidoMsg );
	}

	/* ---------- Revisiones mientras suena ---------- */
	function revisarSalud() {
		if ( S.estado !== 'vivo' ) { return; }
		estadoServidores().then( function ( lista ) {
			if ( S.estado !== 'vivo' ) { return; }
			var e = estadoDe( lista, url() );
			if ( ! e ) { return; }
			if ( e.state === 'offAir' ) {
				// Relleno: lo que suena sería ruido. Pasar a otro que transmita.
				detenerAudio();
				limpiar( 'salud' ); limpiar( 'principal' ); limpiar( 'titulo' );
				S.titulo = '';
				S.probados = {}; S.probados[ url() ] = true;
				S.inicioFalla = Date.now();
				var k = elegir( lista );
				if ( k >= 0 && ( estadoDe( lista, S.servidores[ k ] ) || {} ).state === 'live' ) { conectar( k ); return; }
				S.lento = true;
				pintar( 'esperando', TX.fueraAire );
				reintentoLento();
				return;
			}
			if ( e.state === 'live' && S.inicioSenal && e.stream_start && e.stream_start !== S.inicioSenal ) {
				// La transmisión se reinició: conexión nueva (la vieja puede quedar en silencio).
				S.inicioSenal = e.stream_start;
				conectar( S.i );
			}
			// down / unknown: no se hace nada; manda el audio.
		} );
	}

	function revisarPrincipal() {
		if ( S.estado !== 'vivo' || S.i === 0 ) { limpiar( 'principal' ); return; }
		estadoServidores().then( function ( lista ) {
			var e = estadoDe( lista, S.servidores[ 0 ] );
			if ( e && e.state === 'live' ) {
				S.principalVivo++;
				if ( S.principalVivo >= 2 && S.estado === 'vivo' ) { S.principalVivo = 0; conectar( 0 ); }
			} else {
				S.principalVivo = 0;
			}
		} );
	}

	/*
	 * Título de la canción. Cada consulta lleva una marca distinta para que ningún caché del camino
	 * (antivirus, red de empresa u operador, extensiones) entregue una respuesta vieja. Si no llega
	 * una respuesta nueva en TITULO_VALIDO, el título se oculta en vez de quedar pegado.
	 */
	var tituloPedido = 0, tituloOk = 0, tituloTurno = 0;
	function leerTitulo() {
		var turno = ++tituloTurno;
		tituloPedido = Date.now();
		var ruta = 'titulo';
		ruta += ( ( CFG.rest || '' ).indexOf( '?' ) >= 0 ? '&' : '?' ) + '_=' + Date.now().toString( 36 );
		pedir( ruta ).then( function ( r ) {
			if ( turno !== tituloTurno ) { return; } // llegó tarde: ya hay una consulta más nueva
			if ( r ) {
				tituloOk = Date.now();
				var t = r.titulo ? r.titulo : '';
				if ( t !== S.titulo ) { pintarTitulo( t ); }
			} else {
				vigilarTitulo();
			}
		} );
	}
	// Si el navegador frenó las consultas (pestaña en segundo plano, celular bloqueado), pide de
	// nuevo; y si el título ya no está confirmado, lo oculta.
	function vigilarTitulo() {
		if ( ! CFG.title || S.estado !== 'vivo' ) { return; }
		var ahora = Date.now();
		if ( S.titulo && tituloOk && ahora - tituloOk > T.TITULO_VALIDO ) { pintarTitulo( '' ); }
		if ( ahora - tituloPedido > T.TITULO + 5000 ) { leerTitulo(); }
	}

	/* ---------- Acciones del oyente ---------- */
	function escuchar() {
		S.quiere = true;
		S.contado = false;
		if ( ! S.via ) { S.via = S.auto ? 'auto' : viaDe( null ); }
		S.fallos = {}; S.probados = {}; S.rapidos = 0; S.inicioFalla = 0; S.lento = false;
		if ( ! S.servidores.length ) {
			pintar( 'conectando', '' );
			cargarConfig().then( function () { if ( S.quiere ) { conectar( S.i ); } } );
			return;
		}
		conectar( S.i );
	}

	/* ---------- Reproducción automática ---------- */
	// Recordar en esta pestaña que el oyente pausó, para no arrancar solo en la siguiente página.
	// Se guarda solo en el navegador (sessionStorage); no se envía a ninguna parte.
	function recordarPausa( si ) {
		try { if ( si ) { sessionStorage.setItem( 'mtfr-pausado', '1' ); } else { sessionStorage.removeItem( 'mtfr-pausado' ); } } catch ( e ) {}
	}
	function pausadoAntes() {
		try { return sessionStorage.getItem( 'mtfr-pausado' ) === '1'; } catch ( e ) { return false; }
	}

	// El navegador no dejó sonar: empezar con el primer toque o tecla en cualquier parte de la página.
	// Solo se usan eventos con los que el navegador da permiso de sonar: al soltar el dedo, el clic
	// o una tecla. Al apoyar el dedo (touchstart) los celulares todavía no lo dan.
	var esperandoToque = false;
	function esperarToque() {
		pintar( 'pausa', TX.toca );
		if ( esperandoToque ) { return; }
		esperandoToque = true;
		var eventos = [ 'pointerup', 'touchend', 'click', 'keydown' ];
		var alTocar = function ( e ) {
			// Ya suena (por ejemplo con el botón del reproductor) o el oyente lo pausó: no hace falta esperar más.
			if ( S.quiere || pausadoAntes() ) { quitar(); return; }
			// Los botones, enlaces y controles del reproductor, y el panel ampliado, hacen lo suyo.
			var t = e.target;
			if ( t && t.closest && t.closest( '[data-mtfr-dialog], [data-mtfr-player] button, [data-mtfr-player] a, [data-mtfr-player] input, [data-mtfr-player] select' ) ) { return; }
			// Si el navegador dice que este evento todavía no da permiso, esperar el siguiente.
			if ( navigator.userActivation && ! navigator.userActivation.isActive ) { return; }
			quitar();
			// S.auto sigue activo: si el navegador vuelve a bloquear, se espera el siguiente toque.
			S.via = 'auto';
			escuchar();
		};
		function quitar() {
			esperandoToque = false;
			eventos.forEach( function ( ev ) { document.removeEventListener( ev, alTocar, true ); } );
		}
		eventos.forEach( function ( ev ) { document.addEventListener( ev, alTocar, true ); } );
	}

	function arranqueAutomatico() {
		if ( ! CFG.autoplay || CFG.isPopup || pausadoAntes() ) { return; }
		var empezar = function () {
			if ( S.quiere ) { return; }
			S.auto = true;
			configInicial.then( function () { if ( ! S.quiere ) { escuchar(); } } );
		};
		if ( ! canal ) { empezar(); return; }
		// Si ya suena en otra pestaña o en la ventana aparte, no se interrumpe.
		var ocupado = false;
		var oir = function ( e ) { if ( e.data && e.data.tipo === 'aqui-suena' ) { ocupado = true; } };
		canal.addEventListener( 'message', oir );
		canal.postMessage( { tipo: 'quien-suena', de: yo } );
		setTimeout( function () {
			canal.removeEventListener( 'message', oir );
			if ( ! ocupado ) { empezar(); }
		}, 400 );
	}

	function pausar() {
		terminarEscucha();
		S.quiere = false;
		limpiarTodo();
		detenerAudio();
		S.lento = false; S.inicioFalla = 0; S.titulo = ''; S.via = '';
		pintar( 'pausa', '' );
	}

	/* ---------- Eventos ---------- */
	// Al cerrar la página o cambiar a otra, se anota el final de la escucha.
	window.addEventListener( 'pagehide', terminarEscucha );
	audio.addEventListener( 'playing', alSonar );
	audio.addEventListener( 'timeupdate', function () { if ( S.estado === 'vivo' ) { limpiar( 'cargando' ); vigilarTitulo(); } } );
	// Al volver a la pestaña o desbloquear el celular, el título se pide de inmediato.
	var alVolver = function () { if ( document.visibilityState !== 'hidden' && S.estado === 'vivo' && CFG.title ) { leerTitulo(); } };
	document.addEventListener( 'visibilitychange', alVolver );
	window.addEventListener( 'pageshow', alVolver );
	[ 'waiting', 'stalled' ].forEach( function ( ev ) {
		audio.addEventListener( ev, function () {
			if ( S.estado !== 'vivo' || tm.cargando ) { return; }
			tm.cargando = setTimeout( falla, T.CARGANDO );
		} );
	} );
	audio.addEventListener( 'error', function () { if ( S.quiere && audio.getAttribute( 'src' ) ) { falla(); } } );
	audio.addEventListener( 'ended', function () { if ( S.quiere ) { falla(); } } );

	window.addEventListener( 'online', function () {
		alVolver();
		if ( S.quiere && S.estado !== 'vivo' ) { limpiar( 'reintento' ); S.lento = false; S.inicioFalla = 0; conectar( S.i ); }
	} );
	window.addEventListener( 'offline', function () {
		if ( S.quiere && S.estado !== 'vivo' ) { limpiar( 'reintento' ); pintar( 'esperando', TX.sinInternet ); }
	} );

	// Si otro reproductor del sitio (por ejemplo la ventana aparte) empieza a sonar, este se pausa.
	if ( canal ) {
		canal.onmessage = function ( e ) {
			if ( ! e.data || e.data.de === yo ) { return; }
			if ( e.data.tipo === 'suena' && S.quiere ) { pausar(); }
			if ( e.data.tipo === 'quien-suena' && S.quiere ) { canal.postMessage( { tipo: 'aqui-suena', de: yo } ); }
		};
	}

	players.forEach( function ( p ) {
		var b = p.querySelector( '[data-mtfr-toggle]' );
		if ( b ) {
			b.addEventListener( 'click', function () {
				S.auto = false;
				S.via = viaDe( p );
				if ( S.quiere ) { pausar(); recordarPausa( true ); } else { recordarPausa( false ); escuchar(); }
			} );
		}
		var pop = p.querySelector( '[data-mtfr-popup]' );
		if ( pop ) {
			pop.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				pausar();
				var w = window.open( pop.href + '&reproducir=1', 'mtf_radio_popup', 'width=400,height=560,resizable=yes' );
				if ( ! w ) { window.location.href = pop.href; } // si el navegador bloqueó la ventana
			} );
		}
	} );

	if ( 'mediaSession' in navigator ) {
		try {
			navigator.mediaSession.setActionHandler( 'play', function () { recordarPausa( false ); escuchar(); } );
			navigator.mediaSession.setActionHandler( 'pause', function () { pausar(); recordarPausa( true ); } );
			navigator.mediaSession.setActionHandler( 'stop', function () { pausar(); recordarPausa( true ); } );
		} catch ( e ) {}
	}

	pintar( 'pausa', '' );
	var configInicial = cargarConfig();
	setInterval( cargarConfig, T.CONFIG );
	arranqueAutomatico();

	// En la ventana aparte, intentar sonar de una vez (si el navegador lo permite).
	if ( CFG.isPopup && /[?&]reproducir=1/.test( location.search ) ) {
		cargarConfig().then( escuchar );
	}
} )();
