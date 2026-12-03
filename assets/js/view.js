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
				window.iframeResize(
					{
						license: 'GPLv3',
						checkOrigin: [ frame.getAttribute( 'data-origin' ) ],
						log: false,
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
