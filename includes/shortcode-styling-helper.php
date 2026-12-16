<?php if ( ! defined( 'FW' ) ) { die( 'Forbidden' ); }

if ( ! function_exists( 'sc_ui_icon_palette' ) ) :
	/** Shared admin-UI icon palette (field/structure/ink/… colours) used by the option-picker SVG/CSS builders.
	 *  Memoised. Falls back to sensible defaults when fw_upw_icon_palette() is unavailable. */
	function sc_ui_icon_palette() {
		static $pal = null;
		if ( null === $pal ) {
			$pal = function_exists( 'fw_upw_icon_palette' ) ? fw_upw_icon_palette() : array(
				'field_strong' => '#3858e9', 'structure' => '#dadada', 'structure_line' => '#dcdcde',
				'ink' => '#1f2430', 'content' => '#ffffff', 'accent' => '#3858e9', 'caption' => '#50575e',
			);
		}
		return $pal;
	}
endif;


/**
 * Styling tab for every Unysonplus shortcode.
 *
 * Public API for shortcode authors:
 *
 *   Field builders (compose Styling-tab options — each shortcode writes its
 *   own Styling-tab `options` array inline and picks the builders it needs):
 *     sc_color_field( $args )           — one color picker <select> (kind: 'text' or 'bg')
 *     sc_color_field_compact( $args )   — one compact preset-dropdown + custom-color picker
 *     sc_font_size_field( $args )       — one custom font-size-preset picker
 *     // Spacing is the composite option type: array( 'type' => 'spacing', ... )
 *
 *   View-side helpers:
 *     sc_extract_styling_classes( &$atts, $keys )  — pulls atts out for inner-element styling
 *     sc_sanitize_class( $value )                  — CSS-class sanitization
 *     sc_needs_wrapper( $atts )                    — should the wrapper <div> render?
 *
 * Frontend wiring:
 *   sc_apply_styling_classes  — filters sc_build_wrapper_attr, appends Styling-tab classes
 *                               to the wrapper (skipped automatically for atts that the
 *                               shortcode has extracted via sc_extract_styling_classes).
 *
 * Admin UX:
 *   sc_emit_color_select_admin_css      — colors <option> entries in any select.sc-color-text
 *                                         or select.sc-color-bg dropdown.
 *   sc_emit_font_size_select_admin_css  — sizes <option> entries in select.sc-font-size
 *                                         proportionally to their preset value.
 *
 * Presets are sourced from the plugin getters (unysonplus_get_color_presets,
 * unysonplus_get_font_size_presets) — see framework/includes/presets.php.
 * On the official unysonplus-theme, those getters return user overrides
 * saved via Theme Settings. On other themes they return plugin defaults.
 */

/* -----------------------------------------------------------------------------
 * Utilities
 * -------------------------------------------------------------------------- */

if ( ! function_exists( 'sc_sanitize_class' ) ) :
	/**
	 * Sanitize a string for safe use as a CSS class name.
	 * Allowed: a-z A-Z 0-9 _ -. Everything else is stripped.
	 */
	function sc_sanitize_class( $value ) {
		$value = trim( (string) $value );
		// Preserve Tailwind-style ARBITRARY-VALUE spacing/gap tokens (e.g. pt-[40px],
		// mb-md-[3.5rem], g-[24px]) — the brackets / dot / percent are meaningful there,
		// and the per-page dynamic CSS emits a matching escaped rule. Only the strict
		// arbitrary pattern is exempt; every other class keeps the [a-zA-Z0-9_-] filter.
		if ( preg_match( '/^(?:m|p|g)(?:x|y|t|b|s|e|l|r)?(?:-(?:sm|md|lg|xl|xxl))?-\[[0-9.]+(?:px|rem|em|%|vw|vh)\]$/', $value ) ) {
			return $value;
		}
		return preg_replace( '/[^a-zA-Z0-9_-]/', '', $value );
	}
endif;

if ( ! function_exists( 'sc_theme_settings_url' ) ) :
	/**
	 * Returns a URL to the Theme Settings page, optionally scrolled to a tab.
	 * Used in field help-text links so users can jump from a shortcode picker
	 * directly to where they can ADD MORE presets.
	 *
	 * Contexts and corresponding tab anchors on unysonplus-theme:
	 *   'colors'     → tab_colors      (Color Presets)
	 *   'typography' → tab_typography  (Font sizes live here)
	 *   'spacing'    → tab_spacing     (Spacing Scale)
	 *   'buttons'    → tab_button      (Button Color Presets + Sizes)
	 *
	 * Filterable via `sc_theme_settings_url` so non-unysonplus themes can
	 * point at their own settings page / different tab IDs.
	 */
	function sc_theme_settings_url( $context = '' ) {
		$map = array(
			'colors'     => 'tab_colors',
			'typography' => 'tab_typography',
			'spacing'    => 'tab_spacing',
			'buttons'    => 'tab_buttons',
			'borders'    => 'tab_borders',
			'tables'     => 'tab_tables',
		);
		// Presets now live in Appearance → Theme Settings → Components (theme-scoped),
		// surfaced under any active theme by includes/theme-settings-presets.php.
		$slug = ( function_exists( 'fw' ) && method_exists( fw()->backend, '_get_settings_page_slug' ) )
			? fw()->backend->_get_settings_page_slug()
			: 'fw-settings';
		$url = admin_url( 'admin.php?page=' . $slug );
		if ( isset( $map[ $context ] ) ) {
			$url .= '#fw-options-tab-' . $map[ $context ];
		}
		/** Filters the admin URL (with tab anchor) pointing to the theme's settings page for a given context. */
		return apply_filters( 'sc_theme_settings_url', $url, $context );
	}
endif;

if ( ! function_exists( 'sc_theme_provides_settings_ui' ) ) :
	/**
	 * True if the active theme (parent or directly active) ships the
	 * Unyson+-style Theme Settings UI (Color Presets / Typography / Spacing /
	 * Buttons tabs). Default: only `unysonplus-theme` matches. Third-party
	 * themes that re-implement those tabs should hook the
	 * `sc_theme_provides_settings_ui` filter and return true — they should
	 * also hook `sc_theme_settings_url` to point at their own URL.
	 *
	 * Cached per-request: theme can't change mid-request.
	 */
	function sc_theme_provides_settings_ui() {
		static $result = null;
		if ( $result === null ) {
			/** Filters whether the active theme ships the Unyson+ Theme Settings UI, so third-party themes can declare their own support. */
			$result = (bool) apply_filters(
				'sc_theme_provides_settings_ui',
				'unysonplus-theme' === get_template()
			);
		}
		return $result;
	}
endif;

if ( ! function_exists( 'sc_plugin_provides_settings_ui' ) ) :
	/**
	 * The plugin always provides the preset editor now — the Shortcodes
	 * extension Settings form (settings-options.php), stored theme-independently.
	 * So a Settings UI is always reachable regardless of the active theme.
	 * (Formerly defined in the now-removed shortcode-options/loader.php.)
	 */
	function sc_plugin_provides_settings_ui() {
		return true;
	}
endif;

if ( ! function_exists( 'sc_styling_help_text' ) ) :
	/**
	 * Returns the localised `help` tooltip string for a Styling-tab preset
	 * picker. Switches between two wordings:
	 *  - A (theme provides Settings UI) → "Add more in Shortcode Settings → …"
	 *  - B (theme does not)             → "Install the Unyson+ Theme to manage … visually."
	 *
	 * @param string $context One of: 'color', 'font_size', 'spacing',
	 *                        'button_style', 'button_outline', 'button_size'.
	 * @return string         HTML-safe help string with a single anchor.
	 */
	function sc_styling_help_text( $context ) {
		$theme_url = 'https://github.com/UnysonPlus/UnysonPlus-Theme';
		// "UI available" if EITHER the active theme provides Theme Settings
		// tabs for these presets (unysonplus-theme) OR the plugin injects its
		// own tabs into the Theme Settings page (loader.php's
		// `fw_settings_options` filter — kicks in on any non-unysonplus theme).
		$has_ui = sc_theme_provides_settings_ui()
			|| ( function_exists( 'sc_plugin_provides_settings_ui' ) && sc_plugin_provides_settings_ui() );

		switch ( $context ) {
			case 'color':
				return $has_ui
					? sprintf(
						/* translators: %s: URL to Theme Settings → Color Presets */
						__( 'Need a colour not in this list? <a href="%s" target="_blank" rel="noopener">Add more in Shortcode Settings → Color Presets</a>.', 'fw' ),
						esc_url( sc_theme_settings_url( 'colors' ) )
					)
					: sprintf(
						/* translators: %s: URL to the Unyson+ Theme on GitHub */
						__( 'Need a colour not in this list? <a href="%s" target="_blank" rel="noopener">Install the Unyson+ Theme</a> to manage Color Presets visually.', 'fw' ),
						esc_url( $theme_url )
					);

			case 'font_size':
				return $has_ui
					? sprintf(
						/* translators: %s: URL to Theme Settings → Typography */
						__( 'Need a font size not in this list? <a href="%s" target="_blank" rel="noopener">Add more in Shortcode Settings → Typography</a>.', 'fw' ),
						esc_url( sc_theme_settings_url( 'typography' ) )
					)
					: sprintf(
						/* translators: %s: URL to the Unyson+ Theme on GitHub */
						__( 'Need a font size not in this list? <a href="%s" target="_blank" rel="noopener">Install the Unyson+ Theme</a> to manage Font Sizes visually.', 'fw' ),
						esc_url( $theme_url )
					);

			case 'spacing':
				return $has_ui
					? sprintf(
						/* translators: %s: URL to Theme Settings → Spacing */
						__( 'Need a spacing value not in this list? <a href="%s" target="_blank" rel="noopener">Add more in Shortcode Settings → Spacing</a>.', 'fw' ),
						esc_url( sc_theme_settings_url( 'spacing' ) )
					)
					: sprintf(
						/* translators: %s: URL to the Unyson+ Theme on GitHub */
						__( 'Need a spacing value not in this list? <a href="%s" target="_blank" rel="noopener">Install the Unyson+ Theme</a> to manage the Spacing Scale visually.', 'fw' ),
						esc_url( $theme_url )
					);

			case 'button_style':
				return $has_ui
					? sprintf(
						/* translators: %s: URL to Theme Settings → Buttons */
						__( 'Need a button style not in this list? <a href="%s" target="_blank" rel="noopener">Add more in Shortcode Settings → Buttons → Button Color Presets</a>.', 'fw' ),
						esc_url( sc_theme_settings_url( 'buttons' ) )
					)
					: sprintf(
						/* translators: %s: URL to the Unyson+ Theme on GitHub */
						__( 'Need a button style not in this list? <a href="%s" target="_blank" rel="noopener">Install the Unyson+ Theme</a> to manage Button Color Presets visually.', 'fw' ),
						esc_url( $theme_url )
					);

			case 'button_outline':
				return $has_ui
					? sprintf(
						/* translators: %s: URL to Theme Settings → Buttons */
						__( 'Outline variants are derived from the same Button Color Presets. <a href="%s" target="_blank" rel="noopener">Manage them in Shortcode Settings → Buttons</a>.', 'fw' ),
						esc_url( sc_theme_settings_url( 'buttons' ) )
					)
					: sprintf(
						/* translators: %s: URL to the Unyson+ Theme on GitHub */
						__( 'Outline variants are derived from the same Button Color Presets. <a href="%s" target="_blank" rel="noopener">Install the Unyson+ Theme</a> to manage them visually.', 'fw' ),
						esc_url( $theme_url )
					);

			case 'button_size':
				return $has_ui
					? sprintf(
						/* translators: %s: URL to Theme Settings → Buttons */
						__( 'Need a button size not in this list? <a href="%s" target="_blank" rel="noopener">Add more in Shortcode Settings → Buttons → Sizes</a>.', 'fw' ),
						esc_url( sc_theme_settings_url( 'buttons' ) )
					)
					: sprintf(
						/* translators: %s: URL to the Unyson+ Theme on GitHub */
						__( 'Need a button size not in this list? <a href="%s" target="_blank" rel="noopener">Install the Unyson+ Theme</a> to manage Sizes visually.', 'fw' ),
						esc_url( $theme_url )
					);
		}
		return '';
	}
endif;

if ( ! function_exists( 'sc_color_is_light' ) ) :
	/**
	 * Returns true if a hex color is essentially white — luminance so high
	 * its text would be invisible against the admin dropdown's white surface.
	 * Used by the admin <option> stylers to pick a contrasting backdrop only
	 * for `#fff` and near-whites (e.g. Bootstrap's `Light` #f8f9fa). Yellow
	 * (#ffeb3b ≈ 0.87), Lime, Light Gray etc. stay bare so their actual hue
	 * is visible.
	 *
	 * Threshold 0.95 chosen so White (1.0) and Light (0.976) trigger the
	 * backdrop, but Yellow (0.87) does not.
	 */
	function sc_color_is_light( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( strlen( $hex ) === 3 ) {
			$hex = $hex[0].$hex[0] . $hex[1].$hex[1] . $hex[2].$hex[2];
		}
		if ( strlen( $hex ) !== 6 || ! ctype_xdigit( $hex ) ) { return false; }
		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );
		$lum = ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) / 255;
		return $lum > 0.95;
	}
endif;

if ( ! function_exists( 'sc_extract_styling_classes' ) ) :
	/**
	 * Pull styling atts out of $atts, sanitize their values, return them as a class array,
	 * and unset them from $atts so the wrapper-class filter won't apply them to the wrapper.
	 *
	 * Use in view.php when a shortcode wants to apply styling-tab picks to an inner element
	 * (title, subtitle, icon, body, etc.) instead of the wrapper.
	 *
	 *   $title_extras = sc_extract_styling_classes( $atts, array( 'text_color', 'font_size_preset' ) );
	 *   // $atts no longer has text_color or font_size_preset → wrapper won't get them
	 *   // $title_extras = array( 'text-red', 'display-1' ) → append to your inner element's class list
	 *
	 * @param array $atts Reference. The shortcode's atts array. Modified in place.
	 * @param array $keys Att keys to extract.
	 * @return array CSS-safe class names (one per non-empty extracted att).
	 */
	function sc_extract_styling_classes( &$atts, array $keys ) {
		$classes = array();
		if ( ! is_array( $atts ) ) { return $classes; }
		foreach ( $keys as $key ) {
			if ( ! empty( $atts[ $key ] ) ) {
				// Color values may arrive as the new {predefined, custom}
				// array shape from sc_color_field_compact(). Normalise so
				// we always end up with a flat class string (silently
				// dropping a `custom` hex — callers that need the inline
				// style for inner-element custom-color picks should switch
				// to sc_extract_styling_atts() instead).
				$raw = $atts[ $key ];
				if ( is_array( $raw ) ) {
					$kind = ( strpos( $key, 'bg' ) !== false ) ? 'bg' : 'text';
					$norm = sc_normalize_color_value( $raw, $kind );
					$raw  = $norm['class'];
				}
				$cls = sc_sanitize_class( $raw );
				if ( $cls !== '' ) {
					$classes[] = $cls;
				}
			}
			unset( $atts[ $key ] );
		}
		return $classes;
	}
endif;

if ( ! function_exists( 'sc_extract_styling_atts' ) ) :
	/**
	 * Like {@see sc_extract_styling_classes()} but returns BOTH a class
	 * list AND an inline-style list, so inner-element views can honour
	 * the `custom` half of a compact color-picker pick without needing
	 * branching logic at every callsite.
	 *
	 *   $title = sc_extract_styling_atts( $atts, array( 'title_color' ) );
	 *   // $atts no longer has title_color
	 *   // $title['classes'] = array( 'text-red' )           when a preset is picked
	 *   // $title['styles']  = array( 'color: #EB001B' )     when custom hex is picked
	 *   // both arrays may be empty when the field is unset
	 *
	 * Kind ('text' | 'bg') for the inline-style emission is inferred from
	 * the att key: any key containing 'bg' gets `background: …`, every
	 * other key gets `color: …`. The `_color` suffix on a typical key
	 * (icon_color, title_color, content_color, icon_badge_color) doesn't
	 * trip the heuristic.
	 *
	 * Use this in view.php whenever a shortcode applies styling-tab picks
	 * to an inner element (title, content, icon, etc.) AND wants the
	 * compact picker's custom-color half to work on that element. Wrapper-
	 * level custom-color picks are already handled by the
	 * sc_apply_styling_classes filter — this helper is for everything
	 * else.
	 *
	 * @param array $atts Reference. Modified in place — extracted keys are unset.
	 * @param array $keys Att keys to extract.
	 * @return array { classes: string[], styles: string[] }
	 */
	/**
	 * wp_kses_post PLUS a safe inline-SVG element set. Headings / rich text can legitimately carry a
	 * decorative inline `<svg>` (a hand-drawn underline squiggle, a highlight stroke); wp_kses_post
	 * strips it, so the graphic vanishes. Allow the SHAPE + PRESENTATION element/attribute set only —
	 * never `<script>` / `<foreignObject>` / `on*` handlers, so no script surface is introduced.
	 * wp_kses also LOWERCASES attribute names, but a handful of SVG attrs are case-SENSITIVE
	 * (`viewBox`, `preserveAspectRatio`, gradient units) and break when lowercased — restore them.
	 */
	function sc_kses_svg( $html ) {
		static $allowed = null;
		if ( $allowed === null ) {
			$attrs = array_fill_keys( array(
				'class', 'style', 'fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width', 'stroke-linecap',
				'stroke-linejoin', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity', 'transform', 'opacity',
				'width', 'height', 'x', 'y', 'cx', 'cy', 'r', 'rx', 'ry', 'x1', 'y1', 'x2', 'y2', 'd', 'points',
				'viewbox', 'preserveaspectratio', 'xmlns', 'xmlns:xlink', 'aria-hidden', 'focusable', 'role',
				'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'href', 'xlink:href',
			), true );
			$svg = array_fill_keys( array(
				'svg', 'path', 'g', 'defs', 'lineargradient', 'radialgradient', 'stop', 'circle', 'ellipse',
				'rect', 'line', 'polyline', 'polygon', 'use', 'title', 'clippath', 'mask',
			), $attrs );
			$allowed = array_merge( wp_kses_allowed_html( 'post' ), $svg );
		}
		$out = wp_kses( (string) $html, $allowed );
		return str_ireplace(
			array( 'viewbox=', 'preserveaspectratio=', 'gradientunits=', 'gradienttransform=', 'clippathunits=' ),
			array( 'viewBox=', 'preserveAspectRatio=', 'gradientUnits=', 'gradientTransform=', 'clipPathUnits=' ),
			$out
		);
	}

	/** Extracts the given styling keys from atts, returning their collected classes and inline styles. */
	function sc_extract_styling_atts( &$atts, array $keys ) {
		$out = array( 'classes' => array(), 'styles' => array() );
		if ( ! is_array( $atts ) ) { return $out; }
		foreach ( $keys as $key ) {
			if ( ! empty( $atts[ $key ] ) ) {
				$kind = ( strpos( $key, 'bg' ) !== false ) ? 'bg' : 'text';
				$norm = sc_normalize_color_value( $atts[ $key ], $kind );
				if ( $norm['class'] !== '' ) {
					$cls = sc_sanitize_class( $norm['class'] );
					if ( $cls !== '' ) {
						$out['classes'][] = $cls;
					}
				}
				if ( $norm['style'] !== '' ) {
					$out['styles'][] = $norm['style'];
				}
			}
			unset( $atts[ $key ] );
		}
		return $out;
	}
endif;

if ( ! function_exists( 'sc_flatten_spacing_value' ) ) :
	/**
	 * Flatten the nested value of a `spacing` option (margin + padding subtrees,
	 * each with all/top/right/bottom/left slots holding Bootstrap utility class
	 * names) into a flat list of class-safe strings.
	 *
	 * Pairs with the `spacing` composite option type at
	 * framework/includes/option-types/spacing/. Used by sc_apply_styling_classes
	 * so a single `spacing` att on a shortcode resolves to wrapper classes the
	 * same way the legacy flat keys (margin, margin_top, padding_bottom, …) do.
	 *
	 * @param mixed $spacing Expected: array with 'margin' and/or 'padding' subarrays.
	 *                       Anything else returns an empty array.
	 * @return string[] Sanitized class names; never includes empty strings.
	 */
	function sc_flatten_spacing_value( $spacing ) {
		$out = array();
		if ( ! is_array( $spacing ) ) { return $out; }

		// Collect every slot's class name from a margin/padding subtree pair.
		// Shared UnysonPlus icon palette (loaded in bootstrap.php).
		$pal = function_exists( 'fw_upw_icon_palette' ) ? fw_upw_icon_palette() : array( 'field_strong' => '#3858e9',
			'structure' => '#dadada', 'structure_line' => '#dcdcde', 'ink' => '#1f2430',
			'content' => '#ffffff', 'accent' => '#3858e9', 'caption' => '#50575e' );

		$collect = function ( $layer ) use (&$out, $pal) {
			if ( ! is_array( $layer ) ) { return; }
			foreach ( array( 'margin', 'padding' ) as $section ) {
				if ( empty( $layer[ $section ] ) || ! is_array( $layer[ $section ] ) ) { continue; }
				foreach ( $layer[ $section ] as $slot_value ) {
					// Slots hold class names; anything else (a { value, unit } size saved by an older AI
					// call) is skipped rather than cast, which printed "Array to string conversion".
					if ( ! is_scalar( $slot_value ) ) { continue; }
					$cls = sc_sanitize_class( (string) $slot_value );
					if ( $cls !== '' ) { $out[] = $cls; }
				}
			}
		};

		// Base / phone layer (e.g. m-3, pt-2 — apply at all widths).
		$collect( $spacing );

		// Per-device overrides (e.g. m-md-3, pt-lg-2). The values already carry
		// Bootstrap's breakpoint infix, so this just gathers them; the matching
		// @media utility rules are emitted by css-tokens.php.
		if ( ! empty( $spacing['advanced'] ) && is_array( $spacing['advanced'] ) ) {
			foreach ( array_diff( function_exists( 'fw_breakpoints_active' ) ? fw_breakpoints_active() : array( 'md', 'lg', 'xl' ), array( 'base' ) ) as $dev ) { // breakpoints.php
				if ( isset( $spacing['advanced'][ $dev ] ) ) {
					$collect( $spacing['advanced'][ $dev ] );
				}
			}
		}

		return $out;
	}
endif;

if ( ! function_exists( 'sc_spacing_has_value' ) ) :
	/**
	 * True iff a `spacing` att has at least one non-empty leaf — i.e. the user
	 * actually picked a margin or padding value. The full default value tree
	 * (every slot empty) is the same as "no value", so a naive `! empty()` on
	 * the att would falsely say "has value" and force the wrapper to render.
	 *
	 * Used by sc_needs_wrapper.
	 */
	function sc_spacing_has_value( $spacing ) {
		return ! empty( sc_flatten_spacing_value( $spacing ) );
	}
endif;

if ( ! function_exists( 'sc_extract_spacing_classes' ) ) :
	/**
	 * Removes the spacing atts and returns their flattened, sanitized margin/padding class names.
	 *
	 * Mirror of `sc_extract_styling_classes()` but for the nested `spacing` att
	 * produced by the composite `spacing` option type. Pull the spacing att out
	 * of $atts, flatten it into class-safe strings, and UNSET $atts['spacing']
	 * so the `sc_apply_styling_classes` filter won't re-apply the same classes
	 * to the wrapper.
	 *
	 * Use in view.php when a shortcode wants to push spacing classes to an
	 * inner element instead of the outer wrapper (currently: `[column]`).
	 *
	 *   $spacing_extras = sc_extract_spacing_classes( $atts );
	 *   // $atts['spacing'] is gone → outer wrapper won't get those classes
	 *   // $spacing_extras = array( 'm-3', 'pt-2' ) → append to inner element
	 *
	 * @param array $atts Reference. The shortcode's atts array. Modified in place.
	 * @return string[]   Flat list of sanitized class names from the spacing tree.
	 */
	function sc_extract_spacing_classes( &$atts ) {
		if ( ! is_array( $atts ) ) { return array(); }
		$classes = isset( $atts['spacing'] ) ? sc_flatten_spacing_value( $atts['spacing'] ) : array();
		unset( $atts['spacing'] );
		return $classes;
	}
endif;

/* -----------------------------------------------------------------------------
 * Field builders
 * -------------------------------------------------------------------------- */

