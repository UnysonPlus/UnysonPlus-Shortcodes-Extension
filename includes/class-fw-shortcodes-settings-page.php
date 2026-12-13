<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Admin settings page for the Shortcodes extension.
 *
 * - Lists every discovered shortcode (core + user-installed) with an enable/disable
 *   checkbox. Disabling feeds FW_Extension_Shortcodes::_filter_disabled_from_settings()
 *   which removes the shortcode from registration, the page-builder and the editor.
 * - Installs new shortcodes from a .zip upload or a GitHub URL into the
 *   plugin's shortcodes folder (FW_Extension_Shortcodes::get_user_shortcodes_dir()), kept
 *   through updates by FW_Shortcodes_Addons.
 * - Deletes user-installed shortcodes (core ones can only be disabled).
 *
 * @internal
 */
class FW_Ext_Shortcodes_Settings_Page {

	const NONCE         = 'fw_ext_shortcodes_settings';
	const PRESETS_NONCE = 'fw_ext_component_presets';
	const OPTION        = 'enabled_shortcodes';
	const PARENT        = 'fw-extensions';
	const PAGE_SLUG     = 'fw-shortcodes';
	const STYLING_SLUG  = 'fw-component-presets';
	const CAPABILITY    = 'manage_options';

	/** @var FW_Extension_Shortcodes */
	private $extension;

	/** @var string|null Hook suffix returned by add_submenu_page() */
	private $hook_suffix = null;

	/** @var string|null Hook suffix for the Component Presets page */
	private $presets_hook_suffix = null;

	/** @var array|null Parsed import file awaiting a "which components to apply" choice (Export/Import tab). */
	private $io_preview = null;

	/** @var string Inline Export/Import error to surface on the Export/Import tab. */
	private $io_error = '';

	public function __construct( FW_Extension_Shortcodes $extension ) {
		$this->extension = $extension;

		// Late priority so the parent (Extensions) menu is already registered.
		add_action( 'admin_menu', array( $this, '_action_admin_menu' ), 100 );
		add_action( 'admin_enqueue_scripts', array( $this, '_action_enqueue' ) );

		// Redirect the retired Component Presets URL → Theme Settings (presets moved there).
		add_action( 'admin_init', array( $this, '_redirect_legacy_presets_page' ) );

		add_action( 'wp_ajax_fw_ext_shortcodes_save', array( $this, '_ajax_save' ) );
		add_action( 'wp_ajax_fw_ext_shortcodes_install_zip', array( $this, '_ajax_install_zip' ) );
		add_action( 'wp_ajax_fw_ext_shortcodes_install_github', array( $this, '_ajax_install_github' ) );
		add_action( 'wp_ajax_fw_ext_shortcodes_delete', array( $this, '_ajax_delete' ) );

		// Design-pack management (Design packs tab): enable/disable + delete.
		add_action( 'wp_ajax_fw_ext_shortcodes_design_toggle', array( $this, '_ajax_design_toggle' ) );
		add_action( 'wp_ajax_fw_ext_shortcodes_override_toggle', array( $this, '_ajax_override_toggle' ) );
		add_action( 'wp_ajax_fw_ext_shortcodes_restore_shortcode', array( $this, '_ajax_restore_shortcode' ) );
		add_action( 'wp_ajax_fw_ext_shortcodes_design_delete', array( $this, '_ajax_design_delete' ) );

		// Surface a "Settings" link on the WordPress Shortcodes extension card
		// pointing at this dedicated page (the card has no built-in settings form).
		add_filter( 'fw_ext_manager_settings_url', array( $this, '_filter_card_settings_url' ), 10, 3 );
	}

	/**
	 * @internal
	 */
	public function _filter_card_settings_url( $url, $name, $ext ) {
		if ( in_array( $name, array( 'wp-shortcodes', 'shortcodes' ), true ) ) {
			return self::get_page_url();
		}
		return $url;
	}

	public static function get_page_url() {
		return admin_url( 'admin.php?page=' . self::PAGE_SLUG );
	}

	/**
	 * @internal
	 */
	public function _action_admin_menu() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$this->hook_suffix = add_submenu_page(
			self::PARENT,
			__( 'Shortcodes', 'fw' ),
			__( 'Shortcodes', 'fw' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);

		// The dedicated "Component Presets" submenu is RETIRED — the presets now live
		// in Appearance → Theme Settings → Components (theme-scoped). See
		// includes/theme-settings-presets.php. The old ?page=fw-component-presets URL
		// is redirected there by _redirect_legacy_presets_page() (admin_init).
	}

	/**
	 * @internal
	 * Redirect the old Component Presets URL (?page=fw-component-presets) to the
	 * Theme Settings page, where the presets now live. Keeps bookmarks working.
	 */
	public function _redirect_legacy_presets_page() {
		if ( ! is_admin() || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		if ( isset( $_GET['page'] ) && self::STYLING_SLUG === $_GET['page'] ) {
			$slug = ( function_exists( 'fw' ) && method_exists( fw()->backend, '_get_settings_page_slug' ) )
				? fw()->backend->_get_settings_page_slug()
				: 'fw-settings';
			wp_safe_redirect( admin_url( 'admin.php?page=' . $slug ) );
			exit;
		}
	}

	/* ---------------------------------------------------------------------- *
	 * Component Presets page (native WP settings screen)
	 * ---------------------------------------------------------------------- */

	private function presets_options() {
		return function_exists( 'unysonplus_components_settings_options' )
			? unysonplus_components_settings_options()
			: array();
	}

	private function presets_stored_values() {
		$ext = $this->extension->get_name();
		return class_exists( 'FW_WP_Option' )
			? (array) FW_WP_Option::get( 'fw_ext_settings_options:' . $ext, null, array() )
			: array();
	}

	/**
	 * @internal
	 * Save handler (runs on the page's `load-` hook, before output).
	 */
	public function _maybe_save_presets() {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) {
			return;
		}
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		check_admin_referer( self::PRESETS_NONCE );

		$ext    = $this->extension->get_name();
		$active = isset( $_POST['fw_cp_active_tab'] )
			? preg_replace( '/[^a-z0-9_]/', '', (string) $_POST['fw_cp_active_tab'] )
			: '';

		// ---- Export / Import (own forms on the Export/Import tab) ----
		if ( isset( $_POST['fw_cp_export'] ) ) {
			$this->_io_export_download(); // streams a .json download + exit
		}
		if ( isset( $_POST['fw_cp_import_preview'] ) ) {
			$this->_io_import_read_file(); // sets $this->io_preview / io_error; render shows the next step
			return;
		}
		if ( isset( $_POST['fw_cp_import_apply'] ) ) {
			wp_safe_redirect( $this->_io_import_apply() );
			exit;
		}

		if ( isset( $_POST['fw_cp_reset_all'] ) ) {
			// Reset every library: drop all preset keys so the getters return the
			// built-in plugin defaults again.
			$this->reset_preset_keys( $this->preset_all_keys() );
			$flag = 'fw-reset';
		} elseif ( isset( $_POST['fw_cp_reset'] ) ) {
			// Reset only the active tab's library.
			$this->reset_preset_keys( $this->preset_tab_keys( $active ) );
			$flag = 'fw-reset';
		} else {
			// Save: merge over whatever is already stored (e.g. enabled_shortcodes)
			// so we only touch the preset keys.
			$values = fw_get_options_values_from_input( $this->presets_options() );
			fw_set_db_ext_settings_option(
				$ext,
				null,
				array_merge( $this->presets_stored_values(), (array) $values )
			);
			$flag = 'fw-saved';
		}

		$url = add_query_arg(
			array( 'page' => self::STYLING_SLUG, $flag => '1' ),
			admin_url( 'admin.php' )
		);
		if ( $active !== '' ) {
			$url .= '#' . $active; // keep the user on the same tab after the redirect
		}
		wp_safe_redirect( $url );
		exit;
	}

	/** Leaf option ids for one tab's library (e.g. tab_spacing → spacing_scale, gap_scale, …). */
	private function preset_tab_keys( $tab_id ) {
		$schema = $this->presets_options();
		if ( $tab_id === '' || ! isset( $schema[ $tab_id ]['options'] ) || ! is_array( $schema[ $tab_id ]['options'] ) ) {
			return array();
		}
		return array_keys( fw_extract_only_options( $schema[ $tab_id ]['options'] ) );
	}

	/** Every preset leaf option id across all tabs. */
	private function preset_all_keys() {
		$keys = array();
		foreach ( $this->presets_options() as $tab ) {
			if ( isset( $tab['options'] ) && is_array( $tab['options'] ) ) {
				$keys = array_merge( $keys, array_keys( fw_extract_only_options( $tab['options'] ) ) );
			}
		}
		return array_values( array_unique( $keys ) );
	}

	/** Remove the given keys from the plugin store so their getters fall back to defaults. */
	private function reset_preset_keys( array $keys ) {
		if ( empty( $keys ) ) {
			return;
		}
		$store = $this->presets_stored_values();
		foreach ( $keys as $k ) {
			unset( $store[ $k ] );
		}
		fw_set_db_ext_settings_option( $this->extension->get_name(), null, $store );
	}

	/* ---------------------------------------------------------------------- *
	 * Export / Import (the last tab)
	 * ---------------------------------------------------------------------- */

	/** All leaf options across every tab (flattened) — used for export defaults. */
	private function io_all_leaf_options() {
		$all = array();
		foreach ( $this->presets_options() as $tab ) {
			if ( ! empty( $tab['options'] ) && is_array( $tab['options'] ) ) {
				$all = array_merge( $all, $tab['options'] );
			}
		}
		return fw_extract_only_options( $all );
	}

	/**
	 * One row per component library (tab): id, title, its store keys, and whether
	 * the user has actually customized it (vs. running on plugin defaults).
	 */
	private function io_components() {
		$store = $this->presets_stored_values();
		$leaf  = $this->io_all_leaf_options();
		$out   = array();
		foreach ( $this->presets_options() as $tab_id => $tab ) {
			$keys = $this->preset_tab_keys( $tab_id );
			if ( empty( $keys ) ) {
				continue;
			}
			// "Customized" = a stored value that differs from the plugin default
			// (a plain form Save stores every key, so existence alone isn't enough).
			$custom = false;
			foreach ( $keys as $k ) {
				if ( ! isset( $store[ $k ] ) ) {
					continue;
				}
				$default = isset( $leaf[ $k ]['value'] ) ? $leaf[ $k ]['value'] : null;
				if ( wp_json_encode( $store[ $k ] ) !== wp_json_encode( $default ) ) {
					$custom = true;
					break;
				}
			}
			$out[ $tab_id ] = array(
				'title'      => isset( $tab['title'] ) ? $tab['title'] : $tab_id,
				'keys'       => $keys,
				'has_custom' => $custom,
			);
		}
		return $out;
	}

	/** Map a list of tab ids to their human titles (for notices). */
	private function io_titles_for( array $tab_ids ) {
		$comps  = $this->io_components();
		$titles = array();
		foreach ( $tab_ids as $id ) {
			$id = sanitize_key( $id );
			if ( isset( $comps[ $id ] ) ) {
				$titles[] = $comps[ $id ]['title'];
			}
		}
		return $titles;
	}

