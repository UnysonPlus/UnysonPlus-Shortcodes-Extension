<?php if (!defined('FW')) die('Forbidden');

/**
 * @internal
 */
class _FW_Shortcodes_Loader
{
	/** @var FW_Shortcode[] $shortcodes */
	private static $shortcodes = array();

	private static $disabled_shortcodes = array();

	private static $extension_shortcodes = array();

	public static function load($data)
	{
		if (
			isset($data['disabled_shortcodes']) &&
			is_array($data['disabled_shortcodes'])
		) {
			self::$disabled_shortcodes = array_fill_keys($data['disabled_shortcodes'], true);
		}

		self::load_core_shortcodes();
		self::load_extensions_shortcodes();
		return self::$shortcodes;
	}

	// Core shortcodes are those located in the shortcodes extension
	private static function load_core_shortcodes()
	{
		$shortcode_extension = fw_ext('shortcodes');
		self::load_extension_shortcodes($shortcode_extension);

		/**
		 * Extra shortcodes (uploaded, or from the Library) now install into the plugin's own
		 * shortcodes folder and load with the built-in ones above. Any still in their old
		 * uploads folder (not moved yet, e.g. a read-only plugin folder) keep loading from it,
		 * AFTER the bundled ones, so a name clash keeps the core one.
		 */
		if (class_exists('FW_Extension_Shortcodes')) {
			$user_dir = FW_Extension_Shortcodes::get_legacy_shortcodes_dir();

			if ($user_dir && file_exists($user_dir['path'])) {
				self::load_folder_shortcodes('shortcodes', array(
					'path' => $user_dir['path'],
					'uri'  => $user_dir['uri'],
					// A theme folder of the same name that is a shortcode of its own
					// has already been loaded (or was copied here); only one holding
					// loose files, such as a view, is an override of this one.
					'loose_overrides_only' => true,
				), self::theme_rewrites($shortcode_extension));
			}
		}
	}

	/** The theme folders whose files may override those of a shortcode in uploads. */
	private static function theme_rewrites($extension)
	{
		$rewrites = array('paths' => array(), 'uris' => array());

		foreach ($extension->get_customizations_locations() as $path => $uri) {
			$rewrites['paths'][] = $path . '/shortcodes';
			$rewrites['uris'][]  = $uri . '/shortcodes';
		}

		return $rewrites;
	}

	private static function load_extensions_shortcodes()
	{
		foreach (fw()->extensions->get_all() as $extension) {
			if ($extension->get_name() !== 'shortcodes') {
				self::load_extension_shortcodes($extension);
			}
		}
	}

	/**
	 * @param FW_Extension $extension
	 */
	private static function load_extension_shortcodes($extension)
	{
		$ext_name = $extension->get_name();

		if (version_compare(fw()->manifest->get_version(), '2.2', '<')) {
			$ext_rel_path = $extension->get_rel_path();

			if ($extension->get_declared_source() === 'framework') {
				self::load_folder_shortcodes(
					$ext_name,
					array(
						'path' => $extension->get_declared_path('/shortcodes'),
						'uri'  => $extension->get_declared_URI('/shortcodes')
					),
					array(
						'paths' => array(
							fw_get_stylesheet_customizations_directory('/extensions' . $ext_rel_path . '/shortcodes'),
							fw_get_template_customizations_directory('/extensions' . $ext_rel_path . '/shortcodes')
						),
						'uris' => array(
							fw_get_stylesheet_customizations_directory_uri('/extensions' . $ext_rel_path . '/shortcodes'),
							fw_get_template_customizations_directory_uri('/extensions' . $ext_rel_path . '/shortcodes')
						)
					)
				);
				self::load_folder_shortcodes(
					$ext_name,
					array(
						'path' => fw_get_template_customizations_directory('/extensions' . $ext_rel_path . '/shortcodes'),
						'uri'  => fw_get_template_customizations_directory_uri('/extensions' . $ext_rel_path . '/shortcodes')
					),
					array(
						'paths' => array(
							fw_get_stylesheet_customizations_directory('/extensions' . $ext_rel_path . '/shortcodes')
						),
						'uris'  => array(
							fw_get_stylesheet_customizations_directory_uri('/extensions' . $ext_rel_path . '/shortcodes')
						)
					)
				);
				self::load_folder_shortcodes(
					$ext_name,
					array(
						'path' => fw_get_stylesheet_customizations_directory('/extensions' . $ext_rel_path . '/shortcodes'),
						'uri'  => fw_get_stylesheet_customizations_directory_uri('/extensions' . $ext_rel_path . '/shortcodes')
					)
				);
			} elseif ($extension->get_declared_source() === 'parent') {
				self::load_folder_shortcodes(
					$ext_name,
					array(
						'path' => $extension->get_declared_path('/shortcodes'),
						'uri'  => $extension->get_declared_URI('/shortcodes')
					),
					array(
						'paths' => array(
							fw_get_stylesheet_customizations_directory('/extensions' . $ext_rel_path . '/shortcodes')
						),
						'uris'  => array(
							fw_get_stylesheet_customizations_directory_uri('/extensions' . $ext_rel_path . '/shortcodes')
						)
					)
				);
				self::load_folder_shortcodes(
					$ext_name,
					array(
						'path' => fw_get_stylesheet_customizations_directory('/extensions' . $ext_rel_path . '/shortcodes'),
						'uri'  => fw_get_stylesheet_customizations_directory_uri('/extensions' . $ext_rel_path . '/shortcodes')
					)
				);
			} else {
				self::load_folder_shortcodes(
					$ext_name,
					array(
						'path' => $extension->get_declared_path('/shortcodes'),
						'uri'  => $extension->get_declared_URI('/shortcodes')
					)
				);
			}
		} else {
			$customizations_locations = array(
				'paths' => array(),
				'uris' => array(),
			);

			foreach ($extension->get_customizations_locations() as $path => $uri) {
				$customizations_locations['paths'][] = $path. '/shortcodes';
				$customizations_locations['uris'][] = $uri. '/shortcodes';
			}

			$path = $extension->get_path('/shortcodes');
			$uri = $extension->get_uri('/shortcodes');

			do {
				if (empty($customizations_locations['paths'])) {
					$customizations_locations = array();
				}

				self::load_folder_shortcodes(
					$ext_name,
					array(
						'path' => $path,
						'uri' => $uri,
					),
					$customizations_locations
				);

				if ($customizations_locations) {
					$path = array_pop($customizations_locations['paths']);
					$uri = array_pop($customizations_locations['uris']);
				}
			} while($customizations_locations);
		}
	}

