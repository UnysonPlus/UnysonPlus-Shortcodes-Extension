/**
 * Page-builder picker curation — editor UI.
 *
 * The server hides the non-essential element tiles with a `<style id="upw-sc-picker-hide">`
 * block gated by the body class `upw-sc-picker-curated` (so there is no flash of
 * the full grid, and hiding still works if this script never loads). This script
 * adds the "Shortcodes" tab to the builder's Library window (or, with a page builder
 * that has no Library window, a "Shortcodes Library" button with a modal of its own):
 *
 *   - the browser is a
 *     master-detail browser: a grid of the non-essential elements (grouped by
 *     their picker tab) on the right, and a detail panel on the left that shows
 *     the selected element's name, category, what it does, and the ACTIVATE
 *     control. Activating an element adds it to the builder picker — it appears
 *     at once in its own tab (its tile is already in the DOM, just hidden) — and
 *     the choice is persisted site-wide. Activated elements can be deactivated again.
 *     Elements not installed yet are offered as a DOWNLOAD first; once downloaded
 *     they gain the Activate control (a reload brings their new tile in).
 *
 * Cards can also be ticked and activated or deactivated together, and an installed
 * element can be inserted straight into the page (the Insert button, or a
 * double-click on its card).
 *
 * Every card shows its element's icon. The detail panel plays a moving preview of the elements that have one, and
 * lists their ready-made versions: the curated effects of the Animation Engine
 * (window.upwEffectsLibrary / window.upwEffects), each with its own "Add to page". That replaces the Library's
 * former Effects tab, which window.upwShortcodesHasEffects turns off.
 *
 * Nothing is un-registered, so existing content keeps rendering; curation only
 * trims which tiles the "add element" grid shows.
 */
