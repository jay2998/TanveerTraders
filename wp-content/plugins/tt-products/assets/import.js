/**
 * Products → Import: pumps one batch of 10 rows per admin-ajax request,
 * drives the progress bar and jumps to the server-rendered report when
 * the file is exhausted. No dependencies, plain ES5.
 */
( function () {
	'use strict';

	if ( ! window.ttImport ) {
		return;
	}

	var box = document.getElementById( 'tt-import-progress' );
	if ( ! box ) {
		return;
	}

	var fill     = document.getElementById( 'tt-import-bar-fill' );
	var counts   = document.getElementById( 'tt-import-counts' );
	var problems = document.getElementById( 'tt-import-problems' );
	var errorEl  = document.getElementById( 'tt-import-error' );
	var fallback = document.getElementById( 'tt-import-fallback' );
	var stopped  = false;

	/**
	 * Replace {name} placeholders in a localised string.
	 *
	 * @param {string} key  i18n key.
	 * @param {Object} vars Placeholder values.
	 * @return {string}
	 */
	function text( key, vars ) {
		var out = ttImport.i18n[ key ] || '';
		vars = vars || {};
		for ( var name in vars ) {
			if ( Object.prototype.hasOwnProperty.call( vars, name ) ) {
				out = out.split( '{' + name + '}' ).join( vars[ name ] );
			}
		}
		return out;
	}

	/**
	 * Write a counter cell.
	 *
	 * @param {string} id    Element id.
	 * @param {*}      value Value to show.
	 */
	function setCount( id, value ) {
		var el = document.getElementById( id );
		if ( el ) {
			el.textContent = String( value );
		}
	}

	/**
	 * Repaint the bar, counters and problem list from a batch response.
	 *
	 * @param {Object} d Batch payload.
	 */
	function paint( d ) {
		var total    = Math.max( 1, parseInt( d.total, 10 ) || 1 );
		var done     = parseInt( d.processed, 10 ) || 0;
		var percent  = Math.min( 100, Math.floor( ( done / total ) * 100 ) );

		if ( fill ) {
			fill.style.width = percent + '%';
		}
		var bar = box.querySelector( '.tt-import-bar' );
		if ( bar ) {
			bar.setAttribute( 'aria-valuenow', String( percent ) );
		}
		if ( counts ) {
			counts.textContent = text( 'counts', {
				done: done,
				total: total,
				percent: percent
			} );
		}

		setCount( 'tt-import-created', d.created );
		setCount( 'tt-import-skipped', d.skipped );
		setCount( 'tt-import-img-ok', d.img_ok );
		setCount( 'tt-import-img-missing', d.img_missing );

		if ( problems ) {
			var list = ( d.errors && d.errors.length ) ? d.errors : [];
			problems.innerHTML = '';
			for ( var i = 0; i < list.length; i++ ) {
				var li = document.createElement( 'li' );
				li.textContent = list[ i ];
				problems.appendChild( li );
			}
			problems.hidden = 0 === list.length;
			if ( list.length && problems.parentNode && 'DETAILS' === problems.parentNode.tagName ) {
				problems.parentNode.open = true;
			}
		}
	}

	/**
	 * Stop the pump and reveal the manual continue button.
	 *
	 * @param {string} message Error text for the reader.
	 */
	function fail( message ) {
		stopped = true;
		if ( errorEl ) {
			errorEl.hidden = false;
			errorEl.textContent = message;
		}
		if ( fallback ) {
			fallback.style.display = 'block';
		}
	}

	/**
	 * Ask the server for the next batch of 10 rows.
	 */
	function step() {
		if ( stopped ) {
			return;
		}

		var body = 'action=tt_import_batch&nonce=' + encodeURIComponent( ttImport.nonce );

		fetch( ttImport.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( response ) {
				if ( stopped ) {
					return;
				}
				if ( ! response || ! response.success ) {
					fail(
						( response && response.data && response.data.message ) ||
						text( 'failed' )
					);
					return;
				}

				var data = response.data || {};
				paint( data );

				if ( data.done ) {
					stopped = true;
					if ( counts ) {
						counts.textContent = text( 'finished' );
					}
					window.location.replace( data.redirect );
					return;
				}

				window.setTimeout( step, 250 );
			} )
			.catch( function () {
				fail( text( 'network' ) );
			} );
	}

	/**
	 * Start pumping shortly after the page settles.
	 */
	function start() {
		window.setTimeout( step, 400 );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