	private static function load_folder_shortcodes($ext_name, $paths, $rewrites = array())
	{
		// if no shortcode folder don't do any work
		if (!file_exists($paths['path'])) {
			return;
		}

		$dirs = glob($paths['path'] .'/*', GLOB_ONLYDIR);

		if (empty($dirs)) {
			return;
		}

		// clean rewrite paths because it may contain nulls
		if (isset($rewrites['paths'])) {
			$cleared_rewrite_paths = array();
			$cleared_rewrite_uris  = array();
			foreach ($rewrites['paths'] as $key => $rewrite_path) {
				if ($rewrite_path && file_exists($rewrite_path)) {
					$cleared_rewrite_paths[] = $rewrites['paths'][$key];
					$cleared_rewrite_uris[]  = $rewrites['uris'][$key];
				}
			}
		}

		foreach ($dirs as $shortcode_path) {
			$shortcode_dir = strtolower(basename($shortcode_path));
			$shortcode_tag = str_replace('-', '_', $shortcode_dir);

			if (isset(self::$disabled_shortcodes[$shortcode_tag])) {
				continue;
			}

			if (isset(self::$extension_shortcodes[$ext_name][$shortcode_tag])) {
				continue;
			}

			if (
				'shortcodes' === $ext_name
				&& empty($paths['loose_overrides_only'])
				&& self::is_left_to_uploads($paths['path'], basename($shortcode_path))
			) {
				continue;
			}

			$is_addon = 'shortcodes' === $ext_name && FW_Shortcodes_Addons::is_addon($shortcode_path);

			// An add-on that belongs to an extension waits while that extension is off.
			if ($is_addon && !FW_Shortcodes_Addons::ready($shortcode_path)) {
				continue;
			}

			if (isset(self::$shortcodes[$shortcode_tag])) {
				// An extension's leftover copy of an element that has moved to the Library: the add-on won.
				if (FW_Shortcodes_Addons::is_addon(self::$shortcodes[$shortcode_tag]->get_declared_path())) {
					continue;
				}
				trigger_error(
					sprintf(
						__('Shortcode "%s" from %s was already defined at %s', 'fw'),
						$shortcode_tag,
						$paths['path'] . '/' . $shortcode_dir,
						self::$shortcodes[$shortcode_tag]->get_declared_path()
					),
					E_USER_WARNING
				);
				continue;
			}

			// shortcode path & uri
			$shortcode_data = array(
				'tag'  => $shortcode_tag,
				'path' => $paths['path'] . '/' . $shortcode_dir,
				'uri'  => $paths['uri']  . '/' . $shortcode_dir
			);

			// shortcode rewrite paths
			//
			// A theme written for the predecessor framework ships whole shortcode
			// folders under names this framework also uses, and its views predate
			// the wrapper API -- so features that ride on the wrapper (responsive
			// "Hide on <device>", animation hooks, preset classes) silently stop
			// working for those elements. Shortcodes > Theme overrides lets the
			// user switch an individual override off; doing so drops the theme
			// paths here, so locate_path() falls through to the framework's own
			// files. Deliberate child-theme overrides are untouched by default.
			if (
				function_exists('fw_upw_theme_override_disabled')
				&& fw_upw_theme_override_disabled($shortcode_tag)
			) {
				self::$shortcodes[$shortcode_tag] = self::load_shortcode($shortcode_data);
				self::$extension_shortcodes[$ext_name][$shortcode_tag] = true;
				continue;
			}

			if (isset($cleared_rewrite_paths)) {
				$shortcode_rewrite_paths = $cleared_rewrite_paths;
				$shortcode_rewrite_uris  = $cleared_rewrite_uris;
				foreach ($shortcode_rewrite_paths as $key => $rewrite_path) {
					$shortcode_rewrite_paths[$key] .= '/' . $shortcode_dir;
					$shortcode_rewrite_uris[$key]  .= '/' . $shortcode_dir;
					// A theme folder that is a whole shortcode of its own (an older copy of an
					// extra shortcode, e.g. the Library once installed into the theme) must not
					// override an extra shortcode's files; only loose files such as a view do.
					if (
						file_exists($shortcode_rewrite_paths[$key] . '/config.php')
						&& (!empty($paths['loose_overrides_only']) || ('shortcodes' === $ext_name && FW_Shortcodes_Addons::is_addon($shortcode_data['path'])))
					) {
						unset($shortcode_rewrite_paths[$key], $shortcode_rewrite_uris[$key]);
					}
				}
				$shortcode_data['rewrite_paths'] = $shortcode_rewrite_paths;
				$shortcode_data['rewrite_uris']  = $shortcode_rewrite_uris;
			}

			self::$extension_shortcodes[$ext_name][$shortcode_tag] = true;
			self::$shortcodes[$shortcode_tag] = self::load_shortcode($shortcode_data);
		}
	}