	/** Build the export payload for the chosen component tabs (effective values: stored, else default). */
	private function io_build_payload( array $tab_ids ) {
		$store      = $this->presets_stored_values();
		$leaf       = $this->io_all_leaf_options();
		$comps      = $this->io_components();
		$components = array();

		foreach ( $tab_ids as $tab_id ) {
			$tab_id = sanitize_key( $tab_id );
			if ( ! isset( $comps[ $tab_id ] ) ) {
				continue;
			}
			$kv = array();
			foreach ( $comps[ $tab_id ]['keys'] as $k ) {
				if ( isset( $store[ $k ] ) ) {
					$kv[ $k ] = $store[ $k ];
				} elseif ( isset( $leaf[ $k ]['value'] ) ) {
					$kv[ $k ] = $leaf[ $k ]['value']; // ship the effective default so import is deterministic
				}
			}
			$components[ $tab_id ] = array(
				'title' => $comps[ $tab_id ]['title'],
				'keys'  => $kv,
			);
		}

		return array(
			'_meta'      => array(
				'type'           => 'unysonplus-component-presets',
				'format'         => 1,
				'plugin_version' => (string) $this->extension->manifest->get( 'version' ),
				'site_url'       => home_url( '/' ),
				'exported_at'    => gmdate( 'Y-m-d H:i:s' ) . ' UTC',
			),
			'components' => $components,
		);
	}

