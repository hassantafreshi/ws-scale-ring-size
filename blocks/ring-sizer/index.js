/**
 * WS Scale Ring Size — block editor registration.
 *
 * Written against the runtime globals so the plugin ships without a build step.
 */
( function ( blocks, element, blockEditor, components, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;
	var PanelBody = components.PanelBody;
	var SelectControl = components.SelectControl;
	var TextControl = components.TextControl;
	var TextareaControl = components.TextareaControl;
	var ColorPalette = components.ColorPalette;
	var BaseControl = components.BaseControl;
	var Notice = components.Notice;
	var ServerSideRender = serverSideRender;

	var inherit = [
		{ label: __( 'Use global setting', 'ws-scale-ring-size' ), value: '' },
		{ label: __( 'Show', 'ws-scale-ring-size' ), value: '1' },
		{ label: __( 'Hide', 'ws-scale-ring-size' ), value: '0' }
	];

	/**
	 * Builds a three-state select bound to one attribute.
	 *
	 * @param {Object}   props     Block props.
	 * @param {string}   attribute Attribute name.
	 * @param {string}   label     Control label.
	 * @param {string}   help      Optional help text.
	 * @return {Object} Control element.
	 */
	function toggle( props, attribute, label, help ) {
		return el( SelectControl, {
			key: attribute,
			label: label,
			help: help,
			value: props.attributes[ attribute ],
			options: inherit,
			__nextHasNoMarginBottom: true,
			onChange: function ( value ) {
				var next = {};

				next[ attribute ] = value;
				props.setAttributes( next );
			}
		} );
	}

	blocks.registerBlockType( 'ws-scale-ring-size/ring-sizer', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps( { className: 'srsz-block-editor' } );

			var controls = el(
				InspectorControls,
				{ key: 'inspector' },

				el(
					PanelBody,
					{ title: __( 'Flow', 'ws-scale-ring-size' ), initialOpen: true },
					el( SelectControl, {
						label: __( 'Layout', 'ws-scale-ring-size' ),
						value: attributes.layout,
						__nextHasNoMarginBottom: true,
						options: [
							{ label: __( 'Use global setting', 'ws-scale-ring-size' ), value: '' },
							{ label: __( 'Guided steps', 'ws-scale-ring-size' ), value: 'stepper' },
							{ label: __( 'Measuring tool only', 'ws-scale-ring-size' ), value: 'compact' }
						],
						onChange: function ( value ) {
							setAttributes( { layout: value } );
						}
					} ),
					el( SelectControl, {
						label: __( 'Measuring methods', 'ws-scale-ring-size' ),
						value: attributes.methods,
						__nextHasNoMarginBottom: true,
						options: [
							{ label: __( 'Use global setting', 'ws-scale-ring-size' ), value: '' },
							{ label: __( 'Ring on screen and thread', 'ws-scale-ring-size' ), value: 'ring,thread' },
							{ label: __( 'Ring on screen only', 'ws-scale-ring-size' ), value: 'ring' },
							{ label: __( 'Thread only', 'ws-scale-ring-size' ), value: 'thread' }
						],
						onChange: function ( value ) {
							setAttributes( { methods: value } );
						}
					} ),
					toggle( props, 'showIntro', __( 'Intro step', 'ws-scale-ring-size' ) ),
					toggle( props, 'showResult', __( 'Result step', 'ws-scale-ring-size' ) )
				),

				el(
					PanelBody,
					{ title: __( 'Extra sections', 'ws-scale-ring-size' ), initialOpen: false },
					toggle( props, 'showTable', __( 'Conversion table', 'ws-scale-ring-size' ) ),
					toggle( props, 'showTips', __( 'Tips', 'ws-scale-ring-size' ) ),
					toggle( props, 'showFaq', __( 'FAQ', 'ws-scale-ring-size' ) )
				),

				el(
					PanelBody,
					{ title: __( 'Content', 'ws-scale-ring-size' ), initialOpen: false },
					el( TextControl, {
						label: __( 'Title', 'ws-scale-ring-size' ),
						value: attributes.title,
						__nextHasNoMarginBottom: true,
						onChange: function ( value ) {
							setAttributes( { title: value } );
						}
					} ),
					el( TextareaControl, {
						label: __( 'Subtitle', 'ws-scale-ring-size' ),
						value: attributes.subtitle,
						__nextHasNoMarginBottom: true,
						onChange: function ( value ) {
							setAttributes( { subtitle: value } );
						}
					} ),
					el( TextControl, {
						label: __( 'Button label', 'ws-scale-ring-size' ),
						value: attributes.ctaText,
						__nextHasNoMarginBottom: true,
						onChange: function ( value ) {
							setAttributes( { ctaText: value } );
						}
					} ),
					el( TextControl, {
						label: __( 'Button link', 'ws-scale-ring-size' ),
						type: 'url',
						value: attributes.ctaUrl,
						__nextHasNoMarginBottom: true,
						onChange: function ( value ) {
							setAttributes( { ctaUrl: value } );
						}
					} )
				),

				el(
					PanelBody,
					{ title: __( 'Colour', 'ws-scale-ring-size' ), initialOpen: false },
					el(
						BaseControl,
						{
							label: __( 'Accent colour', 'ws-scale-ring-size' ),
							help: __( 'Leave unset to use the colour from Tools → Ring Sizer.', 'ws-scale-ring-size' ),
							__nextHasNoMarginBottom: true
						},
						el( ColorPalette, {
							value: attributes.primary,
							onChange: function ( value ) {
								setAttributes( { primary: value || '' } );
							}
						} )
					)
				)
			);

			var preview = el(
				'div',
				{ className: 'srsz-block-editor__preview' },
				el( ServerSideRender, {
					block: 'ws-scale-ring-size/ring-sizer',
					attributes: attributes
				} )
			);

			var hint = el(
				Notice,
				{ status: 'info', isDismissible: false, className: 'srsz-block-editor__hint' },
				__( 'Measuring is interactive on the published page, where the sizer reads the real screen density.', 'ws-scale-ring-size' )
			);

			return el(
				Fragment,
				null,
				controls,
				el( 'div', blockProps, hint, preview )
			);
		},

		save: function () {
			return null;
		}
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n,
	window.wp.serverSideRender
);
