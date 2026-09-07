/**
 * The on/off switch beside every language on the Languages page.
 *
 * Green: visitors see the language. Grey: only whoever can preview sees it,
 * while it is being translated. Nothing is saved here — the switch is a plain
 * checkbox (offline_languages[]) that travels with the form. This file only
 * keeps what you see honest: the switch appears when a language is enabled,
 * and the progress table underneath follows along without a page reload.
 */
( function () {
	'use strict';

	var grid = document.querySelector( '.trr-lang-grid' );
	if ( ! grid ) {
		return;
	}

	function riga( code ) {
		return document.querySelector( '.trr-lang-state-table tr[data-code="' + code + '"]' );
	}

	// Keeps the read-only pill in the progress table in step with the switch.
	function aggiorna( item ) {
		var off  = item.querySelector( '.trr-onoff-in' );
		var lab  = item.querySelector( '.trr-onoff' );
		var spenta = !! ( off && off.checked );
		item.classList.toggle( 'is-offline', spenta );
		if ( lab ) {
			lab.title = spenta ? ( lab.getAttribute( 'data-off' ) || '' ) : ( lab.getAttribute( 'data-on' ) || '' );
		}
		var tr = riga( item.getAttribute( 'data-code' ) || '' );
		if ( tr ) {
			tr.classList.toggle( 'is-offline', spenta );
		}
	}

	grid.addEventListener( 'change', function ( e ) {
		var input = e.target;
		if ( ! input || 'checkbox' !== input.type ) {
			return;
		}
		var item = input.closest( '.trrocket-lang-item' );
		if ( ! item ) {
			return;
		}

		if ( input.classList.contains( 'trr-onoff-in' ) ) {
			aggiorna( item );
			return;
		}

		// The language itself was ticked or unticked.
		var scelta = input.checked;
		item.classList.toggle( 'is-chosen', scelta );
		if ( ! scelta ) {
			// A language you just removed cannot be "offline": clear the switch
			// so it goes back to green if you tick the language again.
			var off = item.querySelector( '.trr-onoff-in' );
			if ( off && off.checked ) {
				off.checked = false;
				aggiorna( item );
			}
		}
	} );

	// Clicking the switch must not toggle anything else in the row.
	grid.addEventListener( 'click', function ( e ) {
		if ( e.target.closest && e.target.closest( '.trr-onoff' ) ) {
			e.stopPropagation();
		}
	} );
}() );
