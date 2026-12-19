<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Page-builder picker curation.
 *
 * The builder registers many elements; a wall of tiles reads as "bloated". This
 * shows a curated ESSENTIALS set in the picker and keeps the rest reachable
 * through the Shortcodes Library. Curation hides tiles only -- a hidden element
 * is still registered, so existing content keeps rendering and stays fully
 * editable, and only the "add element" grid is trimmed.
 *
 * How the hiding works: every element tile already carries the CSS class
 * `fw-page-builder-thumb-shortcode--<tag>` (added in Page_Builder_Item::
 * get_thumbnails). On a builder edit screen we print a <style id="upw-sc-picker-hide">
 * block that hides the non-essential tiles, gated by the body class
 * `upw-sc-picker-curated`. Printing it server-side means no flash of the full
 * grid, and the picker still trims even if the editor JS fails to load.
 *
 * The toolbar "Shortcodes Library" button (picker-curation.js) opens a modal
 * that lists the non-essential elements grouped by their picker tab, each with
 * an ACTIVATE control. Activating one removes it from the hidden set (its tile is
 * already in the DOM, in its own tab, so it simply appears there) and persists
 * that choice site-wide in UPW_SC_PICKER_ACTIVATED_OPTION; the JS rewrites the
 * hide <style> live, so no reload is needed. Deactivating puts it back. Elements
 * not yet installed are offered as a DOWNLOAD first; once downloaded they gain
 * the same Activate control (a reload brings their freshly added tile into the
 * picker). Essentials are always shown and are not listed in the modal.
 *
 * Every site is curated -- new and existing alike. Existing sites are protected
 * by the site-wide "used" safety net: any element used on ANY page / post /
 * template stays in the picker (shown as "In use on your site" in the Library,
 * and cannot be deactivated), so nothing a site already uses can go missing when curation
 * turns on; only genuinely unused elements move to the Library. The element
 * being edited on the current page is kept visible too (per-page safety net).
 *
 * @since Shortcodes 1.16.34
 */

/** The builder-JSON post meta the page-builder stores its tree under. */
if ( ! defined( 'UPW_SC_PB_META' ) ) {
	define( 'UPW_SC_PB_META', 'fw:opt:ext:pb:page-builder:json' );
}

/** The site option that stores the resolved picker mode. */
if ( ! defined( 'UPW_SC_PICKER_MODE_OPTION' ) ) {
	define( 'UPW_SC_PICKER_MODE_OPTION', 'upw_sc_picker_mode' );
}

/**
 * The site option that stores the tags the user has ACTIVATED from the Shortcodes
 * Library -- non-essential elements they chose to add to the picker. Activated
 * tags join the essentials: shown in the picker (in their own tab) and no longer
 * hidden.
 */
if ( ! defined( 'UPW_SC_PICKER_ACTIVATED_OPTION' ) ) {
	define( 'UPW_SC_PICKER_ACTIVATED_OPTION', 'upw_sc_picker_activated' );
}

/**
 * The non-essential element tags the user has activated (added to the picker)
 * from the Shortcodes Library. Sanitised list of tags.
 *
 * @return array list of tags
 */
function upw_sc_picker_activated() {
	$list = get_option( UPW_SC_PICKER_ACTIVATED_OPTION, false );
	if ( false === $list ) {
		// Nothing chosen yet. Once the user activates or deactivates anything, their list is used as is.
		/** Filters the non-essential element tags that start out activated on a site. */
		$list = apply_filters( 'upw_sc_picker_default_activated', array( 'gallery_3d' ) );
	}
	if ( ! is_array( $list ) ) {
		return array();
	}
	$out = array();
	foreach ( $list as $tag ) {
		$tag = preg_replace( '/[^a-z0-9_]/i', '', (string) $tag );
		if ( '' !== $tag ) {
			$out[] = $tag;
		}
	}
	return array_values( array_unique( $out ) );
}

/**
 * The essential element tags shown in the picker by default (underscore form).
 * Dynamic-Content and Header/Footer elements already appear only in their own
 * editing contexts, so they are kept here too and never clutter a page picker.
 *
 * @return array tag => true
 */
function upw_sc_picker_essentials() {
	$slugs = array(
		// Layout / structure
		'container', 'section', 'flexbox', 'bleed_section', 'row', 'column',
		// Content
		'special_heading', 'text_block', 'divider', 'table', 'toc',
		'blockquote', 'notification', 'code_block', 'widget_area',
		// Components
		'button', 'icon_box', 'call_to_action', 'feature_list', 'pricing_table',
		'testimonials', 'team_member', 'social_icons', 'posts', 'steps', 'snippet',
		// Interactive
		'accordion', 'tabs', 'carousel', 'counter', 'modal_popup', 'progress',
		// Media
		'media_image', 'gallery', 'media_video', 'icon', 'image_box',
		'image_content', 'video_popup', 'logo_grid', 'map',
		// Dynamic Content (shown only in their own contexts)
		'featured_image', 'post_title', 'post_content', 'post_excerpt',
		'post_meta', 'post_author', 'post_date', 'post_terms',
		// Header / Footer (shown only in their own contexts)
		'site_logo', 'nav_menu', 'site_search', 'menu_toggle',
	);

	/** Filters the element tags the page-builder picker shows by default. */
	return apply_filters( 'upw_sc_picker_essentials', array_fill_keys( $slugs, true ) );
}

