<?php if (!defined('FW')) die('Forbidden');

class FW_Extension_Shortcodes extends FW_Extension
{
	/**
	 * @var FW_Shortcode[]
	 */
	private $shortcodes;

	/**
	 * @var FW_Ext_Shortcodes_Attr_Coder[]
	 */
	private $coders = array();

	/**
	 * Gets a certain shortcode by a given tag
	 *
	 * @param string $tag The shortcode tag
	 * @return FW_Shortcode|null
	 */
	public function get_shortcode($tag)
	{
		$this->load_shortcodes();
		return isset($this->shortcodes[$tag]) ? $this->shortcodes[$tag] : null;
	}

	/**
	 * Gets all shortcodes
	 *
	 * @return FW_Shortcode[]
	 */
	public function get_shortcodes()
	{
		$this->load_shortcodes();
		return $this->shortcodes;
	}

	/**
	 * @internal
	 */
	protected function _init()
	{
		add_action('fw_extensions_init', array($this, '_action_fw_extensions_init'));
		add_action('init', array($this, '_action_init'),
			11 // register shortcodes later than other plugins (there were some problems with the `column` shortcode)
		);

		// Reusable `svg-code` option type: paste inline <svg> OR upload a .svg read as code
		// (FileReader, client-side) — the SVG never touches the media library, so it needs no
		// "Safe SVG" plugin. Sanitised server-side. Registered on the option-types init action.
		add_action( 'fw_option_types_init', function () {
			require_once dirname( __FILE__ ) . '/includes/option-types/svg-code/class-fw-option-type-svg-code.php';
			// `easing-picker`: a memory-safe curve picker (light trigger + one shared palette).
			require_once dirname( __FILE__ ) . '/includes/option-types/easing-picker/class-fw-option-type-easing-picker.php';
		} );

		/**
		 * We need aggressive only for wp-editor, at least for now.
		 * https://github.com/ThemeFuse/Unyson/issues/1807#issuecomment-235243578
		 */
		add_action(
			'wp_enqueue_editor',
			array($this, '_action_editor_shortcodes')
		);

		// Process the shortcodes and enqueue their assets in page <head>
		add_action(
			'wp_enqueue_scripts',
			array($this, '_action_enqueue_shortcodes_static_in_frontend_head'),
			/**
			 * Enqueue later than theme styles
			 * https://github.com/ThemeFuse/Theme-Includes/blob/b1467714c8a3125f077f1251f01ba6d6ca38640f/init.php#L41
			 * to be able to wp_add_inline_style('theme-style-handle', ...) in 'fw_ext_shortcodes_enqueue_static:{name}' action
			 * http://manual.unyson.io/en/latest/extension/shortcodes/index.html#enqueue-shortcode-dynamic-css-in-page-head
			 * in case the shortcode doesn't have a style, needed in step 3.
			 */
			30
		);

		if( is_admin() && defined('DOING_AJAX') && DOING_AJAX ) {
			add_filter( 'fw_ext:shortcodes:collect_shortcodes_data', array(
				$this, 'add_simple_shortcodes_data_to_filter'
			) );
		}

		add_action(
			'admin_enqueue_scripts',
			array($this, 'enqueue_admin_scripts')
		);

		add_action(
			'wp_ajax_fw_ext_wp_shortcodes_data',
			array($this, 'send_wp_shortcodes_data')
		);

		// Resolve Dynamic Content {{tokens}} in shortcode/page-builder atts at render time.
		require_once dirname( __FILE__ ) . '/includes/dynamic-content-resolver.php';

		// "Link URL" field on Media Library images (attachment meta `_upw_link_url`) — consumed by
		// the Gallery + 3D Gallery "Open Link" click actions. Lives here (not in an optional
		// extension) so the field exists wherever a gallery does.
		require_once dirname( __FILE__ ) . '/includes/media-link-field.php';

		// Reusable "Use as Section Background" helper (option field + on-demand
		// runtime that makes any element a full-bleed Section backdrop). Registers
		// its own wp_footer enqueue, so require it on every request.
		require_once dirname( __FILE__ ) . '/includes/shortcode-background-helper.php';

		// One shared "Effects" tab on every element (Animation Engine roadmap 8a):
		// opacity, blend, outline, stacked shadows, 2D/3D transforms, filters,
		// backdrop filters, transition, cursor, pointer-events, CSS variables.
		// Injects via fw_shortcode_get_options + emits scoped inline CSS.
		require_once dirname( __FILE__ ) . '/includes/shortcode-effects-helper.php';

		// Page-builder picker curation: show a curated "essentials" set of element
		// tiles (the rest reachable via the Shortcodes Library). Tile-layer only --
		// hidden elements stay registered, so existing content renders and edits.
		require_once dirname( __FILE__ ) . '/includes/picker-curation.php';

		// Per-device image fields (focal point, crop per device, tablet/phone image)
		// + the reader that turns them into fw_image_tag()'s <picture> spec.
		require_once dirname( __FILE__ ) . '/includes/responsive-image-fields.php';

		// Shortcode Design Presets — uploadable per-element designs (values bundle).
		// Registers the builder-side Design bar enqueue + the enabled-shortcodes list.
		require_once dirname( __FILE__ ) . '/includes/design-presets.php';

		// Pluggable Designs — framework layer merging built-in designs + installed
		// design packs (fw_sc_designs). Packs are read via FW_Shortcodes_Design_Packs::roots().
		require_once dirname( __FILE__ ) . '/includes/pluggable-designs.php';

		// Shared "Card Rows" designer + live preview (sc_card_rows_field / _render /
		// sc_card_preview_mount_html). Used by card elements like [team_member].
		require_once dirname( __FILE__ ) . '/includes/card-preview/loader.php';

		// WYSIWYG editor enhancements (the "List style" toolbar button + its front-end
		// CSS). Instantiated always — the front-end style enqueue runs outside admin.
		require_once dirname( __FILE__ ) . '/includes/class-fw-shortcodes-editor.php';
		new FW_Ext_Shortcodes_Editor( $this );

		// Feed the disable filter from the saved settings (Shortcodes settings page).
		add_filter(
			'fw_ext_shortcodes_disable_shortcodes',
			array( $this, '_filter_disabled_from_settings' )
		);

		// Core fallback for the Theme Builder's element scoping. The Structure
		// (Flexbox), Dynamic Content (post_*), and Header/Footer chrome elements live
		// in THIS core extension but are meant only for Theme Builder part editors —
		// the TB's own filters hide them from normal page builders. Without the
		// (optional, download-only) Theme Builder active, those filters never run and
		// the elements would leak into every Page/Post/CPT palette. This mirrors the
		// hiding here so they DON'T. When the TB is active, it owns the (post-type-
		// aware) gating and this stands down.
		add_filter(
			'fw_ext_shortcodes_disable_shortcodes',
			array( $this, '_filter_theme_builder_fallback_scope' )
		);

		// Palette scoping must never break content that already uses a scoped element:
		// runs last, after every scoping filter, and keeps those elements registered.
		add_filter(
			'fw_ext_shortcodes_disable_shortcodes',
			array( $this, '_filter_keep_scoped_elements_in_use' ),
			PHP_INT_MAX
		);

		// Surface the plugin's built-in Theme Settings sections (Component Presets,
		// and later the ported Miscellaneous features) inside Appearance -> Theme
		// Settings under any active theme. Registered always — the fw_settings_options
		// filter is consumed on the front end too (default merging), not just in admin.
		require_once dirname( __FILE__ ) . '/includes/theme-settings/loader.php';

		// Extra shortcodes (Library downloads + uploads) live in the plugin's shortcodes folder;
		// this records and backs them up, and puts back any that an update removed.
		require_once dirname( __FILE__ ) . '/includes/addons.php';
		FW_Shortcodes_Addons::hooks();
		// Installed design packs live in the plugin too (design-packs/<shortcode>/<key>/), kept the same way.
		require_once dirname( __FILE__ ) . '/includes/design-packs.php';
		FW_Shortcodes_Design_Packs::hooks();

		// Admin settings page: enable/disable list + zip/GitHub install.
		if ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			// Shortcodes Library — the browse-and-install-on-demand catalog. Its gallery
			// renders as the "Library" tab on the settings page; this include provides the
			// catalog fetch / install / uninstall / AJAX (add_action registers on load).
			require_once dirname( __FILE__ ) . '/includes/library/installer.php';
		}
		if ( is_admin() ) {
			require_once dirname( __FILE__ ) . '/includes/class-fw-shortcodes-settings-page.php';
			new FW_Ext_Shortcodes_Settings_Page( $this );
		}
	}

	/** Per theme, the library shortcodes already copied out of it: array( theme folder => slugs ). */
	const MOVED_OPTION = 'upw_sc_lib_moved';

	/**
	 * Where the active theme (and its parent) keep their own shortcodes.
	 *
	 * @return array theme folder => absolute path, the active theme first
	 */
	public static function get_theme_shortcodes_dirs()
	{
		$sub = '/framework-customizations/extensions/shortcodes/shortcodes';

		return array(
			get_stylesheet() => wp_normalize_path( get_stylesheet_directory() . $sub ),
		) + array(
			get_template() => wp_normalize_path( get_template_directory() . $sub ),
		);
	}

	/**
	 * The Shortcodes Library used to install into the theme. True for a folder in the
	 * theme that has since been copied to uploads, so it must no longer be loaded.
	 *
	 * @param string $path   The folder holding the shortcode folders.
	 * @param string $folder The shortcode's folder name.
	 * @return bool
	 */
	public static function is_moved_out_of_theme( $path, $folder )
	{
		$moved = get_option( self::MOVED_OPTION, array() );
		$theme = $moved ? array_search( wp_normalize_path( $path ), self::get_theme_shortcodes_dirs(), true ) : false;

		return false !== $theme && is_array( $moved ) && in_array( $folder, isset( $moved[ $theme ] ) ? (array) $moved[ $theme ] : array(), true );
	}

	/**
	 * Where extra shortcodes (uploaded, or downloaded from the Library) are installed: the plugin's
	 * own shortcodes folder, beside the built-in ones. FW_Shortcodes_Addons keeps them through updates.
	 *
	 * @return array array('path' => ..., 'uri' => ...)
	 */
	public static function get_user_shortcodes_dir()
	{
		$ext = fw_ext( 'shortcodes' );

		return array(
			'path' => FW_Shortcodes_Addons::dir(),
			'uri'  => $ext ? $ext->get_uri( '/shortcodes' ) : '',
		);
	}

	/**
	 * Where extra shortcodes were kept before (uploads/unysonplus/shortcodes). Anything still there
	 * (a folder that could not be moved into the plugin yet) keeps loading from it.
	 *
	 * @return array|null array('path' => ..., 'uri' => ...)
	 */
	public static function get_legacy_shortcodes_dir()
	{
		$d = FW_Shortcodes_Addons::legacy_dir();

		return $d ? array( 'path' => $d['path'], 'uri' => $d['url'] ) : null;
	}

	/**
	 * Discover ALL shortcodes (core + user-installed) WITHOUT applying the disable
	 * filter. Used by the settings page (to show disabled ones too) and by the
	 * disable filter itself (to compute disabled = all - enabled).
	 *
	 * Lightweight: globs folders and reads config.php, never instantiates a shortcode.
	 *
	 * @return array tag => array('tag','title','source','icon','deletable','dir')
	 */
	public function discover_all_shortcodes()
	{
		$result = array();

		// Bundled shortcodes, and the extra ones installed beside them (told apart by their marker).
		$core_path = $this->get_path( '/shortcodes' );
		$core_uri  = $this->get_uri( '/shortcodes' );
		foreach ( $this->_scan_shortcode_folder( $core_path, $core_uri, 'core', 'auto' ) as $tag => $meta ) {
			$result[ $tag ] = $meta;
		}

		// Active-theme customizations tree: where a developer hand-writes a site-specific
		// shortcode (and the Shortcodes Library once installed). The runtime loader
		// scans this tree (between core and uploads), so the settings list must see it
		// too -- otherwise such an element runs on the site yet is invisible
		// here: it can never be enabled/disabled and never enters the "known" universe,
		// and the uploads installer's collision check (which calls this method) would let
		// a new upload silently shadow it.
		$theme_path = get_stylesheet_directory() . '/framework-customizations/extensions/shortcodes/shortcodes';
		$theme_uri  = get_stylesheet_directory_uri() . '/framework-customizations/extensions/shortcodes/shortcodes';
		if ( file_exists( $theme_path ) ) {
			foreach ( $this->_scan_shortcode_folder( $theme_path, $theme_uri, 'theme', false ) as $tag => $meta ) {
				// Core wins (loader precedence is core > theme > uploads).
				if ( ! isset( $result[ $tag ] ) && ! self::is_moved_out_of_theme( $theme_path, $meta['dir'] ) ) {
					$result[ $tag ] = $meta;
				}
			}
		}

		// Extra shortcodes not yet moved out of uploads.
		$user_dir = self::get_legacy_shortcodes_dir();
		if ( $user_dir && file_exists( $user_dir['path'] ) ) {
			foreach ( $this->_scan_shortcode_folder( $user_dir['path'], $user_dir['uri'], 'uploaded', true ) as $tag => $meta ) {
				// A core or theme tag of the same name wins (matches loader behaviour).
				if ( ! isset( $result[ $tag ] ) ) {
					$result[ $tag ] = $meta;
				}
			}
		}

		return $result;
	}

	/**
	 * @internal
	 * @param string $path
	 * @param string $uri
	 * @param string $default_source 'core' | 'uploaded'
	 * @param bool|string $deletable true / false, or 'auto': only the extra shortcodes (those with a marker)
	 * @return array tag => meta
	 */
	private function _scan_shortcode_folder( $path, $uri, $default_source, $deletable_mode )
	{
		$out = array();

		if ( ! file_exists( $path ) ) {
			return $out;
		}

		$dirs = glob( $path . '/*', GLOB_ONLYDIR );
		if ( empty( $dirs ) ) {
			return $out;
		}

		foreach ( $dirs as $dir ) {
			$folder = strtolower( basename( $dir ) );
			$tag    = str_replace( '-', '_', $folder );

			// A valid shortcode folder must at least declare config.php.
			if ( ! file_exists( $dir . '/config.php' ) ) {
				continue;
			}

			$title = $this->_humanize_tag( $tag );
			$vars  = fw_get_variables_from_file( $dir . '/config.php', array( 'cfg' => null ) );
			if ( ! empty( $vars['cfg'] ) ) {
				$cfg_title = fw_akg( 'page_builder/title', $vars['cfg'] );
				if ( $cfg_title ) {
					$title = $cfg_title;
				}
			}

			$deletable = ( 'auto' === $deletable_mode ) ? FW_Shortcodes_Addons::is_addon( $dir ) : (bool) $deletable_mode;

			$source = ( $deletable && file_exists( $dir . '/.upw-version' ) ) ? 'library' : $default_source;
			if ( $deletable && file_exists( $dir . '/.fw-source' ) ) {
				$marker = trim( (string) @file_get_contents( $dir . '/.fw-source' ) );
				if ( in_array( $marker, array( 'zip', 'github', 'uploaded' ), true ) ) {
					$source = $marker;
				}
			}

			$out[ $tag ] = array(
				'tag'       => $tag,
				'title'     => $title,
				'source'    => $source,
				// Only inline SVG for bundled (trusted) shortcodes; for user-installed
				// ones reference the file via <img> so a malicious SVG can't inject script.
				'icon'      => $this->_locate_folder_icon( $dir, $uri . '/' . $folder, ! $deletable ),
				'deletable' => $deletable,
				'dir'       => $folder,
			);
		}

		return $out;
	}

	/**
	 * Inline SVG (or <img> for PNG) for the shortcode's page-builder icon, by folder.
	 * Mirrors _locate_shortcode_icon() but without needing a FW_Shortcode instance.
	 *
	 * @internal
	 */
	private function _locate_folder_icon( $dir, $uri, $allow_inline_svg = true )
	{
		if ( file_exists( $dir . '/static/img/page_builder.svg' ) ) {
			if ( $allow_inline_svg ) {
				return trim( (string) @file_get_contents( $dir . '/static/img/page_builder.svg' ) );
			}
			return '<img src="' . esc_url( $uri . '/static/img/page_builder.svg' ) . '" alt="" />';
		}

		if ( file_exists( $dir . '/static/img/page_builder.png' ) ) {
			return '<img src="' . esc_url( $uri . '/static/img/page_builder.png' ) . '" alt="" />';
		}

		return '';
	}

	/**
	 * @internal
	 */
	private function _humanize_tag( $tag )
	{
		return ucwords( str_replace( array( '_', '-' ), ' ', $tag ) );
	}

	/**
	 * Build the disabled-tags list from the saved "enabled_shortcodes" setting.
	 * We store the ENABLED set, so anything discovered but not in it is disabled.
	 * If the option was never saved (null) nothing is disabled (all on by default).
	 *
	 * @internal
	 * @param array $disabled
	 * @return array
	 */
	public function _filter_disabled_from_settings( $disabled )
	{
		$option_id = 'fw_ext_settings_options:' . $this->get_name();

		// Read RAW (not via fw_get_db_ext_settings_option). This runs on every
		// request; the latter would load + process this extension's full settings
		// schema (the preset libraries) just to read one key — firing
		// fw_option_types_init too early (before the page-builder shortcodes
		// register their custom option types, which broke the Table editor) and
		// dropping this non-schema key during option processing.
		$enabled = class_exists( 'FW_WP_Option' )
			? FW_WP_Option::get( $option_id, 'enabled_shortcodes', null )
			: null;

		if ( ! is_array( $enabled ) ) {
			return $disabled; // never configured -> keep everything enabled
		}

		$all = array_keys( $this->discover_all_shortcodes() );

		// We store the ENABLED set, so "disabled = everything not enabled" would
		// silently disable any shortcode shipped AFTER the user last saved their
		// Shortcodes settings (e.g. the new Bleed Section) — it'd be missing from
		// the builder palette. To distinguish a *newly-added* shortcode from one
		// the user *explicitly* disabled, we also track the "known" universe (the
		// tags the user has been presented with). A shortcode is disabled only if
		// it is known but not enabled; genuinely new tags default to ENABLED.
		$known = class_exists( 'FW_WP_Option' )
			? FW_WP_Option::get( $option_id, 'known_shortcodes', null )
			: null;
		if ( ! is_array( $known ) ) {
			// Legacy installs recorded only the enabled set. Seed `known` from it
			// (one-time). A previously-disabled shortcode is unknowable from the
			// stored data, so it re-enables once — an acceptable migration cost.
			$known = $enabled;
		}

		// Fold genuinely-new tags into both sets (enabled + known) and persist
		// once, so the management UI shows them on and a later explicit disable
		// (which removes the tag from `enabled` only) still sticks.
		$new = array_diff( $all, $known );
		if ( ! empty( $new ) && class_exists( 'FW_WP_Option' ) ) {
			$enabled = array_values( array_unique( array_merge( $enabled, $new ) ) );
			$known   = array_values( array_unique( array_merge( $known, $new ) ) );
			FW_WP_Option::set( $option_id, 'enabled_shortcodes', $enabled );
			FW_WP_Option::set( $option_id, 'known_shortcodes', $known );
		}

		// Disabled = shortcodes the user has seen (known) but left un-enabled.
		$newly_disabled = array_diff( $known, $enabled );

		return array_values( array_unique( array_merge( (array) $disabled, $newly_disabled ) ) );
	}

	/**
	 * Core fallback that hides the Theme Builder's scoped elements from the page-builder
	 * palette when that optional, download-only extension is NOT active.
	 *
	 * The Structure (Flexbox), Dynamic Content (post_*), and Header/Footer chrome
	 * elements are defined in THIS core extension but are intended only for Theme
	 * Builder part editors. The Theme Builder's own filters
	 * (_filter_fw_theme_builder_{structure,dynamic_elements,chrome}_scope in its
	 * hooks.php) hide them from normal Pages/Posts/CPTs. Those filters ship WITH the
	 * extension, so when it is deactivated they never run and the elements leak into
	 * every page builder. This mirrors the same hiding so they don't.
	 *
	 * Admin-only (the front end keeps them registered so any content already using one
	 * still renders), and only when the Theme Builder is inactive — when it is active
	 * it owns the more precise, post-type-aware gating (and exempts its part editors),
	 * so we stand down. No post-type exemption is needed here: without the extension
	 * there are no up_header/up_body/up_footer part editors to exempt.
	 *
	 * @internal
	 * @param array $disabled
	 * @return array
	 */
	public function _filter_theme_builder_fallback_scope( $disabled )
	{
		if ( ! is_admin() ) {
			return $disabled;
		}
		if ( function_exists( 'fw_ext' ) && fw_ext( 'theme-builder' ) ) {
			return $disabled; // Theme Builder active -> it owns the gating.
		}

		$tags = array(
			// (Flexbox is now a general layout primitive available everywhere — no longer isolated.)
			// Dynamic Content (8)
			'post_title', 'post_content', 'post_excerpt', 'featured_image',
			'post_author', 'post_date', 'post_terms', 'post_meta',
			// Header / Footer chrome (4)
			'menu_toggle', 'nav_menu', 'site_search', 'site_logo',
		);

		return array_values( array_unique( array_merge( (array) $disabled, $tags ) ) );
	}

	/**
	 * Keeps palette-scoped elements usable where content already contains them.
	 *
	 * The Theme Builder's Dynamic Content / Structure / chrome elements are disabled in
	 * the admin outside its part editors so they stay off the palette. Disabling also
	 * unregisters them in the editor, so a page that already holds one (placed by an
	 * import, a template or the AI Assistant) opened with "The shortcode … not found"
	 * and risked losing it on save. So, in the admin:
	 * - AJAX requests (option modals, previews, saves) get every element back — no
	 *   palette is built there;
	 * - the edit screen gets back the disabled elements the edited post already uses.
	 * Only elements disabled by the scoping are restored; the list is otherwise untouched.
	 *
	 * @internal
	 * @param array $disabled
	 * @return array
	 */
	public function _filter_keep_scoped_elements_in_use( $disabled )
	{
		if ( ! is_admin() || empty( $disabled ) ) {
			return $disabled;
		}

		$scoped = array(
			'post_title', 'post_content', 'post_excerpt', 'featured_image',
			'post_author', 'post_date', 'post_terms', 'post_meta',
			'menu_toggle', 'nav_menu', 'site_search', 'site_logo',
		);
		if ( function_exists( 'apply_filters' ) ) {
			$scoped = array_merge(
				$scoped,
				(array) apply_filters( 'fw_theme_builder_dynamic_elements', array() ),
				(array) apply_filters( 'fw_theme_builder_structure_elements', array() )
			);
		}

		if ( wp_doing_ajax() ) {
			return array_values( array_diff( (array) $disabled, $scoped ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification
		$post_id = ! empty( $_GET['post'] ) ? (int) $_GET['post'] : ( ! empty( $_REQUEST['post_ID'] ) ? (int) $_REQUEST['post_ID'] : 0 );
		// phpcs:enable
		if ( ! $post_id ) {
			return $disabled;
		}

		$json = (string) get_post_meta( $post_id, 'fw:opt:ext:pb:page-builder:json', true );
		if ( '' === $json ) {
			return $disabled;
		}

		$keep = array();
		foreach ( array_intersect( (array) $disabled, $scoped ) as $tag ) {
			if ( false !== strpos( $json, '"' . $tag . '"' ) ) {
				$keep[] = $tag;
			}
		}

		return $keep ? array_values( array_diff( (array) $disabled, $keep ) ) : $disabled;
	}

	/**
	 * @since 1.3.21
	 */
	public function collect_shortcodes_data() {
		$structure = array();
		/** Filters the collected structure of shortcode data, letting listeners register or augment shortcode metadata. */
		$structure = apply_filters( 'fw_ext:shortcodes:collect_shortcodes_data', $structure );
		return $structure;
	}

	public function enqueue_admin_scripts() {
		if (! is_admin()) return;

		wp_register_script(
			'fw-ext-shortcodes-editor-integration',
			fw_min_uri(fw_ext('shortcodes')->get_uri('/static/js/aggressive-coder.js')),
			// 'underscore' declared explicitly — aggressive-coder.js uses _.*
			// and no longer inherits it through the 'fw' handle.
			array('fw'),
			fw_ext('shortcodes')->manifest->get('version'),
			true
		);

		wp_enqueue_script(
			'fw-ext-shortcodes-load-shortcodes-data',
			fw_min_uri(fw_ext('shortcodes')->get_uri('/static/js/load-shortcodes-data.js')),
			array('fw'),
			fw_ext('shortcodes')->manifest->get('version'),
			true
		);
	}

	/**
	 * @since 1.3.19
	 */
	public function send_wp_shortcodes_data() {
		wp_send_json_success(
			$this->collect_shortcodes_data()
		);
	}

	/**
	 * @since 1.3.19
	 */
	public function build_shortcodes_list() {
		$shortcodes = array_values( fw_ext('shortcodes')->get_shortcodes() );

		$shortcodes = array_map(
			array($this, '_parse_single_shortcode'),
			$shortcodes
		);

		return $shortcodes;
	}

	/**
	 * @since 1.3.19
	 */
	public function _parse_single_shortcode( $shortcode ) {
		$result = array();

		$icon = $this->_locate_shortcode_icon($shortcode);

		if ($icon) {
			$result['icon'] = $icon;
		}

		$result['options'] = $shortcode->get_options();
		$result['config'] = $shortcode->get_config();
		$result['tag'] = $shortcode->get_tag();

		if ($result['options']) {
			$result['default_values'] = fw_get_options_values_from_input(
				$result['options'],
				array()
			);
		}

		$title = $shortcode->get_config('page_builder/title');
		$result['title'] = $title ? $title : $result['tag'];

		return $result;
	}

	/**
	 * @internal
	 */
	public function _action_fw_extensions_init()
	{
		$this->load_shortcodes();
	}

	public function _action_editor_shortcodes()
	{
		wp_enqueue_script('fw-ext-shortcodes-editor-integration');
	}

	public function _action_init() {
		$this->register_shortcodes();
	}

	public function load_shortcodes()
	{
		static $is_loading = false; // prevent recursion

		if ($is_loading) {
			trigger_error('Recursive shortcodes load', E_USER_WARNING);
			return;
		}

		if ($this->shortcodes) {
			return;
		}

		$is_loading = true;

		// Put back any extra shortcode that a plugin or extension update removed, before loading.
		FW_Shortcodes_Addons::reconcile();
		FW_Shortcodes_Design_Packs::reconcile();

		/** Filters the array of shortcode tags to disable so they are skipped when the shortcode loader registers shortcodes. */
		$disabled_shortcodes = apply_filters('fw_ext_shortcodes_disable_shortcodes', array());
		$this->shortcodes    = _FW_Shortcodes_Loader::load(array(
			'disabled_shortcodes' => $disabled_shortcodes
		));

		$is_loading = false;
	}

	private function register_shortcodes()
	{
		foreach ($this->shortcodes as $tag => $instance) {
			add_shortcode($tag, array($instance, 'render'));
		}

		// Nested-column support. WordPress' shortcode parser is NON-recursive for
		// the same tag — [column]…[column]…[/column]…[/column] mis-pairs (the outer
		// open binds to the FIRST inner close), truncating the content and leaking
		// the trailing [/column][/row] as literal text. So the page-builder
		// notation generator emits DISTINCT alias tags for a synthesized inner row
		// and its nested columns; they render through the very same row / column
		// instances (FW_Shortcode::render keys off $this, not the passed $tag).
		if ( isset( $this->shortcodes['row'] ) ) {
			add_shortcode( 'fw_inner_row', array( $this->shortcodes['row'], 'render' ) );
		}
		if ( isset( $this->shortcodes['column'] ) ) {
			add_shortcode( 'fw_inner_column', array( $this->shortcodes['column'], 'render' ) );
		}
		// Same reason for nested Flexbox: a flexbox directly inside another flexbox
		// is emitted as an fw_inner_flexbox* alias so the repeated [flexbox] tags don't
		// collide. Because WP's parser is non-recursive PER TAG, ONE alias only fixes a
		// single nested level — a deeper tree (authored / imported / theme-builder
		// preset) re-collides when the same alias nests inside itself. So register a
		// POOL of aliases; the notation generator (fw_flexbox_alias_for_depth) cycles
		// through them by depth so no ancestor chain ever repeats a tag.
		if ( isset( $this->shortcodes['flexbox'] ) ) {
			foreach ( fw_flexbox_inner_alias_pool() as $alias ) {
				add_shortcode( $alias, array( $this->shortcodes['flexbox'], 'render' ) );
			}
		}
	}

	/**
	 * Make sure to enqueue shortcodes static in <head> (not in <body>)
	 * @internal
	 */
	public function _action_enqueue_shortcodes_static_in_frontend_head()
	{
		/** Fires when shortcode static assets are enqueued into the front-end head, letting extensions add head-time statics. */
		do_action('fw:ext:shortcodes:enqueue_custom_content');

		/** @var WP_Post $post */
		global $post;

		if (!$post) {
			return;
		}

		/**
		 * Fires before a post's shortcode static assets are enqueued, passing the post content for preparation.
		 *
		* @since 1.3.26
		*/
		do_action(
			'fw:ext:shortcodes:enqueue_shortcodes_static:before',
			$post->post_content
		);
		
		$this->enqueue_shortcodes_static($post->post_content);
		
		/**
		 * Fires after a post's shortcode static assets are enqueued, passing the post content for follow-up work.
		 *
		* @since 1.3.26
		*/
		do_action(
			'fw:ext:shortcodes:enqueue_shortcodes_static:after',
			$post->post_content
		);
	}

	/**
	 * @see fw_ext_shortcodes_enqueue_shortcodes_static()
	 * @param string $content
	 */
	public function enqueue_shortcodes_static( $content ) {
		preg_replace_callback( '/'. get_shortcode_regex() .'/s', array( $this, 'enqueue_shortcode_static'), $content );
	}

	/**
	 * The element behind a nested container's alias tag (see register_shortcodes()).
	 *
	 * Without this the scan stopped at the first nested row, column or flexbox, so the CSS of everything
	 * inside was enqueued only while the page rendered: after the presets, which are meant to override it.
	 */
	private static function container_tag( $tag ) {
		if ( 'fw_inner_row' === $tag || 'fw_inner_column' === $tag ) {
			return substr( $tag, 9 );
		}
		return in_array( $tag, fw_flexbox_inner_alias_pool(), true ) ? 'flexbox' : $tag;
	}

	private function enqueue_shortcode_static( $shortcode ) {
		/**
		 * Remember the enqueued shortcodes and prevent enqueue static multiple times.
		 * There is no sense to call enqueue_static() multiple times
		 * because there is no dynamic data passed to it.
		 */
		static $enqueued_shortcodes = array();

		// allow [[foo]] syntax for escaping a tag
		if ( $shortcode[1] == '[' && $shortcode[6] == ']' ) {
			return;
		}

		$tag = self::container_tag( $shortcode[2] );

		if ( ! is_null( $this->get_shortcode( $tag ) ) ) {
			if (!isset($enqueued_shortcodes[$tag])) {
				$this->get_shortcode($tag)->_enqueue_static();
				$enqueued_shortcodes[$tag] = true;
			}

			/** @var WP_Post $post */
			global $post;

			/**
			 * Fires before a shortcode's static assets are enqueued during content scan, passing the tag, raw shortcode, atts string, and post.
			 *
			 * @since 1.3.26
			 */
			do_action('fw_ext_shortcodes_enqueue_static_before', array(
				'tag' => $tag,
				'raw_shortcode' => $shortcode,
				'atts_string' => $shortcode[3],
				'post' => $post
			));

			/** Fires per shortcode tag (hook name appends the tag) while scanning content, passing the raw atts string and post so a specific shortcode can enqueue its static assets. */
			do_action('fw_ext_shortcodes_enqueue_static:'. $tag, array(
				/**
				 * Transform to array:
				 * $attr = shortcode_parse_atts( $data['atts_string'] );
				 *
				 * By default it's not transformed, but sent as raw string,
				 * to prevent useless computation for every shortcode,
				 * because this action may be used very rare and only for a specific shortcode.
				 */
				'atts_string' => $shortcode[3],
				'post' => $post,
			));

			$this->enqueue_shortcodes_static($shortcode[5]); // inner shortcodes

			/**
			 * Fires after a shortcode's static assets are enqueued during page scan, passing the raw shortcode array.
			 *
			 * @since 1.3.18
			 */
			do_action(
				'fw_ext_shortcodes:after_shortcode_enqueue_static',
				$shortcode
			);
		}
	}

	/**
	 * @param string $coder_id
	 * @return null|FW_Ext_Shortcodes_Attr_Coder|FW_Ext_Shortcodes_Attr_Coder[]
	 */
	public function get_attr_coder($coder_id = null)
	{
		if (empty($this->coders)) {
			if (!class_exists('FW_Ext_Shortcodes_Attr_Coder')) {
				require_once dirname(__FILE__) . '/includes/coder/interface-fw-ext-shortcodes-attr-coder.php';
			}

			if (!class_exists('FW_Ext_Shortcodes_Attr_Coder_JSON')) {
				require_once dirname(__FILE__) . '/includes/coder/class-fw-ext-shortcodes-attr-coder-json.php';
			}

			if (!class_exists('FW_Ext_Shortcodes_Attr_Coder_Aggressive')) {
				require_once dirname(__FILE__) . '/includes/coder/class-fw-ext-shortcodes-attr-coder-aggressive.php';
			}

			$coder_json = new FW_Ext_Shortcodes_Attr_Coder_JSON();
			$this->coders[ $coder_json->get_id() ] = $coder_json;

			$coder_aggressive = new FW_Ext_Shortcodes_Attr_Coder_Aggressive();
			$this->coders[ $coder_aggressive->get_id() ] = $coder_aggressive;

			if (!class_exists('FW_Ext_Shortcodes_Attr_Coder_Post_Meta')) {
				require_once dirname(__FILE__) . '/includes/coder/class-fw-ext-shortcodes-attr-coder-post-meta.php';
			}
			$coder_post_meta = new FW_Ext_Shortcodes_Attr_Coder_Post_Meta();
			$this->coders[ $coder_post_meta->get_id() ] = $coder_post_meta;

			/** Filters the list of custom shortcode attribute coder instances to register alongside the built-in JSON, aggressive, and post-meta coders. */
			foreach (apply_filters('fw_ext_shortcodes_coders', array()) as $coder) {
				if (!($coder instanceof FW_Ext_Shortcodes_Attr_Coder)) {
					trigger_error(get_class($coder) .' must implement FW_Ext_Shortcodes_Attr_Coder', E_USER_WARNING);
					continue;
				}

				if (isset($this->coders[ $coder->get_id() ])) {
					trigger_error('Coder id='. $coder->get_id() .' is already defined', E_USER_WARNING);
					continue;
				}

				$this->coders[ $coder->get_id() ] = $coder;
			}
		}

		if (is_null($coder_id)) {
			return $this->coders;
		} else {
			if (isset($this->coders[$coder_id])) {
				return $this->coders[$coder_id];
			} else {
				return null;
			}
		}
	}

	/**
	 * @since 1.3.21
	 */
	public function get_builder_data()
	{
		try {
			return FW_Cache::get($cache_key = 'fw:ext:shortcodes:builder-data');
		} catch (FW_Cache_Not_Found_Exception $e) {
			$builder_data = array();

			foreach ($this->get_shortcodes() as $tag => $shortcode) {
				if ($item_data = $this->get_shortcode_builder_data($tag)) {
					$builder_data[$tag] = $item_data;
				}
			}

			FW_Cache::set($cache_key, $builder_data);

			return $builder_data;
		}
	}

	/**
	 * @since 1.3.21
	 * @param string $tag
	 * @return array|null
	 */
	public function get_shortcode_builder_data($tag) {
		try {
			return FW_Cache::get(
				/** the same cache key as @see get_builder_data() */
				$cache_key = 'fw:ext:shortcodes:builder-data/'. $tag
			);
		} catch (FW_Cache_Not_Found_Exception $e) {
			if (!(
				($shortcode = $this->get_shortcode($tag))
				&&
				($config = $shortcode->get_config('page_builder'))
				&&
				($config = array_merge(array('type' => 'simple'), $config))
				&&
				$config['type'] === 'simple' // check if the shortcode type is valid
			)) {
				return;
			}

			if (!isset($config['tab'])) {
				trigger_error(
					sprintf(__("No Page Builder tab specified for shortcode: %s", 'fw'), $tag),
					E_USER_WARNING
				);
			}

			$item_data = array_merge(
				array(
					'tab'            => '~',
					'title'          => $tag,
					'tag'            => $tag,
					'description'    => '',
					'localize'       => array(
						'edit'      => __( 'Edit', 'fw' ),
						'remove'    => __( 'Remove', 'fw' ),
						'duplicate' => __( 'Duplicate', 'fw' ),
					),
					'icon'           => null,
					'title_template' => null,
					'popup_size'     => 'small'
				),
				/** Filters a shortcode's builder item config (icon, title template, popup size, localized labels) before it is registered. */
				apply_filters( 'fw_ext:shortcodes:config_shortcode', $config, $tag )
			);

			if (
				!isset($item_data['icon'])
				&&
				($icon = $this->_locate_shortcode_icon($shortcode))
			) {
				$item_data['icon'] = $icon;
			}

			/**
			 * Also expose the icon as a plain file URL. The classic-editor
			 * "Unyson Shortcodes" popup/component-bar needs a real <img src="…">:
			 * the inline-SVG `icon` gets its child nodes stripped in the modal and
			 * turns into a broken blob: image once TinyMCE pulls it into the
			 * editable body. A normal URL renders correctly in both places. The
			 * Page Builder ignores this field (it uses `icon`).
			 */
			if ( ! isset( $item_data['image'] ) ) {
				if ( $icon_uri = $shortcode->locate_URI( '/static/img/page_builder.svg' ) ) {
					$item_data['image'] = $icon_uri;
				} elseif ( $icon_uri = $shortcode->locate_URI( '/static/img/page_builder.png' ) ) {
					$item_data['image'] = $icon_uri;
				}
			}

			// if the shortcode has options we store them and then they are passed to the modal
			if ($options = $shortcode->get_options()) {
				$item_data['options'] = $this->transform_options($options);
				$item_data['default_values'] = fw_get_options_values_from_input(
					$options, array()
				);
			}

			FW_Cache::set($cache_key, $item_data);

			return $item_data;
		}
	}

	public function _locate_shortcode_icon($shortcode) {
		$maybe_svg = $shortcode->locate_path('/static/img/page_builder.svg');

		if (! $maybe_svg) {
			$maybe_png = $shortcode->locate_URI('/static/img/page_builder.png');
			return $maybe_png;
		}

		/**
		 * Put SVG inline, do not wrap it into an <img> tag.
		 */
		return trim(fw_render_view($maybe_svg));
	}

	public function add_simple_shortcodes_data_to_filter( $structure ) {
		return array_merge( $structure, $this->get_builder_data() );
	}

	/*
	 * Puts each option into a separate array
	 * to keep it's order inside the modal dialog
	 */
	private function transform_options($options)
	{
		$new_options = array();
		foreach ($options as $id => $option) {
			if (is_int($id)) {
				/**
				 * this happens when in options array are loaded external options using fw()->theme->get_options()
				 * and the array looks like this
				 * array(
				 *    'hello' => array('type' => 'text'), // this has string key
				 *    array('hi' => array('type' => 'text')) // this has int key
				 * )
				 */
				$new_options[] = $option;
			} else {
				$new_options[] = array($id => $option);
			}
		}
		return $new_options;
	}
}