if ( ! function_exists( 'sc_color_field' ) ) :
	/**
	 * Build a single color-picker select field for the Styling tab.
	 *
	 *   'subtitle_color' => sc_color_field( array(
	 *       'label' => __( 'Subtitle Color', 'fw' ),
	 *       'kind'  => 'text',   // 'text' or 'bg'
	 *       'desc'  => __( '...', 'fw' ),
	 *   ) ),
	 *
	 * The rendered <select> gets class="sc-color-text" or class="sc-color-bg" so the
	 * admin-CSS emitter can scope its option-coloring rules consistently regardless
	 * of what field name the shortcode chose.
	 */
	function sc_color_field( $args = array() ) {
		$defaults = array(
			'label' => __( 'Color', 'fw' ),
			'kind'  => 'text',
			'value' => '',
			'desc'  => '',
		);
		$args = array_merge( $defaults, $args );
		$kind = ( $args['kind'] === 'bg' ) ? 'bg' : 'text';

		$field = array(
			'label'   => $args['label'],
			'type'    => 'select',
			'value'   => $args['value'],
			'choices' => sc_get_color_select_choices( $kind ),
			'attr'    => array( 'class' => 'sc-color-' . $kind ),
			'help'    => sc_styling_help_text( 'color' ),
		);
		if ( $args['desc'] !== '' ) {
			$field['desc'] = $args['desc'];
		}
		return $field;
	}
endif;

if ( ! function_exists( 'sc_color_field_compact' ) ) :
	/**
	 * Builds a compact preset+custom color-picker option field for a shortcode Styling tab.
	 *
	 * Drop-in replacement for {@see sc_color_field()} that returns the
	 * `predefined-colors-color-picker-compact` option type instead of a
	 * plain <select>. Same call signature, same `kind` ('text' | 'bg')
	 * semantics, same saved-class convention (`text-{slug}` / `bg-{slug}`).
	 *
	 * Difference: shortcode editors get a compact preset dropdown PLUS an
	 * inline custom color picker on the same row. Picking a preset stores
	 * the class name in `predefined` (consumer emits `class="..."`);
	 * picking a custom color stores the hex in `custom` (consumer emits
	 * inline `style="color: …"` / `style="background: …"`). Both halves
	 * are mutually exclusive — the picker keeps them in sync via the
	 * existing predefined-colors-color-picker-compact JS.
	 *
	 * Choices are built from the live plugin palette via
	 * {@see unysonplus_color_preset_slug_map()} so the dropdown matches
	 * whatever Theme Settings → General → Colors has configured.
	 *
	 * Usage: shortcodes call this directly when composing their Styling-tab
	 * `options` array — it's the standard builder for a preset+custom color
	 * field. `sc_color_field()` (plain <select>, no custom picker) remains
	 * available for fields that don't want the inline custom-color sidekick.
	 */
	function sc_color_field_compact( $args = array() ) {
		$defaults = array(
			'label'  => __( 'Color', 'fw' ),
			'kind'   => 'text',
			'value'  => '',
			'desc'   => '',
			'picker' => 'color-picker', // or 'rgba-color-picker' for alpha
		);
		$args = array_merge( $defaults, $args );
		$kind = ( $args['kind'] === 'bg' ) ? 'bg' : 'text';

		// Build the {'class-name' => {'label','color'}} choices map from
		// the live palette. The class-name keys ARE what gets saved into
		// the `predefined` half, so they're exactly what the view will
		// emit as `class="..."`.
		$choices = array();
		if ( function_exists( 'unysonplus_color_preset_slug_map' ) ) {
			$prefix = $kind === 'bg' ? 'bg-' : 'text-';
			foreach ( unysonplus_color_preset_slug_map() as $slug => $hex ) {
				$choices[ $prefix . $slug ] = array(
					'label' => ucwords( str_replace( '-', ' ', $slug ) ),
					'color' => $hex,
				);
			}
		}

		// Default values: accept the legacy string shape so a shortcode
		// passing `'value' => 'text-red'` still picks the right preset on
		// first render. New code should pass the array shape explicitly.
		$value = $args['value'];
		if ( is_string( $value ) ) {
			$value = array( 'predefined' => $value, 'custom' => '' );
		} elseif ( ! is_array( $value ) ) {
			$value = array( 'predefined' => '', 'custom' => '' );
		}

		$field = array(
			'label'   => $args['label'],
			'type'    => 'predefined-colors-color-picker-compact',
			'picker'  => $args['picker'],
			'value'   => $value,
			'choices' => $choices,
			'help'    => sc_styling_help_text( 'color' ),
		);
		if ( $args['desc'] !== '' ) {
			$field['desc'] = $args['desc'];
		}
		return $field;
	}
endif;

if ( ! function_exists( 'sc_normalize_color_value' ) ) :
	/**
	 * Normalizes a color option value into class/style parts, with the preset winning when both are set.
	 *
	 * Resolve a Styling-tab color value (text_color / bg_color / any
	 * inner-element color picked via sc_color_field*) to a class + style
	 * pair the consuming view can emit verbatim.
	 *
	 * Accepts BOTH the legacy string shape produced by `sc_color_field()`'s
	 * plain <select> (`'text-red'`, `'bg-light-blue'`, `''`) AND the new
	 * array shape produced by `sc_color_field_compact()`
	 * (`{ predefined: 'text-red', custom: '' }` or
	 *  `{ predefined: '', custom: '#EB001B' }`). This is the single
	 * funnel both shapes flow through, so any consumer that calls this
	 * helper supports both option-types without branching.
	 *
	 * @param mixed  $value string|array as described above
	 * @param string $kind  'text' or 'bg' — controls the CSS property
	 *                      emitted when only the `custom` half is set
	 * @return array{ class: string, style: string }
	 */
	function sc_normalize_color_value( $value, $kind = 'text' ) {
		$out = array( 'class' => '', 'style' => '' );

		if ( is_string( $value ) ) {
			$out['class'] = trim( $value );
			return $out;
		}
		if ( ! is_array( $value ) ) {
			return $out;
		}

		$predefined = isset( $value['predefined'] ) ? trim( (string) $value['predefined'] ) : '';
		$custom     = isset( $value['custom'] )     ? trim( (string) $value['custom'] )     : '';

		// Preset wins when both halves are present — matches the option
		// type's UI behaviour (mutual exclusion clears the other side).
		if ( $predefined !== '' ) {
			$out['class'] = $predefined;
			return $out;
		}

		if ( $custom !== '' && $custom !== 'transparent' && $custom !== 'rgba(0,0,0,0)' ) {
			$prop = ( $kind === 'bg' ) ? 'background' : 'color';
			// Defense in depth — strip anything that isn't part of a
			// well-formed CSS color token. Allows hex, rgb()/rgba(), and
			// named colors; blocks colons / semicolons / declarations
			// injection.
			$custom = preg_replace( '/[^A-Za-z0-9#\(\),.%\s\/-]/', '', $custom );
			if ( $custom !== '' ) {
				$out['style'] = $prop . ': ' . $custom;
			}
		}

		return $out;
	}
endif;

if ( ! function_exists( 'sc_color_to_css' ) ) :
	/**
	 * Resolves a color-field value (preset var, custom hex, or legacy string) to a CSS color token.
	 *
	 * Resolve a preset-or-custom color value (from sc_color_field_compact) to a
	 * single CSS color STRING — for consumers that need a value (a CSS custom
	 * property, an inline `color:`/`background:`, a JS/canvas color), not a class.
	 *
	 *   - preset (`predefined` like 'text-red'/'bg-blue') → `var(--color-{slug})`
	 *     (live-linked to Theme Settings → General → Colors). When $as_hex is true
	 *     (e.g. WebGL / canvas, which can't read a CSS var) → the slug's hex from
	 *     unysonplus_color_preset_slug_map().
	 *   - custom hex/rgb(a) → the sanitised value.
	 *   - legacy plain string (pre-compact saves) → passed through.
	 *   - nothing set → $fallback.
	 *
	 * @param mixed  $value    string|array as produced by sc_color_field*()
	 * @param string $fallback returned when nothing usable is set
	 * @param bool   $as_hex   resolve a preset to its hex instead of var(--color-…)
	 * @return string a CSS color token (possibly empty if $fallback is '')
	 */
	function sc_color_to_css( $value, $fallback = '', $as_hex = false ) {
		if ( is_string( $value ) ) {
			if ( $value === '' ) {
				return $fallback;
			}
			// A legacy plain-string value still lands in inline-style CSS, so it gets the SAME character
			// allow-list as the custom-hex branch below — esc_attr won't neutralise `;:{}` that could
			// inject extra CSS declarations.
			$value = preg_replace( '/[^A-Za-z0-9#\(\),.%\s\/-]/', '', $value );
			return $value !== '' ? $value : $fallback;
		}
		if ( ! is_array( $value ) ) {
			return $fallback;
		}

		$predefined = isset( $value['predefined'] ) ? trim( (string) $value['predefined'] ) : '';
		$custom     = isset( $value['custom'] )     ? trim( (string) $value['custom'] )     : '';

		if ( $predefined !== '' ) {
			$slug = preg_replace( '/[^a-z0-9\-]/', '', preg_replace( '/^(text|bg)-/', '', $predefined ) );
			if ( $slug === '' ) {
				return $fallback;
			}
			if ( $as_hex && function_exists( 'unysonplus_color_preset_slug_map' ) ) {
				$map = unysonplus_color_preset_slug_map();
				return isset( $map[ $slug ] ) ? $map[ $slug ] : $fallback;
			}
			return 'var(--color-' . $slug . ')';
		}

		if ( $custom !== '' && $custom !== 'transparent' ) {
			$custom = preg_replace( '/[^A-Za-z0-9#\(\),.%\s\/-]/', '', $custom );
			return $custom !== '' ? $custom : $fallback;
		}

		return $fallback;
	}
endif;

if ( ! function_exists( 'sc_font_size_field' ) ) :
	/**
	 * Build a single font-size-preset select field for the Styling tab.
	 *
	 *   'subtitle_size' => sc_font_size_field( array(
	 *       'label' => __( 'Subtitle Size Preset', 'fw' ),
	 *   ) ),
	 *
	 * The rendered <select> gets class="sc-font-size" so the admin-CSS emitter
	 * can size its options proportionally.
	 */
	function sc_font_size_field( $args = array() ) {
		$defaults = array(
			'label' => __( 'Text Style', 'fw' ),
			'value' => '',
			'desc'  => '',
		);
		$args = array_merge( $defaults, $args );

		$field = array(
			'label'   => $args['label'],
			'type'    => 'select',
			'value'   => $args['value'],
			'choices' => sc_get_font_size_preset_choices(),
			'attr'    => array( 'class' => 'sc-font-size' ),
			'help'    => sc_styling_help_text( 'font_size' ),
		);
		if ( $args['desc'] !== '' ) {
			$field['desc'] = $args['desc'];
		}
		return $field;
	}
endif;

if ( ! function_exists( 'sc_alignment_field' ) ) :
	/**
	 * Build a horizontal-alignment image-picker field (Left / Center / Right),
	 * reusable across shortcodes. The swatches are the shared SVGs under
	 * `static/img/alignment/`; the stored value is `left` / `center` / `right`
	 * (or `''` when `inherit` is on — meaning "follow the parent/master").
	 *
	 *   'alignment'   => sc_alignment_field( array( 'label' => __( 'Alignment', 'fw' ) ) ),
	 *   'title_align' => sc_alignment_field( array( 'label' => __( 'Title Alignment', 'fw' ), 'inherit' => true ) ),
	 *
	 * Map the value to a CSS utility with sc_alignment_class() so callers don't
	 * duplicate the left→text-start / center→text-center / right→text-end mapping.
	 *
	 * @param array $args label, value (default 'left'), desc, inherit (bool — when
	 *                    true, prepend an "Inherit" choice and default to '').
	 */
	function sc_alignment_field( $args = array() ) {
		$pal = sc_ui_icon_palette();
		$defaults = array(
			'label'   => __( 'Alignment', 'fw' ),
			'value'   => 'left',
			'desc'    => '',
			'help'    => '',
			'inherit' => false,
		);
		$args = array_merge( $defaults, $args );

		$base   = fw_ext( 'shortcodes' )->get_declared_URI( '/static/img/alignment' );
		$swatch = function ( $file, $title ) use ($base, $pal) {
			return array( 'small' => array( 'src' => $base . '/' . $file, 'height' => 40, 'title' => $title ) );
		};

		// Every alignment control now offers Default / Left / Center / Right. The Default ('') swatch is
		// ALWAYS present (it used to appear only when `inherit=>true`) — it forces no alignment and follows
		// the theme/parent. `inherit=>true` additionally makes Default the PRE-SELECTED value; without it the
		// caller's own `value` (e.g. 'left') stays pre-selected, so this is non-breaking for existing defaults.
		$choices = array();
		$choices[''] = $swatch( 'inherit.svg', __( 'Default', 'fw' ) );
		$choices['left']   = $swatch( 'left.svg',   __( 'Left', 'fw' ) );
		$choices['center'] = $swatch( 'center.svg', __( 'Center', 'fw' ) );
		$choices['right']  = $swatch( 'right.svg',  __( 'Right', 'fw' ) );

		$field = array(
			'type'    => 'image-picker',
			'label'   => $args['label'],
			'value'   => $args['inherit'] ? '' : $args['value'],
			'choices' => $choices,
			'attr'    => array( 'class' => 'sc-alignment' ),
		);
		if ( $args['desc'] !== '' ) {
			$field['desc'] = $args['desc'];
		}
		if ( $args['help'] !== '' ) {
			$field['help'] = $args['help'];
		}
		return $field;
	}
endif;

if ( ! function_exists( 'sc_alignment_class' ) ) :
	/**
	 * Map a stored alignment value to its Bootstrap text-* utility class.
	 * `''` (inherit / unset) returns `''` so the caller can fall back to a
	 * master value. Unknown values also return `''`.
	 *
	 * @param string $value left | center | right | ''
	 * @return string text-start | text-center | text-end | ''
	 */
	function sc_alignment_class( $value ) {
		switch ( $value ) {
			case 'left':   return 'text-start';
			case 'center': return 'text-center';
			case 'right':  return 'text-end';
			default:       return '';
		}
	}
endif;

if ( ! function_exists( 'sc_spacing_field' ) ) :
	/**
	 * Build a single Bootstrap-spacing select field for the Styling tab.
	 *
	 *   'margin'    => sc_spacing_field( array( 'label' => __( 'Margin', 'fw' ),    'prefix' => 'm' ) ),
	 *   'padding_y' => sc_spacing_field( array( 'label' => __( 'Padding Y', 'fw' ), 'prefix' => 'py' ) ),
	 *
	 * `prefix` is the Bootstrap utility shorthand: 'm', 'mt', 'mb', 'ms', 'me', 'mx', 'my',
	 * 'p', 'pt', 'pb', 'ps', 'pe', 'px', 'py'. The dropdown values become Bootstrap class
	 * names (e.g. 'm-3', 'py-2') which the spacing-override block in css-tokens.php
	 * makes site-customizable via Theme Settings → General → Spacing.
	 */
	function sc_spacing_field( $args = array() ) {
		$defaults = array(
			'label'      => __( '', 'fw' ),
			'prefix'     => 'm',
			'value'      => '',
			'desc'       => '',
			// When true, the field becomes a per-device (Phone/Tablet/Desktop)
			// `responsive` control whose value is array( base, md, lg ). The stored
			// per-layer value is still a spacing utility class (e.g. `pt-3`); the
			// consumer (sc_apply_styling_classes) injects the Bootstrap breakpoint
			// infix for the md/lg layers (`pt-3` -> `pt-md-3`). A legacy scalar folds
			// into `base`, so flipping an existing field to responsive is safe.
			'responsive' => false,
		);
		$args = array_merge( $defaults, $args );

		$choices = sc_get_spacing_select_choices( $args['prefix'] );

		if ( $args['responsive'] ) {
			$field = array(
				'label' => $args['label'],
				'type'  => 'responsive',
				'value' => array( 'base' => (string) $args['value'], 'md' => '', 'lg' => '' ),
				'inner' => array( 'type' => 'short-select', 'choices' => $choices ),
				'attr'  => array( 'class' => 'sc-spacing' ),
			);
			if ( $args['label'] !== '' ) { $field['help'] = sc_styling_help_text( 'spacing' ); }
			if ( $args['desc'] !== '' )  { $field['desc'] = $args['desc']; }
			return $field;
		}

		$field = array(
			'label'   => $args['label'],
			'type'    => 'short-select',
			'value'   => $args['value'],
			'choices' => $choices,
			'attr'    => array( 'class' => 'sc-spacing' ),
		);
		// Only attach the "add more" help link to the All-Sides field.
		// Per-side fields (Top / Right / Bottom / Left) intentionally have an
		// empty label — repeating the same help icon on every one of them is
		// visual clutter. The All-Sides field's help link covers both axes.
		if ( $args['label'] !== '' ) {
			$field['help'] = sc_styling_help_text( 'spacing' );
		}
		if ( $args['desc'] !== '' ) {
			$field['desc'] = $args['desc'];
		}
		return $field;
	}
endif;

if ( ! function_exists( 'sc_section_align_fields' ) ) :
	/**
	 * Returns the column horizontal/vertical align and reverse-columns option definitions, with SVG thumbnails, worded for the given host noun.
	 *
	 * The shared "columns alignment" option fields — Columns Horizontal Alignment
	 * (`column_halign`), Columns Vertical Alignment (`column_valign`) and Column
	 * Order / reverse (`reverse_columns`) — with their baked-in image-picker glyphs.
	 *
	 * Extracted from the Section shortcode so ANY grid-holding container (Section,
	 * Container, …) can offer the exact same controls without duplicating the ~90
	 * lines of SVG glyph code. The emitted values route through the shared
	 * `.section--cols-*` / `.section--rev*` modifier classes (class-only descendant
	 * selectors in section/static/css/styles.css), so an element only needs to stamp
	 * those classes onto a wrapper whose descendant `.fw-row`(s) should react.
	 *
	 * @param string $noun The element noun woven into the descriptions ("section",
	 *                      "container", …) so the help text reads naturally per host.
	 *
	 * @return array { column_halign, column_valign, reverse_columns } option defs.
	 */
	function sc_section_align_fields( $noun = 'section' ) {
		$pal = sc_ui_icon_palette();
		// --- Glyph builders (identical to the Section thumbnails). ---
		$rrect = function ( $x, $y, $w, $h, $rx, $fill, $stroke = '' ) {
			return '<rect x="' . round( $x, 1 ) . '" y="' . round( $y, 1 ) . '" width="' . round( $w, 1 )
				. '" height="' . round( $h, 1 ) . '" rx="' . $rx . '" fill="' . $fill . '"'
				. ( $stroke !== '' ? ' stroke="' . $stroke . '"' : '' ) . '/>';
		};
		// A content ELEMENT is a plain white box with a hairline edge -- no interior
		// line. The ink rule that used to run through it read as a strikethrough at
		// glyph size and fought the column it sits in for attention.
		$el = function ( $x, $y, $w, $h ) use ($rrect) {
			return $rrect( $x, $y, $w, $h, 2, '#ffffff', '#dcdcde' );
		};
		$glyph_svg = function ( $inner, $label, $w = 120, $icon_h = 50 ) {
			$h = $icon_h + 16;
			$inner .= '<text x="' . ( $w / 2 ) . '" y="' . ( $icon_h + 11 ) . '" text-anchor="middle" '
				. 'font-family="-apple-system,Segoe UI,Roboto,sans-serif" font-size="11" fill="#50575e">' . $label . '</text>';
			$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $w . ' ' . $h . '" width="' . $w . '" height="' . $h . '">' . $inner . '</svg>';
			return 'data:image/svg+xml,' . rawurlencode( $svg );
		};
		$valign_uri = function ( $mode, $label ) use ($rrect, $el, $glyph_svg, $pal) {
			$w = 120; $icon_h = 50;
			$svg = $rrect( 1, 1, $w - 2, $icon_h - 2, 4, $pal['field_strong'] );
			$gx = 7; $gw = $w - 2 * $gx; $bt = 7; $bb = $icon_h - 7;
			$ex = $gx + 5; $ew = $gw - 10; $eh = 9;
			if ( $mode === 'stretch' ) {
				$svg .= $rrect( $gx, $bt, $gw, $bb - $bt, 3, $pal['structure'], '#dcdcde' );
				$svg .= $el( $ex, $bt + 4, $ew, $eh );
			} else {
				$gh = $eh + 8;
				if ( $mode === 'bottom' )     { $gy = $bb - $gh; }
				elseif ( $mode === 'center' ) { $gy = ( $bt + $bb ) / 2 - $gh / 2; }
				else                          { $gy = $bt; }
				$svg .= $rrect( $gx, $gy, $gw, $gh, 3, $pal['structure'], '#dcdcde' );
				$svg .= $el( $ex, $gy + ( $gh - $eh ) / 2, $ew, $eh );
			}
			return $glyph_svg( $svg, $label, $w, $icon_h );
		};
		$halign_uri = function ( $mode, $label ) use ($rrect, $el, $glyph_svg, $pal) {
			$w = 120; $icon_h = 50;
			$svg = $rrect( 1, 1, $w - 2, $icon_h - 2, 4, $pal['field_strong'] );
			$bt = 7; $bb = $icon_h - 7;
			$inner_x = 7; $inner_w = $w - 2 * $inner_x;
			if ( in_array( $mode, array( 'between', 'around', 'evenly' ), true ) ) {
				$n = 3; $cw = $inner_w * 0.18; $free = $inner_w - $n * $cw;
				if ( 'between' === $mode )     { $gap = $free / ( $n - 1 ); $x0 = $inner_x; }
				elseif ( 'around' === $mode )  { $gap = $free / $n;         $x0 = $inner_x + $gap / 2; }
				else /* evenly */              { $gap = $free / ( $n + 1 ); $x0 = $inner_x + $gap; }
				for ( $i = 0; $i < $n; $i++ ) {
					$cx = $x0 + $i * ( $cw + $gap );
					$svg .= $rrect( $cx, $bt, $cw, $bb - $bt, 3, $pal['structure'], '#dcdcde' );
					$ew = $cw - 6; $eh = 9;
					if ( $ew > 3 ) { $svg .= $el( $cx + 3, $bt + 4, $ew, $eh ); }
				}
			} else {
				$cw = $inner_w * 0.5;
				$cx = $inner_x;
				if ( $mode === 'center' )     { $cx = $inner_x + ( $inner_w - $cw ) / 2; }
				elseif ( $mode === 'right' )  { $cx = $inner_x + $inner_w - $cw; }
				$svg .= $rrect( $cx, $bt, $cw, $bb - $bt, 3, $pal['structure'], '#dcdcde' );
				$ew = $cw - 10; $eh = 9;
				$svg .= $el( $cx + 5, $bt + 4, $ew, $eh );
			}
			return $glyph_svg( $svg, $label, $w, $icon_h );
		};
		$pick = function ( $uri, $label ) {
			return array(
				'small' => array( 'src' => $uri, 'height' => 64 ),
				'large' => array( 'src' => $uri, 'height' => 150 ),
				'label' => $label,
			);
		};

		return array(
			'column_halign' => array(
				'type'    => 'responsive',
				'label'   => __( 'Columns Horizontal Alignment', 'fw' ),
				'desc'    => sprintf(
					/* translators: %s: element noun, e.g. "section" / "container" */
					__( 'Align this %s\'s columns horizontally within the row. Use the Phone / Tablet / Desktop tabs to align differently per device (a blank device inherits the smaller one).', 'fw' ),
					$noun
				),
				'help'    => __( 'Only has a visible effect when the columns don\'t already fill the row width. "Center" / "Right" position them as a group; "Space Between / Around / Evenly" distribute the gaps between multiple columns.', 'fw' ),
				'value'   => array( 'base' => 'default', 'md' => '', 'lg' => '' ),
				'inner'   => array(
					'type'    => 'image-picker',
					'choices' => array(
						'default' => $pick( $halign_uri( 'default', __( 'Left / Default', 'fw' ) ), __( 'Left / Default', 'fw' ) ),
						'center'  => $pick( $halign_uri( 'center',  __( 'Center', 'fw' ) ),       __( 'Center', 'fw' ) ),
						'right'   => $pick( $halign_uri( 'right',   __( 'Right', 'fw' ) ),        __( 'Right', 'fw' ) ),
						'between' => $pick( $halign_uri( 'between', __( 'Space Between', 'fw' ) ),  __( 'Space Between', 'fw' ) ),
						'around'  => $pick( $halign_uri( 'around',  __( 'Space Around', 'fw' ) ),   __( 'Space Around', 'fw' ) ),
						'evenly'  => $pick( $halign_uri( 'evenly',  __( 'Space Evenly', 'fw' ) ),   __( 'Space Evenly', 'fw' ) ),
					),
				),
			),
			'column_valign' => array(
				'type'    => 'image-picker',
				'label'   => __( 'Columns Vertical Alignment', 'fw' ),
				'desc'    => sprintf(
					/* translators: %1$s and %2$s: element noun, e.g. "section" / "container" */
					__( 'Where the columns sit vertically when the %1$s is taller than its content (most visible with a Min Height set). "Default / Stretched" makes the columns fill the %2$s height; Top / Center / Bottom position the content-height columns as a block.', 'fw' ),
					$noun,
					$noun
				),
				'value'   => 'stretch',
				'choices' => array(
					'stretch' => $pick( $valign_uri( 'stretch', __( 'Default / Stretched', 'fw' ) ), __( 'Default / Stretched', 'fw' ) ),
					'top'     => $pick( $valign_uri( 'top',    __( 'Top', 'fw' ) ),    __( 'Top', 'fw' ) ),
					'center'  => $pick( $valign_uri( 'center', __( 'Center', 'fw' ) ), __( 'Center', 'fw' ) ),
					'bottom'  => $pick( $valign_uri( 'bottom', __( 'Bottom', 'fw' ) ), __( 'Bottom', 'fw' ) ),
				),
			),
			'reverse_columns' => array(
				'type'    => 'responsive',
				'label'   => __( 'Column Order', 'fw' ),
				'desc'    => __( 'Show the columns in reverse order (last column first) without changing the markup. Use the Phone / Tablet / Desktop tabs to reverse only on some devices.', 'fw' ),
				'help'    => __( 'On phones — where the columns stack — it flips the stacked order (e.g. put an image above the text on mobile). On tablet/desktop it swaps the row. A blank device inherits the smaller one; it only reorders the visual output, not the markup.', 'fw' ),
				'value'   => array( 'base' => 'no', 'md' => '', 'lg' => '' ),
				'inner'   => array(
					'type'         => 'switch',
					'left-choice'  => array( 'value' => 'no',  'label' => __( 'Default', 'fw' ) ),
					'right-choice' => array( 'value' => 'yes', 'label' => __( 'Reverse', 'fw' ) ),
				),
			),
		);
	}
