<?php if ( ! defined( 'FW' ) ) { die( 'Forbidden' ); }

/**
 * Extra shortcodes ("add-ons"): the ones downloaded from the Shortcodes Library or uploaded on the
 * Shortcodes page. They live beside the built-in ones, in the plugin's own
 * framework/extensions/shortcodes/shortcodes/<folder>/, so every shortcode is in one place and no
 * shortcode PHP sits in uploads.
 *
 * Updating the plugin or the Shortcodes extension replaces that folder, so each add-on is:
 *   - marked:   .upw-version (from the Library) or .fw-source (uploaded) inside its folder; a folder
 *               without either is a built-in and is never touched here;
 *   - recorded: in the upw_sc_addons option (folder => source + version);
 *   - backed up: as a zip in uploads/unysonplus/shortcode-backups/ (a zip is never run by the web
 *               server, and the folder refuses web access where the server reads .htaccess).
 * On every request, just before the shortcodes load, reconcile() checks each recorded add-on is still
 * there and puts back any that an update removed, from its backup; a Library add-on with no usable
 * backup is downloaded again from the catalog (admin requests only). It covers updates through
 * WordPress and files replaced by FTP or a deploy alike.
 */
class FW_Shortcodes_Addons {

	/** folder => array( 'source' => library|zip|github|uploaded, 'version' => string ) */
	const OPTION = 'upw_sc_addons';

	/** Folders that could not be put back, for the admin notice. */
	const FAILED = 'upw_sc_addons_failed';

	/** Set once the add-ons that were in uploads (and in themes) have been moved here. */
	const MIGRATED = 'upw_sc_addons_migrated';

	/** Where every shortcode lives, built-in and add-on. */
	public static function dir() {
		return wp_normalize_path( dirname( dirname( __FILE__ ) ) . '/shortcodes' );
	}

	/** Where add-ons were kept before (uploads). Still loaded while anything is left in it. */
	public static function legacy_dir() {
		if ( ! function_exists( 'fw_upw_uploads_dir' ) ) { return null; }
		$up = wp_upload_dir();
		if ( ! empty( $up['error'] ) ) { return null; }
		return fw_upw_uploads_dir( 'shortcodes' );
	}

	/** An add-on carries a marker; a built-in shortcode never does. */
	public static function is_addon( $path ) {
		return is_file( $path . '/.upw-version' ) || is_file( $path . '/.fw-source' );
	}

	/** 'library', or the uploader's marker (zip / github / uploaded). */
	public static function source_of( $path ) {
		if ( is_file( $path . '/.fw-source' ) ) {
			$m = trim( (string) @file_get_contents( $path . '/.fw-source' ) );
			if ( in_array( $m, array( 'zip', 'github', 'uploaded' ), true ) ) { return $m; }
			return 'uploaded';
		}
		return 'library';
	}

	public static function all() {
		$list = get_option( self::OPTION, array() );
		return is_array( $list ) ? $list : array();
	}

	/** Valid shortcode folder name (also blocks any path tricks). */
	private static function clean( $folder ) {
		$folder = strtolower( (string) $folder );
		return preg_match( '/^[a-z0-9][a-z0-9_-]*$/', $folder ) ? $folder : '';
	}

	/* ------------------------------------------------------------------ *
	 * What an add-on needs (its library.json)
	 * ------------------------------------------------------------------ */

	/**
	 * A "requires" value as array( 'extensions' => array( name => lowest version ), 'shortcodes' => folders ).
	 */
	public static function clean_needs( $raw ) {
		$out = array( 'extensions' => array(), 'shortcodes' => array() );
		foreach ( is_array( $raw ) && isset( $raw['extensions'] ) && is_array( $raw['extensions'] ) ? $raw['extensions'] : array() as $name => $min ) {
			$out['extensions'][ sanitize_key( $name ) ] = preg_replace( '/[^0-9.]/', '', (string) $min );
		}
		foreach ( is_array( $raw ) && isset( $raw['shortcodes'] ) && is_array( $raw['shortcodes'] ) ? $raw['shortcodes'] : array() as $folder ) {
			$out['shortcodes'][] = sanitize_key( $folder );
		}
		return $out;
	}

	private static function read_needs( $path ) {
		$json = is_file( $path . '/library.json' ) ? json_decode( (string) @file_get_contents( $path . '/library.json' ), true ) : null;
		return self::clean_needs( is_array( $json ) && isset( $json['requires'] ) ? $json['requires'] : null );
	}

