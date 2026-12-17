/* MTF Radio — página de ajustes: logo, selectores de color y vista previa en vivo. */
( function ( $ ) {
	'use strict';
	var A = window.MTFRadioAdmin || {};

	$( function () {
		var main = $( '[data-mtfr-preview="main"]' )[ 0 ];
		var bar = $( '[data-mtfr-preview="bar"]' )[ 0 ];
		var $stage = $( '.mtfr-preview-stage' );
		var VARS = {
			color_primary: '--mtfr-primary',
			color_primary_2: '--mtfr-primary-2',
			color_mint: '--mtfr-accent',
			color_bg: '--mtfr-bg',
			color_surface: '--mtfr-surface',
			color_muted: '--mtfr-muted',
			color_error: '--mtfr-error'
		};
		var TODAS = [ '--mtfr-primary', '--mtfr-primary-2', '--mtfr-accent', '--mtfr-bg', '--mtfr-surface', '--mtfr-muted', '--mtfr-error', '--mtfr-text' ];
		var ver = '';

		/* Lectura de los campos. */
		function opt( k, def ) {
			var $i = $( '[data-mtfr-opt="' + k + '"]' );
			if ( ! $i.length ) { return def; }
			if ( $i.attr( 'type' ) === 'checkbox' ) { return $i.is( ':checked' ); }
			return $i.filter( ':checked' ).val() || def;
		}
		function color( k ) { return $( '[data-mtfr-color="' + k + '"]' ).val() || ''; }

		function pintarVars( el, vars ) {
			if ( ! el ) { return; }
			TODAS.forEach( function ( v ) { el.style.removeProperty( v ); } );
			Object.keys( vars ).forEach( function ( v ) { if ( vars[ v ] ) { el.style.setProperty( v, vars[ v ] ); } } );
		}
		function varsDe( design, deBarra ) {
			var v = {};
			if ( design === 'custom' ) {
				Object.keys( VARS ).forEach( function ( k ) { v[ VARS[ k ] ] = color( k ); } );
				if ( deBarra ) {
					var fondo = color( 'bar_bg' ), texto = color( 'bar_text' );
					v[ '--mtfr-bg' ] = fondo;
					v[ '--mtfr-surface' ] = fondo;
					v[ '--mtfr-text' ] = texto;
					v[ '--mtfr-muted' ] = 'color-mix(in srgb, ' + texto + ' 72%, ' + fondo + ')';
					v[ '--mtfr-primary' ] = v[ '--mtfr-primary-2' ] = color( 'bar_button' );
					v[ '--mtfr-accent' ] = color( 'bar_accent' );
				}
			} else if ( color( 'accent' ) ) {
				v[ '--mtfr-primary' ] = v[ '--mtfr-primary-2' ] = v[ '--mtfr-accent' ] = color( 'accent' );
			}
			return v;
		}
		function clases( el, lista ) {
			if ( ! el ) { return; }
			el.className = el.className.split( /\s+/ ).filter( function ( c ) {
				return c && ! /^mtfr-(design|corners|bar|sin)-/.test( c ) && ! /^mtfr-player--(card|compact)$/.test( c );
			} ).concat( lista ).join( ' ' );
		}

		/* Vista previa: todo se aplica sin guardar. */
		function actualizar() {
			var design = opt( 'design', 'custom' );
			var barDesign = opt( 'bar_design', 'same' );
			var barReal = barDesign === 'same' ? design : barDesign;
			var corners = 'mtfr-corners--' + opt( 'corners', 'rounded' );

			clases( main, [ 'mtfr-design--' + design, corners, 'mtfr-player--' + ( ver === 'compact' ? 'compact' : 'card' ) ] );
			pintarVars( main, varsDe( design, false ) );

			var b = [ 'mtfr-design--' + barReal, corners, 'mtfr-bar--' + opt( 'bar_size', 'normal' ), 'mtfr-bar--movil-' + opt( 'bar_mobile', 'full' ), 'mtfr-play--' + opt( 'bar_play', 'right' ) ];
			if ( ! opt( 'bar_logo', true ) ) { b.push( 'mtfr-sin-logo' ); }
			if ( ! opt( 'bar_title', true ) ) { b.push( 'mtfr-sin-titulo' ); }
			if ( ! opt( 'bar_popup', true ) ) { b.push( 'mtfr-sin-ventana' ); }
			if ( ! opt( 'bar_minimize', true ) ) { b.push( 'mtfr-sin-minimizar' ); }
			if ( ! opt( 'bar_expand', true ) ) { b.push( 'mtfr-sin-ampliar' ); }
			if ( ! opt( 'bar_volume', true ) ) { b.push( 'mtfr-sin-volumen' ); }
			clases( bar, b );
			pintarVars( bar, varsDe( barReal, barDesign === 'custom' ) );

			// Mostrar solo los campos que sirven para lo elegido.
			$( '[data-mtfr-show="colores"]' ).prop( 'hidden', ! ( design === 'custom' || barDesign === 'custom' ) );
			$( '[data-mtfr-show="acento"]' ).prop( 'hidden', ! ( design === 'theme' || barDesign === 'theme' ) );
			$( '[data-mtfr-show="colores-barra"]' ).prop( 'hidden', barDesign !== 'custom' );
		}

		function mostrar( que ) {
			ver = que;
			$( '[data-mtfr-ver]' ).removeClass( 'is-active' ).attr( 'aria-pressed', 'false' );
			$( '[data-mtfr-ver="' + que + '"]' ).addClass( 'is-active' ).attr( 'aria-pressed', 'true' );
			$( '.mtfr-preview-main' ).prop( 'hidden', que === 'bar' );
			$( '.mtfr-preview-bar' ).prop( 'hidden', que !== 'bar' );
			actualizar();
		}

		$( '.mtfr-color-input' ).wpColorPicker( {
			change: function ( e, ui ) {
				var input = e.target;
				setTimeout( function () { input.value = ui.color.toString(); actualizar(); }, 0 );
			},
			clear: function () { setTimeout( actualizar, 0 ); }
		} );
		$( '[data-mtfr-opt]' ).on( 'change', function () {
			var k = $( this ).data( 'mtfr-opt' );
			if ( k === 'style' ) { mostrar( this.value ); return; }
			if ( /^(bar_|sticky)/.test( k ) ) { mostrar( 'bar' ); return; }
			actualizar();
		} );
		$( '[data-mtfr-ver]' ).on( 'click', function () { mostrar( $( this ).data( 'mtfr-ver' ) ); } );
		$( '[data-mtfr-movil]' ).on( 'change', function () { $stage.toggleClass( 'is-movil', this.checked ); } );
		$( '.mtfr-reset-colors' ).on( 'click', function () {
			$( '.mtfr-color-input' ).each( function () {
				var d = $( this ).data( 'default-color' ) || '';
				$( this ).wpColorPicker( 'color', d );
				this.value = d;
			} );
			actualizar();
		} );
		$( '[data-mtfr-preview]' ).on( 'click', 'a, button', function ( e ) { e.preventDefault(); } );
		if ( main || bar ) { mostrar( location.hash === '#mtfr-barra' ? 'bar' : opt( 'style', 'card' ) ); }

		/* Logo desde la biblioteca de medios. */
		var frame;
		$( '.mtfr-logo-choose' ).on( 'click', function ( e ) {
			e.preventDefault();
			if ( ! frame ) {
				frame = wp.media( { title: A.choose, button: { text: A.use }, library: { type: 'image' }, multiple: false } );
				frame.on( 'select', function () {
					var img = frame.state().get( 'selection' ).first().toJSON();
					var src = ( img.sizes && img.sizes.medium ) ? img.sizes.medium.url : img.url;
					$( '.mtfr-logo-id' ).val( img.id );
					$( '.mtfr-logo-preview' ).attr( 'src', src ).prop( 'hidden', false );
					$( '.mtfr-logo-remove' ).prop( 'hidden', false );
				} );
			}
			frame.open();
		} );
		$( '.mtfr-logo-remove' ).on( 'click', function ( e ) {
			e.preventDefault();
			$( '.mtfr-logo-id' ).val( '0' );
			$( '.mtfr-logo-preview' ).attr( 'src', '' ).prop( 'hidden', true );
			$( this ).prop( 'hidden', true );
		} );
	} );
} )( jQuery );
