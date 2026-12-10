/**
 * The two UAMS Embedded Form blocks in the editor: the inline block, and the
 * landing page module block.
 *
 * Written without JSX, against the wp.* globals, so the plugin ships with no
 * build step. A toolbar button switches a block between its fields and a preview
 * of the published layout. The preview puts a stand-in where the form goes, so
 * editing a page never loads or submits the form itself. The blocks save no
 * markup: the server renders them (includes/Block.php, includes/ModuleBlock.php).
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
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

	/**
	 * The controls both blocks share: the form's address and the fallback link.
	 *
	 * @param {Object} props The block's edit props.
	 * @return {Array} The controls.
	 */
	function formFields( props ) {
		return [
			el( components.TextControl, {
				label: __( 'Form URL', 'uamswp-embedded-forms' ),
				type: 'url',
				value: props.attributes.url || '',
				help: __(
					'The plugin adds "embedded" to the address; any other query string (tracking tags and the like) is kept.',
					'uamswp-embedded-forms'
				),
				onChange: function ( value ) {
					props.setAttributes( { url: value } );
				},
				__nextHasNoMarginBottom: true,
			} ),
			el( components.CheckboxControl, {
				label: __(
					'Show the "Trouble with the form? Open it in a new tab." link',
					'uamswp-embedded-forms'
				),
				checked: !! props.attributes.showFallbackLink,
				onChange: function ( value ) {
					props.setAttributes( { showFallbackLink: value } );
				},
				__nextHasNoMarginBottom: true,
			} ),
		];
	}

	/**
	 * The inspector panel around the form controls.
	 *
	 * @param {Object} props The block's edit props.
	 * @return {Object} The panel.
	 */
	function formPanel( props ) {
		return el.apply(
			null,
			[
				components.PanelBody,
				{ title: __( 'Form', 'uamswp-embedded-forms' ) },
			].concat( formFields( props ) )
		);
	}

	/**
	 * The controls only the module block has.
	 *
	 * @param {Object} props The block's edit props.
	 * @return {Array} The controls.
	 */
	function moduleFields( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;

		return [
			el( components.TextControl, {
				label: __( 'Module Heading', 'uamswp-embedded-forms' ),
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
			} ),
			el( components.TextareaControl, {
				label: __( 'Description', 'uamswp-embedded-forms' ),
				value: attributes.description,
				help: __(
					'Optional description. There is a 290 character limit.',
					'uamswp-embedded-forms'
				),
				maxLength: 290,
				onChange: function ( value ) {
					setAttributes( { description: value } );
				},
				__nextHasNoMarginBottom: true,
			} ),
			el( components.SelectControl, {
				label: __( 'Background Color', 'uamswp-embedded-forms' ),
				value: attributes.background,
				options: [
					{
						label: __( 'Auto', 'uamswp-embedded-forms' ),
						value: 'bg-auto',
					},
					{
						label: __( 'White', 'uamswp-embedded-forms' ),
						value: 'bg-white',
					},
					{
						label: __( 'Gray', 'uamswp-embedded-forms' ),
						value: 'bg-gray',
					},
				],
				onChange: function ( value ) {
					setAttributes( { background: value } );
				},
				__nextHasNoMarginBottom: true,
			} ),
		];
	}

	/**
	 * The inspector panel around the module controls.
	 *
	 * @param {Object} props The block's edit props.
	 * @return {Object} The panel.
	 */
	function modulePanel( props ) {
		return el.apply(
			null,
			[
				components.PanelBody,
				{ title: __( 'Module', 'uamswp-embedded-forms' ) },
			].concat( moduleFields( props ) )
		);
	}

	/**
	 * What stands where the form goes in the preview.
	 *
	 * @param {string}      name   The block's title.
	 * @param {string}      url    The form URL.
	 * @param {Object|null} notice The warning about the address, if any.
	 * @return {Object} The stand-in.
	 */
	function standIn( name, url, notice ) {
		var instructions = null;

		if ( ! url ) {
			instructions = __(
				'Nothing shows on the page until the form has an address.',
				'uamswp-embedded-forms'
			);
		} else if ( ! notice ) {
			instructions = __(
				'The form shows here on the page.',
				'uamswp-embedded-forms'
			);
		}

		return el(
			components.Placeholder,
			{ icon: 'feedback', label: name, instructions: instructions },
			url
				? el( 'code', { style: { wordBreak: 'break-all' } }, url )
				: null,
			notice
		);
	}

	/**
	 * The form's part of the preview: the stand-in and, when asked for, the
	 * fallback link, which does nothing in the editor.
	 *
	 * @param {Object}      attributes The block's attributes.
	 * @param {string}      name       The block's title.
	 * @param {Object|null} notice     The warning about the address, if any.
	 * @return {Array} The elements.
	 */
	function formPreview( attributes, name, notice ) {
		return [
			el(
				Fragment,
				{ key: 'form' },
				standIn( name, attributes.url || '', notice )
			),
			attributes.showFallbackLink
				? el(
						'p',
						{
							key: 'fallback',
							className: 'uamswp-embedded-form__fallback',
						},
						el(
							'a',
							null,
							__(
								'Trouble with the form? Open it in a new tab.',
								'uamswp-embedded-forms'
							)
						)
				  )
				: null,
		];
	}

	/**
	 * The module's heading and description column in the preview, as
	 * ModuleBlock::header() prints it.
	 *
	 * @param {Object} attributes The block's attributes.
	 * @return {Object|null} The column, or null with neither.
	 */
	function header( attributes ) {
		var heading = ( attributes.heading || '' ).trim();
		var description = ( attributes.description || '' ).trim();
		var hidden = !! attributes.hideHeading;
		var hiddenClass = ' uamswp-embedded-form-module__hidden sr-only';

		if ( ! heading && ! description ) {
			return null;
		}

		return el(
			'div',
			{
				className:
					'col-12' + ( hidden && ! description ? hiddenClass : '' ),
			},
			heading
				? el(
						'h2',
						{
							className:
								'module-title' +
								( hidden && description ? hiddenClass : '' ),
						},
						el( 'span', { className: 'title' }, heading )
				  )
				: null,
			description
				? el(
						'div',
						{ className: 'module-description' },
						el( 'p', null, description )
				  )
				: null
		);
	}

	/**
	 * The editor view of either block.
	 *
	 * @param {Object}  props    The block's edit props.
	 * @param {boolean} isModule Whether this is the landing page module block.
	 * @return {Object} The element.
	 */
	function edit( props, isModule ) {
		var attributes = props.attributes;
		var url = attributes.url || '';
		var origin = originOf( url );
		var allowed = origin !== null && allowedOrigins.indexOf( origin ) !== -1;
		// A block with no address yet starts on its fields.
		var editing = useState( ! url );
		var isEditing = editing[ 0 ];
		var setEditing = editing[ 1 ];
		var classes = 'uamswp-embedded-form-editor';

		if ( ! isEditing ) {
			classes += isModule
				? ' uams-module uamswp-embedded-form-module ' +
				  ( attributes.background || 'bg-auto' )
				: ' uamswp-embedded-form';
		}

		var blockProps = blockEditor.useBlockProps( { className: classes } );
		var name = isModule
			? __( 'UAMS Embedded Form (Block)', 'uamswp-embedded-forms' )
			: __( 'UAMS Embedded Form (Inline)', 'uamswp-embedded-forms' );

		var toolbar = el(
			blockEditor.BlockControls,
			null,
			el(
				components.ToolbarGroup,
				null,
				el( components.ToolbarButton, {
					icon: isEditing ? 'visibility' : 'edit',
					label: isEditing
						? __( 'Switch to preview', 'uamswp-embedded-forms' )
						: __( 'Switch to edit', 'uamswp-embedded-forms' ),
					onClick: function () {
						setEditing( ! isEditing );
					},
				} )
			)
		);

		var inspector = el(
			blockEditor.InspectorControls,
			null,
			isModule ? modulePanel( props ) : null,
			formPanel( props )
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

		var tag = 'div';
		var body;

		if ( isEditing ) {
			body = el(
				components.Card,
				null,
				el( components.CardHeader, null, el( 'strong', null, name ) ),
				el.apply(
					null,
					[ components.CardBody, null, notice ]
						.concat( isModule ? moduleFields( props ) : [] )
						.concat( formFields( props ) )
				)
			);
		} else if ( isModule ) {
			tag = 'section';
			body = el(
				'div',
				{ className: 'container-fluid' },
				el(
					'div',
					{ className: 'row' },
					header( attributes ),
					el.apply(
						null,
						[ 'div', { className: 'col-12' } ].concat(
							formPreview( attributes, name, notice )
						)
					)
				)
			);
		} else {
			body = el.apply(
				null,
				[ Fragment, null ].concat(
					formPreview( attributes, name, notice )
				)
			);
		}

		return el(
			Fragment,
			null,
			toolbar,
			inspector,
			el( tag, blockProps, body )
		);
	}

	function save() {
		return null;
	}

	// The theme merges a UAMS Section's allow list into the marketing template's
	// list, so the server cannot keep the inline block inside a section there.
	wp.hooks.addFilter(
		'blockEditor.__unstableCanInsertBlockType',
		'uamswp-embedded-forms/inline-block-placement',
		function ( canInsert, blockType, rootClientId ) {
			if (
				! canInsert ||
				rootClientId ||
				blockType.name !== 'uamswp/embedded-form'
			) {
				return canInsert;
			}

			var editor = wp.data.select( 'core/editor' );

			// Without a post editor there is no page template to go by.
			return (
				! editor ||
				editor.getEditedPostAttribute( 'template' ) !==
					'templates/marketing.php'
			);
		}
	);

	wp.blocks.registerBlockType( 'uamswp/embedded-form', {
		edit: function ( props ) {
			return edit( props, false );
		},
		save: save,
	} );

	wp.blocks.registerBlockType( 'uamswp/embedded-form-module', {
		edit: function ( props ) {
			return edit( props, true );
		},
		save: save,
	} );
} )( window.wp );