( function ( $, fwe, cfg ) {
	'use strict';

	if ( ! cfg ) { return; }
	window.upwShortcodesHasEffects = true; // read by the Animation Engine when the builder starts

	var l10n    = cfg.l10n || {};
	var hidden  = ( cfg.hidden || [] ).slice();   // live: tags whose tiles are hidden now
	var entries = cfg.entries || [];              // [{ tag, title, tab, description, activated }]
	var groups  = cfg.groups || {};               // { tag: [ item types ] } — tile sets hidden by layout type
	var lib     = cfg.library || {};              // { ajaxUrl, nonce, items: [ … ] } — downloadable catalog

	function t( key, fallback ) { return l10n[ key ] || fallback; }
	function tn( key, fallback, n ) { return t( key, fallback ).replace( /%[ds]/, function () { return n; } ); }

	function escapeHtml( s ) {
		return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	/* ---------------------------------------------------------------------- *
	 * Live hide CSS. Keep the selector shape in sync with
	 * picker-curation.php (`upw_sc_picker_hide_css`).
	 * ---------------------------------------------------------------------- */

	function hideCss( tags ) {
		var sels = [];
		for ( var i = 0; i < tags.length; i++ ) {
			var tag = String( tags[ i ] ).replace( /[^a-z0-9_]/gi, '' );
			if ( groups[ tag ] ) {
				for ( var j = 0; j < groups[ tag ].length; j++ ) {
					sels.push( 'body.upw-sc-picker-curated [data-builder-option-type="page-builder"] > .builder-items-types .builder-item-type[data-builder-item-type="' + groups[ tag ][ j ] + '"]' );
				}
			} else if ( tag ) {
				sels.push( 'body.upw-sc-picker-curated .builder-item-type:has(.fw-page-builder-thumb-shortcode--' + tag + ')' );
			}
		}
		return sels.length ? ( sels.join( ',\n' ) + ' { display: none !important; }\n' ) : '';
	}

	function rebuildHide() {
		var el = document.getElementById( 'upw-sc-picker-hide' );
		if ( el ) { el.textContent = hideCss( hidden ); }
		syncTabs();
	}

	/** Hide a picker tab while every tile in it is hidden, so no tab opens empty. */
	function syncTabs() {
		$( '[data-builder-option-type="page-builder"] > .builder-items-types' ).each( function () {
			var $lis = $( this ).find( '.fw-options-tabs-list li' );
			$lis.each( function () {
				var href  = $( this ).find( 'a' ).attr( 'href' ) || '';
				var pane  = href.charAt( 0 ) === '#' ? document.getElementById( href.slice( 1 ) ) : null;
				var tiles = pane ? pane.querySelectorAll( '.builder-item-type' ) : [];
				if ( ! tiles.length ) { return; }
				var any = Array.prototype.some.call( tiles, function ( tile ) {
					return window.getComputedStyle( tile ).display !== 'none';
				} );
				$( this ).css( 'display', any ? '' : 'none' );
			} );
			var $active = $lis.filter( '.ui-state-active' );
			if ( $active.length && $active.css( 'display' ) === 'none' ) {
				$lis.filter( function () { return $( this ).css( 'display' ) !== 'none'; } ).first().find( 'a' ).trigger( 'click' );
			}
		} );
	}

	function hide( tags ) {
		$.each( tags, function ( i, tag ) { if ( hidden.indexOf( tag ) === -1 ) { hidden.push( tag ); } } );
		rebuildHide();
	}
	function show( tags ) {
		hidden = $.grep( hidden, function ( tag ) { return tags.indexOf( tag ) === -1; } );
		rebuildHide();
	}
	function isActive( tag ) { return hidden.indexOf( tag ) === -1; }

	/* ---------------------------------------------------------------------- *
	 * Moving previews and ready-made versions.
	 * ---------------------------------------------------------------------- */

	var calm = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	/** { tag: [ effects ] }: an effect belongs to the element that makes it, not to the headings and texts around it. */
	function versionsByTag() {
		var map = {};
		$.each( ( window.upwEffects && window.upwEffectsLibrary && window.upwEffectsLibrary.effects ) || [], function ( i, fx ) {
			var tags = [];
			( function walk( n ) {
				if ( ! n ) { return; }
				if ( n.type === 'simple' ) { tags.push( n.shortcode ); }
				$.each( n._items || [], function ( k, c ) { walk( c ); } );
			} )( fx.items );
			var tag = $.grep( tags, function ( x ) { return x !== 'special_heading' && x !== 'text_block'; } )[ 0 ] || tags[ 0 ];
			if ( tag ) { ( map[ tag ] = map[ tag ] || [] ).push( fx ); }
		} );
		return map;
	}
	var versions = {};        // filled when the modal opens

	/** The clip an element shows: its first ready-made version's, else the one named for it on the server. */
	function previewOf( item ) {
		var fx = ( versions[ item.tag ] || [] )[ 0 ], pv = ( cfg.previews || {} )[ item.tag ];
		if ( fx && fx.preview ) { return { video: fx.preview, poster: fx.poster || '' }; }
		return pv && pv.video ? pv : null;
	}

	function videoHtml( pv, cls ) {
		return '<video class="' + cls + '" muted loop playsinline preload="none" aria-hidden="true" tabindex="-1"' + ( pv.poster ? ' poster="' + escapeHtml( pv.poster ) + '"' : '' ) + ' src="' + escapeHtml( pv.video ) + '"></video>';
	}
	function playIn( el ) {
		var v = $( el ).find( 'video' )[ 0 ];
		if ( ! v || calm ) { return; }
		v.muted = true; // the attribute alone does not count on a video made by script
		var p = v.play();
		if ( p && p.catch ) { p.catch( function () {} ); }
	}

	/** A jQuery promise that rejects with a message when the server reports a failure. */
	function post( url, data ) {
		return $.post( url, data ).then( function ( res ) {
			return res && res.success ? res : $.Deferred().reject( res && res.data && res.data.message );
		}, function ( xhr ) {
			var res = xhr && xhr.responseJSON;
			return $.Deferred().reject( res && res.data && res.data.message );
		} );
	}

	/** Persist an activate (true) / deactivate (false) choice for a list of tags. */
	function persist( tags, active ) {
		return post( cfg.ajaxUrl, {
			action: 'upw_sc_picker_activate',
			nonce:  cfg.activateNonce,
			tags:   tags,
			active: active ? 1 : 0
		} );
	}

	/* ---------------------------------------------------------------------- *
	 * The builder palette: find the (CSS-hidden) tile for an element, to reuse
	 * its icon in the modal.
	 * ---------------------------------------------------------------------- */

	function tileFor( tag ) {
		var $scope = $types && $types.length ? $types : $( '.builder-items-types' );
		return $scope.find( '.builder-item-type' ).filter( function () {
			return $( this ).find( '.item-data' ).attr( 'data-shortcode' ) === tag;
		} ).first();
	}

	function iconHtmlFor( item ) {
		if ( item.icon ) { return '<i class="dashicons ' + escapeHtml( item.icon ) + '"></i>'; }
		var $icon = tileFor( item.tag ).find( '.inner' ).first().children().not( 'p' ).not( '.item-data' ).first();
		return $icon.length ? ( $icon.prop( 'outerHTML' ) || '' ) : '<i class="dashicons dashicons-screenoptions"></i>';
	}

	// The download sign (the element icons' 16px grid and grey): the corner mark of an element that is not on this site
	// yet, and its icon when the Library catalog carries none.
	var DOWNLOAD_ICON = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="#b3b3b3" shape-rendering="crispEdges" aria-hidden="true"><path d="M7 1h2v5h3v1h-1v1h-1v1H9v1H7V9H6V8H5V7H4V6h3zM1 11h2v2h10v-2h2v4H1z"/></svg>';

	/** The drawing the Library catalog carries for an element that is not on this site yet ('' in an older catalog). */
	function ownIcon( item ) {
		var url = item.source && item.source.icon_url;
		return /^data:image\/svg/.test( url || '' ) ? url : '';
	}
	function downloadIconFor( item ) {
		return ownIcon( item ) ? '<img src="' + escapeHtml( ownIcon( item ) ) + '" alt="" />' : DOWNLOAD_ICON;
	}

	/* ---------------------------------------------------------------------- *
	 * The modal.
	 * ---------------------------------------------------------------------- */

	var $types   = null;      // the palette of the builder whose button opened the modal
	var $overlay = null;
	var $modal   = null;
	var $detail  = null;
	var items    = [];        // every item in the modal
	var cardByKey = {};       // key -> $card
	var checked  = {};        // key -> item ticked for a bulk action
	var current  = null;      // the item in the detail panel
	var busy     = false;
	var query    = '';        // the search text in use
	var host     = null;      // { $pane, library, query } when we are a tab of the Library window

	function closeModal() {
		if ( $overlay ) {
			$overlay.remove();
			$overlay = null; $modal = null; $detail = null; items = []; cardByKey = {}; checked = {}; current = null;
			$( document ).off( 'keydown.upwScl' );
		}
	}

	/** Leave the library altogether, window included. */
	function dismiss() {
		closeModal();
		if ( host ) { host.library.close(); }
	}

	function keyOf( item ) { return item.kind === 'element' ? ( 'el:' + item.tag ) : ( 'cat:' + item.slug ); }
	function nameOf( item ) { return item.title || item.tag || item.slug; }

	/** In the picker now (or, for a download, set to be there after a reload). */
	function isOn( item ) { return item.kind === 'element' ? isActive( item.tag ) : !! item.source.downloaded; }
	function tagsOf( list ) { return $.map( list, function ( it ) { return it.tag; } ); }
	function checkedItems() { return $.map( checked, function ( it ) { return it; } ); }
	function canRemove( item ) { return item.kind === 'element' && ! item.used && ! item.base && isOn( item ); }
	function canDelete( item ) { return item.kind === 'element' && ! item.used && !! item.slug && !! lib.ajaxUrl; }

	/* ----- actions (the detail panel and the bulk bar share these) ----- */

	function message( text, isError, reload ) {
		if ( ! $modal ) { return; }
		var $m = $modal.find( '.upw-scl-msg' ).empty().toggleClass( 'is-error', !! isError ).css( 'display', text ? '' : 'none' );
		if ( ! text ) { return; }
		$m.append( $( '<span></span>' ).text( text ) );
		if ( reload ) {
			$( '<button type="button" class="upw-scl-btn"></button>' ).text( t( 'reload', 'Reload' ) )
				.on( 'click', function () { window.location.reload(); } ).appendTo( $m );
		}
	}

	function setBusy( on, text ) {
		busy = on;
		if ( on ) { message( text ); }
		refresh();
	}

	/** Download the given catalog items one after another; resolves with the ones that failed. */
	function downloadAll( list ) {
		var failed = [], why = '', done = $.Deferred(), i = 0;
		function next() {
			if ( i >= list.length ) { done.resolve( failed, why ); return; }
			var item = list[ i++ ];
			message( t( 'downloading', 'Downloading…' ) + ' ' + nameOf( item ) );
			post( lib.ajaxUrl, { action: 'upw_sc_lib_manage', nonce: lib.nonce, sc_action: 'install', slug: item.slug } )
				.fail( function ( text ) { failed.push( item ); why = typeof text === 'string' && text ? text : why; } )
				.always( next );
		}
		next();
		return done.promise();
	}

	function activateItems( list ) {
		list = $.grep( list, function ( it ) { return ! isOn( it ); } );
		if ( busy || ! list.length ) { return; }

		var catalog = $.grep( list, function ( it ) { return it.kind !== 'element'; } );
		setBusy( true, t( 'activating', 'Activating…' ) );

		downloadAll( catalog ).done( function ( failed, why ) {
			var ok      = $.grep( list, function ( it ) { return failed.indexOf( it ) === -1; } );
			var trouble = failed.length ? tn( 'downloadFailed', 'Could not download: %s', $.map( failed, nameOf ).join( ', ' ) ) + ( why ? '. ' + why : '' ) : '';
			if ( ! ok.length ) { setBusy( false ); message( trouble, true ); return; }

			message( t( 'activating', 'Activating…' ) );
			persist( tagsOf( ok ), true ).done( function () {
				var fetched = false;
				$.each( ok, function ( i, it ) { if ( it.kind !== 'element' ) { it.source.downloaded = fetched = true; } } );
				show( tagsOf( ok ) );
				checked = {};
				setBusy( false );
				var text = [ tn( 'activatedN', 'Elements activated: %d', ok.length ) + '.' ];
				if ( trouble ) { text.push( trouble.replace( /\.?$/, '.' ) ); }
				if ( fetched ) { text.push( t( 'reloadToFinish', 'Save your page, then reload to finish adding the downloaded elements.' ) ); }
				message( text.join( ' ' ), !! trouble, fetched );
			} ).fail( fail );
		} );
	}

	function removeItems( list ) {
		list = $.grep( list, canRemove );
		if ( busy || ! list.length ) { return; }
		setBusy( true, t( 'removing', 'Deactivating…' ) );
		persist( tagsOf( list ), false ).done( function () {
			hide( tagsOf( list ) );
			checked = {};
			setBusy( false );
			message( tn( 'removedN', 'Elements deactivated: %d', list.length ) + '.' );
		} ).fail( fail );
	}

	/** Erase a downloaded element's files; its card goes back to the ones to download. */
	function deleteItem( item ) {
		if ( busy || ! canDelete( item ) ) { return; }
		var name = nameOf( item );
		// The server only knows saved pages, so look at the open builder here.
		var onPage = $( 'input, textarea' ).filter( function () {
			return /page-builder/.test( this.name || '' ) && String( this.value ).indexOf( '"shortcode":"' + item.tag + '"' ) !== -1;
		} ).length;
		if ( onPage ) { message( tn( 'deleteOnPage', '%s is on the page you are editing. Take it off the page first.', name ), true ); return; }
		if ( ! window.confirm( tn( 'deleteConfirm', 'Delete %s? This removes its files from your site. You can download it again later.', name ) ) ) { return; }

		setBusy( true, t( 'deleting', 'Deleting…' ) );
		post( lib.ajaxUrl, { action: 'upw_sc_lib_manage', nonce: lib.nonce, sc_action: 'uninstall', slug: item.slug, only_unused: 1 } ).done( function ( res ) {
			lib.items = ( res.data && res.data.items ) || lib.items;
			entries   = $.grep( entries, function ( en ) { return en.tag !== item.tag; } );
			persist( [ item.tag ], false );
			hide( [ item.tag ] );
			busy = false;
			if ( ! $modal ) { return; }
			closeModal();
			openModal();
			message( tn( 'deleted', '%s deleted. You can download it again at any time.', name ) );
		} ).fail( fail );
	}

	function fail( text ) {
		setBusy( false );
		message( typeof text === 'string' && text ? text : t( 'failed', 'Something went wrong. Please try again.' ), true );
	}

	function canInsert( item ) { return item.kind === 'element' && ! item.group && tileFor( item.tag ).length > 0; }

	/** Add the element to the page (clicking its tile places it), activating it on the way. */
	function insertItem( item ) {
		if ( busy || ! canInsert( item ) ) { return; }
		var $tile = tileFor( item.tag );
		if ( ! isOn( item ) ) { show( [ item.tag ] ); persist( [ item.tag ], true ); }
		dismiss();
		$tile.trigger( 'click' );
	}

	/** Redraw everything that depends on what is active or ticked. */
	function refresh() {
		if ( ! $modal ) { return; }
		$.each( items, function ( i, item ) {
			var $card = cardByKey[ keyOf( item ) ], on = !! checked[ keyOf( item ) ];
			$card.toggleClass( 'is-active', isOn( item ) ).toggleClass( 'is-checked', on );
			$card.find( 'input' ).prop( 'checked', on ).prop( 'disabled', busy );
		} );

		var list = checkedItems();
		var add  = $.grep( list, function ( it ) { return ! isOn( it ); } ).length;
		var rem  = $.grep( list, canRemove ).length;
		$modal.find( '.upw-scl-count' ).text( list.length ? tn( 'nSelected', '%d selected', list.length ) : '' );
		$modal.find( '.upw-scl-do-add' ).text( tn( 'activateN', 'Activate (%d)', add ) ).prop( 'disabled', busy || ! add );
		$modal.find( '.upw-scl-do-remove' ).text( tn( 'removeN', 'Deactivate (%d)', rem ) ).prop( 'disabled', busy || ! rem );
		$modal.find( '.upw-scl-reset' ).prop( 'disabled', busy || ! $.grep( items, canRemove ).length );

		var all = selectState( $modal.find( '.upw-scl-body' ) );
		$modal.find( '.upw-scl-all' ).prop( { checked: all === 'all', indeterminate: all === 'some', disabled: busy || all === 'empty' } );
		$modal.find( '.upw-scl-tab' ).each( function () {
			var state = selectState( $( this ) );
			$( this ).find( '.upw-scl-tab-all' ).css( 'display', state === 'empty' ? 'none' : '' ).prop( 'disabled', busy )
				.text( state === 'all' ? t( 'deselectAll', 'Deselect all' ) : t( 'selectAll', 'Select all' ) );
		} );

		if ( current ) { renderAction( current, $detail.find( '.upw-scl-d-act' ) ); $detail.find( '.upw-scl-v-add' ).prop( 'disabled', busy ); }
	}

	/** The tickable cards in an area that the search has not filtered out. */
	function tickable( $area ) {
		return $area.find( '.upw-scl-card' ).filter( function () {
			return this.style.display !== 'none' && $( this ).find( 'input' ).length;
		} );
	}

	function selectState( $area ) {
		var $cards = tickable( $area ), on = $cards.find( 'input:checked' ).length;
		return ! $cards.length ? 'empty' : ( on === $cards.length ? 'all' : ( on ? 'some' : 'none' ) );
	}

	/** Tick every visible card in an area, or untick them when all are ticked. */
	function toggleAll( $area ) {
		var on = selectState( $area ) !== 'all';
		tickable( $area ).each( function () {
			var item = $( this ).data( 'upwItem' );
			if ( on ) { checked[ keyOf( item ) ] = item; } else { delete checked[ keyOf( item ) ]; }
		} );
		refresh();
	}

	/* ----- the detail panel ----- */

	function renderDetailEmpty() {
		$detail.html(
			'<div class="upw-scl-d-empty">' +
				'<i class="dashicons dashicons-screenoptions"></i>' +
				'<p>' + escapeHtml( t( 'selectPrompt', 'Select an element to see what it does and add it to your picker.' ) ) + '</p>' +
			'</div>'
		);
	}

	function renderAction( item, $act ) {
		$act.empty();

		var state = function ( text ) {
			$act.append( '<span class="upw-scl-state"><i class="dashicons dashicons-yes-alt"></i>' + escapeHtml( text ) + '</span>' );
		};
		var button = function ( text, extra, fn ) {
			$( '<button type="button" class="upw-scl-btn ' + extra + '"></button>' ).text( text ).prop( 'disabled', busy ).on( 'click', fn ).appendTo( $act );
		};

		if ( isOn( item ) ) {
			// Used anywhere on the site: always in the picker and cannot be removed,
			// so an element the site already uses can never go missing.
			state( item.base ? t( 'always', 'Always in your element list' ) : item.used ? t( 'inUse', 'In use on your site' ) : t( 'activated', 'Activated' ) );
		} else {
			button( item.kind === 'element' ? t( 'activate', 'Activate' ) : t( 'download', 'Download' ) + ( item.size ? ' (' + item.size + ')' : '' ), '', function () { activateItems( [ item ] ); } );
			if ( item.blocked ) { $act.append( '<p class="upw-scl-d-hint">' + escapeHtml( item.blocked ) + '</p>' ).find( 'button' ).prop( 'disabled', true ); }
		}
		if ( canInsert( item ) ) {
			button( t( 'insert', 'Insert into page' ), 'upw-scl-btn--ghost', function () { insertItem( item ); } );
		}
		if ( canRemove( item ) ) {
			button( t( 'deactivate', 'Deactivate' ), 'upw-scl-btn--danger', function () { removeItems( [ item ] ); } );
		}
		if ( canDelete( item ) ) {
			button( t( 'delete', 'Delete' ), 'upw-scl-btn--danger', function () { deleteItem( item ); } );
		}
		if ( item.used ) {
			$act.append( '<p class="upw-scl-d-hint">' + escapeHtml( item.slug ? t( 'inUseHintDelete', 'It can be deactivated or deleted once no page, draft or template uses it.' ) : t( 'inUseHint', 'It can be deactivated once no page, draft or template uses it.' ) ) + '</p>' );
		}
	}

	// Where the element can be seen working: a live sample site (a full address), or its page on demos.unysonplus.com.
	function demoUrlFor( item ) {
		var map = cfg.demos || {};
		var key = item.tag || String( item.slug || '' ).replace( /-/g, '_' );
		if ( ! map[ key ] ) { return ''; }
		return /^https?:\/\//.test( map[ key ] ) ? map[ key ] : 'https://demos.unysonplus.com/' + map[ key ] + '/';
	}

	/** The ready-made versions: a list where the chosen one opens, with its checks and its buttons. */
	function renderVersions( item, chosen ) {
		var list = versions[ item.tag ] || [];
		if ( ! list.length || ! host || ! host.builder ) { return; }
		var T = window.upwEffectsLibrary.l10n || {};
		var $box = $( '<div class="upw-scl-v"><h4>' + escapeHtml( list.length === 1 ? t( 'oneVersion', 'Ready-made version' ) : t( 'versions', 'Ready-made versions' ) ) + '</h4></div>' ).appendTo( $detail );

		function choose( id, play ) {
			$box.find( '.upw-scl-v-item' ).each( function () {
				var on = $( this ).data( 'id' ) === id;
				$( this ).toggleClass( 'is-open', on ).find( '.upw-scl-v-more' ).prop( 'hidden', ! on );
				$( this ).find( '.upw-scl-v-name' ).attr( 'aria-expanded', on ? 'true' : 'false' );
			} );
			var fx = $.grep( list, function ( x ) { return x.id === id; } )[ 0 ];
			if ( fx && fx.preview ) {
				var $media = $detail.find( '.upw-scl-d-media' ).html( videoHtml( { video: fx.preview, poster: fx.poster }, 'upw-scl-d-video' ) );
				if ( play ) { playIn( $media ); }
			}
		}

		$.each( list, function ( i, fx ) {
			var weight = fx.weight || 'light', ready = window.upwEffects.available( host.builder, fx.id );
			var $it = $(
				'<div class="upw-scl-v-item">' +
					'<button type="button" class="upw-scl-v-name">' + ( fx.poster ? '<img src="' + escapeHtml( fx.poster ) + '" alt="">' : '' ) + '<span>' + escapeHtml( fx.title ) + '</span></button>' +
					'<div class="upw-scl-v-more" hidden><p>' + escapeHtml( fx.desc ) + '</p>' +
						'<dl><dt>' + escapeHtml( T.phone ) + '</dt><dd>' + escapeHtml( fx.phone ) + '</dd><dt>' + escapeHtml( T.reduced ) + '</dt><dd>' + escapeHtml( fx.reduced ) + '</dd><dt>' + escapeHtml( T.weight ) + '</dt><dd>' + escapeHtml( T[ weight ] || weight ) + '</dd></dl>' +
						( fx.needs && T[ fx.needs ] ? '<p class="upw-scl-v-needs">' + escapeHtml( T[ fx.needs ] ) + '</p>' : '' ) +
						'<div class="upw-scl-v-act"></div></div>' +
				'</div>'
			).data( 'id', fx.id ).appendTo( $box );
			var $act = $it.find( '.upw-scl-v-act' );
			if ( ready ) {
				$( '<button type="button" class="upw-scl-btn upw-scl-v-add"></button>' ).text( T.add || 'Add to page' ).attr( 'aria-label', ( T.add || 'Add to page' ) + ': ' + fx.title ).prop( 'disabled', busy ).on( 'click', function () {
					if ( window.upwEffects.add( host.builder, fx.id ) ) { message( fx.title + ': ' + T.added + '.' ); }
				} ).appendTo( $act );
			} else {
				$act.append( '<span class="upw-scl-d-hint">' + escapeHtml( item.kind === 'element' ? T.missing : t( 'versionDownload', 'Download the element first, then add this version.' ) ) + '</span>' );
			}
			if ( fx.demo ) { $act.append( '<a target="_blank" rel="noopener" href="' + escapeHtml( fx.demo ) + '">' + escapeHtml( T.demo ) + '</a>' ); }
			if ( fx.docs ) { $act.append( '<a target="_blank" rel="noopener" href="' + escapeHtml( fx.docs ) + '">' + escapeHtml( T.docs ) + '</a>' ); }
			$it.find( '.upw-scl-v-name' ).on( 'click', function () { choose( fx.id, true ); } );
		} );
		choose( chosen || list[ 0 ].id, true );
	}

	function renderDetail( item, version ) {
		var iconHtml  = item.kind === 'element' ? iconHtmlFor( item ) : downloadIconFor( item );
		var pill      = item.tab || '';
		var preview   = previewOf( item );

		var $d = $(
			( preview ? '<div class="upw-scl-d-media">' + videoHtml( preview, 'upw-scl-d-video' ) + '</div>' : '' ) +
			'<div class="upw-scl-d-head">' +
				'<span class="upw-scl-d-icon">' + iconHtml + '</span>' +
				'<div><h3 class="upw-scl-d-title">' + escapeHtml( item.title || item.tag || item.slug ) + '</h3>' +
					( pill ? '<span class="upw-scl-d-pill">' + escapeHtml( pill ) + '</span> ' : '' ) +
					( item.kind === 'element' || isOn( item ) ? '' : '<span class="upw-scl-d-pill upw-scl-d-pill--dl">' + escapeHtml( t( 'toDownload', 'To download' ) ) + '</span>' ) +
				'</div>' +
			'</div>' +
			( item.description ? '<p class="upw-scl-d-desc">' + escapeHtml( item.description ) + '</p>' : '' ) +
			'<div class="upw-scl-d-act"></div>' +
			( demoUrlFor( item ) ? '<a class="upw-scl-d-demo" href="' + escapeHtml( demoUrlFor( item ) ) + '" target="_blank" rel="noopener">' + escapeHtml( demoUrlFor( item ).indexOf( 'https://demos.unysonplus.com/' ) === 0 ? t( 'viewDemo', 'See it in action on the demo site' ) : t( 'viewSample', 'See it in action on a sample site' ) ) + ' <span aria-hidden="true">&#8599;</span></a>' : '' )
		);
		$detail.empty().append( $d );
		renderAction( item, $detail.find( '.upw-scl-d-act' ) );
		renderVersions( item, version );
		playIn( $detail.find( '.upw-scl-d-media' ) );
		$detail.scrollTop( 0 );
	}

	function selectItem( item, $card, version ) {
		current = item;
		$detail.closest( '.upw-scl-modal' ).find( '.upw-scl-card' ).removeClass( 'is-selected' );
		if ( $card ) { $card.addClass( 'is-selected' ); }
		renderDetail( item, version );
	}

	/* ----- the browse grid ----- */

	function card( item ) {
		var icon = item.kind === 'element' ? iconHtmlFor( item ) : downloadIconFor( item );
		var name = nameOf( item );
		var made = versions[ item.tag ] || [];
		var $card = $(
			'<div class="upw-scl-card' + ( item.kind === 'element' ? '' : ' is-download' ) + '">' +
				'<button type="button" class="upw-scl-card__main">' +
					'<span class="upw-scl-card__icon">' + icon + '</span>' +
					( ownIcon( item ) ? '<span class="upw-scl-card__dl">' + DOWNLOAD_ICON + '</span>' : '' ) +
					'<span class="upw-scl-card__title">' + escapeHtml( name ) + ( item.kind === 'element' ? '' : '<span class="screen-reader-text"> (' + escapeHtml( t( 'toDownload', 'To download' ) ) + ')</span>' ) + '</span>' +
				'</button>' +
				( item.used || item.base ? '' : '<label class="upw-scl-card__check"><input type="checkbox" aria-label="' + escapeHtml( tn( 'selectOne', 'Select %s', name ) ) + '" /></label>' ) +
				'<span class="upw-scl-card__badge"><i class="dashicons dashicons-yes-alt"></i></span>' +
			'</div>'
		);
		$card.data( 'upwItem', item );
		$card.attr( 'data-search', ( ( item.title || '' ) + ' ' + ( item.description || '' ) + ' ' + ( item.tag || item.slug || '' ) + ' ' + $.map( made, function ( fx ) { return fx.title + ' ' + fx.desc; } ).join( ' ' ) ).toLowerCase() );
		$card.find( '.upw-scl-card__main' )
			.on( 'click', function () {
				selectItem( item, $card, versionFor( item, query ) );
				// On a small screen the panel sits above the cards: bring it into view, or the click seems to do nothing.
				if ( $detail.parent().css( 'flex-direction' ) === 'column' ) { $detail[ 0 ].scrollIntoView( { block: 'start' } ); }
			} )
			.on( 'dblclick', function () { insertItem( item ); } );
		$card.find( 'input' ).on( 'change', function () {
			if ( this.checked ) { checked[ keyOf( item ) ] = item; } else { delete checked[ keyOf( item ) ]; }
			refresh();
		} );
		items.push( item );
		cardByKey[ keyOf( item ) ] = $card;
		return $card;
	}

	/** The ready-made version a search text names, so a search for "galaxy" opens on it. */
	function versionFor( item, q ) {
		var hit = q ? $.grep( versions[ item.tag ] || [], function ( fx ) { return ( fx.title + ' ' + fx.desc ).toLowerCase().indexOf( q ) !== -1; } )[ 0 ] : null;
		return hit ? hit.id : '';
	}

	function tabBlock( title, $cards ) {
		var $block = $( '<section class="upw-scl-tab"></section>' );
		$block.append(
			'<div class="upw-scl-tab__head"><h3 class="upw-scl-tab__title">' + escapeHtml( title ) + '</h3>' +
			'<button type="button" class="upw-scl-link upw-scl-tab-all"></button></div>'
		);
		$block.find( '.upw-scl-tab-all' ).on( 'click', function () { toggleAll( $block ); } );
		var $grid = $( '<div class="upw-scl-grid"></div>' );
		$.each( $cards, function ( i, $c ) { $grid.append( $c ); } );
		$block.append( $grid );
		return $block;
	}

	function openModal() {
		if ( $overlay ) { return; }
		versions = versionsByTag();

		// The Library window brings its own title, close button, intro line and search box.
		var head = host ? '' :
			'<div class="upw-scl-head">' +
				'<h2>' + escapeHtml( t( 'library', 'Shortcodes Library' ) ) + '</h2>' +
				'<button type="button" class="upw-scl-close" aria-label="' + escapeHtml( t( 'close', 'Close' ) ) + '">&times;</button>' +
			'</div>';
		var intro = host ? '' :
			'<p class="upw-scl-intro">' + escapeHtml( t( 'intro', '' ) ) + '</p>' +
			'<div class="upw-scl-search"><input type="search" placeholder="' + escapeHtml( t( 'search', 'Search elements…' ) ) + '" /></div>';

		$overlay = $( host ? '<div class="upw-scl-host"></div>' : '<div class="upw-scl-overlay"></div>' );
		$modal = $(
			'<div class="upw-scl-modal"' + ( host ? '' : ' role="dialog" aria-modal="true" aria-label="' + escapeHtml( t( 'library', 'Shortcodes Library' ) ) + '"' ) + '>' +
				head +
				'<div class="upw-scl-layout">' +
					'<div class="upw-scl-browse">' +
						intro +
						'<div class="upw-scl-body"></div>' +
						'<div class="upw-scl-msg" role="status" style="display:none"></div>' +
						'<div class="upw-scl-bar">' +
							'<label><input type="checkbox" class="upw-scl-all" /> ' + escapeHtml( t( 'selectAll', 'Select all' ) ) + '</label>' +
							'<button type="button" class="upw-scl-btn upw-scl-do-add"></button>' +
							'<button type="button" class="upw-scl-btn upw-scl-btn--ghost upw-scl-do-remove"></button>' +
							'<span class="upw-scl-count"></span>' +
							'<button type="button" class="upw-scl-link upw-scl-reset">' + escapeHtml( t( 'reset', 'Reset to essentials' ) ) + '</button>' +
						'</div>' +
					'</div>' +
					'<aside class="upw-scl-detail"></aside>' +
				'</div>' +
			'</div>'
		);

		$detail = $modal.find( '.upw-scl-detail' );
		var $body = $modal.find( '.upw-scl-body' );
		var firstItem = null, $firstCard = null;

		// The non-essential elements, grouped by their picker tab (server order): the ones on this site, then
		// in the same group the ones that can be downloaded.
		var catalog = $.map( $.grep( lib.items || [], function ( it ) { return it.state === 'available'; } ), function ( it ) {
			return { kind: 'catalog', source: it, slug: it.slug, tag: String( it.slug || '' ).replace( /-/g, '_' ), title: it.title, description: it.description, tab: it.tab || it.category || 'Other', state: it.state, blocked: it.blocked || '', size: it.size || '' };
		} );
		if ( entries.length || catalog.length ) {
			var order = [], byTab = {};
			// An essential element (Special Heading, Image Box) has no card of its own, but its ready-made versions
			// need one: it joins the group of the other moving elements, with nothing to activate.
			var known = {}, extra = [], visual = '';
			$.each( entries.concat( catalog ), function ( i, en ) { known[ en.tag ] = true; if ( ! visual && versions[ en.tag ] ) { visual = en.tab; } } );
			$.each( host && host.builder ? versions : {}, function ( tag, list ) {
				var $tile = known[ tag ] ? $() : tileFor( tag );
				if ( $tile.length ) { extra.push( { tag: tag, title: $.trim( $tile.find( 'p' ).first().text() ) || tag, tab: visual || 'Other', description: '', base: true } ); }
			} );
			$.each( entries.concat( extra ), function ( i, en ) {
				var item = { kind: 'element', tag: en.tag, title: en.title, tab: en.tab, description: en.description, icon: en.icon, group: !!en.group, used: !!en.used, base: !!en.base, slug: en.slug || '' };
				var tab  = en.tab || 'Other';
				if ( ! byTab[ tab ] ) { byTab[ tab ] = []; order.push( tab ); }
				var $c = card( item );
				byTab[ tab ].push( $c );
				if ( ! firstItem ) { firstItem = item; $firstCard = $c; }
			} );
			$.each( catalog, function ( i, item ) {
				if ( ! byTab[ item.tab ] ) {
					byTab[ item.tab ] = [];
					// A new group goes before the last one, the older way of doing things.
					order.splice( entries.length && entries[ entries.length - 1 ].group ? order.length - 1 : order.length, 0, item.tab );
				}
				var $c = card( item );
				byTab[ item.tab ].push( $c );
				if ( ! firstItem ) { firstItem = item; $firstCard = $c; }
			} );
			$.each( order, function ( i, tab ) { $body.append( tabBlock( tab, byTab[ tab ] ) ); } );
		} else {
			$body.append( '<p class="upw-scl-empty">' + escapeHtml( t( 'noneToManage', 'Every element is already in the picker.' ) ) + '</p>' );
		}

		// Start with the first element shown in the detail panel.
		if ( firstItem ) { selectItem( firstItem, $firstCard ); } else { renderDetailEmpty(); }

		// Search filters cards across all blocks.
		$modal.find( '.upw-scl-search input' ).on( 'input', function () { filter( $.trim( this.value ).toLowerCase() ); } );

		$modal.find( '.upw-scl-all' ).on( 'change', function () { toggleAll( $body ); } );
		$modal.find( '.upw-scl-do-add' ).on( 'click', function () { activateItems( checkedItems() ); } );
		$modal.find( '.upw-scl-do-remove' ).on( 'click', function () { removeItems( checkedItems() ); } );
		$modal.find( '.upw-scl-reset' ).on( 'click', function () {
			if ( window.confirm( t( 'resetConfirm', 'Deactivate every element you activated?' ) ) ) { removeItems( items ); }
		} );

		$modal.find( '.upw-scl-close' ).on( 'click', closeModal );
		if ( ! host ) {
			$overlay.on( 'click', function ( ev ) { if ( ev.target === $overlay[ 0 ] ) { closeModal(); } } );
			$( document ).on( 'keydown.upwScl', function ( ev ) { if ( ev.key === 'Escape' || ev.keyCode === 27 ) { closeModal(); } } );
		}

		$overlay.append( $modal );
		( host ? host.$pane : $( document.body ) ).append( $overlay );
		refresh();
		if ( host && host.query ) { filter( host.query ); }
	}

	/** Show only the cards whose name, tag, description or ready-made versions hold the text. */
	function filter( q ) {
		query = q;
		if ( ! $modal ) { return; }
		var any = false;
		$modal.find( '.upw-scl-tab' ).each( function () {
			var $tab = $( this ), anyVisible = false;
			$tab.find( '.upw-scl-card' ).each( function () {
				var vis = q === '' || ( $( this ).attr( 'data-search' ) || '' ).indexOf( q ) !== -1;
				$( this ).toggle( vis );
				if ( vis ) { anyVisible = any = true; }
			} );
			$tab.toggle( anyVisible );
		} );
		$modal.find( '.upw-scl-none' ).remove();
		if ( ! any && q ) { $( '<p class="upw-scl-empty upw-scl-none"></p>' ).text( t( 'noMatch', 'No elements match.' ) ).appendTo( $modal.find( '.upw-scl-body' ) ); }
		// Open the first match, on the version the text names.
		var $hit = q ? $modal.find( '.upw-scl-card' ).filter( function () { return this.style.display !== 'none' && versionFor( $( this ).data( 'upwItem' ), q ); } ).first() : $();
		if ( $hit.length ) { selectItem( $hit.data( 'upwItem' ), $hit, versionFor( $hit.data( 'upwItem' ), q ) ); }
		refresh();
	}

	/** Become the Shortcodes tab of the builder's Library window. */
	function addTab( data ) {
		var mine = { $pane: null, library: null, query: '', builder: data.builder };
		mine.library = window.upwLibrary.add( data, {
			id: 'shortcodes',
			label: t( 'tab', 'Shortcodes' ),
			order: 40,
			hint: t( 'hint', '' ),
			placeholder: t( 'search', 'Search elements…' ),
			mount: function ( $pane ) { mine.$pane = $pane; },
			show: function () {
				host = mine;
				$types = data.$headerTools.closest( '.builder-items-types' );
				openModal();
			},
			close: closeModal,
			search: function ( q ) { mine.query = q; filter( q ); }
		} );
		return mine.library;
	}

	/* ---------------------------------------------------------------------- *
	 * Toolbar button.
	 * ---------------------------------------------------------------------- */

	$( document.body ).on( 'fw:option-type:builder:init', function ( e, data ) {
		if ( ! data || ! data.builder || data.builder.get( 'type' ) !== 'page-builder' ) {
			return;
		}

		var $headerTools = data.$headerTools;
		if ( ! $headerTools || ! $headerTools.length ) { return; }

		if ( window.upwLibrary && addTab( data ) ) {
			setTimeout( syncTabs, 0 );
			return;
		}

		// Inject once per builder.
		if ( $headerTools.find( '.upw-sc-picker-tools' ).length ) { return; }

		setTimeout( function () {
			var $wrap = $(
				'<div class="upw-sc-picker-tools fw-pull-right">' +
					'<a class="upw-sc-picker-btn upw-sc-picker-library" href="#" role="button">' +
						'<i class="dashicons dashicons-screenoptions"></i>' +
						'<span>' + escapeHtml( t( 'library', 'Shortcodes Library' ) ) + '</span>' +
					'</a>' +
				'</div>'
			);

			$wrap.find( '.upw-sc-picker-library' ).on( 'click', function ( ev ) {
				ev.preventDefault();
				$types = $wrap.closest( '.builder-items-types' );
				openModal();
			} );

			$headerTools.removeClass( 'fw-hidden' ).append( $wrap );
			syncTabs();
		}, 0 );
	} );

} )( jQuery, fwEvents, typeof upwScPicker !== 'undefined' ? upwScPicker : null );