	/**
	 * The first extension in $needs that is not ready here: array( name, lowest version, version here or '' when off ).
	 *
	 * @return array|null null when every one is on and new enough
	 */
	public static function unmet( $needs ) {
		$on = fw()->extensions->get_all();
		foreach ( $needs['extensions'] as $name => $min ) {
			$have = isset( $on[ $name ] ) ? (string) $on[ $name ]->manifest->get_version() : '';
			if ( '' === $have || ( '' !== $min && version_compare( $have, $min, '<' ) ) ) { return array( $name, $min, $have ); }
		}
		return null;
	}

	/**
	 * May this folder's shortcode load now? One that belongs to an extension waits while that extension is
	 * off, exactly as when it was part of it. An extension too old for it still holds its own copy.
	 */
	public static function ready( $path ) {
		return null === self::unmet( self::needs( $path ) );
	}

	/** What the add-on in this folder needs, as clean_needs() gives it. */
	public static function needs( $path ) {
		$list   = self::all();
		$folder = basename( $path );
		return isset( $list[ $folder ]['needs'] ) ? $list[ $folder ]['needs'] : self::read_needs( $path );
	}

	/* ------------------------------------------------------------------ *
	 * Record + backup
	 * ------------------------------------------------------------------ */

	/** Record an add-on that is in place, and (re)make its backup. */
	public static function register( $folder ) {
		$folder = self::clean( $folder );
		$path   = self::dir() . '/' . $folder;
		if ( '' === $folder || ! is_file( $path . '/config.php' ) || ! self::is_addon( $path ) ) { return false; }

		$list            = self::all();
		$list[ $folder ] = array(
			'source'  => self::source_of( $path ),
			'version' => is_file( $path . '/.upw-version' ) ? trim( (string) @file_get_contents( $path . '/.upw-version' ) ) : '',
			'needs'   => self::read_needs( $path ),
		);
		update_option( self::OPTION, $list, true );
		self::clear_failed( $folder );

		return self::backup( $folder );
	}

	/** Stop tracking an add-on (it was deleted, or a built-in of that name replaced it). */
	public static function forget( $folder ) {
		$folder = self::clean( $folder );
		if ( '' === $folder ) { return; }
		$list = self::all();
		if ( isset( $list[ $folder ] ) ) {
			unset( $list[ $folder ] );
			update_option( self::OPTION, $list, true );
		}
		$zip = self::backup_file( $folder );
		if ( $zip && is_file( $zip ) ) { @unlink( $zip ); }
		self::clear_failed( $folder );
	}

	/** The backups folder, made on first use with a guard against web access. Shared with the design packs. */
	public static function backup_dir() {
		if ( ! function_exists( 'fw_upw_uploads_dir' ) ) { return ''; }
		$up = wp_upload_dir();
		if ( ! empty( $up['error'] ) ) { return ''; }
		$d   = fw_upw_uploads_dir( 'shortcode-backups' );
		$dir = $d['path'];
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) { return ''; }
		if ( ! is_file( $dir . '/.htaccess' ) ) {
			@file_put_contents( $dir . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" );
		}
		if ( ! is_file( $dir . '/index.html' ) ) { @file_put_contents( $dir . '/index.html', '' ); }
		return $dir;
	}

	/** A name nobody can guess, so a server that ignores .htaccess still doesn't hand it out. */
	private static function backup_file( $folder ) {
		$dir = self::backup_dir();
		return $dir ? $dir . '/' . $folder . '-' . substr( wp_hash( 'upw_sc_addon|' . $folder ), 0, 12 ) . '.zip' : '';
	}

	/** Zip the add-on's folder into its backup (written to a temporary name, then swapped in). */
	public static function backup( $folder ) {
		$folder = self::clean( $folder );
		$zip    = '' === $folder ? '' : self::backup_file( $folder );
		return $zip ? self::zip_tree( self::dir() . '/' . $folder, $folder, $zip ) : false;
	}

	/**
	 * Put an add-on back from its backup: extract into a hidden folder beside it, then rename it into
	 * place, so a half-written copy never loads. Plain PHP, so it also works on a front-end request.
	 */
	public static function restore( $folder ) {
		$folder = self::clean( $folder );
		$zip    = '' === $folder ? '' : self::backup_file( $folder );
		return $zip ? self::unzip_tree( $zip, $folder, self::dir(), 'config.php' ) : false;
	}

