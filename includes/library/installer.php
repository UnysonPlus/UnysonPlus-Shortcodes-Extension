<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Shortcodes Library — catalog fetch + per-shortcode install/uninstall + AJAX.
 *
 * Mirrors the Template Library installer, but a shortcode is CODE: the per-item payload is
 * a zip (slug folder at root) verified against the catalog's sha256 and extracted into the
 * plugin's own shortcodes folder, beside the built-in ones. FW_Shortcodes_Addons records and
 * backs it up, and puts it back after a plugin or extension update. It used to go into the active
 * theme, where a theme update erased it (see upw_sc_lib_move_out_of_theme()).
 */

/* -------------------------------------------------------------------------- *
 * Config
 * -------------------------------------------------------------------------- */

if ( ! defined( 'UPW_SC_LIB_CATALOG_TTL' ) )  { define( 'UPW_SC_LIB_CATALOG_TTL', 12 * HOUR_IN_SECONDS ); }
if ( ! defined( 'UPW_SC_LIB_CATALOG_FAIL_TTL' ) ) { define( 'UPW_SC_LIB_CATALOG_FAIL_TTL', 5 * MINUTE_IN_SECONDS ); }

/** Remote catalog URL (filterable so a dev can point at a local copy for testing). */
function upw_sc_lib_catalog_url() {
	/** Filters the remote shortcode-library catalog URL, letting a developer point at a local copy. */
	return apply_filters(
		'upw_sc_lib_catalog_url',
		// catalog.json stays for older versions, which cannot tell that an element needs an extension.
		'https://raw.githubusercontent.com/UnysonPlus/UnysonPlus-Library/master/shortcodes/catalog-2.json'
	);
}

/** Install target: the plugin's shortcodes folder, beside the built-in ones (FW_Shortcodes_Addons keeps it through updates). */
function upw_sc_lib_install_dir() {
	return FW_Shortcodes_Addons::dir();
}

/* -------------------------------------------------------------------------- *
 * Catalog
 * -------------------------------------------------------------------------- */

/** Bundled fallback catalog shipped beside this installer, so the gallery works offline. */
function upw_sc_lib_bundled_catalog() {
	$file = dirname( __FILE__ ) . '/catalog.json';
	if ( ! is_readable( $file ) ) { return array( 'shortcodes' => array() ); }
	$data = json_decode( (string) file_get_contents( $file ), true );
	return is_array( $data ) ? upw_sc_lib_normalize_catalog( $data ) : array( 'shortcodes' => array() );
}

/** Normalize a raw catalog into { version, base_url, shortcodes:{ slug => {...} } }. */
function upw_sc_lib_normalize_catalog( $raw ) {
	$out = array(
		'version'    => isset( $raw['version'] ) ? (int) $raw['version'] : 1,
		'base_url'   => isset( $raw['base_url'] ) ? esc_url_raw( (string) $raw['base_url'] ) : '',
		'shortcodes' => array(),
	);
	$items = ( isset( $raw['shortcodes'] ) && is_array( $raw['shortcodes'] ) ) ? $raw['shortcodes'] : array();
	foreach ( $items as $key => $it ) {
		if ( ! is_array( $it ) ) { continue; }
		$slug = sanitize_key( isset( $it['slug'] ) ? $it['slug'] : $key );
		if ( '' === $slug ) { continue; }
		$out['shortcodes'][ $slug ] = array(
			'slug'        => $slug,
			'title'       => isset( $it['title'] ) ? (string) $it['title'] : $slug,
			'description' => isset( $it['description'] ) ? (string) $it['description'] : '',
			'category'    => isset( $it['category'] ) && '' !== $it['category'] ? (string) $it['category'] : __( 'Uncategorized', 'fw' ),
			'version'     => isset( $it['version'] ) ? (string) $it['version'] : '1.0.0',
			'min_core'    => isset( $it['min_core'] ) ? (string) $it['min_core'] : '',
			'requires'    => FW_Shortcodes_Addons::clean_needs( isset( $it['requires'] ) ? $it['requires'] : null ),
			'tab'         => isset( $it['tab'] ) ? (string) $it['tab'] : '',
			'bytes'       => isset( $it['bytes'] ) ? (int) $it['bytes'] : 0,
			'author'      => isset( $it['author'] ) ? (string) $it['author'] : '',
			'sample'      => isset( $it['sample'] ) ? esc_url_raw( (string) $it['sample'], array( 'https' ) ) : '',
			'thumb'       => isset( $it['thumb'] ) ? (string) $it['thumb'] : '',
			'icon'        => isset( $it['icon'] ) ? (string) $it['icon'] : '',
			'icon_svg'    => isset( $it['icon_svg'] ) && is_string( $it['icon_svg'] ) && strlen( $it['icon_svg'] ) < 8192 && 0 === strpos( $it['icon_svg'], '<svg' ) ? $it['icon_svg'] : '',
			'payload'     => isset( $it['payload'] ) ? (string) $it['payload'] : '',
			'sha256'      => isset( $it['sha256'] ) ? strtolower( preg_replace( '/[^a-f0-9]/i', '', (string) $it['sha256'] ) ) : '',
		);
	}
	return $out;
}

