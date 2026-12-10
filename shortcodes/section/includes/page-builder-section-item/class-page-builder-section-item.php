<?php

// Shared legacy-background → background-pro migration helpers (used here to
// pre-fill the unified Background control when editing pre-existing sections).
require_once dirname( __DIR__ ) . '/migration.php';

class Page_Builder_Section_Item extends Page_Builder_Item
{
	public function get_type()
	{
		return 'section';
	}

	private function get_shortcode_options()
	{
		$shortcode_instance = fw_ext('shortcodes')->get_shortcode('section');
		return $shortcode_instance->get_options();
	}

	private function get_shortcode_config()
	{
		return fw_ext( 'shortcodes' )->get_shortcode( 'section' )->get_shortcode_config();
	}

	/**
	 * Called when builder is rendered
	 */
	public function enqueue_static()
	{
		$shortcode_instance = fw_ext('shortcodes')->get_shortcode('section');

		wp_enqueue_style(
			$this->get_builder_type() . '_item_type_' . $this->get_type(),
			$shortcode_instance->locate_URI('/includes/page-builder-section-item/static/css/styles.css'),
			array(),
			fw()->theme->manifest->get_version()
		);

		wp_enqueue_script(
			$this->get_builder_type() . '_item_type_' . $this->get_type(),
			$shortcode_instance->locate_URI('/includes/page-builder-section-item/static/js/scripts.js'),
			array('fw-events'),
			fw()->theme->manifest->get_version(),
			true
		);

		( function_exists( 'fw_pb_localize_cached' ) ? 'fw_pb_localize_cached' : 'wp_localize_script' )(
			$this->get_builder_type() . '_item_type_' . $this->get_type(),
			str_replace('-', '_', $this->get_builder_type() . '_item_type_' . $this->get_type() . '_data'),
			$shortcode_instance->get_item_data()
		);
	}

	protected function get_thumbnails_data()
	{
		return array($this->get_shortcode_config());
	}

	public function get_value_from_attributes($attributes)
	{
		$attributes['type'] = $this->get_type();

		$options = $this->get_shortcode_options();
		if (!empty($options)) {
			if (empty($attributes['atts'])) {
				/**
				 * The options popup was never opened and there are no attributes.
				 * Extract options default values.
				 */
				$attributes['atts'] = fw_get_options_values_from_input(
					$options, array()
				);
			} else {
				/**
				 * There are saved attributes.
				 * But we need to execute the _get_value_from_input() method for all options,
				 * because some of them may be (need to be) changed (auto-generated) https://github.com/ThemeFuse/Unyson/issues/275
				 * Add the values to $option['value']
				 */
				$options = fw_extract_only_options($options);

				// Migrate atts saved under older option shapes → the current
				// shapes so the modal can render them. Reusable runner
				// (sc_migrate_atts) + small per-option migrators (migration.php):
				//   - background : merged legacy color/image/video → background-pro
				//   - min_height : legacy scalar (e.g. "40vh") → multi-picker shape
				if ( function_exists( 'sc_migrate_atts' ) ) {
					$attributes['atts'] = sc_migrate_atts( $attributes['atts'], array(
						// "Empty", not just "missing": data loaded from storage already carries the
						// default (empty) background next to the original Unyson's background_color.
						'background' => array( 'cb' => 'section_migrate_legacy_background', 'arg' => 'atts', 'when' => 'section_background_is_empty' ),
						'min_height' => 'section_migrate_min_height',
					) );
				}

				foreach ($attributes['atts'] as $option_id => $option_value) {
					if (isset($options[$option_id])) {
						$options[$option_id]['value'] = $option_value;
					}
				}

				$attributes['atts'] = fw_get_options_values_from_input(
					$options, array()
				);
			}
		}

		return $attributes;
	}

	public function get_shortcode_data($atts = array())
	{
		$return = array(
			'tag'  => $this->get_type()
		);
		if (isset($atts['atts'])) {
			$return['atts'] = $atts['atts'];
		}
		return $return;
	}
}
FW_Option_Type_Builder::register_item_type('Page_Builder_Section_Item');