/**
 * Sets of picker tiles the Library manages as ONE entry, under a made-up tag.
 *
 * The Classic Layout tab (Section, Container and the column widths) is the older
 * Bootstrap grid. Those tiles are layout item TYPES, not shortcodes: they are
 * absent from get_builder_data(), carry no shortcode class to hide by, and a
 * saved page stores them as "type":"column" rather than "shortcode":"...". They
 * are also useless apart (a column needs a section), so they come and go
 * together.
 *
 * @return array tag => array( types, title, tab, description, icon )
 */
function upw_sc_picker_groups() {
	return array(
		'classic_layout' => array(
			'types'       => array( 'section', 'container', 'column' ),
			'title'       => __( 'Classic Layout', 'fw' ),
			'tab'         => __( 'Classic Layout', 'fw' ),
			'description' => __( 'The older grid layout: Section, Container and the column widths (1/2, 1/3, 1/4 and so on). Kept for sites built with it. For new pages, use the Section, Flexbox and Grid in Layout Elements instead.', 'fw' ),
			'icon'        => 'dashicons-columns',
		),
	);
}

/**
 * The element tags (and group tags, see upw_sc_picker_groups) a stored builder
 * tree uses. A cheap regex scan, not a tree decode.
 *
 * @param string $json
 * @return array tag => true
 */
function upw_sc_picker_scan_json( $json ) {
	$used = array();

	if ( ! is_string( $json ) || '' === $json ) {
		return $used;
	}

	if ( preg_match_all( '/"shortcode"\s*:\s*"([a-z0-9_]+)"/i', $json, $m ) ) {
		foreach ( $m[1] as $tag ) {
			$used[ strtolower( $tag ) ] = true;
		}
	}

	foreach ( upw_sc_picker_groups() as $tag => $group ) {
		if ( preg_match( '/"type"\s*:\s*"(?:' . implode( '|', $group['types'] ) . ')"/', $json ) ) {
			$used[ $tag ] = true;
		}
	}

	return $used;
}

/**
 * The picker mode: 'curated' (trim to essentials + used + activated) or 'all'
 * (show every element). EVERY site is curated by default -- new and existing
 * alike -- because the site-wide "used" safety net (upw_sc_picker_used_tags_site)
 * keeps anything a site already uses in the picker, so nothing goes missing when
 * the update rolls out; only the genuinely unused elements move to the Library.
 *
 * A site can still opt out of curation entirely through the `upw_sc_picker_mode`
 * filter (return 'all').
 *
 * @return string 'curated'|'all'
 */
function upw_sc_picker_mode() {
	$mode = get_option( UPW_SC_PICKER_MODE_OPTION, false );

	if ( false === $mode ) {
		$mode = 'curated';
		update_option( UPW_SC_PICKER_MODE_OPTION, $mode, true );
	}

	/** Filters the resolved picker mode ('curated'|'all'). */
	return apply_filters( 'upw_sc_picker_mode', $mode );
}

/**
 * Element tags already used on the post currently being edited, so their tiles
 * stay visible even when curated. Cheap: scans the stored builder JSON for the
 * "shortcode":"<tag>" references rather than decoding the whole tree.
 *
 * @return array tag => true
 */