/** Resolve a catalog-relative path (thumb / payload) against the catalog base_url. */
function upw_sc_lib_resolve_url( $catalog, $rel ) {
	$rel = (string) $rel;
	if ( '' === $rel ) { return ''; }
	if ( preg_match( '#^https?://#i', $rel ) ) { return $rel; }
	$base = isset( $catalog['base_url'] ) ? (string) $catalog['base_url'] : '';
	return $base ? trailingslashit( $base ) . ltrim( $rel, '/' ) : '';
}

/**
 * The gallery catalog: remote fetch (12h transient) with the bundled catalog as fallback.
 * Adds `_catalog_ok` = whether the remote (not just the fallback) was reachable.
 */
function upw_sc_lib_catalog( $force = false ) {
	$key = 'upw_sc_lib_catalog_2';
	if ( ! $force ) {
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) { return $cached; }
	}

	// A forced fetch asks past the CDN's short cache too (a release can land minutes before someone installs it).
	$url  = $force ? add_query_arg( 'fresh', time(), upw_sc_lib_catalog_url() ) : upw_sc_lib_catalog_url();
	$res  = wp_remote_get( $url, array( 'timeout' => 15 ) );
	$ok   = ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res );
	$data = $ok ? json_decode( (string) wp_remote_retrieve_body( $res ), true ) : null;

	if ( is_array( $data ) ) {
		$catalog = upw_sc_lib_normalize_catalog( $data );
		$catalog['_catalog_ok'] = true;
		set_transient( $key, $catalog, UPW_SC_LIB_CATALOG_TTL );
		return $catalog;
	}

	// Remote unreachable / malformed → bundled fallback, cached briefly so we retry soon.
	$catalog = upw_sc_lib_bundled_catalog();
	$catalog['_catalog_ok'] = false;
	set_transient( $key, $catalog, UPW_SC_LIB_CATALOG_FAIL_TTL );
	return $catalog;
}

/* -------------------------------------------------------------------------- *
 * Installed state
 * -------------------------------------------------------------------------- */

/** Was this folder put here by the user (zip upload / GitHub), rather than by the library? */
function upw_sc_lib_is_users_own( $dir ) {
	return is_file( $dir . '/.fw-source' );
}

/** Does the active theme ship a shortcode of its own under this slug? The loader prefers it. */
function upw_sc_lib_in_theme( $slug ) {
	foreach ( FW_Extension_Shortcodes::get_theme_shortcodes_dirs() as $dir ) {
		if ( is_file( $dir . '/' . $slug . '/config.php' ) && ! FW_Extension_Shortcodes::is_moved_out_of_theme( $dir, $slug ) ) {
			return true;
		}
	}
	return false;
}

