<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Pricing Table — edit-modal options (the saved `atts` schema).
 */

$options = array(

	/* ========================== CONTENT ========================== */
	'tab_content' => array(
		'title'   => __( 'Content', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group' => array(
				'type'    => 'group',
				'options' => array(
					'plans' => array(
						'type'          => 'addable-popup',
						'label'         => __( 'Plans', 'fw' ),
						'popup-title'   => __( 'Add / Edit Plan', 'fw' ),
						'desc'          => __( 'Each entry is one pricing plan / column.', 'fw' ),
						'template'      => '{{=plan_title}}',
						// Grouped plan editor: each section is a `group` (Unyson groups flatten their values,
						// so every field keeps its original id at the plan-object level — saved plans and
						// the `{{=plan_title}}` template are unaffected by the regrouping).
						'popup-options' => array(
							'group_plan' => array(
								'type'    => 'group',
								'options' => array(
									'plan_title' => array(
										'type'  => 'text',
										'label' => __( 'Plan Name', 'fw' ),
										'value' => __( 'Starter', 'fw' ),
									),
									'icon' => array(
										'type'         => 'icon',
										'label'        => __( 'Icon', 'fw' ),
										'preview_size' => 'small',
										'desc'         => __( 'Optional icon shown above the plan name.', 'fw' ),
									),
									'subtitle' => array(
										'type'  => 'text',
										'label' => __( 'Subtitle', 'fw' ),
										'desc'  => __( 'Small line under the plan name (e.g. "For individuals").', 'fw' ),
									),
								),
							),
							'group_pricing' => array(
								'type'    => 'group',
								'options' => array(
									'currency' => array(
										'type'  => 'text',
										'label' => __( 'Currency Symbol', 'fw' ),
										'value' => '$',
										'desc'  => __( 'Used for both the monthly and yearly price.', 'fw' ),
									),
									// Price / Period / Original Price each carry BOTH the monthly and yearly figure
									// on one row (multi-inline). The Yearly input is only used when the Billing
									// Toggle (Content tab) is on; a blank Yearly falls back to the Monthly value.
									'price' => array(
										'type'             => 'multi-inline',
										'equal'            => true,
										'label'            => __( 'Price', 'fw' ),
										'desc'             => __( 'The amount, e.g. 29 or 0 (Free). Fill Yearly to charge a different price under "Bill Yearly".', 'fw' ),
										'value'            => array( 'monthly' => '29', 'yearly' => '' ),
										'fw_multi_options' => array(
											'monthly' => array( 'type' => 'text', 'title' => __( 'Monthly', 'fw' ) ),
											'yearly'  => array( 'type' => 'text', 'title' => __( 'Yearly', 'fw' ) ),
										),
									),
									'period' => array(
										'type'             => 'multi-inline',
										'equal'            => true,
										'label'            => __( 'Period', 'fw' ),
										'desc'             => __( 'Period suffix, e.g. /mo and /yr. Leave blank for none.', 'fw' ),
										'value'            => array( 'monthly' => __( '/mo', 'fw' ), 'yearly' => __( '/yr', 'fw' ) ),
										'fw_multi_options' => array(
											'monthly' => array( 'type' => 'text', 'title' => __( 'Monthly', 'fw' ) ),
											'yearly'  => array( 'type' => 'text', 'title' => __( 'Yearly', 'fw' ) ),
										),
									),
									'original_price' => array(
										'type'             => 'multi-inline',
										'equal'            => true,
										'label'            => __( 'Original Price (struck-out)', 'fw' ),
										'desc'             => __( 'Optional "was" price crossed out above the price, e.g. $9.99. Renders verbatim. Blank = none.', 'fw' ),
										'value'            => array( 'monthly' => '', 'yearly' => '' ),
										'fw_multi_options' => array(
											'monthly' => array( 'type' => 'text', 'title' => __( 'Monthly', 'fw' ) ),
											'yearly'  => array( 'type' => 'text', 'title' => __( 'Yearly', 'fw' ) ),
										),
									),
								),
							),
							'group_features' => array(
								'type'    => 'group',
								'options' => array(
									'features' => array(
										'type'  => 'textarea',
										'label' => __( 'Features', 'fw' ),
										'desc'  => __( 'One feature per line. Start a line with "-" to show it as unavailable (crossed out).', 'fw' ),
										'value' => "10 Projects\n5 GB Storage\nEmail Support\n- Priority Support",
									),
								),
							),
							'group_highlight' => array(
								'type'    => 'group',
								'options' => array(
									'featured' => array(
										'type'  => 'switch',
										'label' => __( 'Featured (highlight this plan)', 'fw' ),
										'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
										'left-choice'  => array( 'value' => 'no',  'label' => __( 'No', 'fw' ) ),
										'value' => 'no',
									),
									'ribbon' => array(
										'type'  => 'text',
										'label' => __( 'Ribbon / Badge', 'fw' ),
										'desc'  => __( 'Optional corner badge, e.g. "Most Popular".', 'fw' ),
									),
								),
							),
							'group_button' => array(
								'type'    => 'group',
								'options' => array(
									'button_label' => array(
										'type'  => 'text',
										'label' => __( 'Button Label', 'fw' ),
										'value' => __( 'Choose Plan', 'fw' ),
										'desc'  => __( 'Leave blank to hide the button.', 'fw' ),
									),
									'button_url' => array(
										'type'  => 'text',
										'label' => __( 'Button URL', 'fw' ),
									),
									'button_target' => array(
										'type'  => 'switch',
										'label' => __( 'Open in New Tab', 'fw' ),
										'right-choice' => array( 'value' => '_blank', 'label' => __( 'Yes', 'fw' ) ),
										'left-choice'  => array( 'value' => '_self', 'label' => __( 'No', 'fw' ) ),
										'value' => '_self',
									),
								),
							),
						),
					),
				),
			),
			'group_billing' => array(
				'type'    => 'group',
				'options' => array(
					'billing_toggle' => array(
						'type'         => 'switch',
						'label'        => __( 'Monthly / Yearly Toggle', 'fw' ),
						'desc'         => __( 'Show a billing-period switch above the plans that swaps each plan\'s monthly price for its Yearly Price. Enter the yearly figures per plan above.', 'fw' ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
						'left-choice'  => array( 'value' => 'no',  'label' => __( 'No', 'fw' ) ),
						'value'        => 'no',
					),
					'billing_default' => array(
						'type'    => 'select',
						'label'   => __( 'Default Period', 'fw' ),
						'value'   => 'monthly',
						'choices' => array(
							'monthly' => __( 'Monthly', 'fw' ),
							'yearly'  => __( 'Yearly', 'fw' ),
						),
						'desc'    => __( 'Which price is shown before the visitor toggles.', 'fw' ),
					),
					'billing_monthly_label' => array(
						'type'  => 'text',
						'label' => __( 'Monthly Label', 'fw' ),
						'value' => __( 'Bill Monthly', 'fw' ),
					),
					'billing_yearly_label' => array(
						'type'  => 'text',
						'label' => __( 'Yearly Label', 'fw' ),
						'value' => __( 'Bill Yearly', 'fw' ),
					),
					'billing_note' => array(
						'type'  => 'text',
						'label' => __( 'Savings Note', 'fw' ),
						'desc'  => __( 'Optional small note beside the toggle, e.g. "Save 20%". Blank = none.', 'fw' ),
					),
				),
			),
		),
	),

	/* ========================== DESIGN ========================== */
	'tab_design' => array(
		'title'   => __( 'Design', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_design' => array(
				'type'    => 'group',
				'options' => array(
					'design' => call_user_func( function () {
						// Built-in skins PLUS installed skin packs (disabled ones hidden),
						// via the pluggable-designs layer; local registry as fallback.
						if ( function_exists( 'fw_sc_design_picker_choices' ) ) {
							$choices = fw_sc_design_picker_choices( 'pricing_table' );
						} else {
							$registry = require dirname( __FILE__ ) . '/views/parts/registry.php';
							$base     = fw_ext( 'shortcodes' )->get_declared_URI( '/shortcodes/pricing-table/static/img/design' );
							$choices  = array();
							foreach ( (array) $registry as $key => $meta ) {
								$choices[ $key ] = array(
									'small' => array(
										'src'    => $base . '/' . ( isset( $meta['thumb'] ) ? $meta['thumb'] : $key . '.svg' ),
										'height' => 72,
										'title'  => isset( $meta['label'] ) ? $meta['label'] : $key,
									),
								);
							}
						}
						return array(
							'type'    => 'image-picker',
							'label'   => __( 'Design', 'fw' ),
							'desc'    => __( 'The card style. Hover a thumbnail to see its name.', 'fw' ),
							'value'   => 'classic',
							'choices' => $choices,
						);
					} ),
					'plan_title_tag' => array(
						'type'    => 'select',
						'label'   => __( 'Plan Title Tag', 'fw' ),
						'desc'    => __( 'The heading level of each plan name. Pick the level that fits the page outline.', 'fw' ),
						'value'   => 'h4',
						'choices' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div' ),
					),
				),
			),
			'group_layout' => array(
				'type'    => 'group',
				'options' => array(
					/* ------------------------------------------------------------------ *
					 * LAYOUT — the plans' STRUCTURE, a separate axis from Design (their paint).
					 *
					 * Design (classic / modern / minimal / …) is a skin on one fixed card grid, so it can
					 * never produce a price LIST — name and description left, price right — which is how a
					 * service menu is written. Measured across the capture corpus, list-shaped pricing is
					 * 43% of the priced groups a conversion meets, and none of it was expressible.
					 *
					 * A multi-picker so each layout shows only its OWN options (the gallery's design_settings
					 * is the same pattern). `design_settings` is a NEW option id: the legacy scalar `design`
					 * is left untouched, so a table saved before layouts existed never feeds a multi-picker
					 * (no blank modal on an old save) and keeps rendering as the grid it has always been.
					 * ------------------------------------------------------------------ */
					'design_settings' => array(
						'type'         => 'multi-picker',
						'label'        => false,
						'desc'         => false,
						'show_borders' => false,
						'picker'       => array(
							'layout' => array(
								'type'    => 'image-picker',
								'label'   => __( 'Layout', 'fw' ),
								'desc'    => __( 'How the plans are arranged. Their look — colours, borders, shadows — stays on the Design option above.', 'fw' ),
								'help'    => __( 'Grid puts the plans side by side as cards. List is a price list / service menu: one full-width row per plan, name and description on the left, price on the right, no card. Bars sits between the two — stacked full-width bands that are still cards, with the price and button on the right; it suits two or three plans with short feature lists, where side-by-side cards leave a lot of empty column. ', 'fw' ),
								'choices' => call_user_func( function () {
									$reg = require dirname( __FILE__ ) . '/views/layouts/registry.php';
									$uri = fw_ext( 'shortcodes' )->get_declared_URI( '/shortcodes/pricing-table/static/img/layouts' );
									$out = array();
									foreach ( (array) $reg as $key => $meta ) {
										$label = isset( $meta['label'] ) ? $meta['label'] : $key;
										$out[ $key ] = array(
											'small' => array(
												'src'    => $uri . '/' . ( isset( $meta['thumb'] ) ? $meta['thumb'] : $key . '.svg' ),
												'height' => 60,
												'title'  => $label,
												'alt'    => $label,
											),
											'label' => $label,
										);
									}
									return $out;
								} ),
								'value'   => 'grid',
							),
						),
						'value'        => array( 'layout' => 'grid' ),
						'choices'      => array(
							'grid' => array(),
							// `bars` has no options of its own: its band IS a plan card, so the Design skin,
							// Gap and Featured Plan Emphasis already govern it. An empty entry is what keeps
							// the multi-picker from showing another layout's options under it.
							'bars' => array(),
							'list' => array(
								'row_rule' => array(
									'type'  => 'switch',
									'label' => __( 'Divider between rows', 'fw' ),
									'desc'  => __( 'A hairline between each row — the usual price-list rhythm. Turn off for plain spacing.', 'fw' ),
									'left-choice'  => array( 'value' => 'no',  'label' => __( 'No', 'fw' ) ),
									'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
									'value'        => 'yes',
								),
							),
						),
					),
					'columns' => array(
						'type'    => 'select',
						'label'   => __( 'Columns (Desktop)', 'fw' ),
						'value'   => '3',
						// `1` is a real choice: a single, centered plan ("one simple price") is a common
						// pricing page, and the renderer has always clamped to max(1, …) — only the option
						// withheld it. Grid layout only; List and Bars are one row per plan by definition.
						'choices' => array( '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5' ),
						'desc'    => __( 'Plans per row on desktop.', 'fw' ),
					),
					'gap' => array(
						'type'    => 'select',
						'label'   => __( 'Gap', 'fw' ),
						'value'   => '4',
						'choices' => function_exists( 'sc_get_gap_select_choices' ) ? sc_get_gap_select_choices( __( 'None', 'fw' ) ) : array( '4' => '4' ),
						'desc'    => __( 'Spacing between plans, from your Spacing → Gap Scale presets.', 'fw' ),
						'help'    => function_exists( 'sc_styling_help_text' ) ? sc_styling_help_text( 'spacing' ) : '',
					),
						'featured_style' => array(
							'type'       => 'multi-select',
							'label'      => __( 'Featured Plan Emphasis', 'fw' ),
							'population' => 'array',
							'value'      => array( 'raise', 'highlight', 'glow', 'badge', 'accent_button' ),
							'choices'    => array(
								'raise'         => __( 'Raise / lift up', 'fw' ),
								'enlarge'       => __( 'Enlarge (scale up)', 'fw' ),
								'highlight'     => __( 'Highlight border', 'fw' ),
								'glow'          => __( 'Glow shadow', 'fw' ),
								'fill'          => __( 'Accent background', 'fw' ),
								'badge'         => __( 'Top badge / banner', 'fw' ),
								'accent_button' => __( 'Accent button', 'fw' ),
								'emphasize'     => __( 'Emphasize plan name', 'fw' ),
							),
							'desc'       => __( 'How the featured plan stands out. Pick any combination; the source-style default is raise + highlight + glow + badge + accent button. Leave empty for no emphasis.', 'fw' ),
						),
					'button_preset' => array(
						'label'        => __( 'Button Preset', 'fw' ),
						'type'         => 'button-style-picker',
						'choices'      => function_exists( 'sc_get_button_style_choices' ) ? sc_get_button_style_choices() : array(),
						'value'        => '',
						'allow_none'   => true,
						'preview_text' => __( 'Select', 'fw' ),
						'desc'         => __( 'Apply a themed Button Preset (Theme Settings → General → Buttons) to every plan button. Leave as None to use the accent-coloured button. When a preset is set it owns the button look, so the "Accent button" featured emphasis no longer applies.', 'fw' ),
						'help'         => function_exists( 'sc_styling_help_text' ) ? sc_styling_help_text( 'button_style' ) : '',
					),
					'align' => sc_alignment_field( array(
						'label'   => __( 'Text Alignment', 'fw' ),
						'value'   => 'center',
						'desc'    => __( 'Alignment of the plan content.', 'fw' ),
					) ),
					'feature_dividers' => array(
						'type'         => 'switch',
						'label'        => __( 'Feature Divider Lines', 'fw' ),
						'desc'         => __( 'Show a thin divider line between each feature. Turn off for a clean, spacing-only list (matches most modern designs).', 'fw' ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
						'left-choice'  => array( 'value' => 'no',  'label' => __( 'No', 'fw' ) ),
						'value'        => 'yes',
					),
					'feature_block_center' => array(
						'type'         => 'switch',
						'label'        => __( 'Center Feature List', 'fw' ),
						'desc'         => __( "Left-align each feature's text but center the whole list on its widest item — the list shrink-wraps to the longest feature and that block sits centered in the card (dividers hug the list). The title, price and button still follow Text Alignment above. Best paired with centered Text Alignment.", 'fw' ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
						'left-choice'  => array( 'value' => 'no',  'label' => __( 'No', 'fw' ) ),
						'value'        => 'no',
					),
					'product_schema' => array(
						'type'         => 'switch',
						'label'        => __( 'Product Schema (JSON-LD)', 'fw' ),
						'desc'         => __( 'Output Product + Offer structured data (one per plan) so pricing is machine-readable to search engines and AI agents.', 'fw' ),
						'help'         => __( 'Emits a Product with an Offer (price + currency) for each plan, with the page\'s featured image. The currency symbol is mapped to an ISO code (default USD). Search engines read these as products for sale (merchant listings), so turn it on only for things a visitor actually buys, on a page with a featured image; leave it off for free tiers.', 'fw' ),
						'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
						'left-choice'  => array( 'value' => 'no',  'label' => __( 'No', 'fw' ) ),
						'value'        => 'no',
					),
				),
			),
		),
	),

	/* ========================== STYLING ========================== */
	'tab_styling' => array(
		'title'   => __( 'Styling', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'group_colors' => array(
				'type'    => 'group',
				'options' => array(
					'box_style'       => sc_card_box_style_field( array( 'desc' => __( 'Apply a Box Preset to each plan card. Manage presets in Theme Settings → Components → Box Presets.', 'fw' ) ) ),
					'icon_badge_preset' => sc_icon_badge_preset_field( array( 'desc' => __( 'Apply a reusable Icon Badge — a shaped tile (fill, border, corners, shadow) with its own icon colour + size — to EVERY plan\'s icon. Manage presets in Theme Settings → Components → Icon Badges.', 'fw' ) ) ),
					'accent_color'    => sc_color_field_compact( array( 'label' => __( 'Accent Color', 'fw' ), 'kind' => 'bg', 'desc' => __( 'Featured highlight, price and button background.', 'fw' ) ) ),
					'bg_color'        => sc_color_field_compact( array( 'label' => __( 'Section Background', 'fw' ), 'kind' => 'bg' ) ),
					'card_bg'         => sc_color_field_compact( array( 'label' => __( 'Card Background', 'fw' ), 'kind' => 'bg' ) ),
					'title_color'     => sc_color_field_compact( array( 'label' => __( 'Plan Name Color', 'fw' ) ) ),
					'price_color'     => sc_color_field_compact( array( 'label' => __( 'Price Color', 'fw' ) ) ),
					'text_color'      => sc_color_field_compact( array( 'label' => __( 'Text / Features Color', 'fw' ) ) ),
					'font_size_preset'=> sc_font_size_field(),
				),
			),
			'group_spacings' => array(
				'type'    => 'group',
				'options' => array(
					'spacing' => array(
						'type'  => 'spacing',
						'label' => __( 'Margin & Padding', 'fw' ),
						'desc'  => __( 'All Sides applies to every side at once; any per-side value overrides it.', 'fw' ),
						'help'  => sc_styling_help_text( 'spacing' ),
					),
				),
			),
		),
	),
	'tab_animation' => array(
		'title'   => __( 'Animations', 'fw' ),
		'type'    => 'tab',
		'options' => sc_get_animation_fields(),
	),
	'tab_advanced' => array(
		'title'   => __( 'Advanced', 'fw' ),
		'type'    => 'tab',
		'options' => array(
			'advanced_settings' => array(
				'type'    => 'group',
				'options' => sc_get_advanced_tab(),
			),
		),
	),
);
