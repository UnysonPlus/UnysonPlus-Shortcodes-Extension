<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Theme Settings → Components → Classes (roadmap 8f).
 *
 * Named styles given to elements (each element's Advanced tab → Classes, or the Live Editor's Classes panel). The
 * fields come from unysonplus_style_class_fields() (presets/style-classes.php), which also drives the CSS and the
 * Live Editor's class editor, so the three never drift.
 *
 * @var array $options Filled with the option schema (loaded via upw_ts_get_options()).
 */

$fw_sc_fields = function_exists( 'unysonplus_style_class_fields' ) ? unysonplus_style_class_fields() : array();
$fw_sc_groups = array(
	'colors' => __( 'Colours', 'fw' ),
	'box'    => __( 'Box', 'fw' ),
	'type'   => __( 'Text', 'fw' ),
);
$fw_sc_box = array(
	'name'    => array( 'label' => __( 'Name', 'fw' ), 'type' => 'text', 'value' => '', 'dynamic_content' => false, 'desc' => __( 'For example Card, Eyebrow or Soft shadow. Elements get the class <code>c-{name}</code>.', 'fw' ) ),
	'extends' => array(
		'label'   => __( 'Combo of', 'fw' ),
		'type'    => 'select',
		'value'   => '',
		'choices' => array( '' => __( '— A class of its own —', 'fw' ) ) + ( function_exists( 'unysonplus_style_class_choices' ) ? unysonplus_style_class_choices() : array() ),
		'desc'    => __( 'A combo class only adds to another class: it applies to elements that have both (for example Card › Featured changes just the border of a Card).', 'fw' ),
	),
);
foreach ( $fw_sc_groups as $fw_sc_g => $fw_sc_glabel ) {
	$fw_sc_opts = array();
	foreach ( $fw_sc_fields as $fw_sc_key => $fw_sc_f ) {
		if ( $fw_sc_f[3] !== $fw_sc_g ) { continue; }
		if ( $fw_sc_f[1] === 'color' ) {
			$fw_sc_opts[ $fw_sc_key ] = function_exists( 'sc_color_field_compact' )
				? sc_color_field_compact( array( 'label' => $fw_sc_f[0], 'kind' => 'text' ) )
				: array( 'label' => $fw_sc_f[0], 'type' => 'rgba-color-picker', 'value' => '' );
		} elseif ( $fw_sc_f[1] === 'select' ) {
			$fw_sc_opts[ $fw_sc_key ] = array( 'label' => $fw_sc_f[0], 'type' => 'short-select', 'value' => '', 'choices' => isset( $fw_sc_f[4] ) ? $fw_sc_f[4] : array() );
		} else {
			$fw_sc_opts[ $fw_sc_key ] = array( 'label' => $fw_sc_f[0], 'type' => 'text', 'value' => '', 'dynamic_content' => false );
		}
	}
	if ( $fw_sc_g === 'box' ) {
		$fw_sc_opts['padding']['desc'] = __( 'Any CSS value: 24px, 24px 32px, 1.5rem, var(--spacer-4). A bare number is pixels.', 'fw' );
		$fw_sc_opts['shadow']['desc']  = __( 'A CSS shadow, e.g. 0 8px 24px rgba(0,0,0,.12).', 'fw' );
	}
	$fw_sc_box[ 'grp_' . $fw_sc_g ] = array( 'type' => 'group', 'options' => $fw_sc_opts );
}
$fw_sc_box['custom_css'] = array(
	'label' => __( 'Custom CSS', 'fw' ),
	'type'  => 'code-editor',
	'mode'  => 'css',
	'value' => '',
	'desc'  => __( 'For what the fields do not cover. A list of declarations applies to the class; full rules may use <code>selector</code> for the class itself, e.g. <code>selector:hover img { transform: scale(1.04); }</code>.', 'fw' ),
);

$options = array(
	'style_classes' => array(
		'label'           => __( 'Classes', 'fw' ),
		'type'            => 'addable-box',
		'value'           => array(),
		'desc'            => __( 'Named styles you give to elements (an element\'s Advanced tab → Classes, or the Live Editor\'s Classes panel). Change a class here and every element that has it changes. A class beats the presets an element wears; the element\'s own settings beat the class.', 'fw' ),
		'sortable'        => true,
		'box-duplicate'   => true,
		'width'           => 'full',
		'add-button-text' => __( 'Add a class', 'fw' ),
		'box-options'     => $fw_sc_box,
		'template'        => '{{- name }}',
	),
);
unset( $fw_sc_fields, $fw_sc_groups, $fw_sc_box, $fw_sc_g, $fw_sc_glabel, $fw_sc_opts, $fw_sc_key, $fw_sc_f );
