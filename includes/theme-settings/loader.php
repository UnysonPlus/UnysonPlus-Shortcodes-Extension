<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Built-in Theme Settings — loader.
 *
 * Surfaces the plugin-owned built-in sections (today: the Component Presets — Color,
 * Typography, Spacing, Buttons, Box/Border, Table) inside Appearance -> Theme
 * Settings, and makes that page available under ANY active theme — even non-Unyson
 * themes that ship no framework-customizations/theme/options/settings.php — by
 * forcing the menu on.
 *
 * Each section's schema lives in its own file in this folder (components-color.php,
 * components-typography.php, …) named like the theme's own option files, and is
 * loaded via upw_ts_get_options() (see helpers.php). New built-in sections (e.g.
 * Miscellaneous features ported from the theme) plug in the same way.
 *
 * Storage is THEME-SCOPED: the framework's standard Theme Settings save writes the
 * injected fields to fw_theme_settings_options:{theme-id}; the read side for presets
 * lives in includes/presets/store.php (unysonplus_preset_store_get). Each theme keeps
 * its own presets; switching themes resets/restores per theme.
 *
 * This replaces the dedicated "Component Presets" admin submenu (retired in
 * class-fw-shortcodes-settings-page.php) and the General -> Colors pointer tab the
 * parent theme used to show.
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/miscellaneous-handlers.php';
require_once __DIR__ . '/settings-export-import.php';
require_once __DIR__ . '/icons.php';

if ( ! function_exists( 'upw_ts_misc_subtabs' ) ) :
	/**
	 * Built-in Miscellaneous sub-tabs (ported from the theme so they work under any
	 * theme). Each is a tab -> box wrapping the feature's schema file. Merged into the
	 * theme's Miscellaneous section by the fw_settings_options filter below.
	 *
	 * @return array tab_id => tab-definition.
	 */
	function upw_ts_misc_subtabs() {
		$defs = array(
			'tab_custom_css'     => array( 'title' => __( 'Custom CSS', 'fw' ),            'file' => 'miscellaneous-custom-css' ),
			'tab_custom_scripts' => array( 'title' => __( 'Custom Scripts', 'fw' ),        'file' => 'miscellaneous-scripts' ),
			'tab_analytics'      => array( 'title' => __( 'Analytics & Tracking', 'fw' ),  'file' => 'miscellaneous-analytics' ),
			'tab_performance'    => array( 'title' => __( 'Performance', 'fw' ),           'file' => 'miscellaneous-performance' ),
			'tab_media'          => array( 'title' => __( 'Media', 'fw' ),                 'file' => 'miscellaneous-media' ),
			'tab_404'            => array( 'title' => __( '404 Page', 'fw' ),              'file' => 'miscellaneous-404' ),
			'tab_maintenance'    => array( 'title' => __( 'Maintenance Mode', 'fw' ),      'file' => 'miscellaneous-maintenance' ),
			'tab_export_import'  => array( 'title' => __( 'Export / Import', 'fw' ),       'file' => 'miscellaneous-export-import' ),
			'tab_reset_settings' => array( 'title' => __( 'Reset Settings', 'fw' ),        'file' => 'miscellaneous-reset' ),
		);

		$subtabs = array();
		foreach ( $defs as $tab_id => $d ) {
			$opts = upw_ts_get_options( $d['file'] );
			if ( ! $opts ) {
				continue;
			}
			$subtabs[ $tab_id ] = array(
				'title'   => $d['title'],
				'type'    => 'tab',
				'options' => array(
					'box' => array(
						'title'   => $d['title'],
						'type'    => 'box',
						'options' => $opts,
					),
				),
			);
		}
		return $subtabs;
	}
endif;

if ( ! function_exists( 'unysonplus_presets_in_theme_settings_enabled' ) ) :
	/**
	 * Presets are surfaced unless the page builder's "bare" mode (Styling Presets
	 * off) is active — matching the old dedicated page's gate.
	 */
	function unysonplus_presets_in_theme_settings_enabled() {
		return ! function_exists( 'unysonplus_styling_presets_enabled' )
			|| unysonplus_styling_presets_enabled();
	}
endif;

/**
 * Force Appearance -> Theme Settings to register even when the active theme ships
 * no settings.php of its own, so the injected sections always have a host. The
 * framework still honours a theme's `disable_theme_settings_page` config (it
 * returns before this filter runs).
 */
add_filter( 'fw_theme_settings_menu_register', function ( $should_register ) {
	return unysonplus_presets_in_theme_settings_enabled() ? true : $should_register;
} );

