( function ( blocks, element, components, i18n ) {
	'use strict';

	var el                = element.createElement;
	var Fragment          = element.Fragment;
	var __                = i18n.__;
	var editorNamespace   = window.wp.blockEditor || window.wp.editor;
	var InspectorControls = editorNamespace.InspectorControls;
	var ServerSideRender  = window.wp.serverSideRender || components.ServerSideRender;
	var PanelBody         = components.PanelBody;
	var SelectControl     = components.SelectControl;
	var TextControl       = components.TextControl;

	blocks.registerBlockType( 'dpessr/social-share', {
		title: __( 'DP Easy Social Share', 'dp-easy-social-share' ),
		description: __( 'Display social share buttons using your plugin settings or custom overrides.', 'dp-easy-social-share' ),
		icon: 'share',
		category: 'widgets',
		keywords: [
			__( 'social', 'dp-easy-social-share' ),
			__( 'share', 'dp-easy-social-share' ),
			__( 'buttons', 'dp-easy-social-share' )
		],
		attributes: {
			networks: {
				type: 'string',
				default: ''
			},
			align: {
				type: 'string',
				default: ''
			},
			label: {
				type: 'string',
				default: ''
			}
		},
		edit: function ( props ) {
			var attributes    = props.attributes;
			var setAttributes = props.setAttributes;

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{
							title: __( 'Share Settings', 'dp-easy-social-share' ),
							initialOpen: true
						},
						el( SelectControl, {
							label: __( 'Alignment', 'dp-easy-social-share' ),
							value: attributes.align,
							options: [
								{ label: __( 'Default (Plugin Setting)', 'dp-easy-social-share' ), value: '' },
								{ label: __( 'Left', 'dp-easy-social-share' ), value: 'left' },
								{ label: __( 'Center', 'dp-easy-social-share' ), value: 'center' },
								{ label: __( 'Right', 'dp-easy-social-share' ), value: 'right' }
							],
							onChange: function ( value ) {
								setAttributes( { align: value } );
							}
						} ),
						el( TextControl, {
							label: __( 'Networks Override', 'dp-easy-social-share' ),
							value: attributes.networks,
							help: __( 'Comma-separated keys (e.g. facebook,x,telegram). Leave blank to use plugin settings.', 'dp-easy-social-share' ),
							onChange: function ( value ) {
								setAttributes( { networks: value } );
							}
						} ),
						el( TextControl, {
							label: __( 'Share Label Override', 'dp-easy-social-share' ),
							value: attributes.label,
							help: __( 'Plain-text label shown before icons. Leave blank to use plugin settings.', 'dp-easy-social-share' ),
							onChange: function ( value ) {
								setAttributes( { label: value } );
							}
						} )
					)
				),
				el(
					'div',
					{
						className: 'dpessr-block-preview',
						style: { pointerEvents: 'none' }
					},
					el( ServerSideRender, {
						block: 'dpessr/social-share',
						attributes: attributes
					} )
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.components, window.wp.i18n );