	/**
	 * Zip the folder $src into $zip, every entry under "$prefix/". Written to a temporary name first,
	 * then swapped in, so a failed run never leaves a broken backup. Shared with the design packs.
	 */
	public static function zip_tree( $src, $prefix, $zip ) {
		if ( ! $zip || ! is_dir( $src ) ) { return false; }

		$files = array();
		$it    = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $src, FilesystemIterator::SKIP_DOTS ) );
		foreach ( $it as $file ) {
			if ( $file->isFile() ) {
				$abs           = wp_normalize_path( $file->getPathname() );
				$files[ $abs ] = $prefix . '/' . ltrim( substr( $abs, strlen( wp_normalize_path( $src ) ) ), '/' );
			}
		}
		if ( ! $files ) { return false; }

		$tmp = $zip . '.tmp';
		@unlink( $tmp );
		if ( class_exists( 'ZipArchive' ) ) {
			$z = new ZipArchive();
			if ( true !== $z->open( $tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) { return false; }
			foreach ( $files as $abs => $rel ) { $z->addFile( $abs, $rel ); }
			if ( ! $z->close() ) { @unlink( $tmp ); return false; }
		} else {
			require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
			$z  = new PclZip( $tmp );
			$ok = $z->create( array_keys( $files ), PCLZIP_OPT_REMOVE_PATH, wp_normalize_path( $src ), PCLZIP_OPT_ADD_PATH, $prefix );
			if ( ! $ok ) { @unlink( $tmp ); return false; }
		}
		@unlink( $zip );
		return @rename( $tmp, $zip );
	}

	/**
	 * Extract $zip (entries under "$prefix/") into $parent/$prefix: into a hidden folder first, then
	 * renamed into place. Refuses entries outside "$prefix/" and a copy without $must_have.
	 */
	public static function unzip_tree( $zip, $prefix, $parent, $must_have ) {
		$dest = $parent . '/' . $prefix;
		if ( ! is_file( $zip ) || is_dir( $dest ) ) { return false; }
		if ( ! is_dir( $parent ) && ! wp_mkdir_p( $parent ) ) { return false; }
		if ( ! wp_is_writable( $parent ) ) { return false; }

		$stage = $parent . '/.restore-' . $prefix . '-' . wp_generate_password( 6, false, false );
		if ( ! wp_mkdir_p( $stage ) ) { return false; }

		$ok = false;
		if ( class_exists( 'ZipArchive' ) ) {
			$z = new ZipArchive();
			if ( true === $z->open( $zip ) ) {
				$ok = true;
				for ( $i = 0; $i < $z->numFiles; $i++ ) {
					$name = wp_normalize_path( (string) $z->getNameIndex( $i ) );
					// Only files under <prefix>/, never a path that climbs out.
					if ( 0 !== strpos( $name, $prefix . '/' ) || false !== strpos( $name, '..' ) ) { $ok = false; break; }
				}
				$ok = $ok && $z->extractTo( $stage );
				$z->close();
			}
		} else {
			require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
			$z    = new PclZip( $zip );
			$list = $z->listContent();
			$ok   = is_array( $list );
			foreach ( (array) $list as $entry ) {
				$name = wp_normalize_path( $entry['filename'] );
				if ( 0 !== strpos( $name, $prefix . '/' ) || false !== strpos( $name, '..' ) ) { $ok = false; break; }
			}
			$ok = $ok && 0 !== $z->extract( PCLZIP_OPT_PATH, $stage );
		}

		$ok = $ok && is_file( $stage . '/' . $prefix . '/' . $must_have ) && @rename( $stage . '/' . $prefix, $dest );
		self::remove_dir( $stage );
		return $ok;
	}

	/* ------------------------------------------------------------------ *
	 * Reconcile (every request) + migration (once)
	 * ------------------------------------------------------------------ */

	/**
	 * Put back every recorded add-on an update removed. Cheap when nothing is missing: one stored
	 * option and one file check per add-on.
	 */
	public static function reconcile() {
		$list = self::all();
		if ( ! $list ) { return; }

		$failed = array();
		foreach ( $list as $folder => $info ) {
			$path = self::dir() . '/' . $folder;
			if ( is_file( $path . '/config.php' ) ) {
				// A built-in of the same name arrived with an update: it wins, and the add-on retires.
				if ( ! self::is_addon( $path ) ) { self::forget( $folder ); }
				continue;
			}
			if ( is_dir( $path ) ) { self::remove_dir( $path ); } // a half-removed folder from an interrupted update
			if ( ! self::restore( $folder ) ) { $failed[] = $folder; }
		}

		// Last resort for a Library add-on with no usable backup: download it again (admin only,
		// where the Library installer is loaded and a slow request is acceptable).
		if ( $failed && is_admin() && function_exists( 'upw_sc_lib_install' ) ) {
			foreach ( $failed as $k => $folder ) {
				if ( isset( $list[ $folder ]['source'] ) && 'library' === $list[ $folder ]['source'] && true === upw_sc_lib_install( $folder ) ) {
					unset( $failed[ $k ] );
				}
			}
		}

		$was = get_option( self::FAILED, array() );
		$now = array_values( $failed );
		if ( $now !== $was ) { update_option( self::FAILED, $now, false ); }
	}

	private static function clear_failed( $folder ) {
		$was = get_option( self::FAILED, array() );
		if ( is_array( $was ) && in_array( $folder, $was, true ) ) {
			update_option( self::FAILED, array_values( array_diff( $was, array( $folder ) ) ), false );
		}
	}

	/**
	 * Once: move the add-ons kept in uploads into the plugin, and record any marked add-on already in
	 * the plugin folder (put there by an older installer or by hand). A folder that cannot be moved
	 * stays in uploads, still loads from there, and is tried again on the next admin request.
	 */
	public static function migrate() {
		if ( get_option( self::MIGRATED ) ) { return; }
		$done = true;

		if ( wp_is_writable( self::dir() ) ) {
			$legacy = self::legacy_dir();
			$from   = $legacy ? $legacy['path'] : '';
			foreach ( $from && is_dir( $from ) ? (array) glob( $from . '/*', GLOB_ONLYDIR ) : array() as $src ) {
				$folder = self::clean( basename( $src ) );
				if ( '' === $folder || ! is_file( $src . '/config.php' ) ) { continue; }
				$dest = self::dir() . '/' . $folder;

				if ( is_file( $dest . '/config.php' ) ) {
					// Already moved (a copy remains), or a built-in of that name, which always won.
					if ( self::is_addon( $dest ) ) { self::register( $folder ); self::remove_dir( $src ); }
					continue;
				}
				$tmp = self::dir() . '/.move-' . $folder . '-' . wp_generate_password( 6, false, false );
				if ( self::copy_dir( $src, $tmp ) ) {
					if ( ! self::is_addon( $tmp ) ) { @file_put_contents( $tmp . '/.fw-source', 'uploaded' ); }
					if ( @rename( $tmp, $dest ) ) {
						self::register( $folder );
						self::remove_dir( $src );
						continue;
					}
				}
				self::remove_dir( $tmp );
				$done = false;
			}
		} else {
			$done = false;
		}

		foreach ( (array) glob( self::dir() . '/*', GLOB_ONLYDIR ) as $path ) {
			$folder = basename( $path );
			if ( self::is_addon( $path ) && ! isset( self::all()[ $folder ] ) ) { self::register( $folder ); }
		}

		if ( $done ) { update_option( self::MIGRATED, 1, true ); }
	}

	/* ------------------------------------------------------------------ *
	 * Plain-PHP file helpers (no filesystem credentials needed)
	 * ------------------------------------------------------------------ */

	public static function copy_dir( $from, $to ) {
		if ( ! wp_mkdir_p( $to ) ) { return false; }
		foreach ( (array) scandir( $from ) as $name ) {
			if ( '.' === $name || '..' === $name ) { continue; }
			$ok = is_dir( "$from/$name" ) ? self::copy_dir( "$from/$name", "$to/$name" ) : @copy( "$from/$name", "$to/$name" );
			if ( ! $ok ) { return false; }
		}
		return true;
	}

	public static function remove_dir( $dir ) {
		if ( ! $dir || ! is_dir( $dir ) ) { return; }
		foreach ( (array) scandir( $dir ) as $name ) {
			if ( '.' === $name || '..' === $name ) { continue; }
			is_dir( "$dir/$name" ) ? self::remove_dir( "$dir/$name" ) : @unlink( "$dir/$name" );
		}
		@rmdir( $dir );
	}

	/* ------------------------------------------------------------------ *
	 * Hooks
	 * ------------------------------------------------------------------ */

	public static function hooks() {
		// reconcile() also runs at the start of FW_Extension_Shortcodes::load_shortcodes(),
		// before any shortcode loads.
		add_action( 'init', function () {
			if ( ! get_option( FW_Shortcodes_Addons::MIGRATED ) && ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) && ! wp_doing_ajax() ) {
				FW_Shortcodes_Addons::migrate();
			}
		}, 2 );
		// In the update request itself, so the site is whole again before the next visitor.
		add_action( 'upgrader_process_complete', array( __CLASS__, 'reconcile' ), 99 );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	public static function notice() {
		$failed = get_option( self::FAILED, array() );
		if ( ! $failed || ! current_user_can( 'manage_options' ) ) { return; }
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( sprintf(
				/* translators: %s: list of shortcode folder names */
				__( 'Unyson+ could not put back these shortcodes after an update: %s. Pages that use them show the raw shortcode until they are back. Make sure the plugin folder can be written to, or install them again from Unyson+ › Shortcodes.', 'fw' ),
				implode( ', ', array_map( 'sanitize_key', (array) $failed ) )
			) )
		);
	}
}