/** Slugs the library has installed: a folder with its version stamp (the built-in ones have none). */
function upw_sc_lib_installed_slugs() {
	$dir = upw_sc_lib_install_dir();
	if ( ! is_dir( $dir ) ) { return array(); }
	$out = array();
	foreach ( (array) glob( $dir . '/*/.upw-version' ) as $f ) {
		$d = dirname( $f );
		if ( is_file( $d . '/config.php' ) && ! upw_sc_lib_is_users_own( $d ) ) { $out[] = sanitize_key( basename( $d ) ); }
	}
	return $out;
}

/** A built-in shortcode under this slug: one of the plugin's own (no marker), or one an active extension still ships. */
function upw_sc_lib_is_builtin( $slug ) {
	$slug = sanitize_key( $slug );
	$dir  = upw_sc_lib_install_dir() . '/' . $slug;
	if ( is_file( $dir . '/config.php' ) ) { return ! FW_Shortcodes_Addons::is_addon( $dir ); }
	foreach ( fw()->extensions->get_all() as $name => $ext ) {
		if ( 'shortcodes' !== $name && is_file( $ext->get_path( '/shortcodes/' . $slug . '/config.php' ) ) ) { return true; }
	}
	return false;
}

/** What stops an element from working here, in words: its extension is off, missing or too old. '' when nothing does. */
function upw_sc_lib_blocked( $entry ) {
	$unmet = FW_Shortcodes_Addons::unmet( $entry['requires'] );
	if ( ! $unmet ) { return ''; }
	list( $name, $min, $have ) = $unmet;
	$title = fw()->extensions->manager->get_extension_title( $name );
	return '' === $have
		/* translators: %s: extension name */
		? sprintf( __( 'This element needs the %s extension. Turn it on under Unyson+ › Extensions first.', 'fw' ), $title )
		/* translators: 1: extension name, 2: version needed, 3: version on this site */
		: sprintf( __( 'This element needs %1$s %2$s or newer; this site has %3$s. Update it first.', 'fw' ), $title, $min, $have );
}

/**
 * Version stamp — the catalog version an installed copy was last installed/updated from.
 * Kept in a hidden sidecar file inside the slug folder, so the library can compare it against
 * the live catalog version and tell when a newer version is available. Without it the library
 * only knows "present vs not" and can never surface an update.
 */
function upw_sc_lib_version_file( $slug ) {
	return upw_sc_lib_install_dir() . '/' . sanitize_key( $slug ) . '/.upw-version';
}

/** Read the stamped installed version for a slug, or '' when there is no stamp yet. */
function upw_sc_lib_installed_version( $slug ) {
	$file = upw_sc_lib_version_file( $slug );
	return is_file( $file ) ? trim( (string) file_get_contents( $file ) ) : '';
}

/** Write the version stamp for an installed slug (best-effort; a read-only FS just leaves it unstamped). */
function upw_sc_lib_stamp_version( $slug, $version ) {
	$dir = upw_sc_lib_install_dir() . '/' . sanitize_key( $slug );
	if ( ! is_dir( $dir ) ) { return false; }
	return false !== @file_put_contents( $dir . '/.upw-version', (string) $version );
}

/**
 * Merged gallery items, each tagged with state: available | installed | update.
 *
 * `update` = installed, and the stamped version is older than the catalog version. Installed copies
 * with no stamp yet (installed before update-tracking, or installed while offline) adopt the current
 * catalog version as their baseline the first time a trusted remote catalog is seen — so only a
 * FUTURE catalog bump flags them, never a one-off "update everything" burst on upgrade.
 */
