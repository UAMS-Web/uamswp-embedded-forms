/**
 * The Embedded Form block in the editor.
 *
 * Written without JSX, against the wp.* globals, so the plugin ships with no
 * build step. The editor shows a summary card instead of the live form, so
 * editing a page never loads or submits the form itself. The block saves no
 * markup: the server renders it (includes/Block.php).
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var blockEditor = wp.blockEditor;
	var components = wp.components;

	var settings = window.uamswpEmbeddedForms || {};
	var allowedOrigins = Array.isArray( settings.allowedOrigins )
		? settings.allowedOrigins
		: [];

	/**
	 * The https origin of an absolute URL, or null. Mirrors Origins::origin_of() for absolute URLs.
	 *
	 * @param {string} url The form URL.
	 * @return {string|null} The origin.
	 */
	function originOf( url ) {
		var parsed;

		if ( ! url || url.indexOf( '://' ) === -1 ) {
			return null;
		}

		try {
			parsed = new window.URL( url.trim() );
		} catch ( error ) {
			return null;
		}

		if ( parsed.protocol !== 'https:' || parsed.username || parsed.password ) {
			return null;
		}

		return parsed.origin.toLowerCase();
	}

	function Edit( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var url = attributes.url || '';
		var origin = originOf( url );
		var allowed = origin !== null && allowedOrigins.indexOf( origin ) !== -1;
		var blockProps = blockEditor.useBlockProps( {
			className: 'uamswp-embedded-form-editor',
		} );

		var inspector = el(
			blockEditor.InspectorControls,
			null,
			el(
				components.PanelBody,
				{ title: __( 'Form', 'uamswp-embedded-forms' ) },
				el( components.TextControl, {
					label: __( 'Form URL', 'uamswp-embedded-forms' ),
					type: 'url',
					value: url,
					help: __(
						'The plugin adds "embedded" to the address; any other query string (tracking tags and the like) is kept.',
						'uamswp-embedded-forms'
					),
					onChange: function ( value ) {
						setAttributes( { url: value } );
					},
					__nextHasNoMarginBottom: true,
				} ),
				el( components.CheckboxControl, {
					label: __(
						'Show the "Trouble with the form? Open it in a new tab." link',
						'uamswp-embedded-forms'
					),
					checked: !! attributes.showFallbackLink,
					onChange: function ( value ) {
						setAttributes( { showFallbackLink: value } );
					},
					__nextHasNoMarginBottom: true,
				} )
			),
			el(
				components.PanelBody,
				{ title: __( 'Heading', 'uamswp-embedded-forms' ) },
				el( components.TextControl, {
					label: __( 'Heading', 'uamswp-embedded-forms' ),
					value: attributes.heading,
					help: __(
						'Even if this heading is hidden, it is necessary for accessibility.',
						'uamswp-embedded-forms'
					),
					onChange: function ( value ) {
						setAttributes( { heading: value } );
					},
					__nextHasNoMarginBottom: true,
				} ),
				el( components.SelectControl, {
					label: __( 'Heading level', 'uamswp-embedded-forms' ),
					value: String( attributes.headingLevel ),
					options: [ 2, 3, 4, 5, 6 ].map( function ( level ) {
						return { label: 'H' + level, value: String( level ) };
					} ),
					onChange: function ( value ) {
						setAttributes( { headingLevel: parseInt( value, 10 ) } );
					},
					__nextHasNoMarginBottom: true,
				} ),
				el( components.ToggleControl, {
					label: __( 'Hide the Module Heading?', 'uamswp-embedded-forms' ),
					help: __(
						'The heading is necessary for page hierarchy. But it can be hidden from all but screen readers and search engines. This is strongly not recommended in most cases, as the visible heading provides a jumping-in point for users as they scan your page.',
						'uamswp-embedded-forms'
					),
					checked: !! attributes.hideHeading,
					onChange: function ( value ) {
						setAttributes( { hideHeading: value } );
					},
					__nextHasNoMarginBottom: true,
				} )
			)
		);

		var notice = null;

		if ( url && origin === null ) {
			notice = el(
				components.Notice,
				{ status: 'error', isDismissible: false },
				__(
					'Use a full https address for the form.',
					'uamswp-embedded-forms'
				)
			);
		} else if ( url && ! allowed ) {
			notice = el(
				components.Notice,
				{ status: 'warning', isDismissible: false },
				sprintf(
					/* translators: %s: the form's origin, such as https://forms.example.org */
					__(
						'%s is not on the network\'s allowed list, so this form will not show on the page. A network administrator can add it under Network Admin > Settings > Embedded Forms.',
						'uamswp-embedded-forms'
					),
					origin
				)
			);
		}

		var body;

		if ( ! url ) {
			body = el(
				components.Placeholder,
				{
					icon: 'feedback',
					label: __( 'Embedded Form', 'uamswp-embedded-forms' ),
					instructions: __(
						'Paste the form\'s address.',
						'uamswp-embedded-forms'
					),
				},
				el( components.TextControl, {
					label: __( 'Form URL', 'uamswp-embedded-forms' ),
					hideLabelFromVision: true,
					type: 'url',
					placeholder: 'https://',
					value: url,
					onChange: function ( value ) {
						setAttributes( { url: value } );
					},
					__nextHasNoMarginBottom: true,
				} )
			);
		} else {
			body = el(
				components.Placeholder,
				{
					icon: 'feedback',
					label: attributes.heading
						? attributes.heading
						: __( 'Embedded Form', 'uamswp-embedded-forms' ),
					instructions: attributes.hideHeading
						? __(
								'The heading is hidden on the page and read by screen readers.',
								'uamswp-embedded-forms'
						  )
						: null,
				},
				el( 'code', { style: { wordBreak: 'break-all' } }, url ),
				notice
			);
		}

		return el(
			Fragment,
			null,
			inspector,
			el( 'div', blockProps, url ? null : notice, body )
		);
	}

	wp.blocks.registerBlockType( 'uamswp/embedded-form', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
