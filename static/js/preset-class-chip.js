/**
 * Preset class chips (Theme Settings → Components).
 *
 * Shows, next to each preset's Name field, the exact class that preset produces
 * (e.g. `.boxp-card`) so it can be applied to any element by hand — live as you
 * type, click to copy. Driven by two data-attributes on the preset option's
 * wrapper:
 *   data-upw-pcc-prefixes  comma list of class prefixes (e.g. "text,bg")
 *   data-upw-pcc-namekey   the box-option key that holds the name (default "name")
 *
 * Pure admin affordance: injects DOM only, stores nothing, so it never touches a
 * saved preset's value shape.
 */
( function ( $ ) {
	'use strict';

	function slugify( v ) {
		return String( v == null ? '' : v )
			.toLowerCase()
			.replace( /[^a-z0-9]+/g, '-' )
			.replace( /^-+|-+$/g, '' );
	}

	function esc( s ) {
		return String( s ).replace( /[&<>"]/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ];
		} );
	}

	function chipsHtml( prefixes, slug ) {
		if ( ! slug ) {
			return '<span class="upw-pcc__hint">name it to get a class</span>';
		}
		return prefixes.map( function ( p ) {
			var cls = '.' + p + '-' + slug;
			return '<code class="upw-pcc__chip" role="button" tabindex="0" data-cls="' +
				esc( cls ) + '" title="Click to copy">' + esc( cls ) + '</code>';
		} ).join( '' );
	}

	function boxNameInput( $box, nameKey ) {
		var $n = $box.find( 'input[name$="[' + nameKey + ']"]' ).first();
		if ( ! $n.length ) {
			$n = $box.find( 'input[type="text"]' ).first();
		}
		return $n;
	}

	function initBox( $box, prefixes, nameKey ) {
		if ( $box.data( 'upwPcc' ) ) {
			return;
		}
		var $name = boxNameInput( $box, nameKey );
		if ( ! $name.length ) {
			return;
		}
		$box.data( 'upwPcc', 1 );

		var $wrap  = $( '<div class="upw-pcc"><span class="upw-pcc__lbl">Class</span><span class="upw-pcc__chips"></span></div>' );
		// Insert AFTER the whole option descriptor, not just after the <input>. A
		// text option's dynamic-content trigger is positioned absolute at top:50%
		// of its .fw-backend-option-descriptor wrapper; dropping the chip inside
		// that wrapper makes it taller and drags the icon down out of line. After
		// the descriptor, the wrapper keeps the input's height and the icon stays
		// centred on the field.
		var $desc = $name.closest( '.fw-backend-option-descriptor' );
		( $desc.length ? $desc : $name ).after( $wrap );
		var $chips = $wrap.find( '.upw-pcc__chips' );

		var update = function () {
			$chips.html( chipsHtml( prefixes, slugify( $name.val() ) ) );
		};
		$name.on( 'input keyup change', update );
		update();
	}

	function scanWrap( $w ) {
		var prefixes = String( $w.attr( 'data-upw-pcc-prefixes' ) || '' )
			.split( ',' )
			.map( function ( s ) { return s.trim(); } )
			.filter( Boolean );
		if ( ! prefixes.length ) {
			return;
		}
		var nameKey = String( $w.attr( 'data-upw-pcc-namekey' ) || 'name' ) || 'name';
		// The per-preset "box" element. addable-box presets use .fw-option-box; the
		// custom preset types (border/button/icon/table) use their own item class.
		var boxSel = String( $w.attr( 'data-upw-pcc-boxsel' ) || '.fw-option-box' ) || '.fw-option-box';

		$w.find( boxSel ).each( function () {
			initBox( $( this ), prefixes, nameKey );
		} );

		// New preset boxes appear client-side two ways, neither firing
		// fw:options:init: the "Add" button clones a template, and the custom
		// preset types (button/border/icon/table) render an item's body — the
		// one that holds its name input — only when the item is expanded. So on
		// any mutation, re-scan every box in the wrap; initBox short-circuits any
		// box already chipped and simply retries the ones whose name input has
		// only just appeared (an expanded item).
		if ( ! $w.data( 'upwPccObs' ) && window.MutationObserver ) {
			$w.data( 'upwPccObs', 1 );
			var rescan = function () {
				$w.find( boxSel ).each( function () {
					initBox( $( this ), prefixes, nameKey );
				} );
			};
			var mo = new MutationObserver( function () {
				rescan();
			} );
			mo.observe( $w.get( 0 ), { childList: true, subtree: true } );
		}
	}

	function scan( ctx ) {
		$( '[data-upw-pcc-prefixes]', ctx || document ).each( function () {
			scanWrap( $( this ) );
		} );
	}

	$( function () { scan(); } );
	if ( window.fwEvents && fwEvents.on ) {
		fwEvents.on( 'fw:options:init', function ( d ) {
			scan( d && d.$elements ? d.$elements : document );
		} );
	}

	function copy( $c ) {
		var txt  = $c.attr( 'data-cls' ) || '';
		var done = function () {
			$c.addClass( 'is-copied' );
			setTimeout( function () { $c.removeClass( 'is-copied' ); }, 1000 );
		};
		var fallback = function () {
			var t = document.createElement( 'textarea' );
			t.value = txt;
			t.style.position = 'fixed';
			t.style.opacity  = '0';
			document.body.appendChild( t );
			t.focus();
			t.select();
			try { document.execCommand( 'copy' ); } catch ( e ) {}
			document.body.removeChild( t );
			done();
		};
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( txt ).then( done, fallback );
		} else {
			fallback();
		}
	}
	$( document ).on( 'click', '.upw-pcc__chip', function ( e ) {
		e.preventDefault();
		copy( $( this ) );
	} );
	$( document ).on( 'keydown', '.upw-pcc__chip', function ( e ) {
		if ( e.key === 'Enter' || e.key === ' ' ) {
			e.preventDefault();
			copy( $( this ) );
		}
	} );
} )( jQuery );