endif;

/* -----------------------------------------------------------------------------
 * Choice builders (used by the field builders and reusable elsewhere)
 * -------------------------------------------------------------------------- */

if ( ! function_exists( 'sc_get_color_select_choices' ) ) :
	/** Builds select choices from the color presets, keyed by kind-slug, for a color-picker field. */
	function sc_get_color_select_choices( $kind = 'text' ) {
		$out = array( '' => __( 'Default', 'fw' ) );
		if ( ! function_exists( 'unysonplus_get_color_presets' ) ) { return $out; }
		foreach ( unysonplus_get_color_presets() as $entry ) {
			if ( empty( $entry['name'] ) ) { continue; }
			$slug = trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $entry['name'] ) ), '-' );
			if ( $slug === '' ) { continue; }
			$out[ "{$kind}-{$slug}" ] = $entry['name'];
		}
		return $out;
	}
endif;

if ( ! function_exists( 'sc_get_spacing_select_choices' ) ) :
	/**
	 * Returns the spacing-utility choices for a select field with the given prefix.
	 * Reads the live spacing scale (Theme Settings override or plugin defaults) so
	 * adding entries in Shortcode Settings → General → Spacing immediately appears in
	 * every Styling-tab Margin/Padding dropdown across all shortcodes.
	 *
	 * Values are Bootstrap-style class names (e.g. m-0, m-1, m-3, m-huge).
	 * Labels show the underlying spacing value so users can see what they're picking.
	 */
	function sc_get_spacing_select_choices( $prefix = 'm' ) {
		$prefix = sc_sanitize_class( $prefix );
		if ( $prefix === '' ) { $prefix = 'm'; }

		$out = array( '' => __( 'Default', 'fw' ) );

		$scale = function_exists( 'unysonplus_get_spacing_scale' ) ? unysonplus_get_spacing_scale() : array();
		if ( ! is_array( $scale ) ) { return $out; }

		foreach ( $scale as $entry ) {
			if ( ! is_array( $entry ) ) { continue; }
			if ( ! isset( $entry['name'] ) || $entry['name'] === '' ) { continue; }

			$name = (string) $entry['name'];
			// An arbitrary-value entry (e.g. `[40px]`) keeps its bracket form, so it produces the
			// SAME `pt-[40px]` class as the Site Converter and the per-page dynamic CSS — one class,
			// one render path, and a converter-set value shows as this option (durable on re-save).
			if ( preg_match( '/^\[[0-9.]+(?:px|rem|em|%|vw|vh)\]$/', $name ) ) {
				$slug = $name;
			} else {
				$slug = strtolower( sc_sanitize_class( $name ) );
			}
			if ( $slug === '' ) { continue; }

			$size  = isset( $entry['size'] ) ? $entry['size'] : '';
			// An arbitrary-value name (e.g. [40px]) already IS the value — don't append a redundant size.
			$is_arb = ( isset( $name[0] ) && $name[0] === '[' );
			$label  = $name . ( ( $size !== '' && ! $is_arb ) ? ' (' . $size . ')' : '' );

			$out[ $prefix . '-' . $slug ] = $label;
		}
		return $out;
	}
endif;

if ( ! function_exists( 'sc_get_gap_select_choices' ) ) :
	/**
	 * Returns dropdown choices for a column-gap picker, sourced from the live
	 * Gap Scale (Theme Settings → General → Spacing → Gaps, or plugin defaults).
	 *
	 * Values are scale slugs (e.g. `3`, `huge`) — NOT full utility class names.
	 * Callers resolve them on the output side by either appending a modifier
	 * class (`section--gap-{slug}`) or a utility class (`g-{slug}` / `gx-{slug}`
	 * / `gy-{slug}`); css-tokens.php emits the matching rules.
	 *
	 * @param string|null $empty_label Label for the empty-string entry at the top
	 *                                 of the dropdown. Pass `null` to omit it.
	 *                                 Typical: "Use Default Gap" on per-instance
	 *                                 fields, or "None" on the site-default field.
	 * @return array
	 */
	function sc_get_gap_select_choices( $empty_label = null ) {
		$out = array();
		if ( $empty_label !== null ) {
			$out[''] = $empty_label;
		}
		if ( ! function_exists( 'unysonplus_get_gap_scale' ) ) {
			return $out;
		}
		foreach ( unysonplus_get_gap_scale() as $entry ) {
			if ( ! is_array( $entry ) || ! isset( $entry['name'] ) || $entry['name'] === '' ) { continue; }
			$slug = strtolower( sc_sanitize_class( $entry['name'] ) );
			if ( $slug === '' ) { continue; }
			$size  = isset( $entry['size'] ) ? $entry['size'] : '';
			// An arbitrary-value name (e.g. `[40px]`) already IS the value — don't append a redundant `(40px)`.
			$is_arb = ( isset( $entry['name'][0] ) && $entry['name'][0] === '[' );
			$label  = $entry['name'] . ( ( $size !== '' && ! $is_arb ) ? ' (' . $size . ')' : '' );
			$out[ $slug ] = $label;
		}
		return $out;
	}
endif;

if ( ! function_exists( 'sc_get_button_size_choices' ) ) :
	/**
	 * Returns dropdown choices for a button's size picker, sourced from the
	 * user's saved button size presets (Theme Settings → Buttons → Sizes).
	 * Each preset's `slug` becomes the option value `btn-{slug}`. Adding a row
	 * in Theme Settings instantly shows up in every Button shortcode's Size
	 * dropdown.
	 */
	function sc_get_button_size_choices() {
		$out = array( '' => __( 'Normal', 'fw' ) );
		if ( ! function_exists( 'unysonplus_get_button_size_presets' ) ) { return $out; }
		foreach ( unysonplus_get_button_size_presets() as $bs ) {
			if ( empty( $bs['slug'] ) ) { continue; }
			$slug = sc_sanitize_class( $bs['slug'] );
			if ( $slug === '' ) { continue; }
			$name = ! empty( $bs['size_name'] ) ? $bs['size_name'] : $bs['slug'];
			$out[ 'btn-' . $slug ] = $name;
		}
		return $out;
	}
endif;

if ( ! function_exists( 'sc_get_hover_animation_choices' ) ) :
	/**
	 * Choices for a button's Hover Animation picker. The built-in values are CSS
	 * classes shipped in button/static/css/hover-fx.css — MOTION-ONLY effects
	 * (transform / shadow / radius / text) that layer over any button preset (solid,
	 * outline, gradient) without touching its colors. The user's Custom Hover
	 * Animations (Theme Settings → Buttons) are appended as `btnfx-c-{slug}` entries,
	 * generated into the preset stylesheet by css-tokens.php. (Flat map: no optgroups.)
	 */
	function sc_get_hover_animation_choices() {
		$choices = array(
			''                => __( 'None', 'fw' ),
			'btnfx-lift'       => __( 'Lift', 'fw' ),
			'btnfx-grow'       => __( 'Grow', 'fw' ),
			'btnfx-shine'      => __( 'Shine sweep', 'fw' ),
			'btnfx-glow'       => __( 'Glow pulse', 'fw' ),
			'btnfx-ring'       => __( 'Expanding ring', 'fw' ),
			'btnfx-longshadow' => __( 'Long shadow', 'fw' ),
			'btnfx-pill'       => __( 'Pill morph', 'fw' ),
			'btnfx-spacing'    => __( 'Letter spacing', 'fw' ),
			'btnfx-underline'  => __( 'Underline', 'fw' ),
			'btnfx-tilt'       => __( 'Tilt (3D)', 'fw' ),
			'btnfx-skew'       => __( 'Skew', 'fw' ),
			'btnfx-rotate'     => __( 'Rotate', 'fw' ),
			'btnfx-push'       => __( '3D push', 'fw' ),
			'btnfx-inset'      => __( 'Inset press', 'fw' ),
			'btnfx-pop'        => __( 'Pop', 'fw' ),
			'btnfx-bounce'     => __( 'Bounce', 'fw' ),
			'btnfx-float'      => __( 'Float', 'fw' ),
			'btnfx-jelly'      => __( 'Jelly', 'fw' ),
			'btnfx-heartbeat'  => __( 'Heartbeat', 'fw' ),
			'btnfx-wobble'     => __( 'Wobble', 'fw' ),
			'btnfx-shake'      => __( 'Shake', 'fw' ),
			'btnfx-glitch'     => __( 'Glitch', 'fw' ),
			// Ported from the demo (universal). Fills/ripple/split/sweep darken via a
			// background overlay (no-op on gradient presets); corners/meet/neon use
			// the button's own color; offset/blob are motion-only.
			'btnfx-offset'         => __( 'Offset shadow', 'fw' ),
			'btnfx-blob'           => __( 'Liquid blob', 'fw' ),
			'btnfx-fill-right'     => __( 'Fill: slide right', 'fw' ),
			'btnfx-fill-up'        => __( 'Fill: slide up', 'fw' ),
			'btnfx-fill-center'    => __( 'Fill: from center', 'fw' ),
			'btnfx-fill-center-v'  => __( 'Fill: center vertical', 'fw' ),
			'btnfx-fill-diagonal'  => __( 'Fill: diagonal', 'fw' ),
			'btnfx-ripple'         => __( 'Ripple', 'fw' ),
			'btnfx-split'          => __( 'Split wipe', 'fw' ),
			'btnfx-sweep'          => __( 'Shade sweep', 'fw' ),
			'btnfx-corners'        => __( 'Border: corners', 'fw' ),
			'btnfx-meet'           => __( 'Border: lines meet', 'fw' ),
			'btnfx-neon'           => __( 'Neon glow', 'fw' ),
		);

		// Append the user's custom hover animations — the SHARED library (Theme Settings → Components →
		// Hover Animations), which Box Presets consume too.
		if ( function_exists( 'unysonplus_get_custom_hover_animations' ) && function_exists( 'unysonplus_custom_hover_animation_slug_map' ) ) {
			$slug_map = unysonplus_custom_hover_animation_slug_map();
			foreach ( unysonplus_get_custom_hover_animations() as $ca ) {
				if ( ! is_array( $ca ) || empty( $ca['id'] ) ) { continue; }
				$id = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $ca['id'] );
				if ( $id === '' || ! isset( $slug_map[ $id ] ) ) { continue; }
				if ( trim( (string) ( $ca['css'] ?? '' ) ) === '' ) { continue; } // skip empty entries
				$name = ! empty( $ca['name'] ) ? $ca['name'] : $slug_map[ $id ];
				$choices[ 'btnfx-c-' . $slug_map[ $id ] ] = $name;
			}
		}

		return $choices;
	}
endif;

if ( ! function_exists( 'sc_get_color_preset_slug_choices' ) ) :
	/**
	 * Slug-keyed choices for any select that picks a Color Preset by slug
	 * (e.g. Theme Settings → Buttons color fields). Returns
	 * `[ '' => 'Default', slug => display_name, … ]`. Pairs with
	 * `sc_emit_color_preset_select_admin_css` for option-level colouring.
	 */
	function sc_get_color_preset_slug_choices() {
		$out = array( '' => __( 'Default', 'fw' ) );
		if ( ! function_exists( 'unysonplus_get_color_presets' ) ) { return $out; }
		foreach ( unysonplus_get_color_presets() as $entry ) {
			if ( empty( $entry['name'] ) ) { continue; }
			$slug = trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $entry['name'] ) ), '-' );
			if ( $slug === '' ) { continue; }
			$out[ $slug ] = $entry['name'];
		}
		return $out;
	}
endif;

if ( ! function_exists( 'sc_get_button_style_choices' ) ) :
	/**
	 * Returns dropdown choices for a button's style / outline picker, sourced
	 * from the user's saved button color presets (Theme Settings → Buttons).
	 * Each preset's `id` becomes the option value `btn-{id}` (filled) or
	 * `btn-outline-{id}` (outline). Adding a row in Theme Settings instantly
	 * shows up in every Button shortcode's dropdown.
	 *
	 * @param bool $outline true → `btn-outline-{id}` keys + a blank "No Outline"
	 *                      option prepended. false → `btn-{id}` keys.
	 */
	function sc_get_button_style_choices( $outline = false ) {
		// 'Default' (value '') = the bare `.btn` base — a basic bordered button with no color
		// preset. Listed first, so it's the picker's default; the Site Converter selects it so a
		// converted button is styled by the child theme's own `.btn` rule (which the user can
		// later override by switching to a Color Preset such as Primary).
		$out = $outline ? array( '' => __( 'No Outline', 'fw' ) ) : array( '' => __( 'Default', 'fw' ) );
		if ( ! function_exists( 'unysonplus_get_button_color_presets' ) ) { return $out; }
		// Readable, name-based class slug ('Primary' → btn-primary) — shared with
		// css-tokens so the saved option value matches the generated CSS class.
		$slug_map = function_exists( 'unysonplus_button_preset_slug_map' )
			? unysonplus_button_preset_slug_map()
			: array();
		$prefix = $outline ? 'btn-outline-' : 'btn-';
		foreach ( unysonplus_get_button_color_presets() as $bp ) {
			if ( empty( $bp['id'] ) ) { continue; }
			$id = sc_sanitize_class( $bp['id'] );
			if ( $id === '' ) { continue; }
			$slug = isset( $slug_map[ $id ] ) ? $slug_map[ $id ] : $id;
			$name = ! empty( $bp['color_name'] ) ? $bp['color_name'] : $bp['id'];
			$out[ $prefix . $slug ] = $outline ? sprintf( __( 'Outline %s', 'fw' ), $name ) : $name;
		}
		return $out;
	}
endif;

if ( ! function_exists( 'sc_get_button_style_default' ) ) :
	/**
	 * The default Button Style for a freshly-added button: the first REAL preset
	 * (Primary, in the default order) — NOT the bare `.btn` base. `sc_get_button_style_choices()`
	 * prepends a `'' => Default` row, so the naive `key()` of the first choice is `''`
	 * (an unstyled button); this skips that leading blank and returns the first
	 * non-empty `btn-{slug}` key so a dropped-in CTA looks intentional out of the box.
	 * The blank "Default" row stays selectable (and the Site Converter still sets it
	 * explicitly). Returns '' only when no presets exist.
	 */
	function sc_get_button_style_default() {
		if ( ! function_exists( 'sc_get_button_style_choices' ) ) { return ''; }
		foreach ( sc_get_button_style_choices() as $key => $label ) {
			if ( (string) $key !== '' ) { return (string) $key; }
		}
		return '';
	}
endif;

if ( ! function_exists( 'sc_get_border_preset_choices' ) ) :
	/**
	 * Dropdown choices for a column's Border Preset picker, sourced from the saved
	 * Border Presets (Theme Settings → General → Borders). Each preset's name-based
	 * slug becomes the option value `boxp-{slug}` (matching the generated CSS class
	 * in css-tokens.php). A blank "None" is prepended. Adding a preset in Theme
	 * Settings instantly shows up in every Column's Border Preset dropdown.
	 */
	function sc_get_border_preset_choices() {
		$out = array( '' => __( 'None', 'fw' ) );
		if ( ! function_exists( 'unysonplus_get_border_presets' ) ) { return $out; }
		$slug_map = function_exists( 'unysonplus_border_preset_slug_map' )
			? unysonplus_border_preset_slug_map()
			: array();
		foreach ( unysonplus_get_border_presets() as $bp ) {
			if ( empty( $bp['id'] ) ) { continue; }
			$id = sc_sanitize_class( $bp['id'] );
			if ( $id === '' ) { continue; }
			$slug = isset( $slug_map[ $id ] ) ? $slug_map[ $id ] : $id;
			$name = ! empty( $bp['preset_name'] ) ? $bp['preset_name'] : $bp['id'];
			$out[ 'boxp-' . $slug ] = $name;
		}
		return $out;
	}
endif;

if ( ! function_exists( 'sc_get_icon_badge_preset_choices' ) ) :
	/**
	 * Dropdown choices for an element's Icon Badge Preset picker, sourced from the
	 * saved Icon Badge presets (Theme Settings → Components → Icon Badges). Each
	 * preset's name-based slug becomes the option value `iconb-{slug}` (matching the
	 * generated CSS class in css-tokens.php). A blank "None" is prepended. Adding a
	 * preset in Theme Settings instantly shows up in every Icon Badge Preset dropdown.
	 */
	function sc_get_icon_badge_preset_choices() {
		$out = array( '' => __( 'None', 'fw' ) );
		if ( ! function_exists( 'unysonplus_get_icon_badge_presets' ) ) { return $out; }
		$slug_map = function_exists( 'unysonplus_icon_badge_preset_slug_map' )
			? unysonplus_icon_badge_preset_slug_map()
			: array();
		foreach ( unysonplus_get_icon_badge_presets() as $bp ) {
			if ( empty( $bp['id'] ) ) { continue; }
			$id = sc_sanitize_class( $bp['id'] );
			if ( $id === '' ) { continue; }
			$slug = isset( $slug_map[ $id ] ) ? $slug_map[ $id ] : $id;
			$name = ! empty( $bp['preset_name'] ) ? $bp['preset_name'] : $bp['id'];
			$out[ 'iconb-' . $slug ] = $name;
		}
		return $out;
	}
endif;

if ( ! function_exists( 'sc_icon_badge_preset_field' ) ) :
	/**
	 * The shared "Icon Badge Preset" control — a `border-style-picker` of the saved Icon
	 * Badge presets (Theme Settings → Components → Icon Badges), each previewed inline.
	 * The saved value is an `iconb-{slug}` class the element stamps on its icon WRAPPER
	 * (so the preset's shaped tile — fill / border / corners / shadow — plus its icon
	 * colour, size and hover effects apply). The single source used by every icon-bearing
	 * shortcode (icon-box, icon, feature-list, steps, timeline, flip-box, image-box,
	 * special-heading, pricing-table) so the field is identical everywhere.
	 *
	 * @param array $args  label / desc / value overrides.
	 * @return array option field.
	 */
	function sc_icon_badge_preset_field( $args = array() ) {
		$a = array_merge( array(
			'label' => __( 'Icon Badge Preset', 'fw' ),
			'desc'  => __( 'Apply a reusable Icon Badge — a shaped tile (fill, border, corners, shadow) with its own icon colour + size and hover effects. Manage presets in Theme Settings → Components → Icon Badges.', 'fw' ),
			'value' => '',
		), $args );
		return array(
			'type'         => 'border-style-picker',
			'label'        => $a['label'],
			'desc'         => $a['desc'],
			'value'        => $a['value'],
			'choices'      => function_exists( 'sc_get_icon_badge_preset_choices' ) ? sc_get_icon_badge_preset_choices() : array( '' => __( 'None', 'fw' ) ),
			'preview_text' => __( 'Badge', 'fw' ),
			'placeholder'  => __( '— Select an icon badge —', 'fw' ),
			// Badge mode: draw a REAL mini tile per choice (inline-styled from the
			// preset) with the name beside it, instead of the box-outline preview.
			'preview_kind' => 'badge',
			'previews'     => function_exists( 'sc_icon_badge_preset_previews' ) ? sc_icon_badge_preset_previews() : array(),
		);
	}
endif;

if ( ! function_exists( 'sc_icon_badge_preset_previews' ) ) :
	/**
	 * Ready-to-use inline preview styles for each Icon Badge preset, keyed by its
	 * `iconb-{slug}` class:  iconb-{slug} => array( 'tile_style' => '…', 'icon_style' => '…' ).
	 * Derived from each preset's DEFAULT state (shape + tile fill + border + icon colour,
	 * colours resolved against the Color Presets). Fed to the `border-style-picker` in
	 * badge mode so it draws a REAL mini tile per choice with inline styles — the preview
	 * is correct without depending on the generated front-end `.iconb-` CSS being present
	 * (and cached) in wp-admin. Preview tile SIZE is fixed by CSS (uniform rows), so the
	 * preset's own badge/icon size is intentionally not applied here.
	 */
	function sc_icon_badge_preset_previews() {
		$pal = sc_ui_icon_palette();
		$out = array();
		if ( ! function_exists( 'unysonplus_get_icon_badge_presets' ) ) { return $out; }
		$slug_map = function_exists( 'unysonplus_icon_badge_preset_slug_map' ) ? unysonplus_icon_badge_preset_slug_map() : array();
		$choices  = function_exists( 'unysonplus_components_color_choices' ) ? unysonplus_components_color_choices() : array();

		$resolve = function ( $v ) use ($choices, $pal) {
			if ( is_array( $v ) ) {
				if ( ! empty( $v['custom'] ) )     { return (string) $v['custom']; }
				if ( ! empty( $v['predefined'] ) ) {
					$p = (string) $v['predefined'];
					return isset( $choices[ $p ]['color'] ) ? (string) $choices[ $p ]['color'] : $p;
				}
				return '';
			}
			return is_string( $v ) ? $v : '';
		};
		$bg_color = function ( $bg ) {
			if ( ! is_array( $bg ) ) { return ''; }
			$cv = ( isset( $bg['color']['value'] ) && is_array( $bg['color']['value'] ) ) ? $bg['color']['value'] : array();
			return ! empty( $cv['custom'] ) ? (string) $cv['custom'] : ( ! empty( $cv['predefined'] ) ? (string) $cv['predefined'] : '' );
		};
		$ustr = function ( $u ) {
			if ( is_array( $u ) && class_exists( 'FW_Option_Type_Unit_Input' ) ) { return FW_Option_Type_Unit_Input::to_string( $u ); }
			return is_array( $u ) ? '' : (string) $u;
		};

		foreach ( unysonplus_get_icon_badge_presets() as $bp ) {
			if ( empty( $bp['id'] ) ) { continue; }
			$id = sc_sanitize_class( $bp['id'] );
			if ( $id === '' ) { continue; }
			$slug  = isset( $slug_map[ $id ] ) ? $slug_map[ $id ] : $id;
			$def   = ( isset( $bp['states']['default'] ) && is_array( $bp['states']['default'] ) ) ? $bp['states']['default'] : array();
			$shape = isset( $bp['badge_shape'] ) ? (string) $bp['badge_shape'] : 'circle';
			$corner = $ustr( isset( $bp['border_radius'] ) ? $bp['border_radius'] : '' );
			if ( $corner !== '' && preg_match( '/^-?[0-9.]+$/', $corner ) ) { $corner .= 'px'; }

			$tile = array();
			switch ( $shape ) {
				case 'hexagon': $tile[] = 'clip-path:polygon(50% 0,100% 25%,100% 75%,50% 100%,0 75%,0 25%)'; break;
				case 'square':  $tile[] = 'border-radius:' . ( $corner !== '' ? $corner : '3px' ); break;
				case 'rounded': $tile[] = 'border-radius:' . ( $corner !== '' ? $corner : '8px' ); break;
				default:        $tile[] = 'border-radius:50%'; break;
			}
			if ( ( 'square' === $shape || 'rounded' === $shape ) && function_exists( 'unysonplus_corner_shape_decl' ) ) {
				$cs = unysonplus_corner_shape_decl( isset( $bp['corner_smoothing'] ) ? $bp['corner_smoothing'] : '' );
				if ( $cs !== '' ) { $tile[] = $cs; }
			}
			$fill = $bg_color( isset( $def['background'] ) ? $def['background'] : null );
			if ( $fill !== '' ) { $tile[] = 'background:' . $fill; }

			$bstyle = isset( $def['border_style'] ) ? (string) $def['border_style'] : '';
			if ( $bstyle !== '' ) {
				$bw = $ustr( isset( $def['border_width'] ) ? $def['border_width'] : '' );
				if ( $bw !== '' && preg_match( '/^-?[0-9.]+$/', $bw ) ) { $bw .= 'px'; }
				$bc = $resolve( isset( $def['border_color'] ) ? $def['border_color'] : '' );
				$tile[] = 'border:' . ( $bw !== '' ? $bw : '1px' ) . ' ' . $bstyle . ' ' . ( $bc !== '' ? $bc : 'currentColor' );
			}

			$icon = $resolve( isset( $def['icon_color'] ) ? $def['icon_color'] : '' );

			$out[ 'iconb-' . $slug ] = array(
				'tile_style' => implode( ';', $tile ),
				'icon_style' => $icon !== '' ? 'color:' . $icon : '',
			);
		}
		return $out;
	}