function upw_sc_picker_tags_in_use() {
	$post_id = 0;

	if ( isset( $_GET['post'] ) ) {
		$post_id = (int) $_GET['post'];
	} elseif ( isset( $_POST['post_ID'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$post_id = (int) $_POST['post_ID']; // phpcs:ignore WordPress.Security.NonceVerification
	} elseif ( function_exists( 'get_the_ID' ) && get_the_ID() ) {
		$post_id = (int) get_the_ID();
	}

	if ( ! $post_id ) {
		return array();
	}

	return upw_sc_picker_scan_json( get_post_meta( $post_id, UPW_SC_PB_META, true ) );
}

/**
 * Transient that caches the set of element tags used anywhere on the site.
 * Versioned: a set cached before a new kind of tag was scanned for would hide
 * tiles a site uses until it expired, so bump it when the scan changes.
 */
if ( ! defined( 'UPW_SC_PICKER_USED_TRANSIENT' ) ) {
	define( 'UPW_SC_PICKER_USED_TRANSIENT', 'upw_sc_picker_used_tags_v2' );
}

/**
 * Every element tag used ANYWHERE on the site (any page / post / template whose
 * builder tree references it). These always stay in the picker, so an element a
 * site already uses can never go missing from it -- even after an update turns
 * curation on. Cached (invalidated whenever a post is saved or deleted); a
 * cheap regex over the stored builder JSON, not a full tree decode.
 *
 * @return array tag => true
 */
function upw_sc_picker_used_tags_site() {
	$cached = get_transient( UPW_SC_PICKER_USED_TRANSIENT );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	global $wpdb;
	$rows = $wpdb->get_col( $wpdb->prepare(
		"SELECT pm.meta_value
		 FROM {$wpdb->postmeta} pm
		 JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = %s
		   AND pm.meta_value NOT IN ('', '[]', '[ ]', 'null')
		   AND LENGTH( pm.meta_value ) > 2
		   AND p.post_type <> 'revision'
		   AND p.post_status NOT IN ( 'auto-draft', 'trash' )",
		UPW_SC_PB_META
	) );

	$used = array();
	foreach ( (array) $rows as $json ) {
		$used += upw_sc_picker_scan_json( $json );
	}

	set_transient( UPW_SC_PICKER_USED_TRANSIENT, $used, 12 * HOUR_IN_SECONDS );
	return $used;
}

// Rebuild the site-wide used set whenever builder content could have changed.
add_action( 'save_post', function ( $post_id ) {
	if ( function_exists( 'wp_is_post_revision' ) && wp_is_post_revision( $post_id ) ) {
		return;
	}
	delete_transient( UPW_SC_PICKER_USED_TRANSIENT );
} );
add_action( 'deleted_post', function () {
	delete_transient( UPW_SC_PICKER_USED_TRANSIENT );
} );
// Imports and API edits write the builder meta directly, without a post save.
foreach ( array( 'added_post_meta', 'updated_post_meta' ) as $upw_sc_hook ) {
	add_action( $upw_sc_hook, function ( $meta_id, $post_id, $meta_key ) {
		if ( UPW_SC_PB_META === $meta_key ) {
			delete_transient( UPW_SC_PICKER_USED_TRANSIENT );
		}
	}, 10, 3 );
}
unset( $upw_sc_hook );

/**
 * The element tags whose tiles are hidden in the curated picker: every builder
 * element that is not an essential, not activated, and not used anywhere on the
 * site (nor on the page being edited). Independent of the current mode -- the
 * body class decides whether the hide <style> is active.
 *
 * @return array list of tags
 */
function upw_sc_picker_hidden_tags() {
	if ( ! function_exists( 'fw_ext' ) || ! fw_ext( 'shortcodes' ) ) {
		return array();
	}

	$all  = array_merge(
		array_keys( fw_ext( 'shortcodes' )->get_builder_data() ),
		array_keys( upw_sc_picker_groups() )
	);
	$keep = upw_sc_picker_essentials()
		+ array_fill_keys( upw_sc_picker_activated(), true )
		+ upw_sc_picker_used_tags_site()
		+ upw_sc_picker_tags_in_use();

	return array_values( array_filter( $all, function ( $tag ) use ( $keep ) {
		return ! isset( $keep[ $tag ] );
	} ) );
}

/**
 * Every non-essential builder element, for the Shortcodes Library modal: each
 * one's tag, its title, the picker TAB it belongs to (so the modal can group
 * them the way the picker's own tab list does), and whether the user has
 * activated it. Essentials are omitted -- they are always in the picker and are
 * not managed here.
 *
 * @return array list of array( tag, title, tab, description, icon, group, activated, used, slug ); slug is set on a downloaded element
 */
function upw_sc_picker_library_entries() {
	if ( ! function_exists( 'fw_ext' ) || ! fw_ext( 'shortcodes' ) ) {
		return array();
	}

	$data       = fw_ext( 'shortcodes' )->get_builder_data();
	$essentials = upw_sc_picker_essentials();
	$activated  = array_fill_keys( upw_sc_picker_activated(), true );
	$used       = upw_sc_picker_used_tags_site();

	// Elements that came from the online library, and so can be deleted again.
	$downloaded = array();
	if ( function_exists( 'upw_sc_lib_items' ) ) {
		foreach ( upw_sc_lib_items() as $it ) {
			if ( 'available' !== $it['state'] && empty( $it['in_theme'] ) ) {
				$downloaded[ str_replace( '-', '_', $it['slug'] ) ] = $it['slug'];
			}
		}
	}

	$entries = array();
	foreach ( $data as $tag => $item ) {
		if ( isset( $essentials[ $tag ] ) ) {
			continue;
		}
		$tab = isset( $item['tab'] ) ? (string) $item['tab'] : '';
		if ( '' === $tab || '~' === $tab ) {
			$tab = __( 'Other', 'fw' );
		}
		$entries[] = array(
			'tag'         => $tag,
			'title'       => isset( $item['title'] ) && '' !== $item['title'] ? (string) $item['title'] : $tag,
			'tab'         => $tab,
			'description' => isset( $item['description'] ) ? (string) $item['description'] : '',
			'first'       => ! empty( $item['first_in_tab'] ),
			'activated'   => isset( $activated[ $tag ] ),
			'used'        => isset( $used[ $tag ] ),
			'slug'        => isset( $downloaded[ $tag ] ) ? $downloaded[ $tag ] : '',
		);
	}

	usort( $entries, function ( $a, $b ) {
		$t = strcasecmp( $a['tab'], $b['tab'] );
		if ( 0 !== $t ) {
			return $t;
		}
		if ( $a['first'] !== $b['first'] ) {
			return $a['first'] ? -1 : 1;
		}
		return strcasecmp( $a['title'], $b['title'] );
	} );

	// Last, below the elements: the groups hold the older way of doing things.
	foreach ( upw_sc_picker_groups() as $tag => $group ) {
		$entries[] = array(
			'tag'         => $tag,
			'title'       => $group['title'],
			'tab'         => $group['tab'],
			'description' => $group['description'],
			'icon'        => $group['icon'],
			'group'       => true,
			'activated'   => isset( $activated[ $tag ] ),
			'used'        => isset( $used[ $tag ] ),
		);
	}

	return $entries;
}

/**
 * Build the CSS that hides the given tags' picker tiles. One rule per tag, gated
 * by body.upw-sc-picker-curated. The editor JS rebuilds the same string when an
 * element is activated / deactivated, so keep the selector shape in sync with
 * picker-curation.js (`hideCss`).
 *
 * @param array $tags
 * @return string
 */
function upw_sc_picker_hide_css( $tags ) {
	$selectors = array();
	$groups    = upw_sc_picker_groups();
	foreach ( (array) $tags as $tag ) {
		// A group hides by layout item type, and only in the page builder: the
		// form builder has a "section" item of its own.
		if ( isset( $groups[ $tag ] ) ) {
			foreach ( $groups[ $tag ]['types'] as $type ) {
				$selectors[] = 'body.upw-sc-picker-curated [data-builder-option-type="page-builder"] > .builder-items-types .builder-item-type[data-builder-item-type="' . $type . '"]';
			}
			continue;
		}
		// Tags are [a-z0-9_]; safe as a CSS class fragment without escaping.
		$tag = preg_replace( '/[^a-z0-9_]/i', '', (string) $tag );
		if ( '' === $tag ) {
			continue;
		}
		$selectors[] = 'body.upw-sc-picker-curated .builder-item-type:has(.fw-page-builder-thumb-shortcode--' . $tag . ')';
	}
	return $selectors ? ( implode( ",\n", $selectors ) . " { display: none !important; }\n" ) : '';
}

/**
 * True on a post add/edit screen, where the page-builder palette can appear.
 *
 * @return bool
 */
function upw_sc_is_builder_edit_screen() {
	if ( ! is_admin() || ! function_exists( 'get_current_screen' ) ) {
		return false;
	}
	$screen = get_current_screen();
	return $screen && 'post' === $screen->base;
}

/**
 * The Shortcodes Library admin URL (the Library tab of the Shortcodes settings
 * page), where the elements kept out of the picker can be installed.
 *
 * @return string
 */
function upw_sc_picker_library_url() {
	$url = admin_url( 'admin.php?page=fw-shortcodes' );
	if ( function_exists( 'menu_page_url' ) ) {
		$maybe = menu_page_url( 'fw-shortcodes', false );
		if ( $maybe ) {
			$url = $maybe;
		}
	}
	return $url . '#library';
}

/**
 * Add the gate class so the hide <style> takes effect, only when the site is in
 * curated mode.
 */
add_filter( 'admin_body_class', function ( $classes ) {
	if ( upw_sc_is_builder_edit_screen() && 'curated' === upw_sc_picker_mode() ) {
		$classes .= ' upw-sc-picker-curated';
	}
	return $classes;
} );

/**
 * Print the hide <style> (and the small toolbar-button style) on builder edit
 * screens. Gated by body.upw-sc-picker-curated, and always printed so the
 * toggle can switch modes without a reload.
 */
add_action( 'admin_head', function () {
	if ( ! upw_sc_is_builder_edit_screen() ) {
		return;
	}

	// The hide rules live in their OWN <style> so the editor JS can rewrite them
	// live when an element is activated / deactivated (one line per hidden tag).
	echo '<style id="upw-sc-picker-hide">' . "\n";
	echo upw_sc_picker_hide_css( upw_sc_picker_hidden_tags() );
	echo "</style>\n";

	echo "<style id=\"upw-sc-picker-ui\">\n";

	// Toolbar control (the Library button), styled to sit beside Insert Section.
	echo '.upw-sc-picker-tools { display: inline-flex; gap: 4px; align-items: center; }';
	echo '.upw-sc-picker-btn { display: inline-flex; align-items: center; gap: 3px; cursor: pointer; text-decoration: none; padding: 0; line-height: 17px; color: #2271b1; }';
	echo '.upw-sc-picker-btn:hover { color: #135e96; text-decoration: underline; }';
	echo '.upw-sc-picker-btn .dashicons { font-size: 16px; width: 16px; height: 16px; line-height: 16px; }';

	// The Shortcodes Library modal (master-detail: a detail panel on the left,
	// the browsable element grid on the right).
	echo '.upw-scl-overlay { position: fixed; inset: 0; z-index: 100100; background: rgba(0,0,0,.55); display: flex; align-items: center; justify-content: center; padding: 24px; }';
	echo '.upw-scl-modal { background: #fff; border-radius: 6px; width: 1040px; max-width: 100%; height: 86vh; max-height: 760px; display: flex; flex-direction: column; box-shadow: 0 10px 40px rgba(0,0,0,.3); overflow: hidden; }';
	echo '.upw-scl-head { display: flex; align-items: center; justify-content: space-between; padding: 14px 18px; border-bottom: 1px solid #e2e4e7; flex: 0 0 auto; }';
	echo '.upw-scl-head h2 { margin: 0; font-size: 16px; line-height: 1.2; }';
	echo '.upw-scl-close { background: none; border: 0; font-size: 26px; line-height: 1; cursor: pointer; color: #787c82; padding: 0 4px; }';
	echo '.upw-scl-close:hover { color: #1d2327; }';
	echo '.upw-scl-host { display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; }'; // as a tab of the Library window
	echo '.upw-scl-layout { display: flex; flex: 1 1 auto; min-height: 0; }';

	// Right: the detail panel.
	echo '.upw-scl-detail { flex: 0 0 380px; width: 380px; border-left: 1px solid #e2e4e7; padding: 22px; overflow-y: auto; background: #fbfbfc; }';
	echo '.upw-scl-d-empty { color: #787c82; text-align: center; margin-top: 60px; }';
	echo '.upw-scl-d-empty .dashicons { font-size: 42px; width: 42px; height: 42px; color: #c3c4c7; margin-bottom: 10px; }';
	echo '.upw-scl-d-head { display: flex; align-items: center; gap: 12px; }';
	echo '.upw-scl-d-icon { width: 40px; height: 40px; flex: 0 0 40px; display: flex; align-items: center; justify-content: center; border: 1px solid #e2e4e7; border-radius: 8px; background: #fff; }';
	echo '.upw-scl-d-icon svg, .upw-scl-d-icon img { width: 16px; height: 16px; }';
	echo '.upw-scl-d-icon .dashicons { font-size: 18px; width: 18px; height: 18px; color: #a7aaad; }';
	echo '.upw-scl-d-title { font-size: 17px; font-weight: 700; color: #1d2327; margin: 0 0 4px; line-height: 1.2; }';
	echo '.upw-scl-d-pill { display: inline-block; font-size: 11px; font-weight: 600; color: #3858a6; background: #eef2fb; border-radius: 999px; padding: 2px 9px; }';
	echo '.upw-scl-d-pill--dl { color: #8a5a00; background: #fdf3e2; }';
	echo '.upw-scl-d-demo { display: inline-block; margin-top: 14px; font-size: 13px; color: #2271b1; text-decoration: none; }';
	echo '.upw-scl-d-demo:hover { color: #135e96; text-decoration: underline; }';
	echo '.upw-scl-d-desc { margin: 16px 0 0; font-size: 13px; line-height: 1.6; color: #3c434a; }';
	echo '.upw-scl-d-hint { flex-basis: 100%; margin: 0; font-size: 12px; color: #646970; }';
	echo '.upw-scl-d-act { margin-top: 18px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }';

	// Left: the browse column (search + grid).
	echo '.upw-scl-browse { flex: 1 1 auto; min-width: 0; display: flex; flex-direction: column; }';
	echo '.upw-scl-search { padding: 14px 18px 0; flex: 0 0 auto; }';
	echo '.upw-scl-search input { width: 100%; }';
	echo '.upw-scl-body { padding: 4px 18px 18px; overflow-y: auto; flex: 1 1 auto; }';
	echo '.upw-scl-empty { color: #787c82; font-style: italic; margin: 14px 0 0; }';
	echo '.upw-scl-tab { margin-top: 16px; }';
	echo '.upw-scl-tab__title { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #646970; margin: 0 0 8px; font-weight: 700; }';
	echo '.upw-scl-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px; }';
	echo '.upw-scl-tab__head { display: flex; align-items: baseline; gap: 10px; margin: 0 0 8px; }';
	echo '.upw-scl-tab__head .upw-scl-tab__title { margin: 0; }';
	echo '.upw-scl-link { background: none; border: 0; padding: 0; font-size: 12px; color: #2271b1; cursor: pointer; }';
	echo '.upw-scl-link:hover { color: #135e96; text-decoration: underline; }';
	echo '.upw-scl-link[disabled] { color: #8c8f94; cursor: default; text-decoration: none; }';
	echo '.upw-scl-card { position: relative; border: 1px solid #e2e4e7; border-radius: 5px; background: #fff; }';
	echo '.upw-scl-card__main { display: flex; flex-direction: column; align-items: center; text-align: center; gap: 6px; width: 100%; height: 100%; padding: 14px 10px; border: 0; border-radius: 5px; background: none; cursor: pointer; font: inherit; }';
	echo '.upw-scl-card:hover { border-color: #b4c6e0; }';
	echo '.upw-scl-card.is-active { background: #f3fcf5; }';
	echo '.upw-scl-card.is-checked { background: #f0f6fc; border-color: #72aee6; }';
	echo '.upw-scl-card.is-selected { border-color: #2271b1; box-shadow: 0 0 0 1px #2271b1; }';
	echo '.upw-scl-card__check { position: absolute; top: 0; left: 0; padding: 7px; line-height: 0; cursor: pointer; }';
	echo '.upw-scl-card__check input { margin: 0 !important; }';
	echo '.upw-scl-card__badge { position: absolute; top: 6px; right: 6px; color: #00a32a; display: none; pointer-events: none; }';
	echo '.upw-scl-card.is-active .upw-scl-card__badge { display: block; }';
	echo '.upw-scl-card__badge .dashicons { font-size: 16px; width: 16px; height: 16px; }';
	echo '.upw-scl-intro { margin: 0; padding: 12px 18px 0; color: #646970; font-size: 13px; }';

	// The bulk bar under the grid.
	echo '.upw-scl-bar { flex: 0 0 auto; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 10px 18px; border-top: 1px solid #e2e4e7; background: #f6f7f7; font-size: 13px; }';
	echo '.upw-scl-bar label { display: inline-flex; align-items: center; gap: 6px; }';
	echo '.upw-scl-bar input[type=checkbox] { margin: 0; }';
	echo '.upw-scl-bar .upw-scl-reset { margin-left: auto; }';
	echo '.upw-scl-msg { flex: 0 0 auto; display: flex; align-items: center; gap: 10px; padding: 9px 18px; font-size: 13px; background: #edfaef; color: #005c12; border-top: 1px solid #b8e6bf; }';
	echo '.upw-scl-msg.is-error { background: #fcf0f1; color: #8a1f1f; border-color: #f2c3c5; }';
	echo '.upw-scl-card__icon { width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; }';
	echo '.upw-scl-card__icon svg, .upw-scl-card__icon img { width: 16px; height: 16px; }'; // the size they have in the builder's tabs: they are drawn for 16px and look like pixel art any larger
	echo '.upw-scl-card__icon .dashicons { font-size: 18px; width: 18px; height: 18px; color: #a7aaad; }';
	echo '.upw-scl-card__title { font-size: 12px; font-weight: 600; color: #1d2327; line-height: 1.3; }';

	// The mark on an element that is not on this site yet.
	echo '.upw-scl-card__dl { position: absolute; top: 8px; right: 8px; line-height: 0; pointer-events: none; }';
	echo '.upw-scl-card.is-active .upw-scl-card__dl { display: none; }';
	echo '.upw-scl-card__dl svg { width: 14px; height: 14px; fill: #646970; }';

	// The moving preview in the detail panel.
	echo '.upw-scl-d-media { margin: -22px -22px 18px; aspect-ratio: 16 / 10; background: #f0f0f1; }';
	echo '.upw-scl-d-video { display: block; width: 100%; height: 100%; object-fit: cover; }';
	echo '.upw-scl-v { margin-top: 22px; }';
	echo '.upw-scl-v h4 { margin: 0 0 6px; font-size: 13px; color: #1d2327; }';
	echo '.upw-scl-v-item { border-top: 1px solid #e2e4e7; }';
	echo '.upw-scl-v-name { display: flex; align-items: center; gap: 10px; width: 100%; padding: 8px 0; border: 0; background: none; font: inherit; font-size: 13px; font-weight: 600; color: #2271b1; text-align: left; cursor: pointer; }';
	echo '.upw-scl-v-item.is-open .upw-scl-v-name { color: #1d2327; }';
	echo '.upw-scl-v-name img { width: 56px; height: 35px; object-fit: cover; border-radius: 3px; }';
	echo '.upw-scl-v-more { padding-bottom: 14px; }';
	echo '.upw-scl-v-more p { margin: 0 0 10px; font-size: 13px; line-height: 1.55; color: #3c434a; }';
	echo '.upw-scl-v-more dl { display: grid; grid-template-columns: auto 1fr; gap: 4px 12px; margin: 0 0 12px; font-size: 12px; line-height: 1.45; }';
	echo '.upw-scl-v-more dt { font-weight: 600; color: #1d2327; } .upw-scl-v-more dd { margin: 0; color: #50575e; }';
	echo '.upw-scl-v-more .upw-scl-v-needs { font-size: 12px; font-weight: 600; color: #8a5a00; }';
	echo '.upw-scl-v-act { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; font-size: 13px; }';

	// Buttons (used in the detail panel).
	echo '.upw-scl-btn { cursor: pointer; border-radius: 3px; border: 1px solid #2271b1; background: #2271b1; color: #fff; font-size: 13px; line-height: 1; padding: 9px 16px; }';
	echo '.upw-scl-btn:hover { background: #135e96; border-color: #135e96; }';
	echo '.upw-scl-btn[disabled] { opacity: .6; cursor: default; }';
	echo '.upw-scl-btn--ghost { background: #fff; color: #2271b1; }';
	echo '.upw-scl-btn--ghost:hover { background: #f0f6fc; color: #135e96; }';
	echo '.upw-scl-btn--danger { background: transparent; color: #b32d2e; border-color: transparent; padding: 9px 6px; }';
	echo '.upw-scl-btn--danger:hover { color: #8a1f1f; background: transparent; }';
	echo '.upw-scl-state { font-size: 13px; color: #00a32a; font-weight: 600; display: inline-flex; align-items: center; gap: 3px; }';
	echo '.upw-scl-state .dashicons { font-size: 18px; width: 18px; height: 18px; }';
	echo "\n</style>\n";
} );

/**
 * Enqueue the picker toolbar script when the builder's simple item type loads
 * its static assets (so it is present exactly where the builder is), and hand
 * it the mode, the Library URL and the AJAX nonce.
 */
add_action( 'fw:ext:page-builder:item-type:simple:enqueue_static', function () {
	$ext = function_exists( 'fw_ext' ) ? fw_ext( 'shortcodes' ) : null;
	if ( ! $ext ) {
		return;
	}

	$src = function_exists( 'fw_min_uri' )
		? fw_min_uri( $ext->get_uri( '/static/js/picker-curation.js' ) )
		: $ext->get_uri( '/static/js/picker-curation.js' );

	wp_enqueue_script(
		'upw-sc-picker-curation',
		$src,
		array( 'jquery', 'fw-events' ),
		$ext->manifest->get_version(),
		true
	);

	// The Shortcodes Library catalog (installable elements like Instagram Feed,
	// Loan Calculator), so the editor modal can offer them without a round-trip.
	$library = array();
	if ( function_exists( 'upw_sc_lib_installer_payload' ) ) {
		$payload = upw_sc_lib_installer_payload();
		$library = array(
			'ajaxUrl' => $payload['ajaxUrl'],
			'nonce'   => $payload['nonce'],
			'items'   => isset( $payload['items'] ) ? $payload['items'] : array(),
		);
	}

	wp_localize_script( 'upw-sc-picker-curation', 'upwScPicker', array(
		'mode'          => upw_sc_picker_mode(),
		'hidden'        => upw_sc_picker_hidden_tags(),
		'entries'       => upw_sc_picker_library_entries(),
		'groups'        => wp_list_pluck( upw_sc_picker_groups(), 'types' ),
		'library'       => $library,
		'libraryUrl'    => upw_sc_picker_library_url(),
		'demos'         => array_merge( upw_sc_picker_demo_paths(), upw_sc_picker_samples() ),
		'previews'      => upw_sc_picker_previews(),
		'activateNonce' => wp_create_nonce( 'upw_sc_picker_activate' ),
		'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
		'l10n'          => array(
			'library'            => __( 'Shortcodes Library', 'fw' ),
			'tab'                => __( 'Shortcodes', 'fw' ),
			'hint'               => __( 'Choose which elements appear in your element list. Activate the extra ones you want, or insert one straight into the page. Those with a download sign are fetched first.', 'fw' ),
			'noMatch'            => __( 'No elements match.', 'fw' ),
			'toDownload'         => __( 'To download', 'fw' ),
			'intro'              => __( 'Extra elements, kept out of the builder until you want them. Activate one to add it to the element list; those with a download sign are fetched first.', 'fw' ),
			'selectPrompt'       => __( 'Select an element to see what it does and add it to your picker.', 'fw' ),
			'noneToManage'       => __( 'Every element is already in the picker.', 'fw' ),
			'search'             => __( 'Search elements and effects…', 'fw' ),
			'close'              => __( 'Close', 'fw' ),
			'activate'           => __( 'Activate', 'fw' ),
			'activating'         => __( 'Activating…', 'fw' ),
			'removing'           => __( 'Deactivating…', 'fw' ),
			'activated'          => __( 'Activated', 'fw' ),
			'insert'             => __( 'Insert into page', 'fw' ),
			'viewDemo'           => __( 'See it in action on the demo site', 'fw' ),
			'viewSample'         => __( 'See it in action on a sample site', 'fw' ),
			'inUse'              => __( 'In use on your site', 'fw' ),
			'inUseHint'          => __( 'It can be deactivated once no page, draft or template uses it.', 'fw' ),
			'always'             => __( 'Always in your element list', 'fw' ),
			'versions'           => __( 'Ready-made versions', 'fw' ),
			'oneVersion'         => __( 'Ready-made version', 'fw' ),
			/* translators: %d is how many versions. */
			'versionDownload'    => __( 'Download the element first, then add this version.', 'fw' ),
			'deactivate'         => __( 'Deactivate', 'fw' ),
			'delete'             => __( 'Delete', 'fw' ),
			'deleting'           => __( 'Deleting…', 'fw' ),
			/* translators: %s is an element's name. */
			'deleted'            => __( '%s deleted. You can download it again at any time.', 'fw' ),
			/* translators: %s is an element's name. */
			'deleteConfirm'      => __( 'Delete %s? This removes its files from your site. You can download it again later.', 'fw' ),
			/* translators: %s is an element's name. */
			'deleteOnPage'       => __( '%s is on the page you are editing. Take it off the page first.', 'fw' ),
			'inUseHintDelete'    => __( 'It can be deactivated or deleted once no page, draft or template uses it.', 'fw' ),
			'download'           => __( 'Download', 'fw' ),
			'downloading'        => __( 'Downloading…', 'fw' ),
			'reloadToFinish'     => __( 'Save your page, then reload to finish adding the downloaded elements.', 'fw' ),
			'reload'             => __( 'Reload', 'fw' ),
			'failed'             => __( 'Something went wrong. Please try again.', 'fw' ),
			'selectAll'          => __( 'Select all', 'fw' ),
			'deselectAll'        => __( 'Deselect all', 'fw' ),
			/* translators: %s is an element's name. */
			'selectOne'          => __( 'Select %s', 'fw' ),
			/* translators: %d is how many elements. */
			'nSelected'          => __( '%d selected', 'fw' ),
			/* translators: %d is how many elements. */
			'activateN'          => __( 'Activate (%d)', 'fw' ),
			/* translators: %d is how many elements. */
			'removeN'            => __( 'Deactivate (%d)', 'fw' ),
			/* translators: %d is how many elements. */
			'activatedN'         => __( 'Elements activated: %d', 'fw' ),
			/* translators: %d is how many elements. */
			'removedN'           => __( 'Elements deactivated: %d', 'fw' ),
			/* translators: %s is a list of element names. */
			'downloadFailed'     => __( 'Could not download: %s', 'fw' ),
			'reset'              => __( 'Reset to essentials', 'fw' ),
			'resetConfirm'       => __( 'Deactivate every element you activated? Elements used on your site stay, and nothing on your pages changes.', 'fw' ),
		),
	) );
} );

/**
 * Persist an Activate / Deactivate choice from the Shortcodes Library modal:
 * add (or remove) non-essential tags to the user's activated-extras option, so
 * they stay in (or leave) the picker on every later page load. Takes `tags[]`;
 * a whole batch goes in one request, because parallel requests would each read
 * the option, change it and overwrite each other.
 */
add_action( 'wp_ajax_upw_sc_picker_activate', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Not allowed.', 'fw' ) ), 403 );
	}
	check_ajax_referer( 'upw_sc_picker_activate', 'nonce' );

	$raw    = isset( $_POST['tags'] ) ? (array) wp_unslash( $_POST['tags'] ) : array();
	$active = ! empty( $_POST['active'] );

	// An essential is always shown and never managed here; drop it rather than store noise.
	$essentials = upw_sc_picker_essentials();
	$tags       = array();
	foreach ( $raw as $tag ) {
		$tag = is_string( $tag ) ? preg_replace( '/[^a-z0-9_]/i', '', $tag ) : '';
		if ( '' !== $tag && ! isset( $essentials[ $tag ] ) ) {
			$tags[] = $tag;
		}
	}
	if ( ! $tags ) {
		wp_send_json_error( array( 'message' => 'bad tags' ), 400 );
	}

	$list = upw_sc_picker_activated();
	$list = $active ? array_merge( $list, $tags ) : array_diff( $list, $tags );
	$list = array_values( array_unique( $list ) );

	update_option( UPW_SC_PICKER_ACTIVATED_OPTION, $list, true );
	wp_send_json_success( array( 'activated' => $list ) );
} );