function upw_sc_lib_items() {
	$catalog    = upw_sc_lib_catalog();
	$catalog_ok = ! empty( $catalog['_catalog_ok'] );
	$installed  = upw_sc_lib_installed_slugs();
	$items      = array();
	foreach ( $catalog['shortcodes'] as $slug => $it ) {
		if ( upw_sc_lib_is_builtin( $slug ) ) { continue; } // still part of an extension here: nothing to download
		$state             = 'available';
		$installed_version = '';
		if ( in_array( $slug, $installed, true ) ) {
			$installed_version = upw_sc_lib_installed_version( $slug );
			if ( '' === $installed_version ) {
				// No baseline yet: adopt the current catalog version (only from a trusted remote catalog).
				if ( $catalog_ok ) { upw_sc_lib_stamp_version( $slug, $it['version'] ); }
				$installed_version = $it['version'];
				$state             = 'installed';
			} else {
				$state = version_compare( $installed_version, $it['version'], '<' ) ? 'update' : 'installed';
			}
		}
		// The theme has its own: it would win over a download, so don't offer one.
		$it['in_theme'] = ! in_array( $slug, $installed, true ) && upw_sc_lib_in_theme( $slug );
		if ( $it['in_theme'] ) { $state = 'installed'; }
		$it['state']             = $state;
		$it['installed_version'] = $installed_version;
		$it['thumb_url']         = upw_sc_lib_resolve_url( $catalog, $it['thumb'] );
		// Only ever used as an <img> source, where an SVG cannot run anything.
		$it['icon_url']          = '' !== $it['icon_svg'] ? 'data:image/svg+xml;base64,' . base64_encode( $it['icon_svg'] ) : upw_sc_lib_resolve_url( $catalog, $it['icon'] );
		$it['blocked']           = upw_sc_lib_blocked( $it );
		$it['size']              = $it['bytes'] > 1048576 ? size_format( $it['bytes'], 1 ) : '';
		unset( $it['payload'], $it['sha256'], $it['icon'], $it['icon_svg'], $it['bytes'], $it['requires'] ); // not needed client-side
		$items[] = $it;
	}
	usort( $items, function ( $a, $b ) { return strcasecmp( $a['title'], $b['title'] ); } );
	return $items;
}

/** Count of installed shortcodes with a newer version available (for the header badge). */
function upw_sc_lib_updates_count() {
	$n = 0;
	foreach ( upw_sc_lib_items() as $it ) { if ( 'update' === $it['state'] ) { $n++; } }
	return $n;
}

/* -------------------------------------------------------------------------- *
 * Install / uninstall
 * -------------------------------------------------------------------------- */

/**
 * Download + install ONE shortcode by slug: fetch its zip, verify sha256, extract into the
 * install dir (atomic). Returns true or WP_Error.
 */