/**
 * Render the Theme Settings tabs VERTICALLY (side tabs) when the plugin is the one
 * supplying them — i.e. on a generic theme that doesn't set `settings_form_side_tabs`
 * itself — so the "bare" page matches unysonplus-theme's left-rail layout instead of
 * Unyson's default horizontal tabs. On unysonplus-theme this short-circuits: its own
 * config already sets the flag to true, so `empty()` is false and we don't touch it.
 * (Re-adds the hook documented in the shortcodes changelog v2.7.74 — the framework
 * exposes `fw_theme_config`, applied once per request to the resolved theme config.)
 */
add_filter( 'fw_theme_config', function ( $config ) {
	if ( is_array( $config )
		&& function_exists( 'unysonplus_presets_in_theme_settings_enabled' )
		&& unysonplus_presets_in_theme_settings_enabled()
		&& empty( $config['settings_form_side_tabs'] ) ) {
		$config['settings_form_side_tabs'] = true;
	}
	return $config;
} );

/**
 * Enqueue the option-type statics (addable-box / button-presets / border-presets /
 * table-presets CSS + JS) on the Theme Settings page. The framework's own settings
 * enqueue does not reliably cover options injected via the fw_settings_options
 * filter, so without this the addable-box layout CSS (e.g. the .fw-preset-2col
 * 2-column grid) is missing and the preset rows stretch full-width. Mirrors what
 * the retired dedicated Component Presets page did.
 */
add_action( 'admin_enqueue_scripts', function () {
	if ( ! unysonplus_presets_in_theme_settings_enabled() || ! function_exists( 'fw' ) ) {
		return;
	}
	$slug = method_exists( fw()->backend, '_get_settings_page_slug' )
		? fw()->backend->_get_settings_page_slug()
		: 'fw-settings';
	$current = isset( $GLOBALS['plugin_page'] ) ? $GLOBALS['plugin_page'] : '';
	if ( $current !== $slug ) {
		return;
	}
	if ( function_exists( 'unysonplus_components_settings_options' ) ) {
		fw()->backend->enqueue_options_static( unysonplus_components_settings_options() );
	}
	// The built-in Miscellaneous sub-tabs use code-editor (CodeMirror) etc.; the
	// framework's settings enqueue does not reliably cover filter-injected options.
	fw()->backend->enqueue_options_static( upw_ts_misc_subtabs() );

	// Icons tab (the checkboxes library selector) — same reason.
	if ( function_exists( 'unysonplus_icons_settings_options' ) ) {
		fw()->backend->enqueue_options_static( unysonplus_icons_settings_options() );
	}

	$ext = fw_ext( 'shortcodes' );
	if ( ! $ext ) {
		return;
	}
	$ver = $ext->manifest->get_version();

	// Layout containment: keep the wide addable-box preset grid (and the tab/option
	// wrappers around it) inside the content column instead of overflowing the page.
	wp_enqueue_style(
		'upw-presets-theme-settings',
		$ext->get_declared_URI( '/static/css/theme-settings-presets.css' ),
		array(),
		$ver
	);

	// Color Presets open/close fix (the native postbox toggle doesn't attach to the
	// color preset boxes in this nested-tab context; Typography/Spacing are unaffected).
	wp_enqueue_script(
		'upw-presets-theme-settings',
		$ext->get_declared_URI( '/static/js/theme-settings-presets.js' ),
		array(),
		$ver,
		true
	);

	// Preset class chips — shows each preset's applyable class (e.g. `.boxp-card`)
	// next to its Name, live + copy-on-click, so a preset can be applied by hand.
	// Driven by data-upw-pcc-* attributes on each preset option's wrapper.
	wp_enqueue_style(
		'upw-preset-class-chip',
		$ext->get_declared_URI( '/static/css/preset-class-chip.css' ),
		array(),
		$ver
	);
	wp_enqueue_script(
		'upw-preset-class-chip',
		$ext->get_declared_URI( '/static/js/preset-class-chip.js' ),
		array( 'jquery' ),
		$ver,
		true
	);

	// Element Designs manager (Components → Element Designs) — a client-side grid over
	// the uploads design catalog, talking to the fw_design_lib_manage AJAX endpoint.
	if ( function_exists( 'fw_design_lib_installed_items' ) ) {
		wp_enqueue_style(
			'upw-element-designs-manager',
			$ext->get_declared_URI( '/static/css/element-designs-manager.css' ),
			array(),
			$ver
		);
		wp_enqueue_script(
			'upw-element-designs-manager',
			$ext->get_declared_URI( '/static/js/element-designs-manager.js' ),
			array( 'jquery' ),
			$ver,
			true
		);
		wp_localize_script( 'upw-element-designs-manager', 'upwElDesigns', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'fw_design_lib_manage' ),
			'items'   => fw_design_lib_installed_items(),
			'enabled' => array_values( (array) ( function_exists( 'sc_design_enabled_shortcodes' ) ? sc_design_enabled_shortcodes() : array() ) ),
			'l10n'    => array(
				'import'        => __( 'Import design…', 'fw' ),
				'browse'        => __( 'Browse Library', 'fw' ),
				'browseSoon'    => __( 'The remote Design Library is coming soon.', 'fw' ),
				'edit'          => __( 'Edit', 'fw' ),
				'export'        => __( 'Export', 'fw' ),
				'delete'        => __( 'Delete', 'fw' ),
				'name'          => __( 'Name', 'fw' ),
				'css'           => __( 'Scoped CSS (use the keyword "selector")', 'fw' ),
				'save'          => __( 'Save', 'fw' ),
				'cancel'        => __( 'Cancel', 'fw' ),
				'empty'         => __( 'No designs yet. Import one here, or use "Export current design" inside an element and import the file.', 'fw' ),
				'confirmDelete' => __( 'Delete this design? Elements where you already applied it keep their look — this only removes it from the library.', 'fw' ),
				'error'         => __( 'Something went wrong. Please try again.', 'fw' ),
			),
		) );
	}

	// Optional overflow diagnostic — loads only with ?upw_preset_debug=1. Logs the
	// exact elements wider than the viewport (with their width chain) to the console.
	if ( isset( $_GET['upw_preset_debug'] ) && $_GET['upw_preset_debug'] === '1' ) {
		wp_enqueue_script(
			'upw-presets-theme-settings-debug',
			$ext->get_declared_URI( '/static/js/theme-settings-presets-debug.js' ),
			array(),
			$ver,
			true
		);
	}
} );

