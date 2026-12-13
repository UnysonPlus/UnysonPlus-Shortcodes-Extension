<?php if ( ! defined( 'FW' ) ) { die( 'Forbidden' ); }

/**
 * Installed design packs (a manifest.json {type:'design'} + view.php and/or styles, uploaded on the
 * Shortcodes page). They are PHP, so they live in the plugin, beside the shortcodes they dress:
 * framework/extensions/shortcodes/design-packs/<shortcode>/<key>/. Only the JSON design presets
 * (values, no code) stay in uploads/unysonplus/designs/.
 *
 * An update of the plugin or the Shortcodes extension replaces that folder, so each pack is kept the
 * same way as an extra shortcode (see FW_Shortcodes_Addons):
 *   - recorded:  in the upw_sc_design_packs option ("<shortcode>/<key>" => source + version);
 *   - backed up: as a zip in uploads/unysonplus/shortcode-backups/ (refuses web access);
 *   - restored:  reconcile() runs just before the shortcodes load and puts back any recorded pack an
 *                update removed.
 * Packs installed before this lived in uploads/unysonplus/designs/<shortcode>/<key>/; migrate() moves
 * them once, and until it has, they keep working from there.
 */
class FW_Shortcodes_Design_Packs {

	/** "<shortcode>/<key>" => array( 'source' => zip|github|uploaded, 'version' => string ) */
	const OPTION = 'upw_sc_design_packs';

	const FAILED = 'upw_sc_design_packs_failed';

	const MIGRATED = 'upw_sc_design_packs_migrated';

	/** The plugin's design-pack folder, or one shortcode's folder in it. */
	public static function dir( $tag = '' ) {
		$base = wp_normalize_path( dirname( dirname( __FILE__ ) ) . '/design-packs' );
		return '' === $tag ? $base : $base . '/' . $tag;
	}

	public static function url( $tag ) {
		$ext = function_exists( 'fw_ext' ) ? fw_ext( 'shortcodes' ) : null;
		return $ext ? $ext->get_uri( '/design-packs/' . $tag ) : '';
	}

	/**
	 * Where a shortcode's packs are read from, in order: the plugin, then the old uploads folder
	 * (until everything there has been moved). Each item: array( 'path' => …, 'url' => … ).
	 */
	public static function roots( $tag ) {
		$roots = array( array( 'path' => self::dir( $tag ), 'url' => self::url( $tag ) ) );
		if ( function_exists( 'fw_design_lib_dir' ) ) {
			$roots[] = array(
				'path' => wp_normalize_path( fw_design_lib_dir( $tag ) ),
				'url'  => function_exists( 'fw_design_lib_url' ) ? fw_design_lib_url( $tag ) : '',
			);
		}
		return $roots;
	}

	/** A folder is a design pack when its manifest.json says type "design". */
	public static function is_pack( $path ) {
		$m = json_decode( (string) @file_get_contents( $path . '/manifest.json' ), true );
		return is_array( $m ) && ( isset( $m['type'] ) ? $m['type'] : '' ) === 'design';
	}

	public static function all() {
		$list = get_option( self::OPTION, array() );
		return is_array( $list ) ? $list : array();
	}

	private static function clean( $s ) {
		$s = strtolower( (string) $s );
		return preg_match( '/^[a-z0-9][a-z0-9_-]*$/', $s ) ? $s : '';
	}

	/* ------------------------------------------------------------------ *
	 * Record + backup
	 * ------------------------------------------------------------------ */

	public static function register( $tag, $key ) {
		$tag  = self::clean( $tag );
		$key  = self::clean( $key );
		$path = self::dir( $tag ) . '/' . $key;
		if ( '' === $tag || '' === $key || ! self::is_pack( $path ) ) { return false; }

		$m      = json_decode( (string) @file_get_contents( $path . '/manifest.json' ), true );
		$source = trim( (string) @file_get_contents( $path . '/.fw-source' ) );

		$list               = self::all();
		$list["$tag/$key"] = array(
			'source'  => in_array( $source, array( 'zip', 'github', 'uploaded' ), true ) ? $source : 'uploaded',
			'version' => isset( $m['version'] ) ? (string) $m['version'] : '',
		);
		update_option( self::OPTION, $list, true );
		self::clear_failed( "$tag/$key" );

		$zip = self::backup_file( $tag, $key );
		return $zip ? FW_Shortcodes_Addons::zip_tree( $path, $key, $zip ) : false;
	}

	public static function forget( $tag, $key ) {
		$tag = self::clean( $tag );
		$key = self::clean( $key );
		if ( '' === $tag || '' === $key ) { return; }
		$list = self::all();
		if ( isset( $list["$tag/$key"] ) ) {
			unset( $list["$tag/$key"] );
			update_option( self::OPTION, $list, true );
		}
		$zip = self::backup_file( $tag, $key );
		if ( $zip && is_file( $zip ) ) { @unlink( $zip ); }
		self::clear_failed( "$tag/$key" );
	}

