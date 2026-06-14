/**
 * AI Content Engine — editor button logic.
 *
 * Uses wp.apiFetch so the REST nonce and root URL are handled by core.
 * No jQuery dependency; defensive against missing globals.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var btn = document.getElementById( 'aice-generate' );
		var out = document.getElementById( 'aice-result' );

		if ( ! btn || ! out || typeof window.AICE === 'undefined' ) {
			return;
		}

		btn.addEventListener( 'click', function () {
			var postId = parseInt( btn.getAttribute( 'data-post' ), 10 );
			if ( ! postId ) {
				return;
			}

			btn.disabled = true;
			out.textContent = window.AICE.i18n.working;

			var request;

			// Prefer wp.apiFetch (ships with WordPress); fall back to fetch().
			if ( window.wp && window.wp.apiFetch ) {
				request = window.wp.apiFetch( {
					path: '/aice/v1/generate',
					method: 'POST',
					data: { post_id: postId }
				} );
			} else {
				request = fetch( window.AICE.restUrl, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
						'X-WP-Nonce': window.AICE.nonce
					},
					body: JSON.stringify( { post_id: postId } )
				} ).then( function ( res ) {
					return res.json().then( function ( body ) {
						if ( ! res.ok ) {
							throw new Error( body.message || 'Request failed' );
						}
						return body;
					} );
				} );
			}

			request
				.then( function ( data ) {
					renderResult( out, data.description );
				} )
				.catch( function ( err ) {
					out.textContent = window.AICE.i18n.failed + ' ' + ( err.message || err );
				} )
				.finally( function () {
					btn.disabled = false;
				} );
		} );
	} );

	/**
	 * Render the generated text with a copy button.
	 *
	 * @param {HTMLElement} container Output node.
	 * @param {string}      text      Generated copy.
	 */
	function renderResult( container, text ) {
		container.innerHTML = '';

		var box = document.createElement( 'textarea' );
		box.readOnly = true;
		box.rows = 5;
		box.style.width = '100%';
		box.value = text;

		var copy = document.createElement( 'button' );
		copy.type = 'button';
		copy.className = 'button';
		copy.style.marginTop = '6px';
		copy.textContent = window.AICE.i18n.copy;
		copy.addEventListener( 'click', function () {
			box.select();
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( box.value );
			} else {
				document.execCommand( 'copy' );
			}
		} );

		container.appendChild( box );
		container.appendChild( copy );
	}
} )();