/**
 * Inject the built-in sections into Theme Settings:
 *   - Component Presets — a "Components" nav section placed right after General.
 *   - Miscellaneous features (Custom CSS / Scripts / Analytics) — merged INTO the
 *     theme's existing Miscellaneous section (or a created one), so the tab mixes
 *     plugin-provided and theme-provided sub-tabs.
 *
 * Reuses the canonical preset schema and the same misc_* storage keys, so saved
 * values round-trip through the standard settings save with no migration.
 */
add_filter( 'fw_settings_options', function ( $options ) {

	// --- Components (gated by the styling-presets "bare" mode) ---
	// Element Designs is pulled out of the Components libraries below and re-homed as its
	// own top-level tab (after Icons). It is a MANAGER for installable per-element design
	// packs — not an addable-box preset library like the rest of Components — so it belongs
	// beside the Icons pack-manager tab, and moving it declutters the Components tab strip.
	$eldesigns_lib = null;
	if ( unysonplus_presets_in_theme_settings_enabled() && function_exists( 'unysonplus_components_settings_options' ) ) {
		$libraries = unysonplus_components_settings_options();
		if ( is_array( $libraries ) && isset( $libraries['tab_element_designs'] ) ) {
			$eldesigns_lib = $libraries['tab_element_designs'];
			unset( $libraries['tab_element_designs'] );
		}
		if ( is_array( $libraries ) && $libraries ) {
			// Structure mirrors the theme's own settings sections (tab -> box -> tab ->
			// box -> fields) — the only nesting Unyson reliably renders AND persists.
			$sub_tabs = array();
			foreach ( $libraries as $tab_id => $tab ) {
				$title = isset( $tab['title'] ) ? $tab['title'] : $tab_id;
				$inner = ( isset( $tab['options'] ) && is_array( $tab['options'] ) ) ? $tab['options'] : array();

				$sub_tabs[ $tab_id ] = array(
					'title'   => $title,
					'type'    => 'tab',
					'options' => array(
						$tab_id . '_box' => array(
							'type'    => 'box',
							'title'   => $title,
							'options' => array(
								'group_' . $tab_id => array(
									'type'    => 'group',
									'options' => $inner,
								),
							),
						),
					),
				);
			}

			$components_section = array(
				'components_container' => array(
					'title'   => __( 'Components', 'fw' ),
					'type'    => 'tab',
					'options' => array(
						'components' => array(
							'title'   => __( 'Component Presets', 'fw' ),
							'type'    => 'box',
							'options' => $sub_tabs,
						),
					),
				),
			);

			// Place it after General + Header (order: General, Header, Components, …).
			// Insert at index 2 when there are at least that many sections, else fall back.
			if ( is_array( $options ) && count( $options ) >= 2 ) {
				array_splice( $options, 2, 0, array( $components_section ) );
			} elseif ( is_array( $options ) && count( $options ) > 0 ) {
				array_splice( $options, 1, 0, array( $components_section ) );
			} else {
				$options[] = $components_section;
			}
		}
	}

	// --- Icons (enable/disable the icon libraries the picker offers) ---
	if ( function_exists( 'unysonplus_icons_settings_options' ) ) {
		$icons_section = array(
			'icons_container' => array(
				'title'   => __( 'Icons', 'fw' ),
				'type'    => 'tab',
				'options' => unysonplus_icons_settings_options(),
			),
		);
		// Place after General/Header/Components; append if there are fewer sections.
		if ( is_array( $options ) && count( $options ) >= 3 ) {
			array_splice( $options, 3, 0, array( $icons_section ) );
		} elseif ( is_array( $options ) ) {
			$options[] = $icons_section;
		}
	}

	// --- Element Designs (its own top-level tab — the per-element design-pack manager,
	//     re-homed out of Components; see the note at the Components block above). ---
	if ( is_array( $eldesigns_lib ) && ! empty( $eldesigns_lib['options'] ) ) {
		$eldesigns_section = array(
			'element_designs_container' => array(
				'title'   => __( 'Element Designs', 'fw' ),
				'type'    => 'tab',
				'options' => array(
					'element_designs' => array(
						'title'   => __( 'Element Designs', 'fw' ),
						'type'    => 'box',
						'options' => $eldesigns_lib['options'],
					),
				),
			),
		);
		// Place right after Icons → General, Header, Components, Icons, Element Designs, …
		if ( is_array( $options ) && count( $options ) >= 4 ) {
			array_splice( $options, 4, 0, array( $eldesigns_section ) );
		} elseif ( is_array( $options ) ) {
			$options[] = $eldesigns_section;
		}
	}

	// --- Built-in Miscellaneous features (always; not gated by styling presets) ---
	$options = upw_ts_merge_into_misc( $options, upw_ts_misc_subtabs() );

	return $options;
} );


