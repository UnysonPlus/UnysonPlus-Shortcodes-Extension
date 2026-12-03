/**
 * Scroll Indicator — click behaviour. An on-page anchor (#id) scrolls to that
 * element; a cue with no target (data-scroll-down) scrolls the viewport down ~90%.
 * Dependency-free, delegated (works for cues added after load).
 *
 * The scroll is a custom rAF animation rather than the browser's native
 * `behavior:'smooth'` — native smooth scroll has a fixed, browser-decided speed
 * that feels slow on tall sections and can't be tuned. This runs about 3x faster
 * (≈0.25 ms/px, clamped), with an ease-in-out curve, and honours reduced motion.
 */
( function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	// ms per pixel of distance — lower is faster. ~0.25 is roughly 3x the native pace.
	var SPEED    = 0.25;
	var MIN_TIME = 120;
	var MAX_TIME = 450;

	function easeInOutQuad( t ) {
		return t < 0.5 ? 2 * t * t : -1 + ( 4 - 2 * t ) * t;
	}

	function scrollToY( toY ) {
		var maxY  = Math.max( 0, ( document.documentElement.scrollHeight || document.body.scrollHeight ) - window.innerHeight );
		var endY  = Math.max( 0, Math.min( toY, maxY ) );
		var startY = window.pageYOffset || document.documentElement.scrollTop || 0;
		var delta  = endY - startY;

		if ( reduceMotion || Math.abs( delta ) < 2 ) {
			window.scrollTo( 0, endY );
			return;
		}

		var duration = Math.max( MIN_TIME, Math.min( MAX_TIME, Math.abs( delta ) * SPEED ) );
		var startTime = null;

		function step( now ) {
			if ( null === startTime ) { startTime = now; }
			var p = Math.min( 1, ( now - startTime ) / duration );
			window.scrollTo( 0, startY + delta * easeInOutQuad( p ) );
			if ( p < 1 ) { window.requestAnimationFrame( step ); }
		}
		window.requestAnimationFrame( step );
	}

	document.addEventListener( 'click', function ( e ) {
		var cue = e.target.closest ? e.target.closest( '.sc-scroll-cue' ) : null;
		if ( ! cue ) { return; }

		var href = cue.getAttribute( 'href' ) || '';

		// On-page anchor → scroll to it (top aligned).
		if ( href.charAt( 0 ) === '#' && href.length > 1 ) {
			var target = null;
			try { target = document.querySelector( href ); } catch ( err ) { target = null; }
			if ( target ) {
				e.preventDefault();
				var top = target.getBoundingClientRect().top + ( window.pageYOffset || document.documentElement.scrollTop || 0 );
				scrollToY( top );
			}
			return;
		}

		// No real target → scroll down one screen.
		if ( cue.hasAttribute( 'data-scroll-down' ) || href === '#' || href === '' ) {
			e.preventDefault();
			var from = window.pageYOffset || document.documentElement.scrollTop || 0;
			scrollToY( from + Math.round( window.innerHeight * 0.9 ) );
		}
	}, false );
}() );
