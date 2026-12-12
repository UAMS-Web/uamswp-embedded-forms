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
	 * One text, textarea or select field: the WordPress component in the
	 * sidebar, and the plugin's own markup in the edit view, where the help text
	 * sits between the label and the input as on the theme's ACF blocks.
	 *
	 * @param {Object}  props  The block's edit props.
	 * @param {boolean} canvas Whether the field is for the edit view.
	 * @param {Object}  config The attribute name, type, label, help and options.
	 * @return {Object} The field.
	 */
	function field( props, canvas, config ) {
		var value = props.attributes[ config.name ];

		// A typed 0 stays in its field: only a missing value shows as empty.
		if ( value === undefined || value === null ) {
			value = '';
		}

		var change = function ( next ) {
			var update = {};

			// A number is saved as typed; an emptied field saves nothing.
			if ( config.type === 'number' ) {
				next = next === '' ? undefined : Number( next );
			}

			update[ config.name ] = next;
			props.setAttributes( update );
		};

		if ( ! canvas ) {
			var Control = components.TextControl;

			if ( config.type === 'textarea' ) {
				Control = components.TextareaControl;
			} else if ( config.type === 'select' ) {
				Control = components.SelectControl;
			}

			return el( Control, {
				label: config.label,
				help: config.help,
				type:
					config.type === 'url' || config.type === 'number'
						? config.type
						: undefined,
				min: config.min,
				max: config.max,
				value: value,
				options: config.options,
				maxLength: config.maxLength,
				onChange: change,
				__nextHasNoMarginBottom: true,
			} );
		}

		var id = 'uamswp-embedded-form-' + props.clientId + '-' + config.name;
		var control = {
			id: id,
			className: 'uamswp-embedded-form-field__input',
			value: value,
			maxLength: config.maxLength,
			min: config.min,
			max: config.max,
			'aria-describedby': config.help ? id + '-help' : undefined,
			onChange: function ( event ) {
				change( event.target.value );
			},
		};
		var input;

		if ( config.type === 'textarea' ) {
			control.rows = 4;
			input = el( 'textarea', control );
		} else if ( config.type === 'select' ) {
			input = el.apply(
				null,
				[ 'select', control ].concat(
					config.options.map( function ( option ) {
						return el(
							'option',
							{ key: option.value, value: option.value },
							option.label
						);
					} )
				)
			);
		} else {
			control.type = config.type;
			input = el( 'input', control );
		}

		return el(
			'div',
			{ key: config.name, className: 'uamswp-embedded-form-field' },
			el(
				'label',
				{ className: 'uamswp-embedded-form-field__label', htmlFor: id },
				config.label
			),
			config.help
				? el(
						'p',
						{
							id: id + '-help',
							className: 'uamswp-embedded-form-field__help',
						},
						config.help
				  )
				: null,
			input
		);
	}

	/**
	 * The controls both blocks share: the form's address and the fallback link.
	 *
	 * @param {Object}  props  The block's edit props.
	 * @param {boolean} canvas Whether they are for the edit view.
	 * @return {Array} The controls.
	 */
	function formFields( props, canvas ) {
		return [
			field( props, canvas, {
				name: 'url',
				type: 'url',
				label: __( 'Form URL', 'uamswp-embedded-forms' ),
				help: __(
					'The plugin adds "embedded" to the address; any other query string (tracking tags and the like) is kept.',
					'uamswp-embedded-forms'
				),
			} ),
			field( props, canvas, {
				name: 'startingHeight',
				type: 'number',
				min: 200,
				max: 5000,
				label: __(
					'Starting height (pixels)',
					'uamswp-embedded-forms'
				),
				help: __(
					'From 200 to 5000. Empty, the frame starts one screen tall. A form that answers is sized to fit whatever this says, so it matters most for a form that never answers.',
					'uamswp-embedded-forms'
				),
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
			].concat( formFields( props, false ) )
		);
	}

	/**
	 * The controls only the module block has.
	 *
	 * @param {Object}  props  The block's edit props.
	 * @param {boolean} canvas Whether they are for the edit view.
	 * @return {Array} The controls.
	 */
	function moduleFields( props, canvas ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;

		return [
			field( props, canvas, {
				name: 'heading',
				type: 'text',
				label: __( 'Module Heading', 'uamswp-embedded-forms' ),
				help: __(
					'Even if this heading is hidden, it is necessary for accessibility.',
					'uamswp-embedded-forms'
				),
			} ),
			// The edit view spaces it like the other fields.
			el(
				'div',
				{
					key: 'hideHeading',
					className: canvas
						? 'uamswp-embedded-form-field'
						: undefined,
				},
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
			),
			field( props, canvas, {
				name: 'description',
				type: 'textarea',
				label: __( 'Description', 'uamswp-embedded-forms' ),
				help: __(
					'Optional description. There is a 290 character limit.',
					'uamswp-embedded-forms'
				),
				maxLength: 290,
			} ),
			field( props, canvas, {
				name: 'background',
				type: 'select',
				label: __( 'Background Color', 'uamswp-embedded-forms' ),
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
			].concat( moduleFields( props, false ) )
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
	 * fallback link, which does nothing in the editor. As on the page, there is
	 * no link without an address that can show a form.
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
			attributes.showFallbackLink && attributes.url && ! notice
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
					// The icons of the theme's ACF blocks.
					icon: isEditing ? 'welcome-view-site' : 'edit',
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
					[
						components.CardBody,
						{ className: 'uamswp-embedded-form-fields' },
						notice,
					]
						.concat( isModule ? moduleFields( props, true ) : [] )
						.concat( formFields( props, true ) )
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

	// The editor caches what can be inserted until the block editor's own state
	// changes, and the page template is not part of that state. A fresh copy of
	// the allowed list on a template change gets the placement rule asked again.
	var lastTemplate;

	wp.data.subscribe( function () {
		var editor = wp.data.select( 'core/editor' );
		var template = editor && editor.getEditedPostAttribute( 'template' );

		if ( template === lastTemplate ) {
			return;
		}

		lastTemplate = template;

		var allowed = wp.data
			.select( 'core/block-editor' )
			.getSettings().allowedBlockTypes;

		if ( Array.isArray( allowed ) ) {
			wp.data
				.dispatch( 'core/block-editor' )
				.updateSettings( { allowedBlockTypes: allowed.slice() } );
		}
	} );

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