	private static function backup_file( $tag, $key ) {
		$dir = FW_Shortcodes_Addons::backup_dir();
		return $dir ? $dir . '/design-' . $tag . '--' . $key . '-' . substr( wp_hash( 'upw_sc_design|' . $tag . '/' . $key ), 0, 12 ) . '.zip' : '';
	}

	/* ------------------------------------------------------------------ *
	 * Reconcile (every request) + migration (once)
	 * ------------------------------------------------------------------ */

	public static function reconcile() {
		$list = self::all();
		if ( ! $list ) { return; }

		$failed = array();
		foreach ( $list as $id => $info ) {
			list( $tag, $key ) = array_pad( explode( '/', $id, 2 ), 2, '' );
			$path = self::dir( $tag ) . '/' . $key;
			if ( is_file( $path . '/manifest.json' ) ) { continue; }
			if ( is_dir( $path ) ) { FW_Shortcodes_Addons::remove_dir( $path ); }
			$zip = self::backup_file( $tag, $key );
			if ( ! $zip || ! FW_Shortcodes_Addons::unzip_tree( $zip, $key, self::dir( $tag ), 'manifest.json' ) ) {
				$failed[] = $id;
			}
		}

		$was = get_option( self::FAILED, array() );
		if ( $failed !== $was ) { update_option( self::FAILED, $failed, false ); }
	}

	private static function clear_failed( $id ) {
		$was = get_option( self::FAILED, array() );
		if ( is_array( $was ) && in_array( $id, $was, true ) ) {
			update_option( self::FAILED, array_values( array_diff( $was, array( $id ) ) ), false );
		}
	}

	/**
	 * Once: move the packs kept in uploads/unysonplus/designs/<shortcode>/<key>/ into the plugin. JSON
	 * presets in the same folders (no manifest.json of type "design") are left where they are. A pack
	 * that cannot be moved keeps working from uploads and is tried again on the next admin request.
	 */
	public static function migrate() {
		if ( get_option( self::MIGRATED ) ) { return; }
		$done = true;

		$old_root = '';
		if ( function_exists( 'fw_upw_uploads_dir' ) ) {
			$up = wp_upload_dir();
			if ( empty( $up['error'] ) ) { $d = fw_upw_uploads_dir( 'designs' ); $old_root = $d['path']; }
		}
		$writable = wp_is_writable( dirname( self::dir() ) );

		foreach ( $old_root && is_dir( $old_root ) ? (array) glob( $old_root . '/*', GLOB_ONLYDIR ) : array() as $tag_dir ) {
			$tag = self::clean( basename( $tag_dir ) );
			if ( '' === $tag ) { continue; }
			foreach ( (array) glob( $tag_dir . '/*', GLOB_ONLYDIR ) as $src ) {
				$key = self::clean( basename( $src ) );
				if ( '' === $key || ! self::is_pack( $src ) ) { continue; }
				if ( ! $writable ) { $done = false; continue; }

				$dest = self::dir( $tag ) . '/' . $key;
				if ( is_file( $dest . '/manifest.json' ) ) {
					// Already moved; the old copy is a leftover.
					self::register( $tag, $key );
					FW_Shortcodes_Addons::remove_dir( $src );
					continue;
				}
				$tmp = self::dir( $tag ) . '/.move-' . $key . '-' . wp_generate_password( 6, false, false );
				if ( wp_mkdir_p( self::dir( $tag ) ) && FW_Shortcodes_Addons::copy_dir( $src, $tmp ) ) {
					if ( ! is_file( $tmp . '/.fw-source' ) ) { @file_put_contents( $tmp . '/.fw-source', 'uploaded' ); }
					if ( @rename( $tmp, $dest ) ) {
						self::register( $tag, $key );
						FW_Shortcodes_Addons::remove_dir( $src );
						continue;
					}
				}
				FW_Shortcodes_Addons::remove_dir( $tmp );
				$done = false;
			}
		}

		if ( $done ) { update_option( self::MIGRATED, 1, true ); }
	}

	/* ------------------------------------------------------------------ *
	 * Hooks
	 * ------------------------------------------------------------------ */

	public static function hooks() {
		// reconcile() runs at the start of FW_Extension_Shortcodes::load_shortcodes().
		add_action( 'init', function () {
			if ( ! get_option( FW_Shortcodes_Design_Packs::MIGRATED ) && ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) && ! wp_doing_ajax() ) {
				FW_Shortcodes_Design_Packs::migrate();
			}
		}, 2 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'reconcile' ), 99 );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	public static function notice() {
		$failed = get_option( self::FAILED, array() );
		if ( ! $failed || ! current_user_can( 'manage_options' ) ) { return; }
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( sprintf(
				/* translators: %s: list of design packs, as shortcode/design */
				__( 'Unyson+ could not put back these design packs after an update: %s. Elements that use them fall back to their default design until they are back. Make sure the plugin folder can be written to, or upload the packs again on Unyson+ › Shortcodes.', 'fw' ),
				implode( ', ', array_map( 'esc_html', (array) $failed ) )
			) )
		);
	}
}
