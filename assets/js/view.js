/**
 * Start iframe-resizer on every Embedded Form block on the page.
 *
 * Each frame trusts messages from its own form's origin only (data-origin,
 * which the server set from the network's allowed list), never from any page.
 */
( function () {
	'use strict';

	function start() {
		if ( typeof window.iframeResize !== 'function' ) {
			return;
		}

		document
			.querySelectorAll( 'iframe[data-uamswp-embedded-form]' )
			.forEach( function ( frame ) {
				// A later load means the frame has moved to another page, which
				// may never answer. The first load is left alone: a slow form
				// can answer before it. It may also be over already, when this
				// script runs late, which resource timing shows.
				var loaded = window.performance.getEntriesByName( frame.src ).length > 0;

				frame.addEventListener( 'load', function () {
					if ( loaded ) {
						frame.removeAttribute( 'scrolling' );
						frame.style.overflow = 'auto';
					}

					loaded = true;
				} );

				window.iframeResize(
					{
						license: 'GPLv3',
						checkOrigin: [ frame.getAttribute( 'data-origin' ) ],
						log: false,
						// The default turns the frame's scrolling off before the form
						// answers, so a form that never does would be cut off. It is
						// turned off only once the form has answered.
						scrolling: 'omit',
						onReady: function () {
							frame.setAttribute( 'scrolling', 'no' );
							frame.style.overflow = 'hidden';
						},
					},
					frame
				);
			} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