endif;

if ( ! function_exists( 'sc_icon_badge_preset_class' ) ) :
	/**
	 * Read + validate an element's saved Icon Badge Preset value into a safe
	 * `iconb-{slug}` class (or '' when unset / malformed). The shared reader for every
	 * element that consumes sc_icon_badge_preset_field(), so validation lives in one place.
	 *
	 * @param array  $atts  the shortcode atts.
	 * @param string $key   the option id (default 'icon_badge_preset').
	 * @return string  an `iconb-{slug}` class, or '' .
	 */
	function sc_icon_badge_preset_class( $atts, $key = 'icon_badge_preset' ) {
		$v = function_exists( 'sc_get' ) ? sc_get( $key, $atts, '' ) : ( isset( $atts[ $key ] ) ? $atts[ $key ] : '' );
		return ( is_string( $v ) && preg_match( '/^iconb-[a-z0-9_-]+$/i', $v ) ) ? $v : '';
	}
endif;

if ( ! function_exists( 'sc_card_box_style_field' ) ) :
	/**
	 * The shared "Box Style" card control — a `border-style-picker` of the saved Box
	 * Presets (Theme Settings → Components → Box Presets), each previewed inline. The
	 * saved value is a `boxp-{slug}` class the card element stamps on its card wrapper
	 * (so the preset's border / radius / shadow / fill AND its new structured hover
	 * effects apply). Axis 1 of the unified card system — engine-independent.
	 *
	 * @param array $args label / desc / value overrides.
	 * @return array option field.
	 */
	function sc_card_box_style_field( $args = array() ) {
		$a = array_merge( array(
			'label' => __( 'Box Style', 'fw' ),
			'desc'  => __( 'Apply a reusable Box Preset (border, corners, shadow, fill + hover effects) to each card. Manage presets in Theme Settings → Components → Box Presets.', 'fw' ),
			'value' => '',
		), $args );
		return array(
			'type'         => 'border-style-picker',
			'label'        => $a['label'],
			'desc'         => $a['desc'],
			'value'        => $a['value'],
			'choices'      => function_exists( 'sc_get_border_preset_choices' ) ? sc_get_border_preset_choices() : array( '' => __( 'None', 'fw' ) ),
			'preview_text' => __( 'Box', 'fw' ),
			'placeholder'  => __( '— Select a box style —', 'fw' ),
		);
	}
endif;

if ( ! function_exists( 'sc_card_box_style_class' ) ) :
	/**
	 * Read + validate a card element's saved Box Style value into a safe `boxp-{slug}`
	 * class (or '' when unset / malformed). The shared reader for every element that
	 * consumes sc_card_box_style_field(), so the validation lives in one place.
	 *
	 * @param array  $atts  the shortcode atts.
	 * @param string $key   the option id (default 'box_style').
	 * @return string  a `boxp-{slug}` class, or '' .
	 */
	function sc_card_box_style_class( $atts, $key = 'box_style' ) {
		$v = function_exists( 'sc_get' ) ? sc_get( $key, $atts, '' ) : ( isset( $atts[ $key ] ) ? $atts[ $key ] : '' );
		return ( is_string( $v ) && preg_match( '/^boxp-[a-z0-9_-]+$/i', $v ) ) ? $v : '';
	}
endif;

if ( ! function_exists( 'sc_box_preset_has_padding' ) ) :
	/**
	 * Whether the Box Preset behind a `boxp-{slug}` class sets its own padding.
	 * A padded preset insets the WHOLE card, so card elements whose body adds its
	 * own padding (a flush-image card) use this to avoid stacking the two insets.
	 *
	 * @param string $boxp_class  a `boxp-{slug}` class (from sc_card_box_style_class()).
	 * @return bool
	 */
	function sc_box_preset_has_padding( $boxp_class ) {
		if ( ! is_string( $boxp_class ) || strpos( $boxp_class, 'boxp-' ) !== 0 ) { return false; }
		if ( ! function_exists( 'unysonplus_get_border_presets' ) || ! function_exists( 'unysonplus_border_preset_slug_map' ) ) { return false; }
		$slug = substr( $boxp_class, 5 );
		$map  = unysonplus_border_preset_slug_map();
		foreach ( unysonplus_get_border_presets() as $bp ) {
			if ( ! is_array( $bp ) || empty( $bp['id'] ) ) { continue; }
			$id = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $bp['id'] );
			if ( ( isset( $map[ $id ] ) ? $map[ $id ] : $id ) !== $slug ) { continue; }
			$pad = ( isset( $bp['padding']['padding'] ) && is_array( $bp['padding']['padding'] ) ) ? $bp['padding']['padding'] : array();
			foreach ( $pad as $v ) {
				// Any padding class other than a zero step (p-0, pt-0, …) counts.
				if ( is_string( $v ) && $v !== '' && ! preg_match( '/^p[trblxy]?-0$/', $v ) ) { return true; }
			}
			return false;
		}
		return false;
	}
endif;

if ( ! function_exists( 'sc_card_rows_field' ) ) :
	/**
	 * The shared "Card Rows" slot designer — an addable, drag-sortable list of ROWS, each row a set of
	 * SLOTS with a flex direction (inline/stacked) + distribute (justify) + align. This is the ONE
	 * composable card model, used by wc_products and testimonials (and any element whose card is a
	 * stack of rows). Parameterise the SLOT choices + the seeded default per element; presence of a
	 * slot = "it's in a row" (a slot renders only when placed in a row and it has content).
	 *
	 * @param array $args  'label','desc','slots'=>[slug=>Label], 'value'=>[ …seed rows… ]
	 */
	function sc_card_rows_field( $args = array() ) {
		$pal = sc_ui_icon_palette();
		$img = plugins_url( 'card-rows/img', __FILE__ );
		$sw  = function ( $file, $title ) use ($img, $pal) {
			return array( 'small' => array( 'src' => $img . '/' . $file, 'height' => 34, 'title' => $title ) );
		};
		$a = array_merge( array(
			'label' => __( 'Card Rows', 'fw' ),
			'desc'  => __( 'The card layout. Add / drag rows; in each row pick & order the slots and set inline/stacked + alignment. A slot appears only when it\'s in a row and has content — remove a slot to hide it.', 'fw' ),
			'slots' => array(),
			'value' => array(),
		), $args );
		return array(
			'type'          => 'addable-popup',
			'label'         => $a['label'],
			'desc'          => $a['desc'],
			'popup-title'   => __( 'Row', 'fw' ),
			'template'      => '{{= (slots && slots.length ? slots.join(", ") : "Row") }}',
			'popup-options' => array(
				'slots' => array(
					'type'       => 'multi-select',
					'label'      => __( 'Slots', 'fw' ),
					'desc'       => __( 'Pick and order the elements in this row.', 'fw' ),
					'population'  => 'array',
					'choices'    => $a['slots'],
					'value'      => array(),
				),
				'direction' => array(
					'type'    => 'image-picker',
					'label'   => __( 'Direction', 'fw' ),
					'value'   => 'inline',
					'choices' => array(
						'inline' => $sw( 'dir-inline.svg', __( 'Inline (side by side)', 'fw' ) ),
						'stack'  => $sw( 'dir-stack.svg',  __( 'Stacked (own lines)', 'fw' ) ),
					),
				),
				// Flip an INLINE row (e.g. avatar left ↔ right) without re-ordering the slots. No effect on stacked rows.
				'reverse' => array(
					'type'         => 'switch',
					'label'        => __( 'Reverse', 'fw' ),
					'desc'         => __( 'Flip an inline row (e.g. move the avatar to the other side). No effect on stacked rows.', 'fw' ),
					'value'        => 'no',
					'left-choice'  => array( 'value' => 'no',  'label' => __( 'No', 'fw' ) ),
					'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
				),
				'justify' => array(
					'type'    => 'image-picker',
					'label'   => __( 'Distribute', 'fw' ),
					'value'   => 'start',
					'choices' => array(
						'start'   => $sw( 'just-start.svg',   __( 'Start', 'fw' ) ),
						'center'  => $sw( 'just-center.svg',  __( 'Center', 'fw' ) ),
						'between' => $sw( 'just-between.svg', __( 'Space between', 'fw' ) ),
						'end'     => $sw( 'just-end.svg',     __( 'End', 'fw' ) ),
					),
				),
				'align' => array(
					'type'    => 'image-picker',
					'label'   => __( 'Align', 'fw' ),
					'value'   => 'center',
					'choices' => array(
						'start'   => $sw( 'align-start.svg',   __( 'Start', 'fw' ) ),
						'center'  => $sw( 'align-center.svg',  __( 'Center', 'fw' ) ),
						'end'     => $sw( 'align-end.svg',     __( 'End', 'fw' ) ),
						'stretch' => $sw( 'align-stretch.svg', __( 'Stretch', 'fw' ) ),
					),
				),
			),
			'value' => $a['value'],
		);
	}
endif;

if ( ! function_exists( 'sc_card_rows_value' ) ) :
	/** Normalise a saved Card Rows value → a clean list of { slots[], dir, justify, align }. '' rows drop. */
	function sc_card_rows_value( $atts, $key = 'card_rows' ) {
		$raw = ( function_exists( 'sc_get' ) ? sc_get( $key, $atts, array() ) : ( isset( $atts[ $key ] ) ? $atts[ $key ] : array() ) );
		$out = array();
		if ( ! is_array( $raw ) ) { return $out; }
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) { continue; }
			$slots = isset( $row['slots'] ) ? array_values( (array) $row['slots'] ) : array();
			if ( ! $slots ) { continue; }
			$out[] = array(
				'slots'   => $slots,
				'dir'     => isset( $row['direction'] ) ? (string) $row['direction'] : 'inline',
				'justify' => isset( $row['justify'] ) ? (string) $row['justify'] : 'start',
				'align'   => isset( $row['align'] ) ? (string) $row['align'] : 'center',
				'reverse' => ( isset( $row['reverse'] ) && 'yes' === $row['reverse'] ),
			);
		}
		return $out;
	}
endif;

if ( ! function_exists( 'sc_card_rows_render' ) ) :
	/**
	 * Assemble Card Rows → HTML. $slot_map = [ slug => html ]; empty slots (and empty rows) collapse.
	 * CSS classes: "{prefix}__row {prefix}-row--{dir} {prefix}-j-{justify} {prefix}-a-{align}".
	 */
	function sc_card_rows_render( $rows, $slot_map, $prefix ) {
		$out = '';
		foreach ( (array) $rows as $row ) {
			$cells = '';
			foreach ( (array) $row['slots'] as $sk ) {
				if ( isset( $slot_map[ $sk ] ) && '' !== $slot_map[ $sk ] ) { $cells .= $slot_map[ $sk ]; }
			}
			if ( '' === $cells ) { continue; }
			$cls = $prefix . '__row'
				. ' ' . $prefix . '-row--' . preg_replace( '/[^a-z]/', '', $row['dir'] )
				. ' ' . $prefix . '-j-' . preg_replace( '/[^a-z]/', '', $row['justify'] )
				. ' ' . $prefix . '-a-' . preg_replace( '/[^a-z]/', '', $row['align'] )
				. ( ! empty( $row['reverse'] ) ? ' ' . $prefix . '-row--reverse' : '' );
			$out .= '<div class="' . esc_attr( $cls ) . '">' . $cells . '</div>';
		}
		return $out;
	}
endif;

if ( ! function_exists( 'sc_get_image_style_choices' ) ) :
	/**
	 * Image Style choices for the `image_style` select: `imgs-{slug} => Name`, with a
	 * blank "None" prepended. The slug matches the generated `.imgs-{slug}` class in
	 * css-tokens.php. Adding a style in Theme Settings → Components → Image Styles
	 * instantly shows up here.
	 */
	function sc_get_image_style_choices() {
		$out = array( '' => __( 'None', 'fw' ) );
		if ( ! function_exists( 'unysonplus_get_image_style_presets' ) ) { return $out; }
		$slug_map = function_exists( 'unysonplus_image_style_preset_slug_map' )
			? unysonplus_image_style_preset_slug_map()
			: array();
		foreach ( unysonplus_get_image_style_presets() as $s ) {
			if ( ! is_array( $s ) || empty( $s['id'] ) ) { continue; }
			$id = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $s['id'] );
			if ( $id === '' ) { continue; }
			$slug = isset( $slug_map[ $id ] ) ? $slug_map[ $id ] : $id;
			$name = ! empty( $s['style_name'] ) ? $s['style_name'] : $s['id'];
			$out[ 'imgs-' . $slug ] = $name;
		}
		return $out;
	}
endif;

if ( ! function_exists( 'sc_image_style_field' ) ) :
	/**
	 * The shared "Image Style" preset picker any element with an image drops into its
	 * options (crop, corners, mask, filter, scrim). Consumes the Theme Settings →
	 * Components → Image Styles library. Saved value is a flat `imgs-{slug}` string.
	 */
	function sc_image_style_field( $args = array() ) {
		$a = array_merge( array(
			'label' => __( 'Image Style', 'fw' ),
			'desc'  => __( 'Apply a reusable Image Style (crop, corners, mask, filter, scrim) to this image. Manage presets in Theme Settings → Components → Image Styles.', 'fw' ),
			'value' => '',
		), $args );
		// image-style-picker: a live-preview popover (mirrors the Box Style / Button
		// pickers) — falls back to a plain select if the option type isn't registered.
		return array(
			'type'    => class_exists( 'FW_Option_Type_Image_Style_Picker' ) ? 'image-style-picker' : 'select',
			'label'   => $a['label'],
			'desc'    => $a['desc'],
			'value'   => $a['value'],
			'choices' => sc_get_image_style_choices(),
		);
	}
endif;

if ( ! function_exists( 'sc_image_style_class' ) ) :
	/**
	 * Read + validate a saved Image Style value into a safe `imgs-{slug}` class (or ''
	 * when unset / malformed). The shared reader for every element that consumes
	 * sc_image_style_field(), so validation lives in one place. The class goes on the
	 * image WRAPPER (the `.imgs-wrap` base rule consumes the preset's token vars).
	 *
	 * @param array  $atts the shortcode atts.
	 * @param string $key  the option id (default 'image_style').
	 * @return string a `imgs-{slug}` class, or ''.
	 */
	function sc_image_style_class( $atts, $key = 'image_style' ) {
		$v = function_exists( 'sc_get' ) ? sc_get( $key, $atts, '' ) : ( isset( $atts[ $key ] ) ? $atts[ $key ] : '' );
		return ( is_string( $v ) && preg_match( '/^imgs-[a-z0-9_-]+$/i', $v ) ) ? $v : '';
	}
endif;

if ( ! function_exists( 'sc_get_table_preset_choices' ) ) :
	/**
	 * Table Preset choices for the Table shortcode's `table-style-picker` field:
	 * `tbl-{slug} => Name`, with a blank "None" prepended. The slug matches the
	 * generated CSS class in css-tokens.php. Adding a preset in Shortcode Settings →
	 * Components → Tables instantly shows up here.
	 */
	function sc_get_table_preset_choices() {
		$out = array( '' => __( 'None', 'fw' ) );
		if ( ! function_exists( 'unysonplus_get_table_presets' ) ) { return $out; }
		$slug_map = function_exists( 'unysonplus_table_preset_slug_map' )
			? unysonplus_table_preset_slug_map()
			: array();
		foreach ( unysonplus_get_table_presets() as $tp ) {
			if ( empty( $tp['id'] ) ) { continue; }
			$id = sc_sanitize_class( $tp['id'] );
			if ( $id === '' ) { continue; }
			$slug = isset( $slug_map[ $id ] ) ? $slug_map[ $id ] : $id;
			$name = ! empty( $tp['preset_name'] ) ? $tp['preset_name'] : $tp['id'];
			$out[ 'tbl-' . $slug ] = $name;
		}
		return $out;
	}
endif;

if ( ! function_exists( 'sc_get_font_size_preset_choices' ) ) :
	/** Builds select choices from font-size/text-style presets that set any typographic property. */
	function sc_get_font_size_preset_choices() {
		$out = array( '' => __( 'Default', 'fw' ) );
		if ( ! function_exists( 'unysonplus_get_font_size_presets' ) ) { return $out; }
		foreach ( unysonplus_get_font_size_presets() as $entry ) {
			// A Text Style is pickable if it sets ANY typographic property — not just
			// a size (a style-only preset, e.g. an eyebrow, sets only weight/tracking).
			$has_style = function_exists( 'unysonplus_text_style_is_set' )
				? unysonplus_text_style_is_set( $entry )
				: ( ! empty( $entry['size'] ) || ! empty( $entry['weight'] ) || ! empty( $entry['transform'] ) );
			if ( ! $has_style ) { continue; }
			if ( empty( $entry['name'] ) ) { continue; }
			$slug = trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $entry['name'] ) ), '-' );
			if ( $slug === '' ) { continue; }
			$class = 'font-' . $slug;
			$out[ $class ] = $entry['name'];
		}
		return $out;
	}
endif;

/* -----------------------------------------------------------------------------
 * The standard Styling-tab field set
 * -------------------------------------------------------------------------- */

if ( ! function_exists( 'sc_styling_att_keys' ) ) :
	/**
	 * Single source of truth for the att keys that the Styling tab produces.
	 * Used by sc_needs_wrapper() and sc_apply_styling_classes() so adding a
	 * new field only requires updating one place.
	 */
	function sc_styling_att_keys() {
		return array(
			// Typography & Colors
			'text_color', 'bg_color', 'font_size_preset',
			// Margins
			'margin', 'margin_top', 'margin_bottom', 'margin_start', 'margin_end',
			// Paddings
			'padding', 'padding_top', 'padding_bottom', 'padding_start', 'padding_end',
		);
	}
endif;

/*
 * NOTE: the former `sc_get_styling_fields()` aggregator was removed in
 * shortcodes 1.4.49. Each shortcode now writes its Styling tab inline in
 * its own options.php — the tab varied enough per shortcode that the
 * skip/extras/compact_colors indirection cost more than it saved. The
 * per-field builders below (`sc_color_field_compact()`, `sc_font_size_field()`,
 * the `'type' => 'spacing'` composite, `sc_styling_help_text()`) are still
 * the canonical way to declare each field; shortcodes just compose them
 * directly now.
 */

/* -----------------------------------------------------------------------------
 * View helper — should the wrapper render?
 * -------------------------------------------------------------------------- */

if ( ! function_exists( 'sc_needs_wrapper' ) ) :
	/**
	 * Decide whether a shortcode view.php should render its wrapper element.
	 * Returns true if any of the wrapper-affecting atts are set. Filter
	 * `sc_needs_wrapper` lets future tabs opt in without per-shortcode edits.
	 */
	function sc_needs_wrapper( $atts ) {
		if ( ! is_array( $atts ) ) { return false; }

		// Advanced tab — CSS ID / Class
		if ( ! empty( $atts['css_id'] ) || ! empty( $atts['css_class'] ) ) { return true; }

		// Colour mode (8d) rides on the wrapper too.
		if ( ! empty( $atts['color_mode'] ) ) { return true; }

		// Freeform placement (7h): the box rides on the wrapper (sc_build_wrapper_attr).
		if ( ! empty( $atts['free_box'] ) ) { return true; }

		// Advanced tab — per-element Custom CSS. The wrapper MUST render so it carries
		// the `.u{hash}` scope class that the element's `selector`-scoped Custom CSS
		// (aggregated by dynamic-css.php) targets — otherwise the rule has nothing to
		// hook and the element's own Custom CSS silently never applies.
		if ( ! empty( $atts['custom_css'] ) ) { return true; }

		// Advanced tab — Custom HTML Attributes (any non-empty row)
		if ( ! empty( $atts['custom_attrs'] ) && is_array( $atts['custom_attrs'] ) ) {
			foreach ( $atts['custom_attrs'] as $row ) {
				if ( ! empty( $row['name'] ) ) { return true; }
			}
		}

		// Styling tab — colors. These are compact-picker values that are ALWAYS
		// a non-empty array { predefined:'', custom:'' } even when nothing is
		// picked, so naive empty() is wrong. Use the same normalizer the wrapper
		// uses: a truly-set value yields a class or an inline style.
		foreach ( array( 'text_color' => 'text', 'bg_color' => 'bg' ) as $key => $kind ) {
			if ( isset( $atts[ $key ] ) && function_exists( 'sc_normalize_color_value' ) ) {
				$norm = sc_normalize_color_value( $atts[ $key ], $kind );
				if ( $norm['class'] !== '' || $norm['style'] !== '' ) { return true; }
			}
		}

		// Styling tab — remaining scalar keys (font size preset + flat margins/
		// paddings). These are plain strings, so empty() is the right test.
		foreach ( sc_styling_att_keys() as $k ) {
			if ( $k === 'text_color' || $k === 'bg_color' ) { continue; } // handled above
			if ( ! empty( $atts[ $k ] ) ) { return true; }
		}

		// Spacing composite att — naive empty() is wrong here because the
		// default value tree has every slot keyed but empty, so empty() = false
		// even when the user hasn't picked anything. Walk the leaves instead.
		if ( ! empty( $atts['spacing'] ) && sc_spacing_has_value( $atts['spacing'] ) ) {
			return true;
		}

		// Animations tab — an entrance effect is chosen when animation.effect is set & not 'none'.
		if ( isset( $atts['animation']['effect'] ) && $atts['animation']['effect'] !== 'none' && $atts['animation']['effect'] !== '' ) {
			return true;
		}
		// … and an Exit Animation needs the wrapper too (it carries the data-sc-exit attributes).
		if ( isset( $atts['exit_animation']['effect'] ) && $atts['exit_animation']['effect'] !== 'none' && $atts['exit_animation']['effect'] !== '' ) {
			return true;
		}

		/** Filters whether a shortcode's styling atts require a wrapper element, defaulting to false so custom atts can force one. */
		return apply_filters( 'sc_needs_wrapper', false, $atts );
	}
endif;

if ( ! function_exists( 'sc_wrapper_is_bare' ) ) :
	/**
	 * True when the wrapper carries NOTHING that needs a dedicated element — so a
	 * shortcode with its own layout container (e.g. image-content's CSS-grid div)
	 * can merge the wrapper's identity onto that container and emit one fewer <div>.
	 *
	 * It extends sc_needs_wrapper() (which covers CSS ID/Class, Custom CSS, Custom
	 * Attributes, colors, the Margin & Padding composite, font size and animation)
	 * with the three Advanced-tab items that helper doesn't check but which DO land
	 * on the wrapper: Responsive Hide, Overflow and Position (+ a raw css_style).
	 *
	 * @return bool True = safe to merge (wrapper is empty); false = keep the wrapper.
	 */
	function sc_wrapper_is_bare( $atts ) {
		if ( ! is_array( $atts ) ) { return false; }
		if ( sc_needs_wrapper( $atts ) ) { return false; }

		if ( ! empty( $atts['css_style'] ) ) { return false; }

		if ( ! empty( $atts['responsive_hide'] ) && is_array( $atts['responsive_hide'] )
			&& array_filter( $atts['responsive_hide'] ) ) {
			return false;
		}
		if ( ! empty( $atts['element_overflow'] )
			&& in_array( $atts['element_overflow'], array( 'hidden', 'auto', 'scroll', 'clip' ), true ) ) {
			return false;
		}
		if ( ! empty( $atts['element_position'] ) && function_exists( 'sc_position_style' )
			&& sc_position_style( $atts ) !== '' ) {
			return false;
		}
		return true;
	}
endif;

if ( ! function_exists( 'sc_enqueue_lightbox' ) ) :
	/**
	 * Enqueue the shared, dependency-free lightbox (overlay CSS + delegated-handler JS).
	 * Any `<a href="<full>" data-fw-lightbox="<group>">` (optional `data-fw-caption`)
	 * opens it on click. Used by the Gallery and Media Image shortcodes; the assets live
	 * beside the gallery (its original home) but carry a neutral `fw-lightbox` handle so
	 * ANY shortcode can reuse them and the file loads once. Safe to call repeatedly.
	 */
	function sc_enqueue_lightbox() {
		if ( is_admin() ) { return; }
		$ext = function_exists( 'fw_ext' ) ? fw_ext( 'shortcodes' ) : null;
		if ( ! $ext ) { return; }
		$ver  = ( $ext->manifest ) ? $ext->manifest->get_version() : false;
		$base = '/shortcodes/gallery/static';
		wp_enqueue_style( 'fw-lightbox', $ext->get_declared_URI( $base . '/css/lightbox.css' ), array(), $ver );
		wp_enqueue_script( 'fw-lightbox', $ext->get_declared_URI( $base . '/js/lightbox.js' ), array(), $ver, true );
	}