	/**
	 * A theme folder to pass over, because the shortcode itself is elsewhere: the theme's
	 * copy was moved out, or the theme only holds files that override parts of one still
	 * in the old uploads folder.
	 */
	private static function is_left_to_uploads($path, $folder)
	{
		if (!in_array(wp_normalize_path($path), FW_Extension_Shortcodes::get_theme_shortcodes_dirs(), true)) {
			return false;
		}
		if (FW_Extension_Shortcodes::is_moved_out_of_theme($path, $folder)) {
			return true;
		}
		$user_dir = FW_Extension_Shortcodes::get_legacy_shortcodes_dir();

		return $user_dir
			&& !file_exists($path . '/' . $folder . '/config.php')
			&& file_exists($user_dir['path'] . '/' . $folder . '/config.php');
	}

	private static function load_shortcode( $data ) {
		$tag        = $data['tag'];
		$path       = $data['path'];
		$uri        = $data['uri'];
		$dir_name   = strtolower( basename( $path ) );
		$class_file = "{$path}/class-fw-shortcode-{$dir_name}.php";

		$args = array(
			'tag'           => $tag,
			'path'          => $path,
			'uri'           => $uri,
			'rewrite_paths' => ! empty( $data['rewrite_paths'] ) ? $data['rewrite_paths'] : array(),
			'rewrite_uris'  => ! empty( $data['rewrite_uris'] ) ? $data['rewrite_uris'] : array()
		);
		$custom_class_found = false;

		// try to find a custom class for the shortcode
		if ( file_exists( $class_file ) ) {
			require $class_file;

			$class_name = explode( '_', $tag );
			$class_name = array_map( 'ucfirst', $class_name );
			$class_name = 'FW_Shortcode_' . implode( '_', $class_name );

			if ( ! class_exists( $class_name ) ) {
				trigger_error(
					sprintf( __( 'Class file found for shortcode %s but no class %s found', 'fw' ), $tag, $class_name ),
					E_USER_WARNING
				);
			} elseif ( ! is_subclass_of( $class_name, 'FW_Shortcode' ) ) {
				trigger_error(
					sprintf( __( 'The class %s must extend from FW_Shortcode', 'fw' ), $class_name ),
					E_USER_WARNING
				);
			} else {
				$shortcode_instance = new $class_name( $args );
				$custom_class_found = true;
			}
		}

		// if no custom shortcode class found instantiate a default one
		if ( ! $custom_class_found ) {
			$shortcode_instance = new FW_Shortcode( $args );
		}

		return $shortcode_instance;
	}
}