/**
 * Where each element's live demo page is on demos.unysonplus.com (path, no
 * slashes), for the "See it in action" link in the Shortcodes Library modal.
 * Only pages that exist are listed; filter 'upw_sc_picker_demo_paths' to change.
 *
 * @return array tag => path
 */
function upw_sc_picker_demo_paths() {
	$map = array();
	foreach ( array( 'section','flexbox','section-classic','bleed-section','masonry-section','container','special-heading','text-block','text-expander','divider','notification','table','toc','code-block','calendar','widget-area','media-image','media-video','gallery','image-box','image-content','before-after','image-hotspots','video-popup','map','icon','accordion','tabs','carousel','countdown','loan-calculator','counter','progress','flip-box','modal-popup','tooltip','timeline','button','call-to-action','icon-box','team-member','testimonials','posts','pricing-table','social-share','nav-menu','site-logo','site-search','social-icons','instagram','menu-toggle','column','blockquote','highlight-text','tag-list','avatar','author-box','business-info','feature-list','post-carousel','star-rating','logo-grid','newsletter','contact-form','audio-player','comparison-table','lottie','scroll-to-top','steps','animated-heading' ) as $slug ) {
		$map[ str_replace( '-', '_', $slug ) ] = 'shortcodes/' . $slug;
	}
	foreach ( array( 'interactive-reveal', 'parallax-scene', 'image-scroll-choreography', 'text-scroll-choreography', 'model-viewer', 'rive', 'studio-scene', 'hover-image-list', 'image-trail', 'particle-effects', 'product-builder', 'shade-picker' ) as $slug ) {
		$map[ str_replace( '-', '_', $slug ) ] = 'animation-engine/' . $slug;
	}
	$map['gallery_3d']     = 'motion-gallery';
	$map['classic_layout'] = 'shortcodes/section-classic';
	return apply_filters( 'upw_sc_picker_demo_paths', $map );
}

