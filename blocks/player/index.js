/* Bloque "MTF Radio" en el editor: vista previa real del reproductor y elección de estilo. */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'mtf-radio/player', {
		edit: function ( props ) {
			var blockProps = useBlockProps();
			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Player', 'mtf-radio' ) },
						el( SelectControl, {
							label: __( 'Style', 'mtf-radio' ),
							value: props.attributes.estilo,
							options: [
								{ label: __( 'Plugin settings default', 'mtf-radio' ), value: '' },
								{ label: __( 'Card', 'mtf-radio' ), value: 'card' },
								{ label: __( 'Compact', 'mtf-radio' ), value: 'compact' }
							],
							onChange: function ( v ) { props.setAttributes( { estilo: v } ); }
						} ),
						el( 'p', { className: 'components-base-control__help' },
							__( 'Colors, font, spacing and borders: in this block\'s Styles tab. Overall design: Settings → MTF Radio.', 'mtf-radio' ) )
					)
				),
				el( 'div', { style: { pointerEvents: 'none' } },
					el( ServerSideRender, { block: 'mtf-radio/player', attributes: props.attributes } ) )
			);
		},
		save: function () { return null; }
	} );
} )( window.wp );
