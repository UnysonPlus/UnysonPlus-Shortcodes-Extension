/**
 * UnysonPlus section background runtime — vanilla JS, no jQuery.
 *
 * Replaces the Formstone background stack (core.js / transition.js /
 * background.js and the deprecated jquery.fs.wallpaper.js). Renders the
 * poster image, HTML5 video (mp4/webm/ogg) and YouTube background layers
 * into every `.background-video` wrapper (section / container / flexbox),
 * reusing the original `fs-background-*` class names so the existing CSS
 * (background.css + section styles.css pointer-events rules) keeps working.
 *
 * Sizing: poster uses background-size:cover (the `fs-background-native`
 * path); HTML5 video uses CSS object-fit:cover; only the YouTube iframe
 * still needs the JS cover-math (an iframe can't object-fit its content).
 */
( function () {
	'use strict';

	var YT_REGEX = /(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/ ]{11})/i;
	var EMBED_RATIO = 1.777777; // 16:9

	function parseOptions( el ) {
		var raw = el.getAttribute( 'data-background-options' ) || el.getAttribute( 'data-wallpaper-options' );
		if ( ! raw ) { return null; }
		try { return JSON.parse( raw ); } catch ( e ) { return null; }
	}

	function makeLayer( classes ) {
		var d = document.createElement( 'div' );
		d.className = 'fs-background-media fs-background-animated ' + classes;
		// The old JS sized every layer; give the div full cover so CSS can do it.
		d.style.left = '0';
		d.style.width = '100%';
		d.style.height = '100%';
		return d;
	}

	function fadeIn( layer ) {
		// Force a style flush so the opacity transition runs.
		void layer.offsetHeight;
		layer.style.opacity = '1';
	}

	/* ---- Poster / image layer (fs-background-native = background-size:cover) ---- */
	function addPoster( container, url ) {
		var layer = makeLayer( 'fs-background-image fs-background-native' );
		var img = new Image();
		img.onload = function () { fadeIn( layer ); };
		img.src = url;
		layer.style.backgroundImage = "url('" + url + "')";
		container.appendChild( layer );
		if ( img.complete ) { fadeIn( layer ); }
		return layer;
	}

	/* ---- HTML5 video layer ---- */
	function addVideo( container, opts ) {
		var layer = makeLayer( 'fs-background-video' );
		var video = document.createElement( 'video' );
		video.muted = opts.mute !== false;
		video.loop = !! opts.loop;
		video.setAttribute( 'playsinline', '' );
		if ( video.muted ) { video.setAttribute( 'muted', '' ); }
		video.style.width = '100%';
		video.style.height = '100%';
		video.style.objectFit = 'cover';

		// An autoplaying backdrop is going to play the moment it can, so let the browser fetch it rather than
		// stopping after the header and coming back -- on a slow host that pause is the whole blank hero. A
		// backdrop that does NOT autoplay keeps the conservative default.
		video.preload = ( opts.autoPlay !== false ) ? 'auto' : 'metadata';

		[ 'webm', 'mp4', 'ogg' ].forEach( function ( type ) {
			if ( opts.source[ type ] ) {
				var s = document.createElement( 'source' );
				s.src = opts.source[ type ];
				s.type = 'video/' + type;
				video.appendChild( s );
			}
		} );

		video.addEventListener( 'loadedmetadata', function () {
			fadeIn( layer );
			if ( opts.autoPlay !== false ) {
				var p = video.play();
				if ( p && p.catch ) { p.catch( function () {} ); } // autoplay blocked → poster stays
			}
		} );

		layer.appendChild( video );
		container.appendChild( layer );
	}

	/* ---- Poster first: progress ring, then play (opts.loading = 'progress' | 'click') ----
	   One round button does the whole job: it shows the download as a ring, becomes a play button when the
	   video is ready, and pauses / resumes it afterwards. The file is fetched only once the page itself has
	   loaded and the section is near the screen, so the video never competes with the page. */
	var CONTROL_HTML = '<svg class="fs-background-control__ring" viewBox="0 0 48 48" aria-hidden="true">'
		+ '<circle cx="24" cy="24" r="22"/><circle class="is-bar" cx="24" cy="24" r="22" pathLength="100"/></svg>'
		+ '<span class="fs-background-control__num" aria-hidden="true"></span>'
		+ '<svg class="fs-background-control__play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.2v13.6L19 12z"/></svg>'
		+ '<svg class="fs-background-control__pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>';

	function whenPageIdle( cb ) {
		var go = function () {
			if ( window.requestIdleCallback ) { window.requestIdleCallback( cb, { timeout: 1500 } ); } else { setTimeout( cb, 200 ); }
		};
		if ( document.readyState === 'complete' ) { go(); } else { window.addEventListener( 'load', go, { once: true } ); }
	}

	function whenNear( el, cb ) {
		if ( ! window.IntersectionObserver ) { cb(); return; }
		var io = new IntersectionObserver( function ( entries ) {
			if ( entries.some( function ( e ) { return e.isIntersecting; } ) ) { io.disconnect(); cb(); }
		}, { rootMargin: '300px' } );
		io.observe( el );
	}

	function addStagedVideo( wrapper, container, opts ) {
		var labels = opts.labels || {};
		var layer = makeLayer( 'fs-background-video' );
		var video = document.createElement( 'video' );
		video.muted = true;
		video.loop = !! opts.loop;
		video.preload = 'none';
		video.setAttribute( 'muted', '' );
		video.setAttribute( 'playsinline', '' );
		video.style.objectFit = 'cover';
		layer.appendChild( video );
		container.appendChild( layer );

		var button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'fs-background-control is-' + ( opts.control || 'bottom-right' );
		button.innerHTML = CONTROL_HTML;
		wrapper.appendChild( button );
		var bar = button.querySelector( '.is-bar' );
		var num = button.querySelector( '.fs-background-control__num' );

		// A full-height hero under a site header ends below the first screen, and the ring with it. Raise the
		// control to the bottom of what the visitor sees before scrolling.
		function placeControl() {
			var r = wrapper.getBoundingClientRect(), top = r.top + window.pageYOffset;
			var below = top + r.height - window.innerHeight;
			var lift = ( top < window.innerHeight / 2 && below > 0 ) ? Math.min( below, Math.max( 0, r.height - 120 ) ) : 0;
			button.style.setProperty( '--fs-control-lift', Math.round( lift ) + 'px' );
		}
		placeControl();
		window.addEventListener( 'load', placeControl );
		window.addEventListener( 'resize', placeControl );

		var state = '';
		var playWhenReady = opts.loading === 'progress';
		var failed = false;

		function setState( next ) {
			state = next;
			button.setAttribute( 'data-state', next );
			button.setAttribute( 'aria-busy', next === 'loading' ? 'true' : 'false' );
			button.setAttribute( 'aria-label', next === 'loading' ? ( labels.loading || 'Loading background video' )
				: next === 'playing' ? ( labels.pause || 'Pause background video' )
				: ( labels.play || 'Play background video' ) );
		}
		function progress( part ) { // null = size unknown: the ring turns instead of filling
			button.classList.toggle( 'is-unknown', part === null );
			if ( part === null ) { num.textContent = ''; return; }
			var pct = Math.max( 0, Math.min( 100, Math.round( part * 100 ) ) );
			bar.style.strokeDashoffset = String( 100 - pct );
			num.textContent = pct + '%';
		}
		function giveUp() { // the poster stays; a dead button would only confuse
			if ( failed ) { return; }
			failed = true;
			button.remove();
			layer.remove();
		}
		function play() {
			var p = video.play();
			if ( p && p.catch ) { p.catch( function () { if ( ! failed && video.paused ) { setState( 'ready' ); } } ); } // autoplay refused: offer the button
		}
		function ready() {
			if ( failed || state !== 'loading' ) { return; }
			progress( 1 );
			setState( 'ready' );
			if ( playWhenReady ) { play(); }
		}

		video.addEventListener( 'playing', function () { fadeIn( layer ); setState( 'playing' ); } );
		video.addEventListener( 'pause', function () { if ( state === 'playing' ) { setState( 'ready' ); } } );
		video.addEventListener( 'ended', function () { setState( 'ready' ); } );

		// The browser's own loading, for a file that cannot be read in pieces (another domain without CORS, or a
		// site policy against blob: video). Progress comes from what it says it has buffered.
		function loadNative( url ) {
			progress( null );
			video.addEventListener( 'progress', function () {
				if ( state === 'loading' && video.duration && video.buffered.length ) {
					progress( video.buffered.end( video.buffered.length - 1 ) / video.duration );
				}
			} );
			video.addEventListener( 'canplaythrough', ready );
			video.addEventListener( 'error', giveUp );
			video.preload = 'auto';
			video.src = url;
			video.load();
		}

		function load() {
			if ( state === 'loading' ) { return; }
			setState( 'loading' );
			progress( 0 );
			var s = opts.source;
			var type = ( s.webm && ( ! s.mp4 || video.canPlayType( 'video/webm; codecs="vp9"' ) ) ) ? 'webm' : ( s.mp4 ? 'mp4' : 'ogg' );
			var url = s[ type ];
			if ( ! window.fetch || ! window.ReadableStream ) { loadNative( url ); return; }

			window.fetch( url ).then( function ( res ) {
				if ( ! res.ok || ! res.body ) { throw new Error( 'video ' + res.status ); }
				var total = res.headers.get( 'Content-Encoding' ) ? 0 : +( res.headers.get( 'Content-Length' ) || 0 );
				var reader = res.body.getReader(), parts = [], got = 0;
				if ( ! total ) { progress( null ); }
				return ( function next() {
					return reader.read().then( function ( r ) {
						if ( r.done ) { return new Blob( parts, { type: 'video/' + type } ); }
						parts.push( r.value );
						got += r.value.length;
						if ( total ) { progress( got / total ); }
						return next();
					} );
				} )();
			} ).then( function ( blob ) {
				var blobUrl = URL.createObjectURL( blob );
				var onReady = function () { off(); ready(); };
				var onError = function () { off(); URL.revokeObjectURL( blobUrl ); loadNative( url ); };
				var off = function () { video.removeEventListener( 'canplay', onReady ); video.removeEventListener( 'error', onError ); };
				video.addEventListener( 'canplay', onReady );
				video.addEventListener( 'error', onError );
				video.preload = 'auto';
				video.src = blobUrl;
				video.load();
			} ).catch( function () { loadNative( url ); } );
		}

		button.addEventListener( 'click', function () {
			if ( state === 'waiting' ) { playWhenReady = true; load(); }
			else if ( state === 'ready' ) { play(); }
			else if ( state === 'playing' ) { video.pause(); }
		} );

		// Reduced motion or data saving: the poster and a play button, nothing downloaded until it is pressed.
		var saveData = !! ( navigator.connection && navigator.connection.saveData );
		if ( reducedMotion() || saveData ) { setState( 'waiting' ); return; }

		button.hidden = true; // no control until the download really starts
		whenPageIdle( function () {
			whenNear( wrapper, function () { button.hidden = false; load(); } );
		} );
	}

	/* ---- YouTube layer (iframe API; needs JS cover-sizing) ---- */
	var ytApiRequested = false;
	var ytQueue = [];

	function whenYouTubeReady( cb ) {
		if ( window.YT && window.YT.Player ) { cb(); return; }
		ytQueue.push( cb );
		if ( ! ytApiRequested ) {
			ytApiRequested = true;
			// Chain any pre-existing handler (e.g. another plugin's).
			var prev = window.onYouTubeIframeAPIReady;
			window.onYouTubeIframeAPIReady = function () {
				if ( typeof prev === 'function' ) { prev(); }
				var q = ytQueue.slice();
				ytQueue = [];
				q.forEach( function ( fn ) { fn(); } );
			};
			if ( ! document.querySelector( "script[src*='youtube.com/iframe_api']" ) ) {
				var tag = document.createElement( 'script' );
				tag.src = 'https://www.youtube.com/iframe_api';
				document.head.appendChild( tag );
			}
		}
	}

	var ytGuid = 0;

	function coverSize( wrapper, layer ) {
		var w = wrapper.clientWidth, h = wrapper.clientHeight;
		var width = h * EMBED_RATIO, height = h;
		if ( width < w ) { width = w; height = w / EMBED_RATIO; }
		layer.style.width = Math.ceil( width ) + 'px';
		layer.style.height = Math.ceil( height ) + 'px';
		layer.style.left = ( -( width - w ) / 2 ) + 'px';
		layer.style.top = ( -( height - h ) / 2 ) + 'px';
	}

	function addYouTube( wrapper, container, opts, videoId ) {
		var layer = makeLayer( 'fs-background-embed' );
		var holderId = 'fs-bg-yt-' + ( ytGuid++ );
		var holder = document.createElement( 'div' );
		holder.id = holderId;
		layer.appendChild( holder );
		container.appendChild( layer );

		var resize = function () { coverSize( wrapper, layer ); };
		resize();
		window.addEventListener( 'resize', resize );

		whenYouTubeReady( function () {
			var playing = false;
			var player = new window.YT.Player( holderId, {
				videoId: videoId,
				playerVars: {
					controls: 0,
					rel: 0,
					showinfo: 0,
					wmode: 'transparent',
					enablejsapi: 1,
					version: 3,
					playerapiid: holderId,
					loop: opts.loop ? 1 : 0,
					autoplay: 1,
					mute: opts.mute !== false ? 1 : 0,
					playsinline: 1,
					origin: window.location.protocol + '//' + window.location.host
				},
				events: {
					onReady: function () {
						if ( opts.mute !== false ) { player.mute(); }
						if ( opts.autoPlay !== false ) { player.playVideo(); }
					},
					onStateChange: function ( e ) {
						if ( ! playing && e.data === window.YT.PlayerState.PLAYING ) {
							playing = true;
							if ( opts.autoPlay === false ) { player.pauseVideo(); }
							fadeIn( layer );
							resize();
						} else if ( opts.loop && playing && e.data === window.YT.PlayerState.ENDED ) {
							player.playVideo();
						}
						layer.classList.add( 'fs-background-ready' );
					}
				}
			} );
		} );
	}

	function reducedMotion() {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	}

	/* ---- Per-wrapper init ---- */
	function initWrapper( wrapper ) {
		if ( wrapper.classList.contains( 'fs-background-element' ) ) { return; } // already initialised
		var opts = parseOptions( wrapper );
		if ( ! opts || typeof opts !== 'object' || ! opts.source ) { return; }
		var source = opts.source;
		if ( typeof source === 'string' ) { source = { poster: source }; opts.source = source; }

		wrapper.classList.add( 'fs-background', 'fs-background-element' );

		var container = document.createElement( 'div' );
		container.className = 'fs-background-container';
		wrapper.appendChild( container );

		var ytMatch = ( typeof source.video === 'string' ) ? source.video.match( YT_REGEX ) : null;

		if ( ytMatch ) {
			var poster = source.poster || ( 'https://img.youtube.com/vi/' + ytMatch[ 1 ] + '/0.jpg' );
			addPoster( container, poster );
			if ( ! reducedMotion() ) { addYouTube( wrapper, container, opts, ytMatch[ 1 ] ); }
		} else if ( source.mp4 || source.webm || source.ogg ) {
			if ( source.poster ) { addPoster( container, source.poster ); }
			if ( opts.loading === 'progress' || opts.loading === 'click' ) {
				addStagedVideo( wrapper, container, opts );
			} else if ( reducedMotion() ) {
				// Visitors who ask for less motion get the still: the poster when there is one (and no download of
				// the video at all), otherwise the video's first picture, paused.
				if ( ! source.poster ) { addVideo( container, Object.assign( {}, opts, { autoPlay: false } ) ); }
			} else {
				addVideo( container, opts );
			}
		} else if ( source.poster ) {
			addPoster( container, source.poster );
		}
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '.background-video' ), initWrapper );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}

} )();