endif;

/* -----------------------------------------------------------------------------
 * Frontend wiring — Styling-tab atts → wrapper classes (default behavior)
 * -------------------------------------------------------------------------- */

/* -----------------------------------------------------------------------------
 * Wire the framework's spacing scale into the standalone spacing option type
 * -------------------------------------------------------------------------- */

/**
 * `Fw_Option_Type_Spacing` ships theme-agnostic — its built-in default scale
 * is Bootstrap 5's $spacers, and it exposes `fw_option_type_spacing_scale`
 * as its only escape hatch for site-wide overrides. This hookup plugs the
 * existing `unysonplus_get_spacing_scale()` (Theme Settings → General →
 * Spacing on unysonplus-theme, or plugin defaults from `presets.php` on any
 * other theme) into that filter — so editing the scale in one place still
 * propagates to every Margin & Padding dropdown produced by the option
 * type, with no direct coupling between the type's source file and any
 * theme-specific function.
 */
add_filter( 'fw_option_type_spacing_scale', function ( $scale ) {
	if ( function_exists( 'unysonplus_get_spacing_scale' ) ) {
		$custom = unysonplus_get_spacing_scale();
		if ( is_array( $custom ) && ! empty( $custom ) ) {
			return $custom;
		}
	}
	return $scale;
}, 10, 1 );

if ( ! function_exists( 'sc_apply_styling_classes' ) ) :
	/**
	 * Append Styling-tab picks to a wrapper's class list.
	 *
	 * Reads two shapes for back-compat:
	 *  - Legacy flat keys (margin, margin_top, padding_bottom, …) — produced by
	 *    pre-spacing-composite saves and by the still-supported sc_spacing_field()
	 *    helper (used by section.padding_top/bottom and accordion.item_spacing).
	 *  - The new nested `spacing` att — produced by the composite spacing option
	 *    type each shortcode now declares inline in its Styling tab.
	 *
	 * Both flow through the same sc_sanitize_class() filter and end up in the
	 * same flat class list. Existing posts saved before the composite migration
	 * keep rendering correctly.
	 */
	function sc_apply_styling_classes( $attr, $atts ) {
		if ( ! is_array( $atts ) ) { return $attr; }
		$classes = array();
		$styles  = array();
		foreach ( sc_styling_att_keys() as $k ) {
			if ( empty( $atts[ $k ] ) ) { continue; }

			// text_color / bg_color may arrive in either shape — the legacy
			// plain string from `sc_color_field()` OR the {predefined,
			// custom} array from `sc_color_field_compact()`. Funnel both
			// through the normaliser so the result is unambiguous: a class
			// (the `predefined` slug or the legacy string) goes onto the
			// wrapper's class list, a `custom` hex goes into inline style.
			if ( $k === 'text_color' || $k === 'bg_color' ) {
				$norm = sc_normalize_color_value( $atts[ $k ], $k === 'bg_color' ? 'bg' : 'text' );
				if ( $norm['class'] !== '' ) {
					$cls = sc_sanitize_class( $norm['class'] );
					if ( $cls !== '' ) { $classes[] = $cls; }
				}
				if ( $norm['style'] !== '' ) {
					$styles[] = $norm['style'];
				}
				continue;
			}

			// Responsive spacing: a { base, md, lg } value (from sc_spacing_field
			// with 'responsive' => true — e.g. Section Top/Bottom Spacing) emits one
			// utility class per device. `base` applies at all widths; md/lg inject the
			// Bootstrap breakpoint infix after the prefix so they override from that
			// breakpoint up (`pt-3` -> `pt-md-3`). A scalar keeps the legacy behaviour.
			if ( is_array( $atts[ $k ] )
				&& in_array( $k, array( 'margin', 'margin_top', 'margin_bottom', 'margin_start', 'margin_end', 'padding', 'padding_top', 'padding_bottom', 'padding_start', 'padding_end' ), true ) ) {
				foreach ( array_map( function ( $i ) { return ltrim( $i, '-' ); }, function_exists( 'fw_breakpoint_layers' ) ? fw_breakpoint_layers() : array( 'base' => '', 'md' => '-md', 'lg' => '-lg', 'xl' => '-xl' ) ) as $layer => $infix ) { // breakpoints.php
					$raw = isset( $atts[ $k ][ $layer ] ) ? (string) $atts[ $k ][ $layer ] : '';
					if ( $raw === '' ) { continue; }
					$cls = sc_sanitize_class( $raw );
					if ( $cls === '' ) { continue; }
					if ( $infix !== '' ) {
						// Insert the breakpoint infix right after the utility prefix — works for
						// both scale slugs (pt-3 -> pt-md-3) and arbitrary values (pt-[40px] ->
						// pt-md-[40px]), which a naive first-hyphen split would mangle.
						$cls = preg_replace( '/^((?:m|p|g)(?:x|y|t|b|s|e|l|r)?)-/', '${1}-' . $infix . '-', $cls, 1 );
					}
					$classes[] = $cls;
				}
				continue;
			}

			$val = sc_sanitize_class( $atts[ $k ] );
			if ( $val !== '' ) { $classes[] = $val; }
		}
		if ( ! empty( $atts['spacing'] ) ) {
			$classes = array_merge( $classes, sc_flatten_spacing_value( $atts['spacing'] ) );
		}
		if ( $classes ) {
			$existing      = isset( $attr['class'] ) ? $attr['class'] : '';
			$attr['class'] = trim( $existing . ' ' . implode( ' ', $classes ) );
		}
		if ( $styles ) {
			$extra    = implode( '; ', $styles );
			$existing = isset( $attr['style'] ) ? rtrim( $attr['style'], "; \t\n\r\0\x0B" ) : '';
			$attr['style'] = $existing === ''
				? $extra . ';'
				: $existing . '; ' . $extra . ';';
		}
		return $attr;
	}
endif;
add_filter( 'sc_build_wrapper_attr', 'sc_apply_styling_classes', 30, 2 );

/* -----------------------------------------------------------------------------
 * Admin UX — colored / sized <option> previews
 * -------------------------------------------------------------------------- */

if ( ! function_exists( 'sc_emit_color_select_admin_css' ) ) :
	/**
	 * Color each <option> in any Styling-tab color dropdown according to its
	 * palette color. Scoped by `select.sc-color-text` and `select.sc-color-bg`,
	 * which sc_color_field() adds automatically — so adding a new custom color
	 * field (via sc_color_field) gets the visual preview for free, with no
	 * change needed to this emitter.
	 *
	 * Chrome / Firefox / Edge honor <option> coloring. Safari ignores it (plain
	 * text fallback) — same trade-off as any native-select-styling approach.
	 */
	function sc_emit_color_select_admin_css() {
		if ( ! function_exists( 'unysonplus_get_color_presets' ) ) { return; }
		$presets = unysonplus_get_color_presets();
		if ( empty( $presets ) ) { return; }
		echo '<style id="sc-color-select-admin">';
		foreach ( $presets as $entry ) {
			if ( empty( $entry['name'] ) || empty( $entry['color'] ) ) { continue; }
			$slug = trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $entry['name'] ) ), '-' );
			if ( $slug === '' ) { continue; }
			$hex = function_exists( 'sanitize_hex_color' ) ? sanitize_hex_color( $entry['color'] ) : $entry['color'];
			if ( empty( $hex ) ) { continue; }

			// Light colours (white, near-white, lime, yellow…) would render
			// invisibly on the dropdown's white background. Force a dark
			// contrast backdrop so the option label stays visible at rest;
			// the swatch is still the picked colour. Bg flavour: invert the
			// overlay text to dark when the bg itself is light.
			$is_light  = sc_color_is_light( $hex );
			$text_bg   = $is_light ? "background-color:#444 !important;"        : '';
			$bg_text   = $is_light ? '#000'                                     : '#fff';

			echo "select.sc-color-text option[value=\"text-{$slug}\"]{color:{$hex} !important;{$text_bg}font-weight:600;}";
			echo "select.sc-color-bg option[value=\"bg-{$slug}\"]{background-color:{$hex} !important;color:{$bg_text} !important;}";
		}
		echo '</style>';
	}
endif;
add_action( 'admin_head', 'sc_emit_color_select_admin_css' );

if ( ! function_exists( 'sc_emit_color_preset_select_admin_css' ) ) :
	/**
	 * Colour each <option> in dropdowns whose value is a raw Color Preset slug
	 * (vs. utility-class values handled by sc_emit_color_select_admin_css).
	 * Two flavours:
	 *   select.sc-color-preset-text → options get colored TEXT
	 *   select.sc-color-preset-bg   → options get a colored BACKGROUND
	 *
	 * Used by Theme Settings → Buttons (each row has 4 such selects).
	 */
	function sc_emit_color_preset_select_admin_css() {
		if ( ! function_exists( 'unysonplus_get_color_presets' ) ) { return; }
		$presets = unysonplus_get_color_presets();
		if ( empty( $presets ) ) { return; }
		echo '<style id="sc-color-preset-select-admin">';
		foreach ( $presets as $entry ) {
			if ( empty( $entry['name'] ) || empty( $entry['color'] ) ) { continue; }
			$slug = trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $entry['name'] ) ), '-' );
			if ( $slug === '' ) { continue; }
			$hex = function_exists( 'sanitize_hex_color' ) ? sanitize_hex_color( $entry['color'] ) : $entry['color'];
			if ( empty( $hex ) ) { continue; }

			// Same contrast handling as sc_emit_color_select_admin_css —
			// keep white/near-white options visible at rest.
			$is_light = sc_color_is_light( $hex );
			$text_bg  = $is_light ? "background-color:#444 !important;" : '';
			$bg_text  = $is_light ? '#000'                              : '#fff';

			echo "select.sc-color-preset-text option[value=\"{$slug}\"]{color:{$hex} !important;{$text_bg}font-weight:600;}";
			echo "select.sc-color-preset-bg option[value=\"{$slug}\"]{background-color:{$hex} !important;color:{$bg_text} !important;}";
		}
		echo '</style>';
	}
endif;
add_action( 'admin_head', 'sc_emit_color_preset_select_admin_css' );

if ( ! function_exists( 'sc_emit_font_size_select_admin_css' ) ) :
	/**
	 * Size each <option> in any Styling-tab font-size dropdown proportionally
	 * to its preset value. Linear-mapped to [12, 32]px so the dropdown stays
	 * usable while preserving relative ordering. Scoped by `select.sc-font-size`,
	 * which sc_font_size_field() adds automatically.
	 */
	function sc_emit_font_size_select_admin_css() {
		if ( ! function_exists( 'unysonplus_get_font_size_presets' ) ) { return; }
		$presets = unysonplus_get_font_size_presets();
		if ( empty( $presets ) ) { return; }

		$sizes = array();
		foreach ( $presets as $entry ) {
			if ( ! empty( $entry['size'] ) && is_numeric( $entry['size'] ) ) {
				$sizes[] = floatval( $entry['size'] );
			}
		}
		if ( empty( $sizes ) ) { return; }

		$min_actual = min( $sizes );
		$max_actual = max( $sizes );
		$disp_min   = 12;
		$disp_max   = 32;

		echo '<style id="sc-font-size-select-admin">';
		foreach ( $presets as $entry ) {
			if ( empty( $entry['size'] ) || ! is_numeric( $entry['size'] ) ) { continue; }

			if ( empty( $entry['name'] ) ) { continue; }
			$slug = trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $entry['name'] ) ), '-' );
			if ( $slug === '' ) { continue; }
			$class = 'font-' . $slug;

			$size = floatval( $entry['size'] );
			if ( $max_actual > $min_actual ) {
				$ratio     = ( $size - $min_actual ) / ( $max_actual - $min_actual );
				$displayed = round( $disp_min + $ratio * ( $disp_max - $disp_min ) );
			} else {
				$displayed = $disp_min;
			}

			echo "select.sc-font-size option[value=\"{$class}\"]{font-size:{$displayed}px;line-height:1.2;}";
		}
		echo '</style>';
	}
endif;
add_action( 'admin_head', 'sc_emit_font_size_select_admin_css' );

if ( ! function_exists( 'sc_emit_button_style_select_admin_css' ) ) :
	/**
	 * Color each <option> in the Button shortcode's Style dropdown by the
	 * corresponding Button Preset's DEFAULT-state text/background colors, so the
	 * dropdown previews each preset. Same pattern as sc_emit_color_select_admin_css.
	 * Scoped by `select.sc-button-style`.
	 *
	 * Reads the nested SKIN shape: $bp['states']['default']['text_color'|'bg_color']
	 * are compact-picker values { predefined: <color-preset-slug>, custom: '#hex' }.
	 * Resolves predefined slugs via the Color Presets lookup (custom hex wins).
	 * Outline / link presets (no background) preview as colored text on a neutral
	 * backdrop. Chrome/Firefox/Edge honor option styling; Safari plain-text falls back.
	 */
	function sc_emit_button_style_select_admin_css() {
		if ( ! function_exists( 'unysonplus_get_button_color_presets' ) ) { return; }
		if ( ! function_exists( 'unysonplus_color_preset_slug_map' ) )    { return; }
		$presets = unysonplus_get_button_color_presets();
		if ( empty( $presets ) ) { return; }
		$slug_to_hex = unysonplus_color_preset_slug_map();

		// Resolve a compact color value { predefined, custom } (or legacy slug
		// string) to a hex. Custom wins; else map the predefined slug.
		$resolve = function ( $v ) use ( $slug_to_hex ) {
			if ( is_array( $v ) ) {
				$custom = isset( $v['custom'] ) ? trim( (string) $v['custom'] ) : '';
				if ( $custom !== '' ) { return $custom; }
				$v = isset( $v['predefined'] ) ? (string) $v['predefined'] : '';
			}
			$v = (string) $v;
			if ( $v === '' ) { return ''; }
			if ( $v[0] === '#' ) { return $v; }
			// Tolerate text-/bg-/border- prefixes from legacy utility-class values.
			$slug = preg_replace( '/^(text|bg|background|border)-/', '', $v );
			if ( isset( $slug_to_hex[ $v ] ) )    { return $slug_to_hex[ $v ]; }
			if ( isset( $slug_to_hex[ $slug ] ) ) { return $slug_to_hex[ $slug ]; }
			return '';
		};

		// Readable name-based class slug — must match css-tokens + the dropdown
		// choice value so the right <option> gets the preview styling.
		$slug_map = function_exists( 'unysonplus_button_preset_slug_map' )
			? unysonplus_button_preset_slug_map()
			: array();

		echo '<style id="sc-button-style-select-admin">';
		foreach ( $presets as $bp ) {
			if ( ! is_array( $bp ) || empty( $bp['id'] ) ) { continue; }
			$id = sc_sanitize_class( $bp['id'] );
			if ( $id === '' ) { continue; }
			$slug = isset( $slug_map[ $id ] ) ? $slug_map[ $id ] : $id;

			// Default-state colors from the nested states shape; fall back to the
			// legacy flat keys so pre-tabs saved presets still preview.
			$def = ( isset( $bp['states']['default'] ) && is_array( $bp['states']['default'] ) )
				? $bp['states']['default'] : array();
			$nt = $resolve( $def['text_color'] ?? ( $bp['normal_text_color'] ?? '' ) );
			$nb = $resolve( $def['bg_color']   ?? ( $bp['normal_bg_color']   ?? '' ) );

			$parts = array();
			if ( $nb !== '' ) {
				// Filled preset: text on its bg (force dark text if bg is light).
				if ( $nt !== '' ) {
					$nt_for_option = sc_color_is_light( $nb ) ? '#000' : $nt;
					$parts[] = "color:{$nt_for_option} !important";
				}
				$parts[] = "background-color:{$nb} !important";
			} elseif ( $nt !== '' ) {
				// Outline / link preset (no bg): colored text; if the color is
				// light, add a dark backdrop so the label stays visible.
				$parts[] = "color:{$nt} !important";
				if ( sc_color_is_light( $nt ) ) { $parts[] = 'background-color:#444 !important'; }
			}
			if ( $parts ) {
				$parts[] = 'font-weight:600';
				echo "select.sc-button-style option[value=\"btn-{$slug}\"]{" . implode( ';', $parts ) . ";}";
			}
		}
		echo '</style>';
	}
endif;
add_action( 'admin_head', 'sc_emit_button_style_select_admin_css' );

if ( ! function_exists( 'sc_emit_button_size_select_admin_css' ) ) :
	/**
	 * Size each <option> in the Button shortcode's Size dropdown by the
	 * corresponding Button Size Preset's font_size. Mirrors
	 * sc_emit_font_size_select_admin_css's approach but uses raw px values
	 * directly (typical button sizes are 12px–22px, all readable in the
	 * dropdown without normalisation).
	 *
	 * Scoped by `select.sc-button-size`.
	 */
	function sc_emit_button_size_select_admin_css() {
		if ( ! function_exists( 'unysonplus_get_button_size_presets' ) ) { return; }
		$presets = unysonplus_get_button_size_presets();
		if ( empty( $presets ) ) { return; }

		echo '<style id="sc-button-size-select-admin">';
		foreach ( $presets as $bs ) {
			if ( ! is_array( $bs ) || empty( $bs['slug'] ) ) { continue; }
			$slug = sc_sanitize_class( $bs['slug'] );
			if ( $slug === '' ) { continue; }

			// font_size is a unit-input array { value, unit } (legacy: string).
			$font_size = ( is_array( $bs['font_size'] ?? null ) && class_exists( 'FW_Option_Type_Unit_Input' ) )
				? FW_Option_Type_Unit_Input::to_string( $bs['font_size'] )
				: trim( (string) ( $bs['font_size'] ?? '' ) );
			if ( $font_size === '' ) { continue; }

			echo "select.sc-button-size option[value=\"btn-{$slug}\"]{font-size:{$font_size};line-height:1.4;font-weight:500;}";
		}
		echo '</style>';
	}
endif;
add_action( 'admin_head', 'sc_emit_button_size_select_admin_css' );

if ( ! function_exists( 'sc_emit_button_preview_saved_css' ) ) :
	/**
	 * Saved-state colour rules for Theme Settings → Buttons preview spans.
	 * The addable-box template's inline `<style>` provides live-edit updates,
	 * but it gets re-rendered (and briefly cleared for siblings) when postbox
	 * toggles fire. This admin_head emitter gives every `.btn-preview-{id}`
	 * a stable baseline so toggling one row doesn't blank another row's
	 * preview. No `!important` — the inline rule still wins (DOM-late source
	 * order, same specificity) when present.
	 */
	function sc_emit_button_preview_saved_css() {
		if ( ! function_exists( 'unysonplus_get_button_color_presets' ) ) { return; }
		if ( ! function_exists( 'unysonplus_color_preset_slug_map' ) )    { return; }
		$presets = unysonplus_get_button_color_presets();
		if ( empty( $presets ) ) { return; }
		$slug_to_hex = unysonplus_color_preset_slug_map();

		echo '<style id="sc-button-preview-saved">';
		foreach ( $presets as $bp ) {
			if ( ! is_array( $bp ) || empty( $bp['id'] ) ) { continue; }
			$id = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $bp['id'] );
			if ( $id === '' ) { continue; }

			$nt_slug = isset( $bp['normal_text_color'] ) ? (string) $bp['normal_text_color'] : '';
			$nb_slug = isset( $bp['normal_bg_color'] )   ? (string) $bp['normal_bg_color']   : '';
			$nt = isset( $slug_to_hex[ $nt_slug ] ) ? $slug_to_hex[ $nt_slug ] : '';
			$nb = isset( $slug_to_hex[ $nb_slug ] ) ? $slug_to_hex[ $nb_slug ] : '';

			$parts = array();
			if ( $nt !== '' ) { $parts[] = "color:{$nt}"; }
			if ( $nb !== '' ) { $parts[] = "background:{$nb}"; }
			if ( ! empty( $parts ) ) {
				echo ".btn-preview-{$id}{" . implode( ';', $parts ) . ";min-width:160px;}";
			}
		}
		echo '</style>';
	}
endif;
add_action( 'admin_head', 'sc_emit_button_preview_saved_css' );

if ( ! function_exists( 'sc_emit_button_size_preview_saved_css' ) ) :
	/**
	 * Saved-state rules for Theme Settings → Buttons → Sizes preview spans.
	 * The addable-box template's inline `<style>` provides live-edit updates,
	 * but it gets re-rendered (and briefly cleared for siblings) when postbox
	 * toggles fire. This admin_head emitter gives every `.btn-size-preview-{id}`
	 * a stable baseline so toggling one row doesn't blank another row's preview.
	 * No `!important` — the inline rule still wins (DOM-late source order)
	 * when present, so live-edit isn't blocked.
	 */
	function sc_emit_button_size_preview_saved_css() {
		if ( ! function_exists( 'unysonplus_get_button_size_presets' ) ) { return; }
		$presets = unysonplus_get_button_size_presets();
		if ( empty( $presets ) ) { return; }

		echo '<style id="sc-button-size-preview-saved">';
		foreach ( $presets as $bs ) {
			if ( ! is_array( $bs ) || empty( $bs['id'] ) ) { continue; }
			$id = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $bs['id'] );
			if ( $id === '' ) { continue; }

			// Size values may be unit-input arrays { value, unit }, a legacy
			// 4-side padding array, or plain strings — resolve any shape.
			$size_len = function ( $v ) {
				if ( is_array( $v ) && class_exists( 'FW_Option_Type_Unit_Input' ) ) {
					return FW_Option_Type_Unit_Input::to_string( $v );
				}
				return is_array( $v ) ? '' : trim( (string) $v );
			};

			$parts = array();

			$fs = $size_len( $bs['font_size'] ?? '' );
			if ( $fs !== '' ) { $parts[] = "font-size:{$fs}"; }

			if ( ! empty( $bs['line_height'] ) ) { $parts[] = "line-height:{$bs['line_height']}"; }

			$py = $size_len( $bs['padding_y'] ?? '' );
			$px = $size_len( $bs['padding_x'] ?? '' );
			if ( $py !== '' || $px !== '' ) {
				$parts[] = 'padding:' . ( $py !== '' ? $py : '0' ) . ' ' . ( $px !== '' ? $px : '0' );
			} elseif ( is_array( $bs['padding'] ?? null )
			     && isset( $bs['padding']['top'], $bs['padding']['right'], $bs['padding']['bottom'], $bs['padding']['left'] )
			     && ( $bs['padding']['top'] !== '' || $bs['padding']['right'] !== '' || $bs['padding']['bottom'] !== '' || $bs['padding']['left'] !== '' ) ) {
				$parts[] = "padding:{$bs['padding']['top']} {$bs['padding']['right']} {$bs['padding']['bottom']} {$bs['padding']['left']}";
			}

			$rad = $size_len( $bs['border_radius'] ?? '' );
			if ( $rad !== '' ) { $parts[] = "border-radius:{$rad}"; }
			if ( function_exists( 'unysonplus_corner_shape_decl' ) ) {
				$cs = unysonplus_corner_shape_decl( $bs['corner_smoothing'] ?? '' );
				if ( $cs !== '' ) { $parts[] = $cs; }
			}

			// The preview must SIZE like the front-end `.btn-{slug}` rule (css-tokens.php) — line-height, the
			// min/max widths, and above all a FIXED min-height with inline-flex centring. Without these a
			// "Large" size that the source built as a 58px-tall pill with 10px type and no vertical padding
			// previewed as a tiny sliver next to a padded "Medium" giant — the exact opposite of the real render.
			if ( ! empty( $bs['line_height'] ) ) { $parts[] = 'line-height:' . preg_replace( '/[^0-9.a-z%]/i', '', (string) $bs['line_height'] ); }
			$min_w = $size_len( $bs['min_width'] ?? '' );
			if ( $min_w !== '' ) { $parts[] = "min-width:{$min_w}"; }
			$max_w = $size_len( $bs['max_width'] ?? '' );
			if ( $max_w !== '' ) { $parts[] = "max-width:{$max_w}"; }
			$min_h = $size_len( $bs['min_height'] ?? '' );
			if ( $min_h !== '' ) { $parts[] = "min-height:{$min_h}"; $parts[] = 'display:inline-flex'; $parts[] = 'align-items:center'; $parts[] = 'justify-content:center'; $parts[] = 'box-sizing:border-box'; }

			// Default fill so the preview reads as a real button, not a transparent shape.
			// Ride the brand PRIMARY preset (almost always present) with a hardcoded
			// fallback, NOT a specific palette slug like `--color-blue` — a curated
			// palette that drops Blue would otherwise leave the fill undefined and the
			// preview invisible.
			$parts[] = 'color:var(--color-white,#fff)';
			$parts[] = 'background-color:var(--color-primary,#6c757d)';
			$parts[] = 'border-color:var(--color-primary,#6c757d)';

			if ( ! empty( $parts ) ) {
				echo ".btn-size-preview-{$id}{" . implode( ';', $parts ) . ";}";
			}
		}
		echo '</style>';
	}