/**
 * The live sample each downloadable element names in the Library catalog (its `sample`, a full address).
 *
 * @return array tag => URL
 */
function upw_sc_picker_samples() {
	$map     = array();
	$catalog = function_exists( 'upw_sc_lib_catalog' ) ? upw_sc_lib_catalog() : array();
	foreach ( isset( $catalog['shortcodes'] ) ? (array) $catalog['shortcodes'] : array() as $slug => $it ) {
		$url = is_array( $it ) && ! empty( $it['sample'] ) ? esc_url_raw( $it['sample'], array( 'https' ) ) : '';
		if ( '' !== $url ) {
			$map[ str_replace( '-', '_', $slug ) ] = $url;
		}
	}
	return $map;
}

/**
 * The moving preview of an element that has none on this site: a short clip and its first picture, online, so the
 * plugin stays small. From the Library catalog (`preview` and `preview_poster`, full addresses); else the film of the
 * template its `sample` names. The browser fetches a clip only when its element is opened in the detail panel.
 *
 * @return array tag => array( 'video' => URL, 'poster' => URL )
 */
function upw_sc_picker_previews() {
	$map     = array();
	$catalog = function_exists( 'upw_sc_lib_catalog' ) ? upw_sc_lib_catalog() : array();
	foreach ( isset( $catalog['shortcodes'] ) ? (array) $catalog['shortcodes'] : array() as $slug => $it ) {
		if ( ! is_array( $it ) ) {
			continue;
		}
		$video  = ! empty( $it['preview'] ) ? $it['preview'] : '';
		$poster = ! empty( $it['preview_poster'] ) ? $it['preview_poster'] : '';
		if ( '' === $video && ! empty( $it['sample'] ) && preg_match( '#^https://templates\.unysonplus\.com/([a-z0-9-]+)/#', $it['sample'], $m ) ) {
			$video  = 'https://templates.unysonplus.com/_gallery/' . $m[1] . '/thumb.mp4';
			$poster = 'https://templates.unysonplus.com/_gallery/' . $m[1] . '/phone/thumb-poster.webp';
		}
		$video = esc_url_raw( $video, array( 'https' ) );
		if ( '' !== $video ) {
			$map[ str_replace( '-', '_', $slug ) ] = array( 'video' => $video, 'poster' => esc_url_raw( $poster, array( 'https' ) ) );
		}
	}
	/** Filters the online previews in the Library's Shortcodes tab: tag => array( video, poster ). */
	return apply_filters( 'upw_sc_picker_previews', $map );
}
