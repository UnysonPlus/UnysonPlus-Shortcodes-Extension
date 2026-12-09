<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Theme Settings → Components → Color Presets.
 *
 * @var array $options Filled with the option schema (loaded via upw_ts_get_options()).
 */

$options = array(
	'theme_colors' => array(
		'label'           => __( 'Color Presets', 'fw' ),
		'type'            => 'addable-box',
		'inline'          => true,
		'value'           => function_exists( 'unysonplus_default_color_presets' ) ? unysonplus_default_color_presets() : array(),
		'desc'            => __( 'Swatches used by the Text Color / Background Color dropdowns in every shortcode\'s Styling tab, and by the Button / Border / Table preset color fields. Each becomes <code>.text-{slug}</code> / <code>.bg-{slug}</code> and a <code>--color-{slug}</code> CSS variable.', 'fw' ),
		'sortable'        => true,
		'box-duplicate'   => true,
		'attr'            => array( 'class' => 'fw-preset-2col', 'data-upw-pcc-prefixes' => 'text,bg', 'data-upw-pcc-namekey' => 'name' ),
		'width'           => 'full',
		'add-button-text' => __( 'Add another colour', 'fw' ),
		'box-options'     => array(
			// Wrapped in a group ( show_borders => false ) so the two fields read as one
			// panel with no divider between them. The group flattens on save, so the
			// stored value keys ( name, color ) stay top-level and the template's
			// {{- name }} / {{- color }} still resolve.
			'grp_color' => array(
				'type'         => 'group',
				'show_borders' => false,
				'options'      => array(
					'name'  => array( 'label' => __( 'Color', 'fw' ), 'type' => 'text', 'value' => '', 'dynamic_content' => false ),
					'color' => array( 'label' => '', 'type' => 'color-picker', 'value' => '' ),
					// Wide-gamut colour (roadmap 7d). The colour above stays the colour on every screen that cannot show more.
					'wide_gamut' => array(
						'label'   => __( 'Vivid on wide-gamut screens', 'fw' ),
						'type'    => 'short-select',
						'value'   => '',
						'choices' => array(
							''       => __( 'Off (the same colour everywhere)', 'fw' ),
							'subtle' => __( 'Subtle boost', 'fw' ),
							'vivid'  => __( 'Most vivid', 'fw' ),
							'custom' => __( 'Custom P3 value', 'fw' ),
						),
						'help'    => __( 'Phones, tablets and laptops with a Display P3 screen can show brighter colours than ordinary screens. Subtle boost and Most vivid keep this colour\'s hue and lightness and make it more saturated on those screens only; every other screen keeps the colour above. Greys are left as they are.', 'fw' ),
					),
					'p3' => array(
						'label'           => __( 'P3 value', 'fw' ),
						'type'            => 'text',
						'value'           => '',
						'dynamic_content' => false,
						'help'            => __( 'For Custom: a colour such as <code>color(display-p3 0 0.85 0.55)</code> or <code>oklch(0.75 0.2 165)</code>.', 'fw' ),
					),
				),
			),
		),
		'template'        => '<span style="background-color:{{- color}}; width:50px; height:10px; display:inline-block"></span> {{- name }}',
	),
);