if ( ! function_exists( 'unysonplus_migrate_presets_to_theme_store' ) ) :
	/**
	 * One-time move of saved presets from the legacy theme-INDEPENDENT store
	 * (fw_ext_settings_options:shortcodes) into the CURRENT theme's theme-scoped
	 * settings (fw_theme_settings_options:{theme-id}). Runs once; the legacy store
	 * is left intact as a backup. Only seeds keys not already present in the theme
	 * store, and only the preset leaf keys (the Smooth Scroll toggle stays put).
	 */
	function unysonplus_migrate_presets_to_theme_store() {
		if ( get_option( 'upw_presets_theme_migrated' ) || ! class_exists( 'FW_WP_Option' ) || ! function_exists( 'fw' ) ) {
			return;
		}
		if ( ! function_exists( 'unysonplus_components_settings_options' ) ) {
			return; // schema not loaded yet; try again on a later request
		}

		$legacy = (array) FW_WP_Option::get( 'fw_ext_settings_options:shortcodes', null, array() );
		if ( $legacy ) {
			$keys = array();
			unysonplus_collect_preset_leaf_keys( unysonplus_components_settings_options(), $keys );

			$theme_key = 'fw_theme_settings_options:' . fw()->theme->manifest->get_id();
			$current   = (array) FW_WP_Option::get( $theme_key, null, array() );

			$changed = false;
			foreach ( array_keys( $keys ) as $k ) {
				if ( ! array_key_exists( $k, $current ) && array_key_exists( $k, $legacy ) ) {
					$current[ $k ] = $legacy[ $k ];
					$changed = true;
				}
			}
			if ( $changed ) {
				FW_WP_Option::set( $theme_key, null, $current );
			}
		}

		update_option( 'upw_presets_theme_migrated', 1 );
	}
endif;

// Seed the active theme's presets on the first request after upgrade (admin or
// front end), so reads switch cleanly to the theme store with no gap.
add_action( 'init', 'unysonplus_migrate_presets_to_theme_store', 20 );