function upw_sc_lib_install( $slug ) {
	$slug    = sanitize_key( $slug );
	$catalog = upw_sc_lib_catalog();
	if ( '' === $slug || ! isset( $catalog['shortcodes'][ $slug ] ) ) {
		return new WP_Error( 'unknown', __( 'Unknown shortcode.', 'fw' ) );
	}
	if ( upw_sc_lib_is_users_own( upw_sc_lib_install_dir() . '/' . $slug ) ) {
		return new WP_Error( 'own', __( 'You uploaded your own version of this shortcode. Delete it first to use the library version.', 'fw' ) );
	}
	if ( upw_sc_lib_is_builtin( $slug ) ) {
		return new WP_Error( 'builtin', __( 'This element is already built into Unyson+.', 'fw' ) );
	}
	if ( ! wp_is_writable( upw_sc_lib_install_dir() ) ) {
		return new WP_Error( 'not_writable', __( 'The plugin folder cannot be written to, so the shortcode cannot be installed.', 'fw' ) );
	}
	$entry = $catalog['shortcodes'][ $slug ];

	// The elements it is built on come first (Passes on a Strap moves by the Hanging Badge's script).
	foreach ( $entry['requires']['shortcodes'] as $first ) {
		if ( $first === $slug || is_file( upw_sc_lib_install_dir() . '/' . $first . '/config.php' ) || upw_sc_lib_is_builtin( $first ) ) { continue; }
		$r = upw_sc_lib_install( $first );
		if ( is_wp_error( $r ) ) { return $r; }
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';

	// Integrity: the payload must match the catalog's sha256 (when present). Just after a release the stored catalog
	// and the zip host's cache can disagree for a few minutes, so a mismatch fetches the catalog afresh and tries once
	// more. The zip address carries its checksum, so a new zip never comes from an old cached copy.
	$tmp = '';
	for ( $try = 0; $try < 2; $try++ ) {
		if ( $try ) {
			$catalog = upw_sc_lib_catalog( true );
			if ( empty( $catalog['shortcodes'][ $slug ] ) ) { return new WP_Error( 'unknown', __( 'Unknown shortcode.', 'fw' ) ); }
			$entry = $catalog['shortcodes'][ $slug ];
		}
		$url = upw_sc_lib_resolve_url( $catalog, $entry['payload'] );
		if ( '' === $url ) { return new WP_Error( 'no_payload', __( 'No download available for this shortcode.', 'fw' ) ); }
		if ( '' !== $entry['sha256'] ) { $url = add_query_arg( 'v', substr( $entry['sha256'], 0, 12 ), $url ); }

		$tmp = download_url( $url, 60 );
		if ( is_wp_error( $tmp ) ) { return $tmp; }
		if ( '' === $entry['sha256'] || strtolower( (string) hash_file( 'sha256', $tmp ) ) === $entry['sha256'] ) { break; }
		@unlink( $tmp );
		$tmp = '';
	}
	if ( '' === $tmp ) {
		return new WP_Error( 'checksum', __( 'Download failed an integrity check (checksum mismatch).', 'fw' ) );
	}

	// Extract into a staging dir; the zip carries `<slug>/` at its root.
	WP_Filesystem();
	$staging = trailingslashit( get_temp_dir() ) . 'upw-sclib-' . wp_generate_password( 8, false );
	$unzip   = unzip_file( $tmp, $staging );
	@unlink( $tmp );
	if ( is_wp_error( $unzip ) ) { $GLOBALS['wp_filesystem']->delete( $staging, true ); return $unzip; }

	$src = $staging . '/' . $slug;
	if ( ! is_dir( $src ) || ! is_file( $src . '/config.php' ) ) {
		$GLOBALS['wp_filesystem']->delete( $staging, true );
		return new WP_Error( 'bad_payload', __( 'The downloaded package is not a valid shortcode.', 'fw' ) );
	}

	$install_dir = upw_sc_lib_install_dir();
	if ( ! wp_mkdir_p( $install_dir ) ) {
		$GLOBALS['wp_filesystem']->delete( $staging, true );
		return new WP_Error( 'mkdir', __( 'Could not create the shortcodes folder.', 'fw' ) );
	}
	$dest = $install_dir . '/' . $slug;
	if ( is_dir( $dest ) ) { $GLOBALS['wp_filesystem']->delete( $dest, true ); } // replace on update

	$moved = $GLOBALS['wp_filesystem']->move( $src, $dest, true );
	if ( ! $moved ) {
		// move() can fail across volumes — fall back to a recursive copy.
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$copied = copy_dir( $src, $dest );
		if ( is_wp_error( $copied ) ) { $GLOBALS['wp_filesystem']->delete( $staging, true ); return $copied; }
	}
	$GLOBALS['wp_filesystem']->delete( $staging, true );
	// Record the version we just installed, so the library can detect a future update; the stamp
	// also marks the folder as an add-on, which is then recorded and backed up.
	upw_sc_lib_stamp_version( $slug, isset( $entry['version'] ) ? $entry['version'] : '' );
	FW_Shortcodes_Addons::register( $slug );
	return true;
}

/** Remove ONE installed shortcode's folder (guarded to the install dir + a catalog slug). */
function upw_sc_lib_uninstall( $slug ) {
	$slug = sanitize_key( $slug );
	$catalog = upw_sc_lib_catalog();
	// Only what the library offers: a theme's own shortcodes live in the same folder.
	if ( '' === $slug || ! isset( $catalog['shortcodes'][ $slug ] ) ) {
		return new WP_Error( 'unknown', __( 'Unknown shortcode.', 'fw' ) );
	}
	$dir = upw_sc_lib_install_dir() . '/' . $slug;
	if ( ! is_dir( $dir ) && upw_sc_lib_in_theme( $slug ) ) {
		return new WP_Error( 'theme', __( 'This shortcode is part of your theme, so it cannot be deleted here.', 'fw' ) );
	}
	if ( ! is_dir( $dir ) ) { return true; } // already gone
	if ( upw_sc_lib_is_users_own( $dir ) ) {
		return new WP_Error( 'own', __( 'You uploaded this shortcode yourself. Delete it on the Shortcodes page.', 'fw' ) );
	}
	if ( ! is_file( $dir . '/.upw-version' ) ) {
		return new WP_Error( 'builtin', __( 'This element is built into Unyson+, so it cannot be deleted.', 'fw' ) );
	}
	foreach ( upw_sc_lib_installed_slugs() as $other ) {
		if ( $other !== $slug && isset( $catalog['shortcodes'][ $other ] ) && in_array( $slug, $catalog['shortcodes'][ $other ]['requires']['shortcodes'], true ) ) {
			/* translators: %s: element name */
			return new WP_Error( 'needed', sprintf( __( '%s is built on this element. Delete that one first.', 'fw' ), $catalog['shortcodes'][ $other ]['title'] ) );
		}
	}
	// Safety: never delete outside the install dir.
	$real_base = wp_normalize_path( realpath( upw_sc_lib_install_dir() ) );
	$real_dir  = wp_normalize_path( realpath( $dir ) );
	if ( '' === $real_base || 0 !== strpos( $real_dir, $real_base . '/' ) ) {
		return new WP_Error( 'path', __( 'Refused to remove a folder outside the shortcodes directory.', 'fw' ) );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	WP_Filesystem();
	$GLOBALS['wp_filesystem']->delete( $dir, true );
	if ( is_dir( $dir ) ) { return new WP_Error( 'delete', __( 'Could not remove the shortcode folder.', 'fw' ) ); }
	FW_Shortcodes_Addons::forget( $slug );
	return true;
}

/**
 * The elements in a list of shortcode tags that this site does not have and the Library does.
 * Extensions that are off do not count against them: whoever asks (an import) may be turning them on.
 *
 * @param string[] $tags
 * @return array slug => array( title, size )
 */
function upw_sc_lib_missing( $tags ) {
	$out     = array();
	$sc      = fw_ext( 'shortcodes' );
	$catalog = null;
	foreach ( array_unique( $tags ) as $tag ) {
		$slug = str_replace( '_', '-', sanitize_key( $tag ) );
		if ( '' === $slug || $sc->get_shortcode( str_replace( '-', '_', $slug ) ) || is_file( upw_sc_lib_install_dir() . '/' . $slug . '/config.php' ) ) { continue; }
		$catalog = null === $catalog ? upw_sc_lib_catalog() : $catalog;
		if ( isset( $catalog['shortcodes'][ $slug ] ) && ! upw_sc_lib_is_builtin( $slug ) ) {
			$out[ $slug ] = array( 'title' => $catalog['shortcodes'][ $slug ]['title'], 'size' => size_format( $catalog['shortcodes'][ $slug ]['bytes'] ) );
		}
	}
	return $out;
}

/* -------------------------------------------------------------------------- *
 * Move out of the theme
 * -------------------------------------------------------------------------- */

/** Copy a folder with plain PHP (cron has no filesystem credentials). */
function upw_sc_lib_copy_dir( $from, $to ) {
	return FW_Shortcodes_Addons::copy_dir( $from, $to );
}

/** Delete a folder with plain PHP (only ever a half-made copy of our own). */
function upw_sc_lib_remove_dir( $dir ) {
	FW_Shortcodes_Addons::remove_dir( $dir );
}

/**
 * Once per theme: copy the library shortcodes that were installed INTO the theme over to the
 * install dir, and remember which, so the loader ignores the theme's copies from then on
 * (FW_Extension_Shortcodes::is_moved_out_of_theme()). A copy that fails is left to load from
 * the theme and tried again next time. The theme's files are never deleted: on a network
 * another site may still be using them.
 */
function upw_sc_lib_move_out_of_theme() {
	$moved = get_option( FW_Extension_Shortcodes::MOVED_OPTION, array() );
	$moved = is_array( $moved ) ? $moved : array();
	$todo  = array_diff_key( FW_Extension_Shortcodes::get_theme_shortcodes_dirs(), $moved );
	if ( ! $todo ) { return; }

	$install_dir = upw_sc_lib_install_dir();
	if ( ! wp_is_writable( $install_dir ) ) { return; } // keeps loading from the theme; tried again later
	$was         = $moved;
	foreach ( $todo as $theme => $dir ) {
		$folders = is_dir( $dir ) ? (array) glob( $dir . '/*', GLOB_ONLYDIR ) : array();
		$folders = array_filter( $folders, function ( $d ) { return is_file( $d . '/config.php' ); } );
		$slugs   = array();
		$done    = true;

		if ( $folders ) {
			// A library shortcode carries a version stamp, or failing that a name in the catalog.
			$catalog = upw_sc_lib_catalog();
			$done    = ! empty( $catalog['_catalog_ok'] );
		}
		foreach ( $folders as $from ) {
			$slug = basename( $from );
			if ( ! is_file( $from . '/.upw-version' ) && ! isset( $catalog['shortcodes'][ $slug ] ) ) { continue; }

			$to = $install_dir . '/' . $slug;
			if ( is_file( $to . '/config.php' ) ) {
				// Already copied, or a built-in / an upload of that name (which already won).
				if ( is_file( $to . '/.upw-version' ) ) { $slugs[] = $slug; }
				continue;
			}
			$tmp = $install_dir . '/.' . $slug . '-' . wp_generate_password( 6, false );
			if ( upw_sc_lib_copy_dir( $from, $tmp ) ) {
				// The stamp marks it as a Library add-on; an unstamped copy takes the catalog version.
				if ( ! is_file( $tmp . '/.upw-version' ) ) {
					@file_put_contents( $tmp . '/.upw-version', isset( $catalog['shortcodes'][ $slug ]['version'] ) ? $catalog['shortcodes'][ $slug ]['version'] : '' );
				}
				@unlink( $tmp . '/.fw-source' );
			}
			if ( is_dir( $tmp ) && @rename( $tmp, $to ) ) {
				FW_Shortcodes_Addons::register( $slug );
				$slugs[] = $slug;
			} else {
				upw_sc_lib_remove_dir( $tmp );
				$done = false;
			}
		}
		if ( $done ) { $moved[ $theme ] = $slugs; }
	}
	if ( $moved !== $was ) { update_option( FW_Extension_Shortcodes::MOVED_OPTION, $moved, true ); }
}
// Late on init, so it also runs in the cron request that auto-updates themes.
add_action( 'init', function () {
	if ( ! wp_doing_ajax() ) { upw_sc_lib_move_out_of_theme(); }
}, 99 );

/* -------------------------------------------------------------------------- *
 * AJAX + payload
 * -------------------------------------------------------------------------- */

/** Data localized to the gallery JS. */
function upw_sc_lib_installer_payload() {
	$catalog = upw_sc_lib_catalog();
	return array(
		'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
		'nonce'     => wp_create_nonce( 'upw_sc_lib_manage' ),
		'items'     => upw_sc_lib_items(),
		'installed' => upw_sc_lib_installed_slugs(),
		'updates'   => upw_sc_lib_updates_count(),
		'catalogOk' => ! empty( $catalog['_catalog_ok'] ),
		'i18n'      => array(
			'install'     => __( 'Install', 'fw' ),
			'installing'  => __( 'Installing…', 'fw' ),
			'installed'   => __( 'Installed', 'fw' ),
			'update'      => __( 'Update', 'fw' ),
			'updating'    => __( 'Updating…', 'fw' ),
			'updateReady' => __( 'Update available', 'fw' ),
			'updatedMsg'  => __( 'Updated! Reload the Page Builder to use the new version.', 'fw' ),
			'remove'      => __( 'Delete', 'fw' ),
			'removing'    => __( 'Deleting…', 'fw' ),
			'confirmDelete' => __( 'Delete this shortcode? This removes its files from your site, and it stops showing on any page that uses it. You can install it again later.', 'fw' ),
			'failed'      => __( 'Something went wrong. Please try again.', 'fw' ),
			'offline'     => __( 'Showing the built-in list — the online catalog is unreachable right now.', 'fw' ),
			'reload'      => __( 'Installed! Reload the Page Builder to use it.', 'fw' ),
			'allCats'     => __( 'All categories', 'fw' ),
			/* translators: %s is the new version, e.g. 2.0.2. */
			'newVersion'  => __( 'v%s available', 'fw' ),
		),
	);
}

add_action( 'wp_ajax_upw_sc_lib_manage', 'upw_sc_lib_ajax_manage' );
/** AJAX handler to install, uninstall, or refresh shortcode-library items, returning the updated item/installed lists. */
function upw_sc_lib_ajax_manage() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => __( 'Not allowed.', 'fw' ) ), 403 ); }
	check_ajax_referer( 'upw_sc_lib_manage', 'nonce' );

	$action = isset( $_POST['sc_action'] ) ? sanitize_key( wp_unslash( $_POST['sc_action'] ) ) : '';
	$slug   = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';

	if ( 'install' === $action || 'update' === $action ) {
		// An update re-installs: the installer replaces the folder and re-stamps the new version.
		$catalog = upw_sc_lib_catalog();
		$blocked = isset( $catalog['shortcodes'][ $slug ] ) ? upw_sc_lib_blocked( $catalog['shortcodes'][ $slug ] ) : '';
		$r       = '' !== $blocked ? new WP_Error( 'blocked', $blocked ) : upw_sc_lib_install( $slug );
	} elseif ( 'uninstall' === $action ) {
		$used = ( ! empty( $_POST['only_unused'] ) && function_exists( 'upw_sc_picker_used_tags_site' ) ) ? upw_sc_picker_used_tags_site() : array();
		$r    = isset( $used[ str_replace( '-', '_', $slug ) ] )
			? new WP_Error( 'in_use', __( 'A page on your site uses this element, so it was not deleted.', 'fw' ) )
			: upw_sc_lib_uninstall( $slug );
	} elseif ( 'refresh' === $action ) {
		upw_sc_lib_catalog( true );
		$r = true;
	} else {
		wp_send_json_error( array( 'message' => __( 'Unknown action.', 'fw' ) ), 400 );
	}

	if ( is_wp_error( $r ) ) { wp_send_json_error( array( 'message' => $r->get_error_message() ) ); }

	$catalog = upw_sc_lib_catalog();
	wp_send_json_success( array(
		'items'     => upw_sc_lib_items(),
		'installed' => upw_sc_lib_installed_slugs(),
		'updates'   => upw_sc_lib_updates_count(),
		'catalogOk' => ! empty( $catalog['_catalog_ok'] ),
	) );
}