// Colour Modes (roadmap 8d): more than one set of values for the colours above (Light, Dark, a second brand), switched
// for the whole site (below), a page (its settings) or a Section / Div (its Styling tab). One picker per Color Preset
// (empty = unchanged), the page surfaces, and other CSS variables for sizes. Read by presets/color-modes.php.
$fw_cm_colors = array();
if ( function_exists( 'unysonplus_get_color_presets' ) ) {
	foreach ( (array) unysonplus_get_color_presets() as $fw_cm_p ) {
		if ( empty( $fw_cm_p['name'] ) ) { continue; }
		$fw_cm_slug = trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $fw_cm_p['name'] ) ), '-' );
		if ( $fw_cm_slug === '' ) { continue; }
		$fw_cm_colors[ $fw_cm_slug ] = array(
			'label' => sprintf( __( '%s becomes', 'fw' ), $fw_cm_p['name'] ),
			'type'  => 'color-picker',
			'value' => '',
		);
	}
}
$fw_cm_surface = function ( $label, $help = '' ) {
	return array( 'label' => $label, 'type' => 'rgba-color-picker', 'value' => '', 'help' => $help );
};
$options['color_modes'] = array(
	'label'           => __( 'Colour Modes', 'fw' ),
	'type'            => 'addable-box',
	'value'           => array(),
	'desc'            => __( 'Other sets of the colours above: a Dark mode, a second brand, a high-contrast set. Each mode changes only what you fill in. Use one for the whole site (Site Colour Mode, below), for one page (its page settings) or for one Section or Div (its Styling tab → Colour mode).', 'fw' ),
	'sortable'        => true,
	'box-duplicate'   => true,
	'width'           => 'full',
	'add-button-text' => __( 'Add a colour mode', 'fw' ),
	'box-options'     => array(
		'name'      => array( 'label' => __( 'Name', 'fw' ), 'type' => 'text', 'value' => '', 'dynamic_content' => false, 'desc' => __( 'For example Dark, Brand B or High contrast. It names the mode in every Colour mode list.', 'fw' ) ),
		'colors'    => array( 'label' => __( 'Palette', 'fw' ), 'type' => 'multi', 'inner-options' => $fw_cm_colors, 'desc' => __( 'A new value for each Color Preset in this mode. Empty keeps it as it is.', 'fw' ) ),
		'grp_surfaces' => array(
			'type'         => 'group',
			'show_borders' => false,
			'options'      => array(
				'bg'          => $fw_cm_surface( __( 'Page background', 'fw' ) ),
				'text'        => $fw_cm_surface( __( 'Text', 'fw' ) ),
				'muted'       => $fw_cm_surface( __( 'Muted text', 'fw' ) ),
				'border'      => $fw_cm_surface( __( 'Borders and dividers', 'fw' ) ),
				'surface'     => $fw_cm_surface( __( 'Menus and panels', 'fw' ), __( 'Dropdown menus, mega menu panels and the mobile drawer.', 'fw' ) ),
				'header_bg'   => $fw_cm_surface( __( 'Header background', 'fw' ) ),
				'footer_bg'   => $fw_cm_surface( __( 'Footer background', 'fw' ) ),
				'footer_text' => $fw_cm_surface( __( 'Footer text and links', 'fw' ) ),
			),
		),
		'vars'      => array(
			'label' => __( 'Other variables', 'fw' ),
			'type'  => 'textarea',
			'value' => '',
			'desc'  => __( 'One CSS variable a line, for sizes and anything else the theme reads from a variable, e.g. <code>--h1-font-size: 3.5rem</code> or <code>--radius: 0</code>.', 'fw' ),
		),
		'dark'      => array(
			'label'        => __( 'Use as Dark mode', 'fw' ),
			'type'         => 'switch',
			'value'        => 'no',
			'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
			'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
			'desc'         => __( 'Visitors who switch the site to dark with the Dark Mode toggle (Site-wide UX → Dark Mode) see this mode instead of the built-in dark colours.', 'fw' ),
		),
		'auto_dark' => array(
			'label'        => __( 'Follow the device setting', 'fw' ),
			'type'         => 'switch',
			'value'        => 'no',
			'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
			'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
			'desc'         => __( 'With Use as Dark mode on and no Dark Mode toggle on the site: visitors whose phone or computer is set to dark see this mode automatically.', 'fw' ),
		),
	),
	'template'        => '{{- name }}',
);
$options['color_mode_site'] = array(
	'label'   => __( 'Site Colour Mode', 'fw' ),
	'type'    => 'select',
	'value'   => '',
	'choices' => function_exists( 'unysonplus_color_mode_choices' ) ? unysonplus_color_mode_choices( __( 'The colours above', 'fw' ) ) : array( '' => __( 'The colours above', 'fw' ) ),
	'desc'    => __( 'The colours the whole site uses. A page can choose its own in its settings. Add a mode above, save, and it appears here.', 'fw' ),
);
unset( $fw_cm_colors, $fw_cm_surface, $fw_cm_p, $fw_cm_slug );
