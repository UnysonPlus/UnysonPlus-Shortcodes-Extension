/**
 * Page-builder picker curation — editor UI.
 *
 * The server hides the non-essential element tiles with a `<style id="upw-sc-picker-hide">`
 * block gated by the body class `upw-sc-picker-curated` (so there is no flash of
 * the full grid, and hiding still works if this script never loads). This script
 * adds a single control to the builder header toolbar:
 *
 *   - a "Shortcodes Library" button that opens an in-editor modal. The modal is a
 *     master-detail browser: a grid of the non-essential elements (grouped by
 *     their picker tab) on the right, and a detail panel on the left that shows
 *     the selected element's name, category, what it does, and the ACTIVATE
 *     control. Activating an element adds it to the builder picker — it appears
 *     at once in its own tab (its tile is already in the DOM, just hidden) — and
 *     the choice is persisted site-wide. Activated elements can be removed again.
 *     Elements not installed yet are offered as a DOWNLOAD first; once downloaded
 *     they gain the Activate control (a reload brings their new tile in).
 *
 * Nothing is un-registered, so existing content keeps rendering; curation only
 * trims which tiles the "add element" grid shows.
 */
( function ( $, fwe, cfg ) {
	'use strict';

	if ( ! cfg ) { return; }

	var l10n    = cfg.l10n || {};
	var hidden  = ( cfg.hidden || [] ).slice();   // live: tags whose tiles are hidden now
	var entries = cfg.entries || [];              // [{ tag, title, tab, description, activated }]
	var lib     = cfg.library || {};              // { ajaxUrl, nonce, items: [ … ] } — downloadable catalog

	function t( key, fallback ) { return l10n[ key ] || fallback; }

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
			if ( tag ) {
				sels.push( 'body.upw-sc-picker-curated .builder-item-type:has(.fw-page-builder-thumb-shortcode--' + tag + ')' );
			}
		}
		return sels.length ? ( sels.join( ',\n' ) + ' { display: none !important; }\n' ) : '';
	}

	function rebuildHide() {
		var el = document.getElementById( 'upw-sc-picker-hide' );
		if ( el ) { el.textContent = hideCss( hidden ); }
	}

	function hide( tag ) { if ( hidden.indexOf( tag ) === -1 ) { hidden.push( tag ); } rebuildHide(); }
	function show( tag ) { var i = hidden.indexOf( tag ); if ( i !== -1 ) { hidden.splice( i, 1 ); } rebuildHide(); }
	function isActive( tag ) { return hidden.indexOf( tag ) === -1; }

	/** Persist an activate (1) / deactivate (0) choice. */
	function persistActivate( tag, active ) {
		if ( ! cfg.ajaxUrl || ! cfg.activateNonce ) { return $.Deferred().resolve().promise(); }
		return $.post( cfg.ajaxUrl, {
			action: 'upw_sc_picker_activate',
			nonce:  cfg.activateNonce,
			tag:    tag,
			active: active ? 1 : 0
		} );
	}

	/* ---------------------------------------------------------------------- *
	 * The builder palette: find the (CSS-hidden) tile for an element, to reuse
	 * its icon in the modal.
	 * ---------------------------------------------------------------------- */

	function iconHtmlFor( tag ) {
		var tile = null;
		$( '.builder-items-types' ).find( '.builder-item-type' ).each( function () {
			if ( ( $( this ).find( '.item-data' ).attr( 'data-shortcode' ) || '' ) === tag ) { tile = this; return false; }
		} );
		if ( ! tile ) { return '<i class="dashicons dashicons-screenoptions"></i>'; }
		var $icon = $( tile ).find( '.inner' ).first().children().not( 'p' ).not( '.item-data' ).first();
		return $icon.length ? ( $icon.prop( 'outerHTML' ) || '' ) : '<i class="dashicons dashicons-screenoptions"></i>';
	}

	function catalogIcon( item ) {
		return item.thumb_url ? ( '<img src="' + escapeHtml( item.thumb_url ) + '" alt="" />' ) : '<i class="dashicons dashicons-admin-plugins"></i>';
	}

	/* ---------------------------------------------------------------------- *
	 * The modal.
	 * ---------------------------------------------------------------------- */

	var $overlay = null;
	var $detail  = null;
	var cardByKey = {};       // key -> $card (to refresh the activated badge)
	var selectedKey = null;

	function closeModal() {
		if ( $overlay ) {
			$overlay.remove();
			$overlay = null; $detail = null; cardByKey = {}; selectedKey = null;
			$( document ).off( 'keydown.upwScl' );
		}
	}

	function keyOf( item ) { return item.kind === 'element' ? ( 'el:' + item.tag ) : ( 'cat:' + item.slug ); }

	function refreshBadge( item ) {
		var $card = cardByKey[ keyOf( item ) ];
		if ( $card ) { $card.toggleClass( 'is-active', item.kind === 'element' && isActive( item.tag ) ); }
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
		if ( item.kind === 'element' ) {
			// Used anywhere on the site: always in the picker and cannot be removed,
			// so an element the site already uses can never go missing.
			if ( item.used ) {
				$act.empty().append(
					'<span class="upw-scl-state"><i class="dashicons dashicons-yes-alt"></i>' + escapeHtml( t( 'inUse', 'In use on your site' ) ) + '</span>'
				);
				return;
			}
			var drawEl = function () {
				$act.empty();
				if ( isActive( item.tag ) ) {
					$act.append(
						'<span class="upw-scl-state"><i class="dashicons dashicons-yes-alt"></i>' + escapeHtml( t( 'activated', 'Activated' ) ) + '</span>' +
						'<button type="button" class="upw-scl-btn upw-scl-btn--danger">' + escapeHtml( t( 'deactivate', 'Remove' ) ) + '</button>'
					);
					$act.find( 'button' ).on( 'click', function () {
						hide( item.tag ); persistActivate( item.tag, 0 ); refreshBadge( item ); drawEl();
					} );
				} else {
					$act.append( '<button type="button" class="upw-scl-btn">' + escapeHtml( t( 'activate', 'Activate' ) ) + '</button>' );
					$act.find( 'button' ).on( 'click', function () {
						show( item.tag ); persistActivate( item.tag, 1 ); refreshBadge( item ); drawEl();
					} );
				}
			};
			drawEl();
			return;
		}

		// Catalog item: Download first, then Activate (needs a reload to bring the tile in).
		var drawActivate = function () {
			$act.empty().append( '<button type="button" class="upw-scl-btn">' + escapeHtml( t( 'activate', 'Activate' ) ) + '</button>' );
			$act.find( 'button' ).on( 'click', function () {
				$( this ).prop( 'disabled', true ).text( t( 'activating', 'Activating…' ) );
				persistActivate( item.tag, 1 ).always( function () { window.location.reload(); } );
			} );
		};
		var drawDownload = function () {
			$act.empty().append( '<button type="button" class="upw-scl-btn">' + escapeHtml( t( 'download', 'Download' ) ) + '</button>' );
			$act.find( 'button' ).on( 'click', function () {
				var $b = $( this );
				if ( ! lib.ajaxUrl || ! lib.nonce ) { return; }
				$b.prop( 'disabled', true ).text( t( 'downloading', 'Downloading…' ) );
				$.post( lib.ajaxUrl, {
					action: 'upw_sc_lib_manage', nonce: lib.nonce, sc_action: 'install', slug: item.slug
				} ).done( function ( res ) {
					if ( res && res.success ) { drawActivate(); }
					else { $b.prop( 'disabled', false ).text( t( 'download', 'Download' ) ); window.alert( ( res && res.data && res.data.message ) || t( 'failed', 'Something went wrong. Please try again.' ) ); }
				} ).fail( function () {
					$b.prop( 'disabled', false ).text( t( 'download', 'Download' ) ); window.alert( t( 'failed', 'Something went wrong. Please try again.' ) );
				} );
			} );
		};
		drawDownload();
	}

	// The element's live demo page on demos.unysonplus.com, when it has one.
	function demoUrlFor( item ) {
		var map = cfg.demos || {};
		var key = item.tag || String( item.slug || '' ).replace( /-/g, '_' );
		return map[ key ] ? 'https://demos.unysonplus.com/' + map[ key ] + '/' : '';
	}

	function renderDetail( item ) {
		var iconHtml  = item.kind === 'element' ? iconHtmlFor( item.tag ) : catalogIcon( item );
		var pill      = item.kind === 'element' ? ( item.tab || '' ) : t( 'availableToInstall', 'Download more' );
		var pillClass = item.kind === 'element' ? '' : ' upw-scl-d-pill--dl';

		var $d = $(
			'<div class="upw-scl-d-head">' +
				'<span class="upw-scl-d-icon">' + iconHtml + '</span>' +
				'<div><h3 class="upw-scl-d-title">' + escapeHtml( item.title || item.tag || item.slug ) + '</h3>' +
					( pill ? '<span class="upw-scl-d-pill' + pillClass + '">' + escapeHtml( pill ) + '</span>' : '' ) +
				'</div>' +
			'</div>' +
			( item.description ? '<p class="upw-scl-d-desc">' + escapeHtml( item.description ) + '</p>' : '' ) +
			'<div class="upw-scl-d-act"></div>' +
			( demoUrlFor( item ) ? '<a class="upw-scl-d-demo" href="' + escapeHtml( demoUrlFor( item ) ) + '" target="_blank" rel="noopener">' + escapeHtml( t( 'viewDemo', 'See it in action on the demo site' ) ) + ' <span aria-hidden="true">&#8599;</span></a>' : '' )
		);
		$detail.empty().append( $d );
		renderAction( item, $detail.find( '.upw-scl-d-act' ) );
	}

	function selectItem( item, $card ) {
		selectedKey = keyOf( item );
		$detail.closest( '.upw-scl-modal' ).find( '.upw-scl-card' ).removeClass( 'is-selected' );
		if ( $card ) { $card.addClass( 'is-selected' ); }
		renderDetail( item );
	}

	/* ----- the browse grid ----- */

	function card( item ) {
		var icon = item.kind === 'element' ? iconHtmlFor( item.tag ) : catalogIcon( item );
		var $card = $(
			'<button type="button" class="upw-scl-card' + ( item.kind === 'element' && isActive( item.tag ) ? ' is-active' : '' ) + '">' +
				'<span class="upw-scl-card__badge"><i class="dashicons dashicons-yes-alt"></i></span>' +
				'<span class="upw-scl-card__icon">' + icon + '</span>' +
				'<span class="upw-scl-card__title">' + escapeHtml( item.title || item.tag || item.slug ) + '</span>' +
			'</button>'
		);
		$card.attr( 'data-search', ( ( item.title || '' ) + ' ' + ( item.description || '' ) + ' ' + ( item.tag || item.slug || '' ) ).toLowerCase() );
		$card.on( 'click', function () { selectItem( item, $card ); } );
		cardByKey[ keyOf( item ) ] = $card;
		return $card;
	}

	function tabBlock( title, $cards ) {
		var $block = $( '<section class="upw-scl-tab"></section>' );
		$block.append( '<h3 class="upw-scl-tab__title">' + escapeHtml( title ) + '</h3>' );
		var $grid = $( '<div class="upw-scl-grid"></div>' );
		$.each( $cards, function ( i, $c ) { $grid.append( $c ); } );
		$block.append( $grid );
		return $block;
	}

	function openModal() {
		if ( $overlay ) { return; }

		$overlay = $( '<div class="upw-scl-overlay"></div>' );
		var $modal = $(
			'<div class="upw-scl-modal" role="dialog" aria-modal="true" aria-label="' + escapeHtml( t( 'library', 'Shortcodes Library' ) ) + '">' +
				'<div class="upw-scl-head">' +
					'<h2>' + escapeHtml( t( 'library', 'Shortcodes Library' ) ) + '</h2>' +
					'<button type="button" class="upw-scl-close" aria-label="' + escapeHtml( t( 'close', 'Close' ) ) + '">&times;</button>' +
				'</div>' +
				'<div class="upw-scl-layout">' +
					'<div class="upw-scl-browse">' +
						'<div class="upw-scl-search"><input type="search" placeholder="' + escapeHtml( t( 'search', 'Search elements…' ) ) + '" /></div>' +
						'<div class="upw-scl-body"></div>' +
					'</div>' +
					'<aside class="upw-scl-detail"></aside>' +
				'</div>' +
			'</div>'
		);

		$detail = $modal.find( '.upw-scl-detail' );
		var $body = $modal.find( '.upw-scl-body' );
		var firstItem = null, $firstCard = null;

		// Installed non-essential elements, grouped by their picker tab (server order).
		if ( entries.length ) {
			var order = [], groups = {};
			$.each( entries, function ( i, en ) {
				var item = { kind: 'element', tag: en.tag, title: en.title, tab: en.tab, description: en.description, used: !!en.used };
				var tab  = en.tab || 'Other';
				if ( ! groups[ tab ] ) { groups[ tab ] = []; order.push( tab ); }
				var $c = card( item );
				groups[ tab ].push( $c );
				if ( ! firstItem ) { firstItem = item; $firstCard = $c; }
			} );
			$.each( order, function ( i, tab ) { $body.append( tabBlock( tab, groups[ tab ] ) ); } );
		} else {
			$body.append( '<p class="upw-scl-empty">' + escapeHtml( t( 'noneToManage', 'Every element is already in the picker.' ) ) + '</p>' );
		}

		// Downloadable catalog items that are not installed yet.
		var catalog = $.grep( lib.items || [], function ( it ) { return it.state !== 'installed'; } );
		if ( catalog.length ) {
			var $dl = $.map( catalog, function ( it ) {
				var item = { kind: 'catalog', slug: it.slug, tag: String( it.slug || '' ).replace( /-/g, '_' ), title: it.title, description: it.description, thumb_url: it.thumb_url, state: it.state };
				var $c = card( item );
				if ( ! firstItem ) { firstItem = item; $firstCard = $c; }
				return $c;
			} );
			$body.append( tabBlock( t( 'availableToInstall', 'Download more' ), $dl ) );
		}

		// Start with the first element shown in the detail panel.
		if ( firstItem ) { selectItem( firstItem, $firstCard ); } else { renderDetailEmpty(); }

		// Search filters cards across all blocks.
		$modal.find( '.upw-scl-search input' ).on( 'input', function () {
			var q = $.trim( this.value ).toLowerCase();
			$body.find( '.upw-scl-tab' ).each( function () {
				var $tab = $( this ), anyVisible = false;
				$tab.find( '.upw-scl-card' ).each( function () {
					var vis = q === '' || ( $( this ).attr( 'data-search' ) || '' ).indexOf( q ) !== -1;
					$( this ).toggle( vis );
					if ( vis ) { anyVisible = true; }
				} );
				$tab.toggle( anyVisible );
			} );
		} );

		$modal.find( '.upw-scl-close' ).on( 'click', closeModal );
		$overlay.on( 'click', function ( ev ) { if ( ev.target === $overlay[ 0 ] ) { closeModal(); } } );
		$( document ).on( 'keydown.upwScl', function ( ev ) { if ( ev.key === 'Escape' || ev.keyCode === 27 ) { closeModal(); } } );

		$overlay.append( $modal );
		$( document.body ).append( $overlay );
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
				openModal();
			} );

			$headerTools.removeClass( 'fw-hidden' ).append( $wrap );
		}, 0 );
	} );

} )( jQuery, fwEvents, typeof upwScPicker !== 'undefined' ? upwScPicker : null );