endif;
add_action( 'admin_head', 'sc_emit_button_size_preview_saved_css' );

if ( ! function_exists( 'sc_emit_button_hover_animation_preview_css' ) ) :
	/**
	 * Theme Settings → Buttons → Hover Animations row previews. Each row's template
	 * renders `<span class="btn btn-primary btnfx-preview-{id}">`; this admin_head
	 * emitter replays the saved CSS for that row with {{BTN}} -> .btnfx-preview-{id}
	 * and {{ANIM}} -> a per-id keyframes name, so hovering the row's button plays the
	 * effect. Mirrors the front-end generation in css-tokens.php (same scrub), but
	 * keyed by the box id (the template has the id, not the name-derived slug).
	 */
	function sc_emit_button_hover_animation_preview_css() {
		if ( ! function_exists( 'unysonplus_get_custom_hover_animations' ) ) { return; }
		// Only the Theme Settings screen shows these preview rows; nothing else in wp-admin needs the sheet.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && false === strpos( (string) $screen->id, 'fw-settings' ) ) { return; }
		$anims = unysonplus_get_custom_hover_animations();
		if ( empty( $anims ) ) { return; }

		echo '<style id="sc-button-hover-animation-preview">';
		foreach ( $anims as $ca ) {
			if ( ! is_array( $ca ) || empty( $ca['id'] ) ) { continue; }
			$id = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $ca['id'] );
			if ( $id === '' ) { continue; }

			$css = isset( $ca['css'] ) ? (string) $ca['css'] : '';
			if ( trim( $css ) === '' ) { continue; }

			// Same scrub as css-tokens: no markup / @import / script tricks.
			$css = preg_replace( '#</?(style|script)[^>]*>#i', '', $css );
			$css = str_replace( array( '<', '>' ), '', $css );
			$css = preg_replace( '/@import\b/i', '', $css );
			$css = preg_replace( '/javascript\s*:/i', '', $css );
			$css = preg_replace( '/expression\s*\(/i', '', $css );

			// {{SELECTOR}} is the library's token ({{BTN}} = legacy alias). Replacing only {{BTN}} left
			// `{{SELECTOR}}:hover{…}` in the sheet — its braces split the rule into a BARE `:hover{animation…}`,
			// a universal rule that hover-animated the entire wp-admin. Every token must resolve here.
			$css = function_exists( 'unysonplus_scope_preset_css' )
				? unysonplus_scope_preset_css( $css, ".btnfx-preview-{$id}", array( '{{ANIM}}' => "btnfxprev-{$id}" ) )
				: str_replace( array( '{{SELECTOR}}', '{{BTN}}', '{{ANIM}}' ), array( ".btnfx-preview-{$id}", ".btnfx-preview-{$id}", "btnfxprev-{$id}" ), $css );
			// Belt and braces: a rule whose selector is still a bare `:hover` / `{{…}}` leftover never ships.
			if ( strpos( $css, '{{' ) !== false ) { continue; }

			echo $css;
		}
		echo '</style>';
	}
endif;
add_action( 'admin_head', 'sc_emit_button_hover_animation_preview_css' );

if ( ! function_exists( 'sc_emit_button_admin_preview_css' ) ) :
	/**
	 * Theme Settings → Buttons → Color Presets renders each row's preview as
	 * `<span class="btn btn-preview-{id}">Name</span>` inside the postbox header.
	 * fw-settings.css supplies the base `.btn` shape, but its color/bg come from
	 * an inline `<style>` block that postbox-header CSS can steamroll. This
	 * emitter adds a more-specific rule that forces a visible button look in
	 * that exact context.
	 *
	 * Scoped to `.btn-preview-` only (not `btn-size-preview-`) so size previews
	 * can express their own font-size / padding / border-radius without being
	 * forced into a uniform 4px×14px/13px shape.
	 */
	function sc_emit_button_admin_preview_css() {
		echo '<style id="sc-button-admin-preview">'
			. '.fw-postbox .hndle .btn[class*="btn-preview-"]{display:inline-block;padding:4px 14px;margin:2px 0;border:1px solid currentColor;border-radius:4px;line-height:1.4;font-weight:500;font-size:13px;min-width:120px;text-align:center;text-decoration:none;}'
			. '</style>';
	}
endif;
add_action( 'admin_head', 'sc_emit_button_admin_preview_css' );

if ( ! function_exists( 'sc_emit_styling_admin_css' ) ) :
	/**
	 * Admin-CSS for the Styling tab — flexes the nested per-side group
	 * (`.fw-backend-options-group.sc-spacing-row`) so the 4 Top/Right/Bottom/Left
	 * dropdowns share a single row, and overrides short-select's fixed 100px
	 * width so they fill the available cell.
	 */
	function sc_emit_styling_admin_css() {
		echo '<style id="sc-styling-admin">'
			. '.fw-backend-options-group.sc-spacing-row{display:flex;flex-wrap:wrap;gap:0 12px;}'
			. '.fw-backend-options-group.sc-spacing-row > .fw-backend-option{flex:1 1 0;min-width:0;}'
			. '.fw-backend-options-group.sc-spacing-row > .fw-backend-option .fw-option-width-short{width:100% !important;}'
			. '</style>';
	}
endif;
add_action( 'admin_head', 'sc_emit_styling_admin_css' );

/* -------------------------------------------------------------------------
 * Bare mode: when Styling Presets is OFF (Page Builder settings), strip the
 * styling layer from every shortcode's options — the Styling tab and the
 * preset pickers (which depend on presets.css) — so the editor only offers
 * structure + the Advanced CSS ID/Class fields. One filter covers all 25+
 * shortcodes (fw_shortcode_get_options, class-fw-shortcode.php). Animation +
 * Advanced tabs and all Content options are left intact.
 * ------------------------------------------------------------------------- */

if ( ! function_exists( 'sc_remove_styling_options' ) ) :
	/**
	 * Recursively drop the `tab_styling` tab and any preset-picker option
	 * (button-style-picker / border-style-picker / table-style-picker), and
	 * prune containers (tab/box/group) that become empty as a result.
	 */
	function sc_remove_styling_options( $options ) {
		if ( ! is_array( $options ) ) {
			return $options;
		}
		$picker_types = array( 'button-style-picker', 'border-style-picker', 'table-style-picker' );
		$out = array();

		foreach ( $options as $id => $opt ) {
			if ( $id === 'tab_styling' ) {
				continue; // whole Styling tab
			}
			if ( is_array( $opt ) ) {
				if ( isset( $opt['type'] ) && in_array( $opt['type'], $picker_types, true ) ) {
					continue; // a preset picker field
				}
				if ( isset( $opt['options'] ) && is_array( $opt['options'] ) ) {
					$opt['options'] = sc_remove_styling_options( $opt['options'] );
					// Drop now-empty containers (e.g. a group that held only pickers).
					if ( empty( $opt['options'] )
						&& isset( $opt['type'] )
						&& in_array( $opt['type'], array( 'tab', 'box', 'group' ), true ) ) {
						continue;
					}
				}
			}
			$out[ $id ] = $opt;
		}

		return $out;
	}
endif;

if ( ! function_exists( 'sc_filter_styling_options' ) ) :
	/** Filters shortcode options, stripping the styling layer when styling presets are disabled. */
	function sc_filter_styling_options( $options, $tag = '' ) {
		// Styling on → no change. Off → strip the styling layer.
		if ( function_exists( 'unysonplus_styling_presets_enabled' ) && ! unysonplus_styling_presets_enabled() ) {
			return sc_remove_styling_options( $options );
		}
		return $options;
	}
endif;
add_filter( 'fw_shortcode_get_options', 'sc_filter_styling_options', 10, 2 );

if ( ! function_exists( 'sc_bg_pro_style' ) ) :
	/**
	 * Compile a `background-pro` value into an inline CSS style string.
	 *
	 * Stacks the CSS-able layers exactly like the theme site-background and the
	 * Section view: solid color, then `background-image: url(image), gradient`
	 * (image over gradient), plus position / repeat / attachment (Fixed = parallax)
	 * / size when there's a raster image. The video layer is NOT emitted here —
	 * use sc_bg_pro_video_attr() for that (it needs the Formstone data-attr + class).
	 *
	 * Shared by the Section, Masonry Section and Bleed Section shortcodes.
	 *
	 * @param array $bgv A background-pro value (or null/array).
	 * @return string Inline style declarations (may be '').
	 */
	function sc_bg_pro_style( $bgv ) {
		if ( ! is_array( $bgv ) ) { return ''; }

		$style = '';

		// Color — predefined or custom; both hold a concrete colour in the live control.
		$cv    = fw_akg( 'color/value', $bgv, array() );
		$color = '';
		if ( is_array( $cv ) ) {
			if ( ! empty( $cv['custom'] ) )         { $color = (string) $cv['custom']; }
			elseif ( ! empty( $cv['predefined'] ) ) { $color = (string) $cv['predefined']; }
		}
		// A palette SLUG ("ink", "bg-primary") rather than a concrete colour — what a preset or an AI
		// stores — is a Color Preset: emit its variable, never the bare word (an invalid colour).
		$color = trim( $color );
		if ( $color !== '' && ! preg_match( '/^(#|rgba?\(|hsla?\(|var\(|transparent$|currentcolor$|inherit$)/i', $color ) && function_exists( 'sc_color_to_css' ) ) {
			$slug = preg_replace( '/[^a-z0-9\-]/', '', preg_replace( '/^(text|bg)-/', '', strtolower( $color ) ) );
			$map  = function_exists( 'unysonplus_color_preset_slug_map' ) ? (array) unysonplus_color_preset_slug_map() : array();
			if ( ! $map || isset( $map[ $slug ] ) ) { // a CSS colour name ("white") that is not a palette slug stays as it is
				$color = sc_color_to_css( array( 'predefined' => $color ) );
			}
		}
		if ( $color !== '' ) {
			$style .= 'background-color:' . esc_attr( $color ) . ';';
		}

		// Image over gradient.
		$images  = array();
		$img_url = fw_akg( 'image/src/url', $bgv, '' );
		if ( $img_url ) {
			// esc_url_raw (NOT esc_url) inside the CSS url(): this style string is esc_attr'd when it
			// lands in the `style="…"` attribute, and esc_url's HTML-entity pass (`&` → `&#038;`) would
			// then double-encode to `&amp;#038;` — mangling a query-string image URL (e.g. Unsplash
			// `?w=1920&q=80`). esc_url_raw keeps a clean `&`, so the single attribute escape yields one
			// correct `&amp;` that the browser decodes back to `&`.
			$images[] = 'url(' . esc_url_raw( $img_url ) . ')';
		}
		$stops = fw_akg( 'gradient/data/stops', $bgv );
		if ( is_array( $stops ) && count( $stops ) >= 2 && class_exists( 'FW_Option_Type_Gradient_V2' ) ) {
			$grad = FW_Option_Type_Gradient_V2::to_css( fw_akg( 'gradient/data', $bgv ) );
			if ( $grad ) { $images[] = $grad; }
		}

		// Overlay — a tint rendered ON TOP of the image/gradient/colour (gradient over colour).
		// Prepended to the image list so it sits first (topmost) in `background-image`.
		$overlay  = array();
		$ov_stops = fw_akg( 'overlay/gradient/stops', $bgv );
		if ( is_array( $ov_stops ) && count( $ov_stops ) >= 2 && class_exists( 'FW_Option_Type_Gradient_V2' ) ) {
			$og = FW_Option_Type_Gradient_V2::to_css( fw_akg( 'overlay/gradient', $bgv ) );
			if ( $og ) { $overlay[] = $og; }
		}
		$ov_color = trim( (string) fw_akg( 'overlay/color', $bgv, '' ) );
		if ( $ov_color !== '' && $ov_color !== 'rgba(0,0,0,0)' && $ov_color !== 'transparent'
			&& preg_match( '/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9.,%\s]+\))$/', $ov_color ) ) {
			$overlay[] = 'linear-gradient(' . $ov_color . ',' . $ov_color . ')'; // flat colour tint
		}
		if ( $overlay ) { $images = array_merge( $overlay, $images ); }

		if ( $images ) {
			$style .= 'background-image:' . implode( ', ', $images ) . ';';
			if ( $img_url ) {
				$pos      = fw_akg( 'image/position', $bgv, 'center center' );
				$rep      = fw_akg( 'image/repeat', $bgv, 'no-repeat' );
				$att      = fw_akg( 'image/attachment', $bgv, 'scroll' );
				$size_sel = fw_akg( 'image/size/selected', $bgv, 'cover' );
				$size     = ( 'custom' === $size_sel ) ? fw_akg( 'image/size/custom', $bgv, 'auto' ) : $size_sel;
				if ( $pos )  { $style .= 'background-position:' . esc_attr( $pos ) . ';'; }
				if ( $rep )  { $style .= 'background-repeat:' . esc_attr( $rep ) . ';'; }
				if ( $att )  { $style .= 'background-attachment:' . esc_attr( $att ) . ';'; }
				if ( $size ) { $style .= 'background-size:' . esc_attr( $size ) . ';'; }
			}
		}

		return $style;
	}
endif;

if ( ! function_exists( 'sc_bg_pro_overlay_image' ) ) :
	/**
	 * JUST the overlay tint of a background-pro value as a CSS `background-image` value (gradient + flat colour),
	 * or '' when none. `sc_bg_pro_style` folds the overlay into the section's OWN `background-image`, which paints
	 * BEHIND a VIDEO background (the video is a separate JS-injected `fs-background-container` element on top). So
	 * when a section has a video, the caller renders THIS as a real overlay LAYER above the video instead, keeping
	 * white hero text legible over the footage (the openhero hero: heading vanished as the video reveal brightened).
	 *
	 * @param array $bgv A background-pro value.
	 * @return string A `background-image` value ('' when the overlay is empty/transparent).
	 */
	function sc_bg_pro_overlay_image( $bgv ) {
		if ( ! is_array( $bgv ) ) { return ''; }
		$overlay  = array();
		$ov_stops = fw_akg( 'overlay/gradient/stops', $bgv );
		if ( is_array( $ov_stops ) && count( $ov_stops ) >= 2 && class_exists( 'FW_Option_Type_Gradient_V2' ) ) {
			$og = FW_Option_Type_Gradient_V2::to_css( fw_akg( 'overlay/gradient', $bgv ) );
			if ( $og ) { $overlay[] = $og; }
		}
		$ov_color = trim( (string) fw_akg( 'overlay/color', $bgv, '' ) );
		if ( $ov_color !== '' && $ov_color !== 'rgba(0,0,0,0)' && $ov_color !== 'transparent'
			&& preg_match( '/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9.,%\s]+\))$/', $ov_color ) ) {
			$overlay[] = 'linear-gradient(' . $ov_color . ',' . $ov_color . ')';
		}
		return $overlay ? implode( ', ', $overlay ) : '';
	}
endif;

if ( ! function_exists( 'sc_bg_pro_video_attr' ) ) :
	/**
	 * Compile a `background-pro` value's video layer into the Formstone
	 * `data-background-options` attribute (the existing section video player).
	 * Returns an empty array when video is disabled / has no source — the caller
	 * then knows not to add the `background-video` class.
	 *
	 * @param array $bgv A background-pro value.
	 * @return array data-attr name => JSON string (or empty array).
	 */
	function sc_bg_pro_video_attr( $bgv ) {
		// No enable toggle — the video is active whenever a source is set (checked below).
		if ( ! is_array( $bgv ) ) {
			return array();
		}

		$source   = array();
		$mp4      = fw_akg( 'video/source_mp4/url', $bgv, '' );
		$webm     = fw_akg( 'video/source_webm/url', $bgv, '' );
		$external = fw_akg( 'video/external_url', $bgv, '' );
		$poster   = fw_akg( 'video/poster/url', $bgv, '' );

		if ( $mp4 )  { $source['mp4']  = $mp4; }
		if ( $webm ) { $source['webm'] = $webm; }
		if ( ! $mp4 && ! $webm && $external ) { $source['video'] = $external; }
		if ( $poster ) { $source['poster'] = $poster; }

		if ( empty( $source ) ) { return array(); }

		// A background video ALWAYS autoplays muted and inline — that's what makes it a
		// *background*, and, crucially, browsers only autoplay video that is muted (an un-muted
		// video is blocked for any visitor without a media-engagement history, i.e. essentially
		// all real visitors). So mute + autoPlay are forced on with no Sound option. Looping is
		// the one visitor-facing playback choice.
		$loop = ( fw_akg( 'video/loop', $bgv, 'yes' ) !== 'no' );
		$opts = array(
			'source'   => $source,
			'loop'     => $loop,
			'autoPlay' => true,
			'mute'     => true,
		);

		// Poster first, then a progress ring, then play (by itself or on a click). Uploaded files only: an
		// external player reports no download progress. The labels travel with the options so the script needs
		// no localisation of its own.
		$loading = (string) fw_akg( 'video/loading', $bgv, 'auto' );
		if ( ( $mp4 || $webm ) && in_array( $loading, array( 'progress', 'click' ), true ) ) {
			$position = (string) fw_akg( 'video/control_position', $bgv, 'bottom-right' );
			$opts['loading'] = $loading;
			$opts['control'] = in_array( $position, array( 'bottom-right', 'bottom-left', 'bottom-center', 'center' ), true ) ? $position : 'bottom-right';
			$opts['labels']  = array(
				'loading' => __( 'Loading background video', 'fw' ),
				'play'    => __( 'Play background video', 'fw' ),
				'pause'   => __( 'Pause background video', 'fw' ),
			);
		}

		$data_name = ( function_exists( 'fw_ext' ) && version_compare( fw_ext( 'shortcodes' )->manifest->get_version(), '1.3.9', '>=' ) )
			? 'data-background-options'
			: 'data-wallpaper-options';

		// Return RAW JSON — the consumer (section / flexbox view) prints it through
		// fw_attr_to_html(), which HTML-encodes the attribute once. Pre-encoding here too
		// double-escaped it ("&amp;quot;"), so the browser saw invalid JSON and the video
		// never initialised.
		$out = array( $data_name => json_encode( $opts ) );

		// "Allow pause" → flag the wrapper so CSS re-enables pointer events on the video
		// (visitors can click to pause). Off (default) → the video is decorative and ignores
		// clicks, so no play/pause icon shows. See section styles.css .background-video rules.
		if ( fw_akg( 'video/allow_interaction', $bgv, 'no' ) === 'yes' ) {
			$out['data-bg-video-interactive'] = '1';
		}

		return $out;
	}
endif;

if ( ! function_exists( 'sc_migrate_atts' ) ) :
	/**
	 * Migrates shortcode atts in place by running per-att callbacks according to each spec's condition.
	 *
	 * Reusable atts-migration runner.
	 *
	 * Each option's *value transform* is necessarily option-specific (a tiny
	 * callback), but the *plumbing* — which att, whether it still needs
	 * migrating, how the callback is invoked, writing the result back — is the
	 * same every time. This runs a declarative spec of those transforms over a
	 * shortcode's atts so option upgrades (scalar → array, renamed shapes, merged
	 * legacy fields, …) only need a few-line migrator each.
	 *
	 * Spec — `att_id => migration`, where migration is either:
	 *   - a callable (shorthand)  →  arg:'value', when:'not_array'
	 *   - an array:
	 *       'cb'   => callable,                 // required
	 *       'arg'  => 'value' | 'atts',         // pass the att's value (default) or the whole atts
	 *       'when' => 'not_array'|'missing'|'always'|callable,
	 *
	 *   'value'     → $cb( $atts[$id] )         (transform one option's value)
	 *   'atts'      → $cb( $atts )              (build from several legacy atts, e.g. background)
	 *   when 'not_array' (default) → runs only while the value isn't already an array
	 *   when 'missing'            → runs only while the att is empty/unset
	 *   when 'always'            → runs every time
	 *   when a callable          → runs while $when( $current ) is true (e.g. a value that
	 *                              holds only the option defaults, as after a defaults merge)
	 * A callback returning null leaves the att untouched (e.g. "no legacy data").
	 *
	 *   $atts = sc_migrate_atts( $atts, array(
	 *       'min_height' => 'section_migrate_min_height',                                    // scalar → multi-picker
	 *       'background'  => array( 'cb' => 'section_migrate_legacy_background', 'arg' => 'atts', 'when' => 'missing' ),
	 *   ) );
	 *
	 * @param array $atts
	 * @param array $specs
	 * @return array
	 */
	function sc_migrate_atts( $atts, array $specs ) {
		if ( ! is_array( $atts ) ) {
			return $atts;
		}

		foreach ( $specs as $att_id => $spec ) {
			if ( ! is_array( $spec ) ) {
				$spec = array( 'cb' => $spec );
			}
			$cb   = isset( $spec['cb'] ) ? $spec['cb'] : null;
			$arg  = isset( $spec['arg'] ) ? $spec['arg'] : 'value';
			$when = isset( $spec['when'] ) ? $spec['when'] : 'not_array';

			if ( ! is_callable( $cb ) ) {
				continue;
			}

			$current = array_key_exists( $att_id, $atts ) ? $atts[ $att_id ] : null;

			$run = true;
			if ( $when === 'not_array' )    { $run = ! is_array( $current ); }
			elseif ( $when === 'missing' )  { $run = empty( $current ); }
			elseif ( $when !== 'always' && is_callable( $when ) ) { $run = (bool) call_user_func( $when, $current ); }
			// 'always' → leave $run true.

			if ( ! $run ) {
				continue;
			}

			$new = ( $arg === 'atts' ) ? call_user_func( $cb, $atts ) : call_user_func( $cb, $current );

			if ( $new !== null ) {
				$atts[ $att_id ] = $new;
			}
		}

		return $atts;
	}
endif;

/* -----------------------------------------------------------------------------
 * Icon rendering — the single source of truth for turning an icon-v2 value
 * into HTML. Every shortcode that displays a picked icon should call this
 * instead of hand-rolling <i class> / <img>, so that when a new icon kind is
 * added (SVG, emoji, Lottie…) it lights up everywhere from one place.
 *
 * Accepts the icon-v2 value array (['type' => 'icon-font'|'custom-upload'|
 * 'none', ...]) or a legacy bare class string ('fa fa-star'). Returns escaped
 * HTML, or '' when there is nothing to render. Also enqueues the pack CSS the
 * chosen font icon needs (so callers no longer need a separate
 * enqueue_pack_for_icon() call), unless 'enqueue' => false.
 *
 * $args:
 *   'class'       => ''      extra classes on BOTH the <i> and the <img>
 *   'font_class'  => ''      extra classes only on the font <i> (after its own icon-class)
 *   'img_class'   => ''      extra classes only on the uploaded <img>
 *   'style'       => ''      inline style string on the element
 *   'aria_hidden' => true    add aria-hidden="true" to the font <i> (decorative default)
 *   'img_alt'     => null    <img> alt; null → use the value's own 'alt' (or '')
 *   'img_loading' => 'lazy'  <img> loading attr ('' to omit)
 *   'enqueue'     => true    auto-enqueue the pack CSS for font icons
 *   'attr'        => array() extra HTML attributes (assoc; keys+values escaped)
 * -------------------------------------------------------------------------- */
if ( ! function_exists( 'sc_icon_enqueue_pack' ) ) :
	/**
	 * Enqueue only the icon pack CSS a single icon-v2 value needs. Safe to call
	 * repeatedly (WP dedupes by handle). No-op for uploads / none / unknown.
	 */
	function sc_icon_enqueue_pack( $value ) {
		if ( ! function_exists( 'fw' ) ) { return; }
		$ot = fw()->backend->option_type( 'icon' );
		if ( $ot && isset( $ot->packs_loader ) ) {
			$ot->packs_loader->enqueue_pack_for_icon( $value );
		}
	}
endif;

if ( ! function_exists( 'sc_icon_join_classes' ) ) :
	/** Join class fragments, dropping empties and collapsing internal gaps. */
	function sc_icon_join_classes( $parts ) {
		$parts = array_filter( array_map( 'trim', (array) $parts ), 'strlen' );
		return implode( ' ', $parts );
	}
endif;