	/** Stream the selected component libraries as a downloadable .json (then exit). */
	private function _io_export_download() {
		$sel = ( isset( $_POST['fw_cp_components'] ) && is_array( $_POST['fw_cp_components'] ) )
			? array_map( 'sanitize_key', (array) $_POST['fw_cp_components'] )
			: array();

		if ( empty( $sel ) ) {
			wp_safe_redirect( add_query_arg( array( 'page' => self::STYLING_SLUG, 'fw-io-error' => 'noexport' ), admin_url( 'admin.php' ) ) . '#tab_io' );
			exit;
		}

		$json  = wp_json_encode( $this->io_build_payload( $sel ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		$fname = 'unysonplus-presets-' . gmdate( 'Ymd-His' ) . '.json';

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $fname . '"' );
		header( 'Content-Length: ' . strlen( $json ) );
		echo $json; // phpcs:ignore — raw JSON download, not HTML
		exit;
	}

	/** Read + validate the uploaded export file; stash it for the "pick components" step. */
	private function _io_import_read_file() {
		if ( empty( $_FILES['fw_cp_import_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['fw_cp_import_file']['tmp_name'] ) ) {
			$this->io_error = __( 'No file was uploaded.', 'fw' );
			return;
		}
		if ( ! empty( $_FILES['fw_cp_import_file']['size'] ) && $_FILES['fw_cp_import_file']['size'] > 5 * 1024 * 1024 ) {
			$this->io_error = __( 'That file is too large to be a presets export.', 'fw' );
			return;
		}
		$raw  = file_get_contents( $_FILES['fw_cp_import_file']['tmp_name'] );
		$data = json_decode( (string) $raw, true );

		if (
			! is_array( $data )
			|| ! isset( $data['_meta']['type'] ) || 'unysonplus-component-presets' !== $data['_meta']['type']
			|| empty( $data['components'] ) || ! is_array( $data['components'] )
		) {
			$this->io_error = __( 'That file is not a UnysonPlus Component Presets export.', 'fw' );
			return;
		}
		$this->io_preview = $data;
	}

	/** Apply the chosen components from a previewed import; returns the redirect URL. */
	private function _io_import_apply() {
		$payload = isset( $_POST['fw_cp_import_payload'] )
			? json_decode( base64_decode( (string) wp_unslash( $_POST['fw_cp_import_payload'] ) ), true )
			: null;
		$sel = ( isset( $_POST['fw_cp_components'] ) && is_array( $_POST['fw_cp_components'] ) )
			? array_map( 'sanitize_key', (array) $_POST['fw_cp_components'] )
			: array();

		$imported = array();

		if ( is_array( $payload ) && ! empty( $payload['components'] ) && ! empty( $sel ) ) {
			$valid = array_flip( $this->preset_all_keys() ); // only ever write known preset keys
			$store = $this->presets_stored_values();
			foreach ( (array) $payload['components'] as $tab_id => $comp ) {
				$tab_id = sanitize_key( $tab_id );
				if ( ! in_array( $tab_id, $sel, true ) || empty( $comp['keys'] ) || ! is_array( $comp['keys'] ) ) {
					continue;
				}
				foreach ( $comp['keys'] as $k => $v ) {
					if ( isset( $valid[ $k ] ) ) {
						$store[ $k ] = $v; // replace this preset library wholesale
					}
				}
				$imported[] = $tab_id;
			}
			if ( ! empty( $imported ) ) {
				fw_set_db_ext_settings_option( $this->extension->get_name(), null, $store );
			}
		}

		$args = array( 'page' => self::STYLING_SLUG );
		if ( ! empty( $imported ) ) {
			$args['fw-imported'] = implode( ',', $imported );
		} else {
			$args['fw-io-error'] = 'noimport';
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) ) . '#tab_io';
	}

	/**
	 * @internal
	 */
	public function render_presets_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$schema       = $this->presets_options();  // top-level 'tab' entries, one per library
		$values       = $this->presets_stored_values();
		$first_tab_id = ! empty( $schema ) ? (string) array_key_first( $schema ) : '';
		// When an import is mid-flight (preview shown / error), open the Export/Import
		// tab instead of the first library, so the user sees the result of their upload.
		$io_active    = ( is_array( $this->io_preview ) || '' !== $this->io_error );
		?>
		<div class="wrap fw-component-presets">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Component Presets', 'fw' ); ?></h1>
			<p class="description fw-component-presets__intro">
				<?php esc_html_e( 'Reusable styles your shortcodes and theme share — Color Presets, Typography, Spacing, Buttons, Borders and Tables. Saved here once and applied site-wide, on any active theme.', 'fw' ); ?>
			</p>

			<?php if ( isset( $_GET['fw-saved'] ) ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Component presets saved.', 'fw' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( isset( $_GET['fw-reset'] ) ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Component presets reset to defaults.', 'fw' ); ?></p>
				</div>
			<?php endif; ?>

			<?php
			if ( isset( $_GET['fw-imported'] ) ) :
				$imported_titles = $this->io_titles_for( explode( ',', sanitize_text_field( wp_unslash( $_GET['fw-imported'] ) ) ) );
				?>
				<div class="notice notice-success is-dismissible">
					<p><?php
						/* translators: %s = comma-separated component names */
						printf( esc_html__( 'Imported: %s.', 'fw' ), esc_html( implode( ', ', $imported_titles ) ) );
					?></p>
				</div>
			<?php endif; ?>

			<?php if ( isset( $_GET['fw-io-error'] ) ) : ?>
				<div class="notice notice-error is-dismissible">
					<p><?php esc_html_e( 'Nothing was exported / imported — check your selection or the file.', 'fw' ); ?></p>
				</div>
			<?php endif; ?>

			<?php /* Native WordPress tabs. Inline margin (like the Convert page) because
			         core's `.wrap h2.nav-tab-wrapper` rule outranks any class selector. */ ?>
			<h2 class="nav-tab-wrapper fw-cp-tabs" style="margin:.4em 0 1.4em">
				<?php $first = true; foreach ( $schema as $tab_id => $tab ) : ?>
					<a href="#<?php echo esc_attr( $tab_id ); ?>"
					   class="nav-tab<?php echo ( $first && ! $io_active ) ? ' nav-tab-active' : ''; ?>"
					   data-tab="<?php echo esc_attr( $tab_id ); ?>">
						<?php echo esc_html( isset( $tab['title'] ) ? $tab['title'] : $tab_id ); ?>
					</a>
				<?php $first = false; endforeach; ?>
				<a href="#tab_io" class="nav-tab<?php echo $io_active ? ' nav-tab-active' : ''; ?>" data-tab="tab_io"><?php esc_html_e( 'Export / Import', 'fw' ); ?></a>
			</h2>

			<form method="post" action="">
				<?php wp_nonce_field( self::PRESETS_NONCE ); ?>
				<input type="hidden" name="fw_cp_active_tab" class="fw-cp-active-tab" value="<?php echo esc_attr( $first_tab_id ); ?>" />

				<?php $first = true; foreach ( $schema as $tab_id => $tab ) :
					$inner = ( isset( $tab['options'] ) && is_array( $tab['options'] ) ) ? $tab['options'] : array();
					$title = isset( $tab['title'] ) ? $tab['title'] : $tab_id;
					?>
					<div class="fw-cp-panel<?php echo ( $first && ! $io_active ) ? ' is-active' : ''; ?>" id="panel-<?php echo esc_attr( $tab_id ); ?>">
						<?php
						// Render this library's fields through a Unyson `box` container so the
						// panel reads as a standard metabox-holder postbox — the same card the
						// Post Types & Custom Fields settings use (titled header bar + collapse
						// handle). Inside, a border-less `group` keeps the rows as one cohesive
						// block (no inner separators). `box` + `group` are render-only
						// containers (no stored id), so the save handler — which reads the raw
						// presets_options() schema — is unaffected. All panels stay in the DOM
						// (just CSS-hidden) so a Save submits every tab's values.
						echo fw()->backend->render_options(
							array(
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
							$values
						);
						?>
					</div>
				<?php $first = false; endforeach; ?>

				<p class="submit fw-cp-actions">
					<button type="submit" name="fw_cp_save" value="1" class="button button-primary"><?php esc_html_e( 'Save Changes', 'fw' ); ?></button>
					<button type="submit" name="fw_cp_reset" value="1" class="button fw-cp-reset"><?php esc_html_e( 'Reset This Tab to Defaults', 'fw' ); ?></button>
					<button type="submit" name="fw_cp_reset_all" value="1" class="button-link fw-cp-reset-all"><?php esc_html_e( 'Reset all to defaults', 'fw' ); ?></button>
				</p>
			</form>

			<?php /* Export / Import — own forms, kept OUTSIDE the presets form above (so they don't post the whole library). */ ?>
			<div class="fw-cp-panel fw-cp-io<?php echo $io_active ? ' is-active' : ''; ?>" id="panel-tab_io">
				<?php
				/* Export + Import rendered through render_box() inside a
				   metabox-holder, so the cards match the option-tab cards on the
				   other tabs exactly (centered title, same spacing). The forms stay
				   their own <form> elements, captured via output buffering. */
				ob_start();
				?>
				<p class="description"><?php esc_html_e( 'Download selected component libraries as a .json file you can import on another site.', 'fw' ); ?></p>
				<form method="post" action="">
					<?php wp_nonce_field( self::PRESETS_NONCE ); ?>
					<ul class="fw-cp-io-list">
						<?php foreach ( $this->io_components() as $tab_id => $c ) : ?>
							<li>
								<label>
									<input type="checkbox" name="fw_cp_components[]" value="<?php echo esc_attr( $tab_id ); ?>" checked />
									<?php echo esc_html( $c['title'] ); ?>
									<?php if ( $c['has_custom'] ) : ?>
										<span class="fw-cp-io-badge"><?php esc_html_e( 'customized', 'fw' ); ?></span>
									<?php else : ?>
										<span class="fw-cp-io-dim"><?php esc_html_e( 'defaults', 'fw' ); ?></span>
									<?php endif; ?>
								</label>
							</li>
						<?php endforeach; ?>
					</ul>
					<p><button type="submit" name="fw_cp_export" value="1" class="button button-primary"><?php esc_html_e( 'Download .json', 'fw' ); ?></button></p>
				</form>
				<?php
				// Wrap in the option framework's row class so the content gets the
				// exact same inset as the other tabs' option rows (24px 27px 21px).
				// fw-bottom-border-hidden drops the separator line (single block).
				$cp_export_html = '<div class="fw-backend-option-design-default fw-bottom-border-hidden">' . ob_get_clean() . '</div>';

				ob_start();
				if ( '' !== $this->io_error ) :
					?><div class="notice notice-error inline"><p><?php echo esc_html( $this->io_error ); ?></p></div><?php
				endif;

				if ( is_array( $this->io_preview ) ) :
					$meta     = isset( $this->io_preview['_meta'] ) ? $this->io_preview['_meta'] : array();
					$file_ver = isset( $meta['plugin_version'] ) ? $meta['plugin_version'] : '';
					$this_ver = (string) $this->extension->manifest->get( 'version' );
					?>
					<p class="description">
						<?php
						printf(
							/* translators: 1: site URL, 2: date, 3: version */
							esc_html__( 'From %1$s — exported %2$s (plugin v%3$s).', 'fw' ),
							esc_html( isset( $meta['site_url'] ) ? $meta['site_url'] : '?' ),
							esc_html( isset( $meta['exported_at'] ) ? $meta['exported_at'] : '?' ),
							esc_html( $file_ver ? $file_ver : '?' )
						);
						?>
						<?php if ( $file_ver && $file_ver !== $this_ver ) : ?>
							<br /><strong class="fw-cp-io-warn"><?php
								/* translators: %s = this site's plugin version */
								printf( esc_html__( 'Heads up: this file is from a different plugin version than this site (v%s).', 'fw' ), esc_html( $this_ver ) );
							?></strong>
						<?php endif; ?>
					</p>
					<p><em><?php esc_html_e( 'Importing replaces the selected library’s presets entirely (not a merge).', 'fw' ); ?></em></p>
					<form method="post" action="">
						<?php wp_nonce_field( self::PRESETS_NONCE ); ?>
						<input type="hidden" name="fw_cp_import_payload" value="<?php echo esc_attr( base64_encode( wp_json_encode( $this->io_preview ) ) ); ?>" />
						<ul class="fw-cp-io-list">
							<?php foreach ( (array) $this->io_preview['components'] as $tab_id => $comp ) :
								$n = ( isset( $comp['keys'] ) && is_array( $comp['keys'] ) ) ? count( $comp['keys'] ) : 0; ?>
								<li>
									<label>
										<input type="checkbox" name="fw_cp_components[]" value="<?php echo esc_attr( sanitize_key( $tab_id ) ); ?>" checked />
										<?php echo esc_html( isset( $comp['title'] ) ? $comp['title'] : $tab_id ); ?>
										<span class="fw-cp-io-dim"><?php
											/* translators: %d = number of preset keys */
											printf( esc_html( _n( '(%d set)', '(%d sets)', $n, 'fw' ) ), (int) $n );
										?></span>
									</label>
								</li>
							<?php endforeach; ?>
						</ul>
						<p>
							<button type="submit" name="fw_cp_import_apply" value="1" class="button button-primary"><?php esc_html_e( 'Import selected', 'fw' ); ?></button>
							<a href="<?php echo esc_url( add_query_arg( array( 'page' => self::STYLING_SLUG ), admin_url( 'admin.php' ) ) . '#tab_io' ); ?>" class="button-link"><?php esc_html_e( 'Cancel', 'fw' ); ?></a>
						</p>
					</form>
				<?php else : ?>
					<p class="description"><?php esc_html_e( 'Upload a .json exported from another UnysonPlus site, then choose which libraries to apply.', 'fw' ); ?></p>
					<form method="post" action="" enctype="multipart/form-data">
						<?php wp_nonce_field( self::PRESETS_NONCE ); ?>
						<p><input type="file" name="fw_cp_import_file" accept="application/json,.json" required /></p>
						<p><button type="submit" name="fw_cp_import_preview" value="1" class="button"><?php esc_html_e( 'Upload &amp; preview', 'fw' ); ?></button></p>
					</form>
				<?php endif;
				$cp_import_html = '<div class="fw-backend-option-design-default fw-bottom-border-hidden">' . ob_get_clean() . '</div>';

				echo '<div class="fw-backend-postboxes metabox-holder">';
				// `prevent-auto-close` keeps both boxes expanded on load — without it
				// Unyson's JS auto-collapses every non-first .fw-postbox in a holder.
				echo fw()->backend->render_box( 'fw-cp-export-box', __( 'Export', 'fw' ), $cp_export_html, array( 'attr' => array( 'class' => 'prevent-auto-close' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				echo fw()->backend->render_box( 'fw-cp-import-box', __( 'Import', 'fw' ), $cp_import_html, array( 'attr' => array( 'class' => 'prevent-auto-close' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				echo '</div>';
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * @internal
	 */
	public function _action_enqueue( $hook ) {
		// Component Presets page: load the Unyson option-editor assets (this
		// registers + enqueues fw-backend-options + each option type's JS/CSS) plus
		// a tiny bit of native-WP polish.
		if ( $hook === $this->presets_hook_suffix ) {
			if ( function_exists( 'unysonplus_components_settings_options' ) ) {
				fw()->backend->enqueue_options_static( unysonplus_components_settings_options() );
			}
			// 'fw' for the same reason as the settings page below: component-presets.js
			// calls fw.confirm() for the two Reset actions, and that dialog's CSS is
			// in the 'fw' style handle. enqueue_options_static() above happens to pull
			// it in today via fw-backend-options — declaring it makes the page's own
			// confirm dialogs independent of that side effect.
			wp_enqueue_style(
				'fw-ext-component-presets',
				fw_min_uri($this->extension->get_uri( '/static/css/component-presets.css' )),
				array( 'fw' ),
				$this->extension->manifest->get( 'version' )
			);
			wp_enqueue_script(
				'fw-ext-component-presets',
				fw_min_uri($this->extension->get_uri( '/static/js/component-presets.js' )),
				array( 'jquery', 'fw' ),
				$this->extension->manifest->get( 'version' ),
				true
			);
			return;
		}

		if ( $hook !== $this->hook_suffix ) {
			return;
		}

		$version = $this->extension->manifest->get( 'version' );

		/**
		 * 'fw' is a dependency of BOTH the style and the script, and the style is
		 * the part that actually matters here.
		 *
		 * admin-settings.js calls fw.confirm() to guard the destructive Delete
		 * action. fw.confirm builds a styled dialog whose CSS lives in the 'fw'
		 * STYLE handle (framework/static/css/fw.css). The script happened to be
		 * present on this page already, so fw.confirm ran — but with no fw.css the
		 * dialog rendered as unstyled text in normal document flow at the bottom of
		 * the page instead of a modal, leaving the delete un-confirmable.
		 *
		 * Declaring it as a dependency (rather than calling wp_enqueue_style('fw')
		 * here) is deliberate: WP_Dependencies resolves dependencies at PRINT time,
		 * so this is correct regardless of whether backend.php has registered the
		 * handle yet when this method runs.
		 */
		wp_enqueue_style(
			'fw-ext-shortcodes-admin-settings',
			fw_min_uri($this->extension->get_uri( '/static/css/admin-settings.css' )),
			array( 'fw' ),
			$version
		);

		// 'postbox' powers the native collapse toggles on the Design packs tab.
		wp_enqueue_script(
			'fw-ext-shortcodes-admin-settings',
			fw_min_uri($this->extension->get_uri( '/static/js/admin-settings.js' )),
			array( 'jquery', 'postbox', 'fw' ),
			$version,
			true
		);

		wp_localize_script(
			'fw-ext-shortcodes-admin-settings',
			'fwScSettings',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE ),
				'i18n'    => array(
					'saving'        => __( 'Saving…', 'fw' ),
					'saved'         => __( 'Settings saved.', 'fw' ),
					'saveError'     => __( 'Could not save settings.', 'fw' ),
					'installing'    => __( 'Installing…', 'fw' ),
					'chooseZip'     => __( 'Please choose a .zip file first.', 'fw' ),
					'enterUrl'      => __( 'Please enter a GitHub URL first.', 'fw' ),
					'confirmDelete' => __( 'Delete this shortcode for good? This removes its files from the server.', 'fw' ),
					'delete'        => __( 'Delete', 'fw' ),
					'genericError'  => __( 'Something went wrong.', 'fw' ),
					'reloadHint'    => __( 'Installed. Reload the page builder to use it.', 'fw' ),
					'enabledCount'  => __( '%1$d of %2$d enabled', 'fw' ),
					'core'          => __( 'Core', 'fw' ),
					'uploaded'      => __( 'Uploaded', 'fw' ),
					'github'        => __( 'GitHub', 'fw' ),
					'zip'           => __( 'Zip', 'fw' ),
					'confirmDeleteDesign' => __( 'Delete this design pack for good? This removes its files from the server.', 'fw' ),
					'designToggleError'   => __( 'Could not update the design.', 'fw' ),
					'enabledState'        => __( 'Enabled', 'fw' ),
					'disabledState'       => __( 'Disabled', 'fw' ),
					/* translators: %d: number of installed design packs */
					'designsLink'         => __( 'Designs (%d)', 'fw' ),
				),
			)
		);

		// Shortcodes Library gallery (the "Library" tab) — loaded here so it rides the same
		// settings page. Guarded on the installer being present.
		if ( function_exists( 'upw_sc_lib_installer_payload' ) ) {
			wp_enqueue_style(
				'upw-shortcodes-library',
				fw_min_uri( $this->extension->get_uri( '/static/css/shortcodes-library.css' ) ),
				array(),
				$version
			);
			wp_enqueue_script(
				'upw-shortcodes-library',
				fw_min_uri( $this->extension->get_uri( '/static/js/shortcodes-library.js' ) ),
				array( 'jquery' ),
				$version,
				true
			);
			wp_localize_script( 'upw-shortcodes-library', 'upwShortcodesLibrary', upw_sc_lib_installer_payload() );
		}
	}

	/* ---------------------------------------------------------------------- *
	 * Render
	 * ---------------------------------------------------------------------- */

	/**
	 * @internal
	 */
	public function render_page() {
		$all     = $this->get_sorted_shortcodes();
		$enabled = fw_get_db_ext_settings_option( $this->extension->get_name(), self::OPTION, null );

		$is_enabled = function ( $tag ) use ( $enabled ) {
			return ! is_array( $enabled ) || in_array( $tag, $enabled, true );
		};

		$total       = count( $all );
		$enabled_cnt = 0;
		foreach ( $all as $meta ) {
			if ( $is_enabled( $meta['tag'] ) ) {
				$enabled_cnt++;
			}
		}

		// Per-shortcode installed-pack counts → the "Designs (N)" shortcut shown on
		// a shortcode card when it carries at least one installed design pack.
		$pack_counts = array();
		if ( function_exists( 'fw_sc_design_capable_tags' ) && function_exists( 'fw_sc_design_pack_count' ) ) {
			foreach ( array_keys( fw_sc_design_capable_tags() ) as $tg ) {
				$c = fw_sc_design_pack_count( $tg );
				if ( $c > 0 ) { $pack_counts[ $tg ] = $c; }
			}
		}
		?>
		<div class="wrap fw-sc-settings">
			<h1><?php esc_html_e( 'Shortcodes', 'fw' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Enable or disable the shortcodes available on your site, add new ones from a .zip file or a GitHub repository, and manage installed design packs.', 'fw' ); ?>
			</p>

			<h2 class="nav-tab-wrapper fw-sc-nav-tabs" style="margin:.4em 0 1.4em">
				<a href="#shortcodes" class="nav-tab nav-tab-active" data-tab="shortcodes"><?php esc_html_e( 'Shortcodes', 'fw' ); ?></a>
				<a href="#designs" class="nav-tab" data-tab="designs"><?php esc_html_e( 'Design packs', 'fw' ); ?></a>
				<?php if ( function_exists( 'upw_sc_lib_items' ) ) : ?>
					<a href="#library" class="nav-tab" data-tab="library"><?php esc_html_e( 'Library', 'fw' ); ?></a>
				<?php endif; ?>
				<?php
				// Only shown when the active theme actually overrides something — on a
				// normal site the tab would be an empty screen, and on an affected site
				// it is the first place the admin notice sends the user.
				$fw_upw_overrides = function_exists( 'fw_upw_theme_shortcode_overrides' )
					? fw_upw_theme_shortcode_overrides()
					: array();
				$fw_upw_removed = function_exists( 'fw_upw_theme_disabled_shortcodes' )
					? fw_upw_theme_disabled_shortcodes()
					: array();
				if ( ! empty( $fw_upw_overrides ) || ! empty( $fw_upw_removed ) ) :
					$fw_upw_stale_count = 0;
					foreach ( $fw_upw_overrides as $fw_upw_o ) {
						if ( $fw_upw_o['stale'] ) {
							$fw_upw_stale_count ++;
						}
					}
					// A removed element counts toward the badge too: it is the more
					// serious of the two, since it breaks pages that already use it.
					$fw_upw_stale_count += count(
						array_diff_key( $fw_upw_removed, fw_upw_restored_shortcodes() )
					);
					?>
					<a href="#theme-overrides" class="nav-tab" data-tab="theme-overrides">
						<?php esc_html_e( 'Theme overrides', 'fw' ); ?>
						<?php if ( $fw_upw_stale_count ) : ?>
							<span class="fw-sc-tab-badge"><?php echo esc_html( $fw_upw_stale_count ); ?></span>
						<?php endif; ?>
					</a>
				<?php endif; ?>
			</h2>

			<div class="fw-sc-notice fw-sc-notice-hidden" id="fw-sc-notice"></div>

			<div class="fw-sc-panel" data-panel="shortcodes">

			<div class="fw-sc-toolbar">
				<input type="search" id="fw-sc-search" class="fw-sc-search"
					placeholder="<?php esc_attr_e( 'Search shortcodes…', 'fw' ); ?>" />
				<div class="fw-sc-toolbar-actions">
					<span class="fw-sc-count" id="fw-sc-count"
						data-template="<?php esc_attr_e( '%1$d of %2$d enabled', 'fw' ); ?>">
						<?php
						echo esc_html( sprintf(
							/* translators: 1: enabled count, 2: total count */
							__( '%1$d of %2$d enabled', 'fw' ),
							$enabled_cnt,
							$total
						) );
						?>
					</span>
					<button type="button" class="button" id="fw-sc-enable-all"><?php esc_html_e( 'Enable all', 'fw' ); ?></button>
					<button type="button" class="button" id="fw-sc-disable-all"><?php esc_html_e( 'Disable all', 'fw' ); ?></button>
					<button type="button" class="button button-primary" id="fw-sc-save"><?php esc_html_e( 'Save changes', 'fw' ); ?></button>
				</div>
			</div>

			<ul class="fw-sc-list" id="fw-sc-list">
				<?php foreach ( $all as $meta ) : ?>
					<?php
					$tag       = $meta['tag'];
					$on        = $is_enabled( $tag );
					$haystack  = strtolower( $meta['title'] . ' ' . $tag );
					$badge_cls = 'fw-sc-badge-' . sanitize_html_class( $meta['source'] );
					?>
					<li class="fw-sc-item" data-search="<?php echo esc_attr( $haystack ); ?>" data-tag="<?php echo esc_attr( $tag ); ?>">
						<label class="fw-sc-item-label">
							<input type="checkbox" class="fw-sc-toggle" value="<?php echo esc_attr( $tag ); ?>" <?php checked( $on ); ?> />
							<span class="fw-sc-icon"><?php echo $this->kses_icon( $meta['icon'] ); // phpcs:ignore ?></span>
							<span class="fw-sc-meta">
								<span class="fw-sc-title"><?php echo esc_html( $meta['title'] ); ?></span>
								<code class="fw-sc-tag">[<?php echo esc_html( $tag ); ?>]</code>
							</span>
						</label>
						<span class="fw-sc-item-aside">
							<span class="fw-sc-badge <?php echo esc_attr( $badge_cls ); ?>"><?php echo esc_html( $this->source_label( $meta['source'] ) ); ?></span>
							<?php if ( isset( $pack_counts[ $tag ] ) ) : ?>
								<a href="#fw-sc-dgroup-<?php echo esc_attr( $tag ); ?>" class="fw-sc-designs-link" data-tag="<?php echo esc_attr( $tag ); ?>">
									<?php echo esc_html( sprintf( __( 'Designs (%d)', 'fw' ), (int) $pack_counts[ $tag ] ) ); ?>
								</a>
							<?php endif; ?>
							<?php if ( ! empty( $meta['deletable'] ) ) : ?>
								<button type="button" class="button-link fw-sc-delete" data-tag="<?php echo esc_attr( $tag ); ?>" title="<?php esc_attr_e( 'Delete', 'fw' ); ?>">
									<?php esc_html_e( 'Delete', 'fw' ); ?>
								</button>
							<?php endif; ?>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>

			<p class="fw-sc-empty fw-sc-notice-hidden" id="fw-sc-empty"><?php esc_html_e( 'No shortcodes match your search.', 'fw' ); ?></p>
			</div><!-- /.fw-sc-panel[shortcodes] -->

			<div class="fw-sc-panel fw-sc-panel-hidden" data-panel="designs">
				<?php $this->render_designs_panel(); ?>
			</div><!-- /.fw-sc-panel[designs] -->

			<?php if ( function_exists( 'upw_sc_lib_items' ) ) : ?>
			<div class="fw-sc-panel fw-sc-panel-hidden" data-panel="library">
				<?php $this->render_library_panel(); ?>
			</div><!-- /.fw-sc-panel[library] -->
			<?php endif; ?>

			<?php if ( ! empty( $fw_upw_overrides ) || ! empty( $fw_upw_removed ) ) : ?>
			<div class="fw-sc-panel fw-sc-panel-hidden" data-panel="theme-overrides" id="theme-overrides">
				<?php $this->render_overrides_panel( $fw_upw_overrides, $fw_upw_removed ); ?>
			</div><!-- /.fw-sc-panel[theme-overrides] -->
			<?php endif; ?>

			<h2 class="fw-sc-section-title"><?php esc_html_e( 'Add a shortcode or design pack', 'fw' ); ?></h2>
			<p class="description fw-sc-trust">
				<?php esc_html_e( 'Shortcodes and design packs are executable PHP. Only install from sources you trust — the same level of trust as installing a plugin.', 'fw' ); ?>
			</p>

			<div class="fw-sc-install">
				<div class="fw-sc-card">
					<h3><?php esc_html_e( 'Upload a .zip', 'fw' ); ?></h3>
					<p class="description"><?php esc_html_e( 'Auto-detected: a shortcode folder (config.php + views/view.php), or a design pack (manifest.json + view.php) that adds a design to an element.', 'fw' ); ?></p>
					<input type="file" id="fw-sc-zip" accept=".zip" />
					<button type="button" class="button button-primary" id="fw-sc-install-zip"><?php esc_html_e( 'Upload &amp; install', 'fw' ); ?></button>
				</div>

				<div class="fw-sc-card">
					<h3><?php esc_html_e( 'From GitHub', 'fw' ); ?></h3>
					<p class="description"><?php esc_html_e( 'A public repository URL, e.g. https://github.com/owner/repo', 'fw' ); ?></p>
					<input type="url" id="fw-sc-github" class="regular-text" placeholder="https://github.com/owner/repo" />
					<button type="button" class="button button-primary" id="fw-sc-install-github"><?php esc_html_e( 'Download &amp; install', 'fw' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * The "Library" tab body: the Shortcodes Library gallery shell. The catalog grid +
	 * install/remove buttons are filled by shortcodes-library.js (localized with the
	 * installer payload in _action_enqueue). Downloaded shortcodes install into the theme's
	 * framework-customizations and auto-register in the Page Builder.
	 */
	/**
	 * The "Theme overrides" tab body.
	 *
	 * An active theme may replace a framework shortcode by shipping its own copy at
	 * framework-customizations/extensions/shortcodes/shortcodes/<name>/ — a deliberate
	 * and supported customization. It stops being deliberate when the theme was written
	 * for the predecessor framework: those views never call sc_build_wrapper_attr(), so
	 * everything that rides on the wrapper (responsive "Hide on <device>", animation
	 * hooks, preset classes) is dropped without an error.
	 *
	 * Each row lets the user keep the theme's version (default — nothing changes for
	 * anyone relying on it) or switch to the framework's. Switching is per element, and
	 * it is flagged as content-affecting because a page built with the theme's version
	 * of that element will re-render with different markup.
	 *
	 * @param array $overrides From fw_upw_theme_shortcode_overrides().
	 * @param array $removed   From fw_upw_theme_disabled_shortcodes().
	 */
	private function render_overrides_panel( array $overrides, array $removed = array() ) {
		$disabled = function_exists( 'fw_upw_disabled_theme_overrides' )
			? fw_upw_disabled_theme_overrides()
			: array();
		$restored = function_exists( 'fw_upw_restored_shortcodes' )
			? fw_upw_restored_shortcodes()
			: array();
		// Layout primitives whose tab the theme tried to move and which were pinned
		// back — shown inline so the user understands why Section is still where the
		// docs say it is rather than where their theme filed it.
		$relocated = function_exists( 'fw_upw_relocated_layout_tags' )
			? fw_upw_relocated_layout_tags()
			: array();
		$theme     = wp_get_theme();

		if ( ! empty( $removed ) ) :
			?>
			<div class="fw-sc-overrides fw-sc-overrides--removed" style="margin-bottom:2.4em">
				<h2 style="margin:.2em 0 .4em"><?php esc_html_e( 'Removed by your theme', 'fw' ); ?></h2>
				<p class="description" style="margin:0 0 1em">
					<?php esc_html_e( 'The active theme removes these elements from the builder entirely, using the framework\'s public filter for that. Themes do this to hide elements they ship their own equivalents of. Any page that already uses one shows “shortcode not found” until you restore it here.', 'fw' ); ?>
				</p>

				<table class="widefat striped">
					<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Element', 'fw' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'fw' ); ?></th>
					</tr>
					</thead>
					<tbody>
					<?php foreach ( array_keys( $removed ) as $tag ) :
						$on = ! empty( $restored[ $tag ] );
						?>
						<tr data-tag="<?php echo esc_attr( $tag ); ?>">
							<td>
								<strong><?php echo esc_html( ucwords( str_replace( '_', ' ', $tag ) ) ); ?></strong>
								<code style="margin-left:.5em">[<?php echo esc_html( $tag ); ?>]</code>
							</td>
							<td>
								<label>
									<input type="checkbox" class="fw-sc-restore-toggle"
										data-tag="<?php echo esc_attr( $tag ); ?>" <?php checked( $on ); ?> />
									<?php esc_html_e( 'Keep this element available', 'fw' ); ?>
								</label>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>

				<p class="description" style="margin-top:1em">
					<?php esc_html_e( 'Restoring an element brings back the framework\'s version of it. If your theme provides its own equivalent, you may end up with both in the builder — that is expected, and you can disable whichever you do not want on the Shortcodes tab.', 'fw' ); ?>
				</p>
			</div>
			<?php
		endif;

		if ( empty( $overrides ) ) {
			return;
		}
		?>
		<div class="fw-sc-overrides">
			<p class="description" style="margin:.2em 0 1em">
				<?php
				printf(
					/* translators: %s: active theme name */
					esc_html__( 'The active theme (%s) ships its own version of the elements below, and its version is used instead of the framework\'s. That is normal for a theme that deliberately customizes an element.', 'fw' ),
					'<strong>' . esc_html( $theme ? $theme->get( 'Name' ) : '' ) . '</strong>'
				);
				?>
			</p>
			<p class="description" style="margin:0 0 1.4em">
				<?php esc_html_e( 'Elements marked “Outdated” use a view written for an older framework. Per-element settings added since — including “Hide on Desktop / Tablet / Mobile” — save correctly but never reach the page for those elements. Switch one to the framework version to get those settings working again.', 'fw' ); ?>
			</p>

			<table class="widefat striped fw-sc-overrides__table">
				<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Element', 'fw' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'fw' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Renders with', 'fw' ); ?></th>
				</tr>
				</thead>
				<tbody>
				<?php foreach ( $overrides as $tag => $info ) :
					$off = ! empty( $disabled[ $tag ] );
					?>
					<tr data-tag="<?php echo esc_attr( $tag ); ?>">
						<td>
							<strong><?php echo esc_html( $info['title'] ); ?></strong>
							<code style="margin-left:.5em">[<?php echo esc_html( $tag ); ?>]</code>
							<?php if ( isset( $relocated[ $tag ] ) ) : ?>
								<br />
								<span class="description" style="font-size:12px">
									<?php
									printf(
										/* translators: 1: tab the theme asked for, 2: tab it is pinned to */
										esc_html__( 'Your theme files this under “%1$s”; kept in “%2$s” so it stays where the documentation says.', 'fw' ),
										esc_html( $relocated[ $tag ]['theme_tab'] ),
										esc_html( $relocated[ $tag ]['framework_tab'] )
									);
									?>
								</span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $info['stale'] ) : ?>
								<span class="fw-sc-override-flag fw-sc-override-flag--stale"><?php esc_html_e( 'Outdated', 'fw' ); ?></span>
							<?php else : ?>
								<span class="fw-sc-override-flag"><?php esc_html_e( 'Current', 'fw' ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<label>
								<input type="radio" name="fw-sc-override-<?php echo esc_attr( $tag ); ?>"
									value="theme" <?php checked( ! $off ); ?>
									data-tag="<?php echo esc_attr( $tag ); ?>" class="fw-sc-override-radio" />
								<?php esc_html_e( 'Theme version', 'fw' ); ?>
							</label>
							<label style="margin-left:1.2em">
								<input type="radio" name="fw-sc-override-<?php echo esc_attr( $tag ); ?>"
									value="framework" <?php checked( $off ); ?>
									data-tag="<?php echo esc_attr( $tag ); ?>" class="fw-sc-override-radio" />
								<?php esc_html_e( 'Framework version', 'fw' ); ?>
							</label>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<p class="description" style="margin-top:1.2em">
				<?php esc_html_e( 'Changing this affects existing content: a page built with the theme\'s version of an element will re-render using the framework\'s markup and styling. Review those pages after switching.', 'fw' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * @internal
	 * Toggle one shortcode between the theme's override and the framework's own files.
	 */
	public function _ajax_override_toggle() {
		$this->guard();

		if ( ! function_exists( 'fw_upw_disabled_theme_overrides' ) ) {
			wp_send_json_error( array( 'message' => __( 'Override detection is unavailable.', 'fw' ) ) );
		}

		$tag = isset( $_POST['tag'] ) ? sanitize_key( wp_unslash( $_POST['tag'] ) ) : '';
		// "theme" = keep the override (default). "framework" = ignore it.
		$use_framework = isset( $_POST['use'] ) && 'framework' === $_POST['use'];

		if ( '' === $tag ) {
			wp_send_json_error( array( 'message' => __( 'Missing element.', 'fw' ) ) );
		}

		$overrides = fw_upw_theme_shortcode_overrides();
		if ( ! isset( $overrides[ $tag ] ) ) {
			wp_send_json_error( array( 'message' => __( 'That element is not overridden by the active theme.', 'fw' ) ) );
		}

		$disabled = fw_upw_disabled_theme_overrides();

		if ( $use_framework ) {
			$disabled[ $tag ] = true;
		} else {
			unset( $disabled[ $tag ] );
		}

		fw_upw_set_disabled_theme_overrides( array_keys( $disabled ) );

		wp_send_json_success( array( 'tag' => $tag, 'use' => $use_framework ? 'framework' : 'theme' ) );
	}

	/**
	 * @internal
	 * Keep (or stop keeping) an element the active theme removes via the
	 * fw_ext_shortcodes_disable_shortcodes filter.
	 */
	public function _ajax_restore_shortcode() {
		$this->guard();

		if ( ! function_exists( 'fw_upw_restored_shortcodes' ) ) {
			wp_send_json_error( array( 'message' => __( 'Override detection is unavailable.', 'fw' ) ) );
		}

		$tag  = isset( $_POST['tag'] ) ? sanitize_key( wp_unslash( $_POST['tag'] ) ) : '';
		$keep = ! empty( $_POST['keep'] );

		if ( '' === $tag ) {
			wp_send_json_error( array( 'message' => __( 'Missing element.', 'fw' ) ) );
		}

		$removed = fw_upw_theme_disabled_shortcodes();
		if ( ! isset( $removed[ $tag ] ) ) {
			wp_send_json_error( array( 'message' => __( 'That element is not removed by the active theme.', 'fw' ) ) );
		}

		$restored = fw_upw_restored_shortcodes();

		if ( $keep ) {
			$restored[ $tag ] = true;
		} else {
			unset( $restored[ $tag ] );
		}

		fw_upw_set_restored_shortcodes( array_keys( $restored ) );

		wp_send_json_success( array( 'tag' => $tag, 'keep' => $keep ) );
	}

	private function render_library_panel() {
		?>
		<div class="upw-scl">
			<p class="description" style="margin:.2em 0 1em">
				<?php esc_html_e( 'Browse optional shortcodes and install the ones you want. Each installs into your theme and appears in the Page Builder — the base plugin stays lean because you only add what you need.', 'fw' ); ?>
			</p>
			<div class="upw-scl__toolbar">
				<input type="search" id="upw-scl-search" class="upw-scl__search" placeholder="<?php esc_attr_e( 'Search shortcodes…', 'fw' ); ?>" />
				<select id="upw-scl-category" class="upw-scl__category"></select>
				<button type="button" class="button upw-scl__refresh" data-act="refresh"><?php esc_html_e( 'Refresh catalog', 'fw' ); ?></button>
				<span class="upw-scl__updates" id="upw-scl-updates" hidden></span>
				<button type="button" class="button button-primary upw-scl__update-all" id="upw-scl-update-all" hidden><?php esc_html_e( 'Update all', 'fw' ); ?></button>
			</div>
			<div class="upw-scl__notice" id="upw-scl-notice" hidden></div>
			<div class="upw-scl__grid" id="upw-scl-grid" aria-live="polite"></div>
			<p class="upw-scl__empty" id="upw-scl-empty" hidden><?php esc_html_e( 'No shortcodes match your filter.', 'fw' ); ?></p>
		</div>
		<?php
	}

	/**
	 * The "Design packs" tab body: one group per design-capable shortcode, each a
	 * grid of design cards (built-in + installed packs) with Enable/Disable, and
	 * Update + Delete for installed packs. Built-in designs can only be toggled.
	 */
	private function render_designs_panel() {
		if ( ! function_exists( 'fw_sc_design_capable_tags' ) || ! function_exists( 'fw_sc_designs_manage' ) ) {
			echo '<p class="description">' . esc_html__( 'The design library is unavailable.', 'fw' ) . '</p>';
			return;
		}

		$capable = fw_sc_design_capable_tags();
		?>
		<p class="description fw-sc-designs-intro">
			<?php esc_html_e( 'Designs are layout variants an element offers in its Design option. Disable one to hide it from the picker; delete an installed design pack here, or re-upload it below to replace it (you will be asked to confirm).', 'fw' ); ?>
		</p>

		<?php if ( empty( $capable ) ) : ?>
			<p class="fw-sc-designs-empty"><?php esc_html_e( 'No designs yet. Upload a design pack below to add one.', 'fw' ); ?></p>
			<?php return; ?>
		<?php endif; ?>

		<div class="metabox-holder fw-backend-postboxes fw-sc-dholder">
		<?php foreach ( $capable as $tag => $title ) :
			$designs = fw_sc_designs_manage( $tag );
			if ( empty( $designs ) ) { continue; }
			$count = count( $designs );
			?>
			<div class="postbox fw-sc-dgroup" id="fw-sc-dgroup-<?php echo esc_attr( $tag ); ?>">
				<div class="postbox-header">
					<h2 class="hndle">
						<?php echo esc_html( $title ); ?>
						<code class="fw-sc-tag">[<?php echo esc_html( $tag ); ?>]</code>
						<span class="fw-sc-dcount"><?php echo esc_html( sprintf( _n( '%d design', '%d designs', $count, 'fw' ), $count ) ); ?></span>
					</h2>
					<div class="handle-actions hide-if-no-js">
						<button type="button" class="handlediv" aria-expanded="true">
							<span class="screen-reader-text"><?php echo esc_html( sprintf( __( 'Toggle panel: %s', 'fw' ), $title ) ); ?></span>
							<span class="toggle-indicator" aria-hidden="true"></span>
						</button>
					</div>
				</div>
				<div class="inside">
					<ul class="fw-sc-dgrid">
						<?php foreach ( $designs as $key => $d ) : ?>
							<?php $this->render_design_card( $tag, $key, $d ); ?>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		<?php endforeach; ?>
		</div><!-- /.metabox-holder -->
		<?php
	}

	/**
	 * A single design card inside the Design packs tab.
	 */
	private function render_design_card( $tag, $key, $d ) {
		$is_pack  = ( isset( $d['origin'] ) ? $d['origin'] : '' ) === 'uploads';
		$enabled  = ! empty( $d['enabled'] );
		$lockable = ! empty( $d['lockable'] );
		$thumb    = isset( $d['thumb_uri'] ) ? (string) $d['thumb_uri'] : '';
		$label    = isset( $d['label'] ) ? (string) $d['label'] : $key;
		$version  = isset( $d['version'] ) ? (string) $d['version'] : '';
		$author   = isset( $d['author'] ) ? (string) $d['author'] : '';

		$sub = array();
		if ( $version !== '' ) { $sub[] = 'v' . $version; }
		if ( $author !== '' ) { $sub[] = sprintf( __( 'by %s', 'fw' ), $author ); }
		?>
		<li class="fw-sc-dcard<?php echo $enabled ? '' : ' fw-sc-dcard-off'; ?>"
			data-tag="<?php echo esc_attr( $tag ); ?>"
			data-key="<?php echo esc_attr( $key ); ?>"
			data-origin="<?php echo esc_attr( $is_pack ? 'uploads' : 'plugin' ); ?>">

			<div class="fw-sc-dthumb">
				<?php if ( $thumb !== '' ) : ?>
					<img src="<?php echo esc_url( $thumb ); ?>" alt="" loading="lazy" />
				<?php else : ?>
					<span class="fw-sc-dthumb-ph" aria-hidden="true"><?php echo esc_html( strtoupper( substr( $label, 0, 1 ) ) ); ?></span>
				<?php endif; ?>
			</div>

			<div class="fw-sc-dmeta">
				<span class="fw-sc-dtitle"><?php echo esc_html( $label ); ?></span>
				<span class="fw-sc-dbadge <?php echo $is_pack ? 'fw-sc-dbadge-pack' : 'fw-sc-dbadge-builtin'; ?>">
					<?php echo esc_html( $is_pack ? __( 'Pack', 'fw' ) : __( 'Built-in', 'fw' ) ); ?>
				</span>
				<?php if ( $sub ) : ?>
					<span class="fw-sc-dsub"><?php echo esc_html( implode( ' · ', $sub ) ); ?></span>
				<?php endif; ?>
			</div>

			<div class="fw-sc-dactions">
				<?php if ( $lockable ) : ?>
					<label class="fw-sc-dswitch" title="<?php esc_attr_e( 'Enable or disable this design', 'fw' ); ?>">
						<input type="checkbox" class="fw-sc-dtoggle" <?php checked( $enabled ); ?> />
						<span class="fw-sc-dswitch-label"><?php echo esc_html( $enabled ? __( 'Enabled', 'fw' ) : __( 'Disabled', 'fw' ) ); ?></span>
					</label>
				<?php else : ?>
					<span class="fw-sc-dswitch fw-sc-dswitch-locked"><?php esc_html_e( 'Always on', 'fw' ); ?></span>
				<?php endif; ?>

				<?php if ( $is_pack ) : ?>
					<button type="button" class="button-link fw-sc-ddelete" title="<?php esc_attr_e( 'Delete this design pack', 'fw' ); ?>"><?php esc_html_e( 'Delete', 'fw' ); ?></button>
				<?php endif; ?>
			</div>
		</li>
		<?php
	}

	private function get_sorted_shortcodes() {
		$all = $this->extension->discover_all_shortcodes();
		uasort( $all, function ( $a, $b ) {
			return strcasecmp( $a['title'], $b['title'] );
		} );
		return $all;
	}

	private function source_label( $source ) {
		switch ( $source ) {
			case 'core':
				return __( 'Core', 'fw' );
			case 'library':
				return __( 'Library', 'fw' );
			case 'github':
				return __( 'GitHub', 'fw' );
			case 'zip':
				return __( 'Zip', 'fw' );
			default:
				return __( 'Uploaded', 'fw' );
		}
	}

	/**
	 * Allow only a safe subset of SVG/img markup for the inline icon.
	 */
	private function kses_icon( $icon ) {
		if ( '' === $icon ) {
			return '';
		}

		$svg_attrs = array(
			'xmlns'       => true,
			'viewbox'     => true,
			'width'       => true,
			'height'      => true,
			'fill'        => true,
			'stroke'      => true,
			'stroke-width' => true,
			'class'       => true,
			'aria-hidden' => true,
			'focusable'   => true,
		);

		$allowed = array(
			'svg'     => $svg_attrs,
			'g'       => array( 'fill' => true, 'stroke' => true, 'transform' => true ),
			'path'    => array( 'd' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'fill-rule' => true, 'clip-rule' => true ),
			'circle'  => array( 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true ),
			'rect'    => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true, 'fill' => true, 'stroke' => true ),
			'line'    => array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'stroke' => true, 'stroke-width' => true ),
			'polygon' => array( 'points' => true, 'fill' => true, 'stroke' => true ),
			'polyline' => array( 'points' => true, 'fill' => true, 'stroke' => true ),
			'img'     => array( 'src' => true, 'alt' => true, 'width' => true, 'height' => true ),
		);

		return wp_kses( $icon, $allowed );
	}

	/* ---------------------------------------------------------------------- *
	 * AJAX
	 * ---------------------------------------------------------------------- */

	private function guard() {
		check_ajax_referer( self::NONCE, 'nonce' );

		if ( ! current_user_can( self::CAPABILITY ) || ( is_multisite() && ! is_super_admin() ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'fw' ) ) );
		}
	}

	/**
	 * @internal
	 */
	public function _ajax_save() {
		$this->guard();

		$posted = isset( $_POST['tags'] ) ? (array) wp_unslash( $_POST['tags'] ) : array();
		$posted = array_map( 'sanitize_text_field', $posted );

		// Only persist tags that actually exist.
		$valid   = array_keys( $this->extension->discover_all_shortcodes() );
		$enabled = array_values( array_intersect( $valid, $posted ) );

		fw_set_db_ext_settings_option( $this->extension->get_name(), self::OPTION, $enabled );

		wp_send_json_success( array(
			'enabled' => count( $enabled ),
			'total'   => count( $valid ),
		) );
	}

	/**
	 * @internal
	 */
	public function _ajax_install_zip() {
		$this->guard();

		if ( empty( $_FILES['shortcode_zip'] ) || ! empty( $_FILES['shortcode_zip']['error'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No file was uploaded.', 'fw' ) ) );
		}

		$name = isset( $_FILES['shortcode_zip']['name'] ) ? sanitize_file_name( $_FILES['shortcode_zip']['name'] ) : '';
		if ( 'zip' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
			wp_send_json_error( array( 'message' => __( 'The file must be a .zip archive.', 'fw' ) ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';

		$upload = wp_handle_upload(
			$_FILES['shortcode_zip'],
			array(
				'test_form' => false,
				'mimes'     => array( 'zip' => 'application/zip' ),
			)
		);

		if ( ! $upload || isset( $upload['error'] ) ) {
			wp_send_json_error( array( 'message' => isset( $upload['error'] ) ? $upload['error'] : __( 'Upload failed.', 'fw' ) ) );
		}

		$confirm = ! empty( $_POST['confirm_replace'] );
		$result  = $this->install_from_zip( $upload['file'], 'zip', null, $confirm );

		// wp_handle_upload moved the file into uploads; remove the leftover zip.
		@unlink( $upload['file'] );

		$this->respond_install( $result );
	}

	/**
	 * @internal
	 */
	public function _ajax_install_github() {
		$this->guard();

		$url  = isset( $_POST['github_url'] ) ? esc_url_raw( wp_unslash( $_POST['github_url'] ) ) : '';
		$repo = $this->parse_github_repo( $url );

		if ( ! $repo ) {
			wp_send_json_error( array( 'message' => __( 'Enter a valid GitHub repository URL (https://github.com/owner/repo).', 'fw' ) ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';

		$zip_url = $this->resolve_github_zip_url( $repo );
		if ( is_wp_error( $zip_url ) ) {
			wp_send_json_error( array( 'message' => $zip_url->get_error_message() ) );
		}

		$response = wp_remote_get( $zip_url, array( 'timeout' => 300 ) );
		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}
		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not download the repository archive.', 'fw' ) ) );
		}

		$tmp_zip = trailingslashit( get_temp_dir() ) . 'fw-sc-' . wp_generate_password( 10, false ) . '.zip';
		if ( false === file_put_contents( $tmp_zip, wp_remote_retrieve_body( $response ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not write the downloaded archive.', 'fw' ) ) );
		}

		$confirm = ! empty( $_POST['confirm_replace'] );
		$result  = $this->install_from_zip( $tmp_zip, 'github', $repo['repo'], $confirm );
		@unlink( $tmp_zip );

		$this->respond_install( $result );
	}

	/**
	 * @internal
	 */
	public function _ajax_delete() {
		$this->guard();

		$tag = isset( $_POST['tag'] ) ? sanitize_key( wp_unslash( $_POST['tag'] ) ) : '';
		if ( '' === $tag ) {
			wp_send_json_error( array( 'message' => __( 'Missing shortcode.', 'fw' ) ) );
		}

		// Extra shortcodes are in the plugin's shortcodes folder (or, not moved yet, the old
		// uploads one). A folder there without an add-on marker is built in, never deletable.
		$target = '';
		$base   = '';
		$folder = '';
		$dirs   = array_filter( array( FW_Extension_Shortcodes::get_user_shortcodes_dir(), FW_Extension_Shortcodes::get_legacy_shortcodes_dir() ) );
		foreach ( $dirs as $user_dir ) {
			foreach ( array_unique( array( str_replace( '_', '-', $tag ), $tag ) ) as $name ) {
				$try = wp_normalize_path( $user_dir['path'] . '/' . $name );
				if ( is_dir( $try ) ) {
					$target = $try;
					$folder = $name;
					$base   = wp_normalize_path( trailingslashit( $user_dir['path'] ) );
					break 2;
				}
			}
		}

		// Hard guard: inside a shortcodes dir, and an add-on (never a built-in).
		if ( '' === $target || strpos( $target . '/', $base ) !== 0 || ! FW_Shortcodes_Addons::is_addon( $target ) ) {
			wp_send_json_error( array( 'message' => __( 'This shortcode cannot be deleted.', 'fw' ) ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		global $wp_filesystem;

		if ( ! $wp_filesystem->delete( $target, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not remove the shortcode files.', 'fw' ) ) );
		}
		FW_Shortcodes_Addons::forget( $folder );

		// Drop it from the saved enabled list.
		$enabled = fw_get_db_ext_settings_option( $this->extension->get_name(), self::OPTION, null );
		if ( is_array( $enabled ) ) {
			$enabled = array_values( array_diff( $enabled, array( $tag ) ) );
			fw_set_db_ext_settings_option( $this->extension->get_name(), self::OPTION, $enabled );
		}

		wp_send_json_success( array( 'tag' => $tag ) );
	}

	/**
	 * @internal
	 * Enable/disable a design (built-in or pack) for a shortcode. Feeds the shared
	 * fw_sc_design_packs_disabled map so the pluggable-designs layer hides disabled
	 * designs from the element's Design picker + render.
	 */
	public function _ajax_design_toggle() {
		$this->guard();

		if ( ! function_exists( 'fw_sc_design_set_enabled' ) ) {
			wp_send_json_error( array( 'message' => __( 'The design library is unavailable.', 'fw' ) ) );
		}

		$tag     = isset( $_POST['tag'] ) ? sanitize_key( wp_unslash( $_POST['tag'] ) ) : '';
		$key     = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$enabled = ! empty( $_POST['enabled'] );

		if ( '' === $tag || '' === $key ) {
			wp_send_json_error( array( 'message' => __( 'Missing design.', 'fw' ) ) );
		}
		if ( 'default' === $key && ! $enabled ) {
			wp_send_json_error( array( 'message' => __( 'The default design cannot be disabled.', 'fw' ) ) );
		}

		if ( ! fw_sc_design_set_enabled( $tag, $key, $enabled ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not update the design.', 'fw' ) ) );
		}

		wp_send_json_success( array( 'tag' => $tag, 'key' => $key, 'enabled' => $enabled ) );
	}

	/**
	 * @internal
	 * Delete an installed design PACK (design-packs/<tag>/<key>/ in the plugin, or a pack not yet
	 * moved out of uploads/unysonplus/designs/<tag>/<key>/). Built-in designs cannot be deleted (only
	 * disabled). Path-contained to those roots, and required to actually be a design pack.
	 */
	public function _ajax_design_delete() {
		$this->guard();

		if ( ! class_exists( 'FW_Shortcodes_Design_Packs' ) ) {
			wp_send_json_error( array( 'message' => __( 'The design library is unavailable.', 'fw' ) ) );
		}

		$tag = isset( $_POST['tag'] ) ? sanitize_key( wp_unslash( $_POST['tag'] ) ) : '';
		$key = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		if ( '' === $tag || '' === $key ) {
			wp_send_json_error( array( 'message' => __( 'Missing design.', 'fw' ) ) );
		}

		// Every copy of the pack: the plugin's, and a leftover in uploads if one is there.
		$targets = array();
		foreach ( FW_Shortcodes_Design_Packs::roots( $tag ) as $pack_root ) {
			$root   = wp_normalize_path( $pack_root['path'] );
			$target = wp_normalize_path( trailingslashit( $root ) . $key );
			// Hard guard: inside that root, a real folder, and a design pack (manifest.json
			// {type:'design'}), never a stray folder or a Tier-A JSON preset.
			if ( strpos( trailingslashit( $target ), trailingslashit( $root ) ) === 0 && is_dir( $target ) && FW_Shortcodes_Design_Packs::is_pack( $target ) ) {
				$targets[] = $target;
			}
		}
		if ( ! $targets ) {
			wp_send_json_error( array( 'message' => __( 'Only installed design packs can be deleted.', 'fw' ) ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		global $wp_filesystem;
		foreach ( $targets as $target ) {
			if ( ! $wp_filesystem->delete( $target, true ) ) {
				wp_send_json_error( array( 'message' => __( 'Could not remove the design files.', 'fw' ) ) );
			}
		}
		FW_Shortcodes_Design_Packs::forget( $tag, $key );

		// Drop it from the disabled map if present (keeps the option tidy).
		if ( function_exists( 'fw_sc_design_set_enabled' ) ) {
			fw_sc_design_set_enabled( $tag, $key, true );
		}

		wp_send_json_success( array( 'tag' => $tag, 'key' => $key ) );
	}

	/* ---------------------------------------------------------------------- *
	 * Install helpers
	 * ---------------------------------------------------------------------- */

	/**
	 * Unzip, validate and move a shortcode folder into the plugin's shortcodes folder.
	 *
	 * @param string      $zip_real_path  Absolute path to the .zip on disk.
	 * @param string      $source         'zip' | 'github'
	 * @param string|null $preferred_name Fallback folder name (e.g. GitHub repo name).
	 * @return array|WP_Error array('tag','title','name') on success.
	 */
	private function install_from_zip( $zip_real_path, $source, $preferred_name, $confirm_replace = false ) {
		WP_Filesystem();
		global $wp_filesystem;

		$tmp_dir = trailingslashit( get_temp_dir() ) . 'fw-sc-extract-' . wp_generate_password( 10, false );
		if ( ! wp_mkdir_p( $tmp_dir ) ) {
			return new WP_Error( 'fw_sc', __( 'Could not create a temporary directory.', 'fw' ) );
		}

		$unzip = unzip_file( $zip_real_path, $tmp_dir );
		if ( is_wp_error( $unzip ) ) {
			$this->rmdir( $tmp_dir );
			return $unzip;
		}

		// Auto-detect: a DESIGN PACK (manifest.json {type:'design'} + view.php) installs
		// as a design variant onto its target shortcode. Anything else falls through to
		// the full-shortcode path (config.php + views/view.php) below — backward compatible.
		$pack_dir = $this->locate_design_pack_folder( $tmp_dir );
		if ( $pack_dir ) {
			$result = $this->install_design_pack_from_dir( $pack_dir, $source, $confirm_replace );
			$this->rmdir( $tmp_dir );
			return $result;
		}

		list( $folder_path, $descended ) = $this->locate_shortcode_folder( $tmp_dir );

		if ( ! $folder_path ) {
			$this->rmdir( $tmp_dir );
			return new WP_Error( 'fw_sc', __( 'The archive does not contain a valid shortcode folder (missing config.php).', 'fw' ) );
		}

		// A shortcode must render something.
		if ( ! file_exists( $folder_path . '/views/view.php' ) ) {
			$this->rmdir( $tmp_dir );
			return new WP_Error( 'fw_sc', __( 'The shortcode is missing views/view.php.', 'fw' ) );
		}

		// Make sure config.php is parseable (no fatals) and an array.
		$cfg_vars = fw_get_variables_from_file( $folder_path . '/config.php', array( 'cfg' => null ) );
		if ( empty( $cfg_vars['cfg'] ) || ! is_array( $cfg_vars['cfg'] ) ) {
			$this->rmdir( $tmp_dir );
			return new WP_Error( 'fw_sc', __( 'The shortcode config.php is invalid.', 'fw' ) );
		}

		// Decide the destination folder name (becomes the tag).
		$raw_name = ( $descended || ! $preferred_name ) ? basename( $folder_path ) : $preferred_name;
		$name     = $this->sanitize_folder_name( $raw_name );

		if ( '' === $name ) {
			$this->rmdir( $tmp_dir );
			return new WP_Error( 'fw_sc', __( 'Could not derive a valid name for the shortcode.', 'fw' ) );
		}

		$tag = str_replace( '-', '_', $name );

		// Collision: don't shadow an existing shortcode (core or installed).
		if ( array_key_exists( $tag, $this->extension->discover_all_shortcodes() ) ) {
			$this->rmdir( $tmp_dir );
			return new WP_Error( 'fw_sc', sprintf(
				/* translators: %s: shortcode tag */
				__( 'A shortcode named "%s" already exists.', 'fw' ),
				$tag
			) );
		}

		$user_dir = FW_Extension_Shortcodes::get_user_shortcodes_dir();
		if ( ! is_dir( $user_dir['path'] ) || ! wp_is_writable( $user_dir['path'] ) ) {
			$this->rmdir( $tmp_dir );
			return new WP_Error( 'fw_sc', __( 'The plugin folder cannot be written to, so the shortcode cannot be installed.', 'fw' ) );
		}

		$destination = wp_normalize_path( $user_dir['path'] . '/' . $name );

		$copy = copy_dir( $folder_path, $destination );
		if ( is_wp_error( $copy ) ) {
			$this->rmdir( $tmp_dir );
			return $copy;
		}

		// Record the source for the badge. The marker also makes it an add-on, which is then
		// recorded and backed up so a plugin or extension update cannot lose it.
		@file_put_contents( $destination . '/.fw-source', $source );
		FW_Shortcodes_Addons::register( $name );

		$this->rmdir( $tmp_dir );

		// New installs are enabled. If the option exists, add the tag explicitly
		// (otherwise our "disabled = all - enabled" filter would hide it).
		$enabled = fw_get_db_ext_settings_option( $this->extension->get_name(), self::OPTION, null );
		if ( is_array( $enabled ) ) {
			$enabled[] = $tag;
			fw_set_db_ext_settings_option(
				$this->extension->get_name(),
				self::OPTION,
				array_values( array_unique( $enabled ) )
			);
		}

		$title = fw_akg( 'page_builder/title', $cfg_vars['cfg'] );

		return array(
			'tag'    => $tag,
			'name'   => $name,
			'source' => $source,
			'title'  => $title ? $title : ucwords( str_replace( array( '_', '-' ), ' ', $tag ) ),
		);
	}

	/**
	 * Find the shortcode folder inside an extracted archive.
	 * Handles both a directly-zipped folder and the GitHub "repo-branch/" wrapper.
	 *
	 * @return array array($path|null, $descended_bool)
	 */
	private function locate_shortcode_folder( $root ) {
		// Case A: the archive root IS the shortcode folder.
		if ( file_exists( $root . '/config.php' ) ) {
			return array( $root, false );
		}

		$top = glob( $root . '/*', GLOB_ONLYDIR );
		if ( empty( $top ) ) {
			return array( null, false );
		}

		// Case B: a single wrapper dir (zipped folder, or GitHub "repo-branch/").
		foreach ( $top as $dir ) {
			// B1: the wrapper itself is the shortcode (files in repo root).
			if ( file_exists( $dir . '/config.php' ) ) {
				return array( $dir, false );
			}
		}

		// C: descend one level — the shortcode lives in a subfolder of the wrapper.
		foreach ( $top as $dir ) {
			$sub = glob( $dir . '/*', GLOB_ONLYDIR );
			if ( empty( $sub ) ) {
				continue;
			}
			foreach ( $sub as $candidate ) {
				if ( file_exists( $candidate . '/config.php' ) ) {
					return array( $candidate, true );
				}
			}
		}

		return array( null, false );
	}

	private function sanitize_folder_name( $name ) {
		$name = strtolower( (string) $name );
		$name = preg_replace( '/\.git$/', '', $name );
		$name = preg_replace( '/[^a-z0-9-]+/', '-', $name );
		$name = trim( $name, '-' );
		return $name;
	}

	/**
	 * Find a DESIGN PACK folder in an extracted archive: a dir with a
	 * manifest.json whose type is 'design'. Same descent logic as
	 * locate_shortcode_folder (root, single wrapper, one level down).
	 *
	 * @return string|null pack folder path, or null if not a design pack.
	 */
	private function locate_design_pack_folder( $root ) {
		$is_pack = function ( $dir ) {
			if ( ! file_exists( $dir . '/manifest.json' ) ) { return false; }
			$m = json_decode( @file_get_contents( $dir . '/manifest.json' ), true );
			return is_array( $m ) && isset( $m['type'] ) && $m['type'] === 'design';
		};
		if ( $is_pack( $root ) ) { return $root; }
		$top = glob( $root . '/*', GLOB_ONLYDIR );
		if ( empty( $top ) ) { return null; }
		foreach ( $top as $dir ) { if ( $is_pack( $dir ) ) { return $dir; } }
		foreach ( $top as $dir ) {
			foreach ( (array) glob( $dir . '/*', GLOB_ONLYDIR ) as $sub ) {
				if ( $is_pack( $sub ) ) { return $sub; }
			}
		}
		return null;
	}

	/**
	 * Install a design pack folder into its target shortcode's designs dir
	 * (design-packs/<shortcode>/<key>/ in the plugin; recorded + backed up). The pack is
	 * admin-installed code — same trust as a shortcode install.
	 *
	 * @return array|WP_Error  { kind:'design', tag(shortcode), key, name, title, source }
	 */
	private function install_design_pack_from_dir( $dir, $source, $confirm_replace = false ) {
		$manifest = json_decode( @file_get_contents( $dir . '/manifest.json' ), true );
		if ( ! is_array( $manifest ) || ( isset( $manifest['type'] ) ? $manifest['type'] : '' ) !== 'design' ) {
			return new WP_Error( 'fw_sc', __( 'Invalid design pack manifest.', 'fw' ) );
		}
		// A design pack must render (view.php = layout pack) OR style (static/css/styles.css
		// = skin pack, applied via the design-<key> class). One of the two is required.
		if ( ! file_exists( $dir . '/view.php' ) && ! file_exists( $dir . '/static/css/styles.css' ) ) {
			return new WP_Error( 'fw_sc', __( 'The design pack needs a view.php (layout) or static/css/styles.css (skin).', 'fw' ) );
		}
		$shortcode = isset( $manifest['shortcode'] ) ? sanitize_key( $manifest['shortcode'] ) : '';
		if ( $shortcode === '' || ! array_key_exists( $shortcode, $this->extension->discover_all_shortcodes() ) ) {
			return new WP_Error( 'fw_sc', __( 'The design pack targets an unknown shortcode.', 'fw' ) );
		}
		if ( ! class_exists( 'FW_Shortcodes_Design_Packs' ) ) {
			return new WP_Error( 'fw_sc', __( 'The design library is unavailable.', 'fw' ) );
		}

		$name = ( isset( $manifest['name'] ) && $manifest['name'] !== '' )
			? (string) $manifest['name']
			: ucwords( str_replace( array( '-', '_' ), ' ', $shortcode ) . ' design' );
		$key = sanitize_key( ( isset( $manifest['design_key'] ) && $manifest['design_key'] !== '' ) ? $manifest['design_key'] : sanitize_title( $name ) );
		if ( $key === '' ) {
			return new WP_Error( 'fw_sc', __( 'Could not derive a design key.', 'fw' ) );
		}

		// Packs are PHP, so they go in the plugin, beside the shortcodes (design-packs/<shortcode>/<key>/).
		$root = FW_Shortcodes_Design_Packs::dir( $shortcode );
		if ( ! wp_mkdir_p( $root ) || ! wp_is_writable( $root ) ) {
			return new WP_Error( 'fw_sc', __( 'The plugin folder cannot be written to, so the design pack could not be installed. Ask your host to make wp-content/plugins/unysonplus writable.', 'fw' ) );
		}
		// A copy of the same pack still in the old uploads folder counts as installed.
		$legacy = function_exists( 'fw_design_lib_dir' ) ? wp_normalize_path( trailingslashit( fw_design_lib_dir( $shortcode ) ) . $key ) : '';
		if ( $legacy && ! ( is_dir( $legacy ) && FW_Shortcodes_Design_Packs::is_pack( $legacy ) ) ) { $legacy = ''; }
		// The design_key IS the identity (it scopes the pack's CSS via .design-<key>
		// and the saved design value), so it must stay stable. A re-install of the
		// same key is an UPDATE — replace the existing folder rather than renaming.
		$dest        = wp_normalize_path( trailingslashit( $root ) . $key );
		$updated     = is_dir( $dest ) || '' !== $legacy;
		$new_version = isset( $manifest['version'] ) ? (string) $manifest['version'] : '';

		// A same-key re-install REPLACES the existing pack — but only after the admin
		// confirms (the JS shows a dialog comparing versions). Until confirmed, report
		// the conflict + both versions instead of overwriting.
		if ( $updated && ! $confirm_replace ) {
			$cur             = json_decode( (string) @file_get_contents( ( is_dir( $dest ) ? $dest : $legacy ) . '/manifest.json' ), true );
			$current_version = ( is_array( $cur ) && isset( $cur['version'] ) ) ? (string) $cur['version'] : '';
			return array(
				'kind'            => 'design',
				'needs_confirm'   => true,
				'tag'             => $shortcode,
				'key'             => $key,
				'name'            => $name,
				'current_version' => $current_version,
				'new_version'     => $new_version,
			);
		}

		if ( $updated ) {
			global $wp_filesystem;
			if ( is_dir( $dest ) ) { $wp_filesystem->delete( $dest, true ); }
			if ( '' !== $legacy ) { $wp_filesystem->delete( $legacy, true ); }
		}

		$copy = copy_dir( $dir, $dest ); // WP_Filesystem already initialised by install_from_zip()
		if ( is_wp_error( $copy ) ) { return $copy; }
		@file_put_contents( $dest . '/.fw-source', $source );
		FW_Shortcodes_Design_Packs::register( $shortcode, $key ); // recorded + backed up, so updates keep it

		return array(
			'kind'    => 'design',
			'tag'     => $shortcode,
			'key'     => $key,
			'name'    => $name,
			'title'   => $name,
			'source'  => $source,
			'updated' => $updated,
			'version' => $new_version,
			'author'  => isset( $manifest['author'] ) ? (string) $manifest['author'] : '',
		);
	}

	/**
	 * Parse owner/repo from a GitHub URL or "owner/repo" string.
	 *
	 * @return array|null array('owner','repo','user_repo')
	 */
	private function parse_github_repo( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return null;
		}

		// Plain "owner/repo".
		if ( preg_match( '#^([\w.-]+)/([\w.-]+)$#', $url, $m ) ) {
			$owner = $m[1];
			$repo  = preg_replace( '/\.git$/', '', $m[2] );
		} else {
			$host = wp_parse_url( $url, PHP_URL_HOST );
			if ( 'github.com' !== strtolower( (string) $host ) ) {
				return null;
			}
			$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
			$parts = explode( '/', $path );
			if ( count( $parts ) < 2 || '' === $parts[0] || '' === $parts[1] ) {
				return null;
			}
			$owner = $parts[0];
			$repo  = preg_replace( '/\.git$/', '', $parts[1] );
		}

		if ( '' === $owner || '' === $repo ) {
			return null;
		}

		return array(
			'owner'     => $owner,
			'repo'      => $repo,
			'user_repo' => $owner . '/' . $repo,
		);
	}

	/**
	 * Resolve a downloadable .zip URL for a GitHub repo: latest release if any,
	 * otherwise the default-branch archive.
	 *
	 * @return string|WP_Error
	 */
	private function resolve_github_zip_url( $repo ) {
		$api_args = array(
			'timeout' => 25,
			'headers' => array( 'Accept' => 'application/vnd.github+json', 'User-Agent' => 'UnysonPlus' ),
		);

		// Try latest release.
		$release = wp_remote_get( 'https://api.github.com/repos/' . $repo['user_repo'] . '/releases/latest', $api_args );
		if ( ! is_wp_error( $release ) && 200 === (int) wp_remote_retrieve_response_code( $release ) ) {
			$body = json_decode( wp_remote_retrieve_body( $release ), true );
			if ( ! empty( $body['tag_name'] ) ) {
				return 'https://github.com/' . $repo['user_repo'] . '/archive/refs/tags/' . $body['tag_name'] . '.zip';
			}
		}

		// Fall back to the repo's default branch.
		$info = wp_remote_get( 'https://api.github.com/repos/' . $repo['user_repo'], $api_args );
		if ( is_wp_error( $info ) ) {
			return $info;
		}
		$code = (int) wp_remote_retrieve_response_code( $info );
		if ( 404 === $code ) {
			return new WP_Error( 'fw_sc', __( 'Repository not found (it may be private or misspelled).', 'fw' ) );
		}
		if ( 200 !== $code ) {
			$branch = 'main';
		} else {
			$body   = json_decode( wp_remote_retrieve_body( $info ), true );
			$branch = ! empty( $body['default_branch'] ) ? $body['default_branch'] : 'main';
		}

		return 'https://github.com/' . $repo['user_repo'] . '/archive/refs/heads/' . $branch . '.zip';
	}

	private function respond_install( $result ) {
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		// Design pack that would replace an existing one — ask the JS to confirm first,
		// showing the current vs uploaded version. On confirm it re-uploads with
		// confirm_replace=1 and the overwrite proceeds.
		if ( isset( $result['kind'] ) && $result['kind'] === 'design' && ! empty( $result['needs_confirm'] ) ) {
			$cur = $result['current_version'] !== '' ? $result['current_version'] : __( 'unknown', 'fw' );
			$new = $result['new_version'] !== ''     ? $result['new_version']     : __( 'unknown', 'fw' );
			wp_send_json_success( array(
				'needsConfirm'   => true,
				'tag'            => $result['tag'],
				'key'            => $result['key'],
				'confirmMessage' => sprintf(
					/* translators: 1: design name, 2: current version, 3: uploaded version */
					__( 'A design named "%1$s" is already installed (v%2$s). Replace it with the uploaded version (v%3$s)?', 'fw' ),
					$result['name'],
					$cur,
					$new
				),
			) );
		}

		// Design pack: no shortcode row to add — it appears in the target element's
		// Design picker. Return a message the JS shows as a success notice.
		if ( isset( $result['kind'] ) && $result['kind'] === 'design' ) {
			$verb = ! empty( $result['updated'] ) ? __( 'updated', 'fw' ) : __( 'installed', 'fw' );
			wp_send_json_success( array(
				'kind'    => 'design',
				'tag'     => $result['tag'],
				'key'     => $result['key'],
				'name'    => $result['name'],
				'version' => isset( $result['version'] ) ? $result['version'] : '',
				'author'  => isset( $result['author'] ) ? $result['author'] : '',
				'updated' => ! empty( $result['updated'] ),
				'message' => sprintf(
					/* translators: 1: design name, 2: installed|updated, 3: shortcode tag */
					__( 'Design "%1$s" %2$s for [%3$s]. Select it in that element\'s Design option.', 'fw' ),
					$result['name'],
					$verb,
					$result['tag']
				),
			) );
		}

		wp_send_json_success( array(
			'tag'    => $result['tag'],
			'title'  => $result['title'],
			'source' => $result['source'],
			'badge'  => $this->source_label( $result['source'] ),
		) );
	}

	/**
	 * Recursively remove a directory (best effort, real paths).
	 */
	private function rmdir( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		global $wp_filesystem;
		if ( $wp_filesystem ) {
			$wp_filesystem->delete( wp_normalize_path( $dir ), true );
		}
	}
}