if ( ! function_exists( 'sc_icon_img_dims_attr' ) ) {
	/**
	 * width / height attributes for an icon rendered as <img>, so the browser reserves its box
	 * before the file loads (no layout shift; Lighthouse "explicit width and height"). The size
	 * comes from the attachment's metadata, or for an SVG without it from the file's own
	 * width / height / viewBox. With $args['img_size'] the pair is scaled to that width (ratio
	 * kept). CSS still sizes the icon; the attributes only give the ratio and a fallback size.
	 *
	 * @param array  $value Icon value (may carry 'attachment-id').
	 * @param string $url   Image URL.
	 * @param array  $args  sc_icon_render() args.
	 * @return string ' width="…" height="…"' or ''.
	 */
	function sc_icon_img_dims_attr( $value, $url, $args = array() ) {
		static $cache = array();
		$id  = isset( $value['attachment-id'] ) ? (int) $value['attachment-id'] : 0;
		$key = $id . '|' . $url;
		if ( ! isset( $cache[ $key ] ) ) {
			$w = 0;
			$h = 0;
			if ( $id ) {
				$meta = wp_get_attachment_metadata( $id );
				if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
					$w = (float) $meta['width'];
					$h = (float) $meta['height'];
				}
			}
			if ( ! $w && preg_match( '/\.svgz?(?:$|\?)/i', $url ) ) {
				$up   = wp_get_upload_dir();
				$path = '';
				if ( ! empty( $up['baseurl'] ) && 0 === strpos( set_url_scheme( $url, 'http' ), set_url_scheme( $up['baseurl'], 'http' ) ) ) {
					$path = $up['basedir'] . substr( set_url_scheme( $url, 'http' ), strlen( set_url_scheme( $up['baseurl'], 'http' ) ) );
					$path = preg_replace( '/\?.*$/', '', $path );
				} elseif ( $id ) {
					$path = (string) get_attached_file( $id );
				}
				if ( $path && is_readable( $path ) ) {
					$head = (string) file_get_contents( $path, false, null, 0, 4096 );
					if ( preg_match( '/<svg\b[^>]*>/i', $head, $tag ) ) {
						if ( preg_match( '/\bviewBox\s*=\s*["\']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)/i', $tag[0], $vb ) ) {
							$w = (float) $vb[1];
							$h = (float) $vb[2];
						} elseif ( preg_match( '/\swidth\s*=\s*["\']([\d.]+)(?:px)?["\']/i', $tag[0], $mw ) && preg_match( '/\sheight\s*=\s*["\']([\d.]+)(?:px)?["\']/i', $tag[0], $mh ) ) {
							$w = (float) $mw[1];
							$h = (float) $mh[1];
						}
					}
				}
			}
			$cache[ $key ] = ( $w > 0 && $h > 0 ) ? array( $w, $h ) : null;
		}
		if ( ! $cache[ $key ] ) {
			return '';
		}
		list( $w, $h ) = $cache[ $key ];
		$size = isset( $args['img_size'] ) ? (int) $args['img_size'] : 0;
		if ( $size > 0 ) {
			$h = $h * $size / $w;
			$w = $size;
		}
		return ' width="' . max( 1, (int) round( $w ) ) . '" height="' . max( 1, (int) round( $h ) ) . '"';
	}
}

if ( ! function_exists( 'sc_icon_render' ) ) :
	/** Renders an icon value (font, SVG, emoji, or upload) into markup, the central single-source icon renderer. */
	function sc_icon_render( $value, $args = array() ) {
		$args = array_merge( array(
			'class'       => '',
			'font_class'  => '',
			'img_class'   => '',
			'style'       => '',
			'aria_hidden' => true,
			'img_alt'     => null,
			'img_loading' => 'lazy',
			'enqueue'     => true,
			'attr'        => array(),
			'img_size'    => 0, // px: scale the emitted width/height to this width (0 = intrinsic size)
		), $args );

		// Legacy bare-string value → treat as a font icon class (or nothing).
		if ( is_string( $value ) ) {
			$value = ( $value === '' )
				? array( 'type' => 'none' )
				: array( 'type' => 'icon-font', 'icon-class' => $value );
		}

		if ( ! is_array( $value ) ) { return ''; }

		$type = isset( $value['type'] ) ? $value['type'] : '';

		// Shared attribute fragment (style + any extra attributes). aria-hidden
		// is handled per-element below because it only applies to the font <i>.
		$extra = '';
		if ( $args['style'] !== '' ) {
			$extra .= ' style="' . esc_attr( $args['style'] ) . '"';
		}
		foreach ( (array) $args['attr'] as $k => $v ) {
			$extra .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
		}

		if ( $type === 'icon-font' ) {
			$icon_class = isset( $value['icon-class'] ) ? trim( (string) $value['icon-class'] ) : '';
			if ( $icon_class === '' ) { return ''; }

			// Normalise legacy Font Awesome 4 classes (`fa fa-twitter`) to FA6.
			// No-op for FA6 / non-FA classes. Keep $value in sync so the pack
			// enqueue resolves the (migrated) class too.
			if ( function_exists( 'fw_fa4_to_fa6' ) ) {
				$icon_class          = fw_fa4_to_fa6( $icon_class );
				$value['icon-class'] = $icon_class;
			}

			if ( $args['enqueue'] ) {
				// Font Awesome is enqueued HERE — where a font icon actually renders — and nowhere else.
				// `icon`, `icon-box` and `notification` used to name it as a hard CSS dependency, so its 24 KB
				// stylesheet and its five `@font-face` rules shipped on every page carrying one of those
				// shortcodes, whatever the icon turned out to be. A converted site draws its glyphs as inline
				// SVG, so the common case was: Font Awesome fully loaded, ZERO elements using it. Measured on a
				// real conversion — 0 `fa-*` elements against 11 inline SVGs — and the cost is not only the
				// bytes: those faces declare `font-display: block`, which WITHHOLDS text paint until the font
				// resolves, so an unused font was also moving the page.
				// Gated on the class really being Font Awesome; another pack enqueues its own below.
				if ( preg_match( '/(?:^|\s)(?:fa[bdlrs]?|fa-[a-z0-9-]+)(?:\s|$)/i', $icon_class ) ) {
					wp_enqueue_style( 'font-awesome' );
				}
				sc_icon_enqueue_pack( $value );
			}

			$cls  = sc_icon_join_classes( array( $icon_class, $args['font_class'], $args['class'] ) );
			$aria = $args['aria_hidden'] ? ' aria-hidden="true"' : '';

			return '<i class="' . esc_attr( $cls ) . '"' . $extra . $aria . '></i>';
		}

		if ( $type === 'custom-upload' ) {
			$url = isset( $value['url'] ) ? (string) $value['url'] : '';
			if ( $url === '' ) { return ''; }

			$alt = ( $args['img_alt'] !== null )
				? $args['img_alt']
				: ( isset( $value['alt'] ) ? $value['alt'] : '' );

			$cls      = sc_icon_join_classes( array( $args['img_class'], $args['class'] ) );
			$cls_attr = ( $cls !== '' ) ? ' class="' . esc_attr( $cls ) . '"' : '';
			$load     = ( $args['img_loading'] !== '' ) ? ' loading="' . esc_attr( $args['img_loading'] ) . '"' : '';

			return '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '"' . $cls_attr . sc_icon_img_dims_attr( $value, $url, $args ) . $extra . $load . '>';
		}

		if ( $type === 'emoji' ) {
			$char = isset( $value['char'] ) ? trim( (string) $value['char'] ) : '';
			if ( $char === '' ) { return ''; }
			$cls      = sc_icon_join_classes( array( $args['font_class'], $args['class'] ) );
			$cls_attr = ( $cls !== '' ) ? ' class="' . esc_attr( $cls ) . '"' : '';
			// Emoji colour is fixed, so no colour plumbing; role/aria for a11y.
			$role     = $args['aria_hidden'] ? ' aria-hidden="true"' : ' role="img"';
			return '<span' . $cls_attr . $extra . $role . '>' . esc_html( $char ) . '</span>';
		}

		if ( $type === 'svg' ) {
			// Resolve markup: a library pick (svg-id) resolves from the bundled
			// set; otherwise use the stored inline/pasted markup. Both are run
			// through the shared sanitiser (defence-in-depth — library markup is
			// trusted, user markup is not).
			// Decide by svg-source so a stale library svg-id left over from a
			// previous pick can't win over freshly pasted/uploaded markup:
			// only a `library` source resolves the id; inline/upload use markup.
			$source = isset( $value['svg-source'] ) ? (string) $value['svg-source'] : '';
			$markup = '';
			if ( $source !== 'inline' && $source !== 'upload' && ! empty( $value['svg-id'] ) ) {
				$markup = sc_icon_svg_library_markup( (string) $value['svg-id'] );
			}
			if ( $markup === '' && ! empty( $value['markup'] ) ) {
				$markup = (string) $value['markup'];
			}

			if ( $markup !== '' ) {
				$markup   = sc_icon_sanitize_svg( $markup );
				$cls      = sc_icon_join_classes( array( $args['font_class'], $args['class'] ) );
				$cls_attr = ( $cls !== '' ) ? ' class="' . esc_attr( $cls ) . '"' : '';
				$aria     = $args['aria_hidden'] ? ' aria-hidden="true"' : '';
				// Wrap so classes/style attach without editing the <svg> tag; the
				// inner SVG uses currentColor, so it inherits the wrapper colour.
				return '<span' . $cls_attr . $extra . $aria . '>' . $markup . '</span>';
			}

			// Uploaded SVG stored only as a URL → render as an <img> (same path
			// as a custom-upload; loses currentColor but is safe and simple).
			$url = isset( $value['url'] ) ? (string) $value['url'] : '';
			if ( $url !== '' ) {
				$alt      = ( $args['img_alt'] !== null ) ? $args['img_alt'] : ( isset( $value['alt'] ) ? $value['alt'] : '' );
				$cls      = sc_icon_join_classes( array( $args['img_class'], $args['class'] ) );
				$cls_attr = ( $cls !== '' ) ? ' class="' . esc_attr( $cls ) . '"' : '';
				$load     = ( $args['img_loading'] !== '' ) ? ' loading="' . esc_attr( $args['img_loading'] ) . '"' : '';
				return '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '"' . $cls_attr . sc_icon_img_dims_attr( $value, $url, $args ) . $extra . $load . '>';
			}

			return '';
		}

		if ( $type === 'lottie' ) {
			$src = isset( $value['src'] ) ? trim( (string) $value['src'] ) : '';
			if ( function_exists( 'fw_upw_normalize_legacy_upload_url' ) ) { $src = fw_upw_normalize_legacy_upload_url( $src ); }
			if ( $src === '' ) { return ''; }

			$trigger = isset( $value['trigger'] ) ? preg_replace( '/[^a-z]/', '', (string) $value['trigger'] ) : 'loop';
			if ( ! in_array( $trigger, array( 'loop', 'once', 'hover', 'click' ), true ) ) { $trigger = 'loop'; }
			$speed = isset( $value['speed'] ) ? (float) $value['speed'] : 1;
			if ( $speed <= 0 ) { $speed = 1; }

			if ( $args['enqueue'] && function_exists( 'sc_icon_enqueue_lottie' ) ) { sc_icon_enqueue_lottie(); }

			$cls      = sc_icon_join_classes( array( 'upw-lottie', $args['class'] ) );
			$aria     = $args['aria_hidden'] ? ' aria-hidden="true"' : ' role="img"';

			return '<span class="' . esc_attr( $cls ) . '"'
				. ' data-src="' . esc_url( $src ) . '"'
				. ' data-trigger="' . esc_attr( $trigger ) . '"'
				. ' data-speed="' . esc_attr( $speed ) . '"'
				. $extra . $aria . '></span>';
		}

		if ( $type === 'rive' ) {
			$src = isset( $value['src'] ) ? trim( (string) $value['src'] ) : '';
			if ( function_exists( 'fw_upw_normalize_legacy_upload_url' ) ) { $src = fw_upw_normalize_legacy_upload_url( $src ); }
			if ( $src === '' ) { return ''; }

			$trigger = isset( $value['trigger'] ) ? preg_replace( '/[^a-z]/', '', (string) $value['trigger'] ) : 'loop';
			if ( ! in_array( $trigger, array( 'loop', 'once', 'hover', 'click' ), true ) ) { $trigger = 'loop'; }

			if ( $args['enqueue'] && function_exists( 'sc_icon_enqueue_rive' ) ) { sc_icon_enqueue_rive(); }

			$cls  = sc_icon_join_classes( array( 'upw-rive', $args['class'] ) );
			$aria = $args['aria_hidden'] ? ' aria-hidden="true"' : ' role="img"';

			return '<span class="' . esc_attr( $cls ) . '"'
				. ' data-src="' . esc_url( $src ) . '"'
				. ' data-trigger="' . esc_attr( $trigger ) . '"'
				. $extra . $aria . '></span>';
		}

		// 'none' / unknown.
		return '';
	}
endif;

if ( ! function_exists( 'sc_icon_enqueue_lottie' ) ) :
	/**
	 * Enqueue the bundled lottie-web player + the UnysonPlus hydrator, once. Called
	 * from sc_icon_render() only when a Lottie icon is actually output, so pages
	 * without animated icons never load the ~168 KB player.
	 */
	function sc_icon_enqueue_lottie() {
		$base = fw_get_framework_directory_uri( '/static/libs/lottie' );
		$ver  = function_exists( 'fw' ) ? fw()->manifest->get_version() : '1';

		if ( ! wp_style_is( 'upw-lottie', 'enqueued' ) ) {
			wp_enqueue_style( 'upw-lottie', $base . '/upw-lottie.css', array(), $ver );
		}
		if ( ! wp_script_is( 'lottie-web', 'enqueued' ) ) {
			wp_enqueue_script( 'lottie-web', $base . '/lottie.min.js', array(), $ver, true );
		}
		if ( ! wp_script_is( 'upw-lottie', 'enqueued' ) ) {
			wp_enqueue_script( 'upw-lottie', $base . '/upw-lottie.js', array( 'lottie-web' ), $ver, true );
		}
	}
endif;

if ( ! function_exists( 'sc_icon_enqueue_rive' ) ) :
	/**
	 * Enqueue the bundled Rive canvas runtime (rive.js + rive.wasm) + the
	 * UnysonPlus hydrator, once. Called from sc_icon_render() only when a Rive
	 * icon is actually output, so pages without a Rive icon never load the heavy
	 * (~2 MB) WASM runtime. The hydrator pins the WASM URL to our bundled copy via
	 * the localized upwRiveWasm, so the runtime never reaches out to a CDN.
	 */
	function sc_icon_enqueue_rive() {
		$base = fw_get_framework_directory_uri( '/static/libs/rive' );
		$ver  = function_exists( 'fw' ) ? fw()->manifest->get_version() : '1';

		if ( ! wp_style_is( 'upw-rive', 'enqueued' ) ) {
			wp_enqueue_style( 'upw-rive', $base . '/upw-rive.css', array(), $ver );
		}
		if ( ! wp_script_is( 'rive-canvas', 'enqueued' ) ) {
			wp_enqueue_script( 'rive-canvas', $base . '/rive.js', array(), $ver, true );
		}
		if ( ! wp_script_is( 'upw-rive', 'enqueued' ) ) {
			wp_enqueue_script( 'upw-rive', $base . '/upw-rive.js', array( 'rive-canvas' ), $ver, true );
			// Pin the WASM to our bundled copy (a plain string, read before the
			// hydrator runs) so the runtime never fetches it from a CDN.
			wp_add_inline_script( 'upw-rive', 'window.upwRiveWasm=' . wp_json_encode( $base . '/rive.wasm' ) . ';', 'before' );
		}
	}
endif;

/* -----------------------------------------------------------------------------
 * Shared inline-SVG sanitiser + custom-icon (emoji / SVG) renderer.
 *
 * Promoted from the per-shortcode copies that icon-box / image-box /
 * notification each hand-rolled, so there is ONE allowlist to audit. Any
 * element that accepts pasted/inline SVG (or the icon type's SVG kind) runs it
 * through sc_icon_sanitize_svg(); a "Custom Icon (emoji / SVG)" text value goes
 * through sc_icon_custom_markup() (SVG → sanitised, anything else → escaped as
 * emoji/text).
 * -------------------------------------------------------------------------- */
if ( ! function_exists( 'sc_icon_svg_allowed' ) ) :
	/**
	 * Back-compat delegates — the SVG sanitiser now lives in framework/includes/svg-sanitize.php
	 * (fw_upw_*), so the CORE icon / image-mask option types are defended even on a core-only
	 * build. These sc_icon_* names are kept as thin wrappers for existing callers.
	 */
	function sc_icon_svg_allowed() { return function_exists( 'fw_upw_svg_allowed' ) ? fw_upw_svg_allowed() : array(); }
endif;

if ( ! function_exists( 'sc_icon_flatten_svg_css' ) ) :
	function sc_icon_flatten_svg_css( $markup ) { return function_exists( 'fw_upw_flatten_svg_css' ) ? fw_upw_flatten_svg_css( $markup ) : (string) $markup; }
endif;

if ( ! function_exists( 'sc_icon_sanitize_svg' ) ) :
	function sc_icon_sanitize_svg( $markup ) { return function_exists( 'fw_upw_sanitize_svg' ) ? fw_upw_sanitize_svg( $markup ) : ''; }
endif;

if ( ! function_exists( 'sc_icon_custom_markup' ) ) :
	/**
	 * Render a free-form "Custom Icon (emoji / SVG)" value: inline SVG is
	 * sanitised, anything else (an emoji or short text) is HTML-escaped.
	 */
	function sc_icon_custom_markup( $custom ) {
		if ( ! is_string( $custom ) || $custom === '' ) { return ''; }
		if ( stripos( $custom, '<svg' ) !== false ) {
			return sc_icon_sanitize_svg( $custom );
		}
		return esc_html( $custom );
	}
endif;

if ( ! function_exists( 'sc_icon_svg_library_markup' ) ) :
	/**
	 * Resolve a library SVG id ('<pack>/<name>', e.g. 'lucide/star',
	 * 'tabler/home') to its raw inline-<svg> markup via the multi-pack engine.
	 * Filterable so extra libraries can be provided. Returns '' if unknown.
	 */
	function sc_icon_svg_library_markup( $id ) {
		$id     = (string) $id;
		$markup = '';

		if ( function_exists( 'fw_icon_svg_pack_markup' ) ) {
			$markup = fw_icon_svg_pack_markup( $id );
		} elseif ( strpos( $id, 'lucide/' ) === 0 && function_exists( 'fw_icon_lucide_markup' ) ) {
			// Fallback if only the legacy Lucide resolver is present.
			$markup = fw_icon_lucide_markup( $id );
		}

		if ( $markup === '' ) {
			$markup = sc_icon_svg_library_fallback( $id );
		}

		if ( $markup === '' && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			/**
			 * An unresolvable id renders NOTHING, silently — the icon just
			 * isn't there, with no error anywhere. That made a real bug
			 * (Lucide dropping its brand icons) invisible on the front end,
			 * so surface it while debugging.
			 */
			trigger_error(
				sprintf( 'sc_icon_svg_library_markup(): unknown SVG library icon "%s".', esc_html( $id ) ),
				E_USER_NOTICE
			);
		}

		/** Filters the resolved SVG markup for a built-in library icon id, letting code override or patch an icon's glyph. */
		return (string) apply_filters( 'sc_icon_svg_library_markup', $markup, $id );
	}
endif;

if ( ! function_exists( 'sc_icon_svg_library_fallback' ) ) :
	/**
	 * Returns equivalent icon-pack SVG markup for an unavailable icon id, hopping brand glyphs across packs.
	 *
	 * Heal library ids that no longer resolve.
	 *
	 * WHY: icon ids are PERSISTED in the database (theme Social Profiles, every
	 * icon option on every page), so when an upstream library drops an icon the
	 * stored value silently renders nothing on sites that are already live —
	 * editing every one by hand is not a fix.
	 *
	 * The case that prompted this: Lucide removed its brand/social icons, so
	 * 'lucide/twitter' and 'lucide/github' (used by social profiles) went blank.
	 * Tabler still ships them as 'tabler/brand-<name>', and Tabler is bundled,
	 * so a generic pack-hop recovers the whole family at once — no per-icon
	 * list to maintain as more brands come and go.
	 *
	 * @return string markup, or '' if nothing equivalent exists
	 */
	function sc_icon_svg_library_fallback( $id ) {
		if ( ! function_exists( 'fw_icon_svg_pack_markup' ) ) {
			return '';
		}

		$slash = strpos( $id, '/' );
		if ( $slash === false ) { return ''; }

		$name = substr( $id, $slash + 1 );
		if ( $name === '' ) { return ''; }

		$candidates = array();

		if ( strpos( $id, 'lucide/' ) === 0 ) {
			// Brand glyphs live under Tabler's 'brand-' prefix.
			$candidates[] = 'tabler/brand-' . $name;
			$candidates[] = 'tabler/' . $name;
		} elseif ( strpos( $id, 'tabler/' ) === 0 ) {
			$candidates[] = 'lucide/' . preg_replace( '/^brand-/', '', $name );
		}

		/**
		 * Let themes/extensions add their own recovery ids for an icon id.
		 * Return an array of '<pack>/<name>' candidates, tried in order.
		 */
		$candidates = (array) apply_filters( 'sc_icon_svg_library_fallback_ids', $candidates, $id );

		foreach ( $candidates as $candidate ) {
			$markup = fw_icon_svg_pack_markup( (string) $candidate );

			if ( $markup !== '' ) {
				return $markup;
			}
		}

		return '';
	}
endif;

/* -----------------------------------------------------------------------------
 * SVG uploads (Media Library) - administrators only, sanitised on the way in.
 *
 * WordPress blocks .svg uploads entirely; these hooks allow them for admins and
 * rewrite the file THROUGH the shared icon sanitiser before it is stored, so a
 * Media Library SVG is exactly as safe as an inline icon SVG: scripts, event
 * handlers and external refs are stripped, and Illustrator's <style>/class
 * exports are flattened to presentation attributes (sc_icon_flatten_svg_css) -
 * an AI export can never render black. This is what lets SVG logos ride the
 * normal user-replaceable media flow (Simple Logo, Footer Logo, image
 * elements) with no special uploader.
 * -------------------------------------------------------------------------- */
if ( ! function_exists( 'sc_svg_upload_mimes' ) ) :
	// A trusted, already-sanitised SVG import (e.g. the Site Converter sideloading a source's icon SVGs)
	// may run without an admin user. `fw_sc_svg_upload_allowed` lets such a flow lift ONLY the admin gate
	// for the duration of its own call; the sanitiser below still runs, so safety is unchanged.
	/** The role slugs permitted to upload SVGs, from Page Builder settings (default: administrator only). */
	function sc_svg_upload_roles() {
		// Page Builder may be inactive (Shortcodes runs without it); reading its settings would then warn.
		$roles = function_exists( 'fw_get_db_ext_settings_option' ) && fw_ext( 'page-builder' )
			? fw_get_db_ext_settings_option( 'page-builder', 'svg_upload_roles', array( 'administrator' => true ) )
			: array( 'administrator' => true );
		if ( ! is_array( $roles ) || empty( $roles ) ) {
			$roles = array( 'administrator' => true );
		}
		return array_keys( array_filter( $roles ) );
	}

	/** Returns whether the current context may upload SVGs (a permitted role, or the trusted-flow filter). */
	function sc_svg_upload_allowed() {
		$allowed = sc_svg_upload_roles();
		// 'administrator' permitted (the default) covers every manage_options-capable user, preserving the
		// original capability gate exactly; uncheck it to lock admins out too. Other roles extend by role name.
		if ( in_array( 'administrator', $allowed, true ) && current_user_can( 'manage_options' ) ) {
			return true;
		}
		if ( function_exists( 'wp_get_current_user' ) ) {
			$user = wp_get_current_user();
			if ( $user && $user->ID && array_intersect( (array) $user->roles, $allowed ) ) {
				return true;
			}
		}
		/** Filters whether the current context may upload SVGs, letting a trusted flow lift the role gate without a logged-in user. */
		return (bool) apply_filters( 'fw_sc_svg_upload_allowed', false );
	}

	/** Adds the SVG MIME type to the allowed upload types when SVG uploads are permitted for the current context. */
	function sc_svg_upload_mimes( $mimes ) {
		if ( sc_svg_upload_allowed() ) {
			$mimes['svg'] = 'image/svg+xml';
		}
		return $mimes;
	}
	add_filter( 'upload_mimes', 'sc_svg_upload_mimes' );

	/** Filters WordPress filetype detection to accept .svg as image/svg+xml when SVG uploads are allowed. */
	function sc_svg_check_filetype( $data, $file, $filename, $mimes ) {
		if ( preg_match( '/\.svg$/i', (string) $filename ) && sc_svg_upload_allowed() ) {
			$data['ext']  = 'svg';
			$data['type'] = 'image/svg+xml';
		}
		return $data;
	}
	add_filter( 'wp_check_filetype_and_ext', 'sc_svg_check_filetype', 10, 4 );

	/** Prefilters SVG uploads to enforce admin permission and sanitize the file, rejecting anything that fails. */
	function sc_svg_sanitize_upload( $file ) {
		if ( empty( $file['name'] ) || ! preg_match( '/\.svg$/i', (string) $file['name'] ) ) {
			return $file;
		}
		if ( ! sc_svg_upload_allowed() ) {
			$file['error'] = __( 'SVG uploads are limited to administrators.', 'fw' );
			return $file;
		}
		$raw   = ( ! empty( $file['tmp_name'] ) && is_readable( $file['tmp_name'] ) ) ? file_get_contents( $file['tmp_name'] ) : false;
		$clean = ( false !== $raw ) ? sc_icon_sanitize_svg( $raw ) : '';
		if ( '' === $clean ) {
			$file['error'] = __( 'This SVG could not be sanitised and was rejected.', 'fw' );
			return $file;
		}
		// Standalone-file prolog (the sanitiser output is a bare <svg> fragment).
		if ( false === stripos( $clean, '<?xml' ) ) {
			$clean = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n" . $clean;
		}
		file_put_contents( $file['tmp_name'], $clean );
		$file['size'] = strlen( $clean );
		return $file;
	}
	add_filter( 'wp_handle_upload_prefilter', 'sc_svg_sanitize_upload' );
	// Sideloads (media_handle_sideload / programmatic imports) run a separate
	// prefilter hook - sanitise that path identically.
	add_filter( 'wp_handle_sideload_prefilter', 'sc_svg_sanitize_upload' );

	/**
	 * Read an SVG file's intrinsic dimensions: width/height attributes first,
	 * else the viewBox, else the SVG default 300x150.
	 */
	function sc_svg_file_dimensions( $file ) {
		$w = 300; $h = 150;
		$head = ( $file && is_readable( $file ) ) ? file_get_contents( $file, false, null, 0, 4096 ) : '';
		if ( $head && preg_match( '/<svg[^>]*>/i', $head, $tag ) ) {
			$has_wh = preg_match( '/\swidth\s*=\s*["\']([0-9.]+)(?:px)?["\']/i', $tag[0], $mw )
				&& preg_match( '/\sheight\s*=\s*["\']([0-9.]+)(?:px)?["\']/i', $tag[0], $mh );
			if ( $has_wh ) {
				$w = (float) $mw[1]; $h = (float) $mh[1];
			} elseif ( preg_match( '/viewBox\s*=\s*["\']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)\s*["\']/i', $tag[0], $vb ) ) {
				$w = (float) $vb[1];
				$h = (float) $vb[2];
			}
		}
		return array( max( 1, (int) round( $w ) ), max( 1, (int) round( $h ) ) );
	}

	/**
	 * WordPress generates NO metadata for SVG attachments, which breaks the
	 * admin: the grid shows no thumbnail, Edit Media says "Image data does not
	 * exist", and image functions return no dimensions. Provide metadata from
	 * the SVG's own width/height/viewBox so SVGs behave like normal images.
	 */
	function sc_svg_attachment_metadata( $metadata, $attachment_id ) {
		if ( 'image/svg+xml' !== get_post_mime_type( $attachment_id ) ) {
			return $metadata;
		}
		$file = get_attached_file( $attachment_id );
		if ( ! $file ) { return $metadata; }
		list( $w, $h ) = sc_svg_file_dimensions( $file );
		return array(
			'width'    => $w,
			'height'   => $h,
			'file'     => _wp_relative_upload_path( $file ),
			'filesize' => (int) filesize( $file ),
			'sizes'    => array(),
			'image_meta' => array(),
		);
	}
	add_filter( 'wp_generate_attachment_metadata', 'sc_svg_attachment_metadata', 10, 2 );

	/** Media-modal / grid JS payload: give SVGs a usable preview + dimensions. */
	function sc_svg_prepare_attachment_js( $response, $attachment ) {
		if ( empty( $response['mime'] ) || 'image/svg+xml' !== $response['mime'] ) {
			return $response;
		}
		$url = $response['url'];
		list( $w, $h ) = sc_svg_file_dimensions( get_attached_file( $attachment->ID ) );
		$response['width']  = $w;
		$response['height'] = $h;
		$response['image']  = array( 'src' => $url, 'width' => $w, 'height' => $h );
		$response['thumb']  = array( 'src' => $url, 'width' => 150, 'height' => (int) round( 150 * $h / max( 1, $w ) ) );
		$response['sizes']  = array(
			'full'      => array( 'url' => $url, 'width' => $w, 'height' => $h, 'orientation' => $w >= $h ? 'landscape' : 'portrait' ),
			'thumbnail' => array( 'url' => $url, 'width' => 150, 'height' => (int) round( 150 * $h / max( 1, $w ) ), 'orientation' => $w >= $h ? 'landscape' : 'portrait' ),
		);
		return $response;
	}
	add_filter( 'wp_prepare_attachment_for_js', 'sc_svg_prepare_attachment_js', 10, 2 );

	/** wp_get_attachment_image()/image_downsize(): serve the SVG itself at its intrinsic size. */
	function sc_svg_image_downsize( $out, $attachment_id, $size ) {
		if ( 'image/svg+xml' !== get_post_mime_type( $attachment_id ) ) {
			return $out;
		}
		$url = wp_get_attachment_url( $attachment_id );
		if ( ! $url ) { return $out; }
		list( $w, $h ) = sc_svg_file_dimensions( get_attached_file( $attachment_id ) );
		if ( is_array( $size ) && ! empty( $size[0] ) ) {
			$ratio = $h / max( 1, $w );
			$w     = (int) $size[0];
			$h     = (int) round( $w * $ratio );
		}
		return array( $url, $w, $h, false );
	}
	add_filter( 'image_downsize', 'sc_svg_image_downsize', 10, 3 );

	/**
	 * The Edit-Media screen (and any other surface that falls back to a mime
	 * icon) gates its real preview on wp_attachment_is_image(), whose extension
	 * whitelist excludes svg. Serve the SVG itself as its own "icon" so those
	 * surfaces preview the actual artwork instead of a generic document glyph.
	 */
	function sc_svg_mime_type_icon( $icon, $mime, $post_id ) {
		if ( 'image/svg+xml' === $mime
			|| ( $post_id && 'image/svg+xml' === get_post_mime_type( $post_id ) ) ) {
			$url = $post_id ? wp_get_attachment_url( $post_id ) : '';
			if ( $url ) { return $url; }
		}
		return $icon;
	}
	add_filter( 'wp_mime_type_icon', 'sc_svg_mime_type_icon', 10, 3 );
endif;

/* ---------------------------------------------------------------------------
 * Shared RATING STARS — one two-tone SVG renderer + a reusable options field,
 * used by any star-showing element (Products, Testimonials, …) so ratings look
 * and behave the same and are customizable per element (symbol + colors + size).
 * The symbol SHAPE is also swappable in code via the sc_rating_star_paths /
 * sc_rating_star_svg filters (see the manual).
 * ------------------------------------------------------------------------- */

if ( ! function_exists( 'sc_rating_star_paths' ) ) :
	/** Symbol key => { vb: viewBox, d: filled path }. Filterable to add shapes. */
	function sc_rating_star_paths() {
		/** Filters the map of rating symbol shapes (star, heart, circle) with their viewBox and SVG path, to add or replace symbols. */
		return apply_filters( 'sc_rating_star_paths', array(
			'star'   => array( 'vb' => '0 0 24 25', 'd' => 'M12.864 3.37a.952.952 0 0 0-1.728 0L8.675 8.676l-5.836.688a.95.95 0 0 0-.792.646.94.94 0 0 0 .258.987l4.315 3.966-1.145 5.729a.94.94 0 0 0 .373.95c.3.216.7.24 1.024.06L12 18.847l5.128 2.854a.96.96 0 0 0 1.023-.06.94.94 0 0 0 .375-.95l-1.146-5.73 4.315-3.965a.94.94 0 0 0 .258-.987.95.95 0 0 0-.792-.646l-5.836-.688z' ),
			'heart'  => array( 'vb' => '0 0 24 24', 'd' => 'M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54z' ),
			'circle' => array( 'vb' => '0 0 24 24', 'd' => 'M12 2a10 10 0 100 20 10 10 0 000-20z' ),
		) );
	}
endif;

if ( ! function_exists( 'sc_rating_stars' ) ) :
	/**
	 * Render a two-tone rating (gray base row + filled row overlaid and clipped to
	 * the value, so fractional ratings show a partial last symbol). Self-contained:
	 * the symbol <symbol> sprite and the base CSS are printed once per request.
	 *
	 * @param float $rating 0..max.
	 * @param array $args   max (5), symbol (star|heart|circle|…), fill/empty (compact
	 *                      color value or CSS string), size (sm|md|lg|CSS length), label.
	 */
	function sc_rating_stars( $rating, $args = array() ) {
		$rating = (float) $rating;
		if ( $rating <= 0 ) { return ''; }

		$a   = array_merge( array( 'max' => 5, 'symbol' => 'star', 'fill' => '', 'empty' => '', 'size' => '', 'label' => '' ), $args );
		$max = max( 1, (int) $a['max'] );
		$pct = max( 0, min( 100, $rating / $max * 100 ) );

		$symbol = preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $a['symbol'] ) );
		$paths  = sc_rating_star_paths();
		if ( $symbol === '' || ! isset( $paths[ $symbol ] ) ) { $symbol = 'star'; }
		$def = $paths[ $symbol ];
		$id  = 'sc-rating-' . $symbol;

		// Colors → class/style (accepts a compact-color value or a plain CSS color).
		$fill  = sc_normalize_color_value( $a['fill'], 'text' );
		$empty = sc_normalize_color_value( $a['empty'], 'text' );

		// Size → CSS length.
		$size_map = array( 'sm' => '.95em', 'md' => '1.15em', 'lg' => '1.5em' );
		$size     = isset( $size_map[ $a['size'] ] ) ? $size_map[ $a['size'] ] : ( $a['size'] !== '' ? preg_replace( '/[^0-9a-z.%]/i', '', (string) $a['size'] ) : '' );

		// Print the symbol sprite + base CSS once per request.
		static $printed_sym = array();
		static $printed_css = false;
		$once = '';
		if ( ! $printed_css ) {
			$printed_css = true;
			$once .= '<style>.sc-rating{position:relative;display:inline-flex;line-height:0;vertical-align:middle}'
				. '.sc-rating__base,.sc-rating__fill{display:inline-flex}'
				. '.sc-rating__base{color:#DADEF3}.sc-rating__fill{position:absolute;top:0;left:0;overflow:hidden;color:#FFB629}'
				. '.sc-rating svg{width:var(--sc-star-size,1.15em);height:var(--sc-star-size,1.15em);display:block;flex:0 0 auto}</style>';
		}
		if ( empty( $printed_sym[ $symbol ] ) ) {
			$printed_sym[ $symbol ] = true;
			/** Filters the inner SVG markup for a rating symbol, allowing a full path/markup override per symbol before the sprite is built. */
			$custom = apply_filters( 'sc_rating_star_svg', '', $symbol, $a ); // full path/markup override
			$inner  = $custom !== '' ? $custom : '<path fill="currentColor" fill-rule="evenodd" clip-rule="evenodd" d="' . esc_attr( $def['d'] ) . '"/>';
			$once  .= '<svg width="0" height="0" aria-hidden="true" focusable="false" style="position:absolute;width:0;height:0;overflow:hidden">'
				. '<defs><symbol id="' . esc_attr( $id ) . '" viewBox="' . esc_attr( $def['vb'] ) . '">' . $inner . '</symbol></defs></svg>';
		}

		$one = '<svg viewBox="' . esc_attr( $def['vb'] ) . '" aria-hidden="true" focusable="false"><use href="#' . esc_attr( $id ) . '"></use></svg>';
		$row = str_repeat( $one, $max );

		$root_style = ( $size !== '' ) ? ' style="--sc-star-size:' . esc_attr( $size ) . '"' : '';
		$base_attr  = ' class="sc-rating__base' . ( $empty['class'] !== '' ? ' ' . esc_attr( $empty['class'] ) : '' ) . '"'
			. ( $empty['style'] !== '' ? ' style="' . esc_attr( $empty['style'] ) . '"' : '' );
		$fill_attr  = ' class="sc-rating__fill' . ( $fill['class'] !== '' ? ' ' . esc_attr( $fill['class'] ) : '' ) . '"'
			. ' style="width:' . $pct . '%' . ( $fill['style'] !== '' ? ';' . esc_attr( $fill['style'] ) : '' ) . '"';

		$label = $a['label'] !== '' ? $a['label'] : sprintf( __( 'Rated %s out of %d', 'fw' ), $rating, $max );

		return $once . '<span class="sc-rating"' . $root_style . ' role="img" aria-label="' . esc_attr( $label ) . '">'
			. '<span' . $base_attr . '>' . $row . '</span>'
			. '<span' . $fill_attr . '>' . $row . '</span>'
			. '</span>';
	}
endif;

if ( ! function_exists( 'sc_rating_style_field' ) ) :
	/**
	 * Reusable "Rating style" options (Symbol + Filled/Empty color + Size) for any
	 * star-showing element. Returns an option-id => option-def array to merge into a
	 * group. Read the saved values back with sc_rating_style_from_atts().
	 */
	function sc_rating_style_field( $args = array() ) {
		$doc = 'https://docs.unysonplus.com/docs/developers/rating-stars';

		// Image-picker swatches, generated on the fly from the registered symbol paths
		// (each drawn as a small filled data-URI SVG). Any shape added via the
		// sc_rating_star_paths filter therefore shows up here automatically.
		$sym_labels  = array( 'star' => __( 'Star', 'fw' ), 'heart' => __( 'Heart', 'fw' ), 'circle' => __( 'Dot', 'fw' ) );
		$sym_choices = array();
		foreach ( sc_rating_star_paths() as $sym_key => $sym_def ) {
			if ( ! is_array( $sym_def ) || empty( $sym_def['d'] ) ) { continue; }
			$vb  = isset( $sym_def['vb'] ) ? $sym_def['vb'] : '0 0 24 24';
			$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' . $vb . '"><path fill="#FFB629" d="' . $sym_def['d'] . '"/></svg>';
			$sym_choices[ $sym_key ] = array( 'small' => array(
				'src'    => 'data:image/svg+xml;base64,' . base64_encode( $svg ),
				'height' => 30,
				'title'  => isset( $sym_labels[ $sym_key ] ) ? $sym_labels[ $sym_key ] : ucwords( str_replace( array( '-', '_' ), ' ', $sym_key ) ),
			) );
		}

		return array(
			'rating_symbol' => array(
				'type'    => 'image-picker',
				'label'   => __( 'Rating Symbol', 'fw' ),
				'value'   => 'star',
				'choices' => $sym_choices,
				'desc'    => __( 'The rating shape.', 'fw' ),
				'help'    => sprintf(
					/* translators: %s: manual URL */
					__( 'Developers can register more shapes with the sc_rating_star_paths filter (they appear here automatically), or return full SVG with sc_rating_star_svg. See the manual: %s', 'fw' ),
					'<a href="' . esc_url( $doc ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $doc ) . '</a>'
				),
			),
			'rating_fill_color'  => sc_color_field_compact( array( 'label' => __( 'Filled Color', 'fw' ), 'kind' => 'text', 'desc' => __( 'Default: gold.', 'fw' ) ) ),
			'rating_empty_color' => sc_color_field_compact( array( 'label' => __( 'Empty Color', 'fw' ), 'kind' => 'text', 'desc' => __( 'Default: light grey.', 'fw' ) ) ),
			'rating_size' => array(
				'type'    => 'select',
				'label'   => __( 'Symbol Size', 'fw' ),
				'value'   => 'md',
				'choices' => array( 'sm' => __( 'Small', 'fw' ), 'md' => __( 'Medium', 'fw' ), 'lg' => __( 'Large', 'fw' ) ),
			),
		);
	}
endif;

if ( ! function_exists( 'sc_rating_style_from_atts' ) ) :
	/** Pull the sc_rating_style_field values from an element's atts → sc_rating_stars() args. */
	function sc_rating_style_from_atts( $atts, $prefix = 'rating_' ) {
		$pal = sc_ui_icon_palette();
		$get = function ( $k, $d = '' ) use ($atts, $pal) {
			return function_exists( 'sc_get' ) ? sc_get( $k, $atts, $d ) : ( isset( $atts[ $k ] ) ? $atts[ $k ] : $d );
		};
		return array(
			'symbol' => $get( $prefix . 'symbol', 'star' ),
			'fill'   => $get( $prefix . 'fill_color', '' ),
			'empty'  => $get( $prefix . 'empty_color', '' ),
			'size'   => $get( $prefix . 'size', 'md' ),
		);
	}
endif;

if ( ! function_exists( 'sc_button_style_field' ) ) :
	/**
	 * The shared Button STYLE option group — Button Style preset, Size, Shape, Width,
	 * Alignment and Hover Animation — sourced from the same Theme Settings → Buttons
	 * presets as the [button] shortcode. Any element that renders a themed button
	 * (e.g. the WooCommerce Add to Cart element) can drop this into a Style tab and
	 * read the values back with sc_button_style_atts(), so the button look never drifts.
	 *
	 * @param array $args Optional overrides (currently unused; reserved).
	 * @return array Option definitions keyed style / size / shape / width / alignment / hover_animation.
	 */
	function sc_button_style_field( $args = array() ) {
		$style_choices = function_exists( 'sc_get_button_style_choices' ) ? sc_get_button_style_choices() : array();
		$style_default = function_exists( 'sc_get_button_style_default' ) ? sc_get_button_style_default() : '';

		// Shape swatches ride along with the [button] shortcode's assets.
		$shape_field = array(
			'type'    => 'select',
			'label'   => __( 'Button Shape', 'fw' ),
			'desc'    => __( 'Corner rounding. Default keeps the radius from the selected Size; Pill / Rounded / Square override it.', 'fw' ),
			'value'   => 'default',
			'choices' => array(
				'default' => __( 'Default (from Size)', 'fw' ),
				'pill'    => __( 'Pill', 'fw' ),
				'rounded' => __( 'Rounded', 'fw' ),
				'square'  => __( 'Square', 'fw' ),
			),
		);
		if ( function_exists( 'fw_ext' ) && fw_ext( 'shortcodes' ) ) {
			$img  = fw_ext( 'shortcodes' )->get_declared_URI( '/shortcodes/button/static/img/shapes' );
			$tile = function ( $file, $title ) use ( $img ) {
				return array( 'small' => array( 'src' => $img . '/' . $file, 'height' => 34, 'title' => $title ) );
			};
			$shape_field = array(
				'type'    => 'image-picker',
				'label'   => __( 'Button Shape', 'fw' ),
				'desc'    => __( 'Corner rounding. Default keeps the radius from the selected Size; Pill / Rounded / Square override it.', 'fw' ),
				'value'   => 'default',
				'choices' => array(
					'default' => $tile( 'default.svg', __( 'Default (from Size)', 'fw' ) ),
					'pill'    => $tile( 'pill.svg',    __( 'Pill', 'fw' ) ),
					'rounded' => $tile( 'rounded.svg', __( 'Rounded', 'fw' ) ),
					'square'  => $tile( 'square.svg',  __( 'Square', 'fw' ) ),
				),
			);
		}

		return array(
			'style' => array(
				'label'        => __( 'Button Style', 'fw' ),
				'desc'         => __( 'Sourced from Theme Settings → General → Buttons. Includes the outline presets. Each option previews the real button.', 'fw' ),
				'type'         => 'button-style-picker',
				'choices'      => $style_choices,
				'value'        => $style_default,
				'allow_none'   => false,
				'preview_text' => __( 'Add to Cart', 'fw' ),
				'help'         => function_exists( 'sc_styling_help_text' ) ? sc_styling_help_text( 'button_style' ) : '',
			),
			'size' => array(
				'label'        => __( 'Button Size', 'fw' ),
				'desc'         => __( 'Sourced from Theme Settings → General → Buttons → Sizes. Each option previews the button at that size.', 'fw' ),
				'type'         => 'button-style-picker',
				'choices'      => function_exists( 'sc_get_button_size_choices' ) ? sc_get_button_size_choices() : array(),
				'preview_text' => __( 'Add to Cart', 'fw' ),
				'preview_base' => 'btn btn-primary',
				'help'         => function_exists( 'sc_styling_help_text' ) ? sc_styling_help_text( 'button_size' ) : '',
			),
			'shape' => $shape_field,
			'width' => array(
				'type'   => 'multi-picker',
				'label'  => false,
				'desc'   => false,
				'picker' => array(
					'mode' => array(
						'label'   => __( 'Button Width', 'fw' ),
						'desc'    => __( 'Auto fits the label; Full Width spans its container; Custom reveals a width field.', 'fw' ),
						'type'    => 'select',
						'choices' => array(
							''       => __( 'Auto (fit content)', 'fw' ),
							'w-100'  => __( 'Full Width', 'fw' ),
							'custom' => __( 'Custom', 'fw' ),
						),
						'value'   => '',
					),
				),
				'choices' => array(
					'custom' => array(
						'custom_width' => array(
							'label' => __( 'Custom Width', 'fw' ),
							'help'  => __( 'Enter a number and unit, e.g. 200px or 50%. Only used when Button Width is set to Custom.', 'fw' ),
							'type'  => 'unit-input',
							'units' => array( 'px', '%', 'rem', 'em', 'vw' ),
							'min'   => 0,
						),
					),
				),
				'show_borders' => false,
			),
			'alignment' => array(
				'label'   => __( 'Alignment', 'fw' ),
				'desc'    => __( 'Aligns the button within its container. Has no effect when Button Width is Full Width.', 'fw' ),
				'type'    => 'select',
				'choices' => array(
					''       => __( 'Default (inherit)', 'fw' ),
					'left'   => __( 'Left', 'fw' ),
					'center' => __( 'Center', 'fw' ),
					'right'  => __( 'Right', 'fw' ),
				),
				'value'   => '',
			),
			'hover_animation' => array(
				'label'   => __( 'Hover Animation', 'fw' ),
				'desc'    => __( 'Motion applied on hover/focus. Animates transform/shadow only, so the preset keeps its colors.', 'fw' ),
				'type'    => 'button-hover-animation',
				'choices' => function_exists( 'sc_get_hover_animation_choices' ) ? sc_get_hover_animation_choices() : array(),
				'fx_css'  => ( function_exists( 'fw_ext' ) && fw_ext( 'shortcodes' ) ) ? fw_min_uri( fw_ext( 'shortcodes' )->get_declared_URI( '/shortcodes/button/static/css/hover-fx.css' ) ) : '',
			),
		);
	}
endif;

if ( ! function_exists( 'sc_button_style_atts' ) ) :
	/**
	 * Turn saved sc_button_style_field() values into button classes + inline width + alignment.
	 * Mirrors the [button] shortcode's class assembly so both look identical.
	 *
	 * @param array $atts Element atts (style / size / shape / width / alignment / hover_animation).
	 * @return array { classes: string[], style: string (inline, e.g. "width: 200px;"), align: '' | left | center | right }
	 */
	function sc_button_style_atts( $atts ) {
		$atts    = is_array( $atts ) ? $atts : array();
		$classes = array();

		$style = ! empty( $atts['style'] ) ? (string) $atts['style'] : '';
		$size  = ! empty( $atts['size'] ) ? (string) $atts['size'] : '';
		if ( '' !== $style ) { $classes[] = $style; }
		if ( '' !== $size ) { $classes[] = $size; }

		$shape = ! empty( $atts['shape'] ) ? (string) $atts['shape'] : '';
		if ( in_array( $shape, array( 'pill', 'rounded', 'square' ), true ) ) {
			$classes[] = 'btn-shape-' . $shape;
		}

		// Width multi-picker: [ 'mode' => ''|'w-100'|'custom', 'custom' => [ 'custom_width' => {value,unit} ] ].
		$width_raw = isset( $atts['width'] ) ? $atts['width'] : '';
		if ( is_array( $width_raw ) ) {
			$mode = isset( $width_raw['mode'] ) ? (string) $width_raw['mode'] : '';
			$cw   = isset( $width_raw['custom']['custom_width'] ) ? $width_raw['custom']['custom_width'] : '';
		} else {
			$mode = (string) $width_raw;
			$cw   = isset( $atts['custom_width'] ) ? $atts['custom_width'] : '';
		}
		if ( 'w-100' === $mode ) { $classes[] = 'w-100'; }
		$inline = '';
		if ( 'custom' === $mode && ! empty( $cw ) && class_exists( 'FW_Option_Type_Unit_Input' ) ) {
			$custom_width = FW_Option_Type_Unit_Input::to_string( $cw );
			if ( '' !== $custom_width ) { $inline = 'width: ' . $custom_width . ';'; }
		}

		$hover = ! empty( $atts['hover_animation'] ) ? (string) $atts['hover_animation'] : '';
		if ( '' !== $hover && preg_match( '/^btnfx-[a-z0-9-]+$/', $hover ) ) {
			$classes[] = $hover;
		}

		$align = ! empty( $atts['alignment'] ) ? (string) $atts['alignment'] : '';
		if ( ! in_array( $align, array( 'left', 'center', 'right' ), true ) ) { $align = ''; }

		return array(
			'classes' => array_values( array_unique( array_filter( $classes ) ) ),
			'style'   => $inline,
			'align'   => $align,
		);
	}
endif;
