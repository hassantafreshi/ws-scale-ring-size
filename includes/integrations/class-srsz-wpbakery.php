<?php
/**
 * WPBakery Page Builder integration.
 *
 * @package ScaleRingSize
 */

defined( 'ABSPATH' ) || exit;

/**
 * Maps the shortcode into the WPBakery element library.
 */
class SRSZ_WPBakery {

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'vc_before_init', array( $this, 'map' ) );
	}

	/**
	 * Declares the element.
	 *
	 * @return void
	 */
	public function map() {
		if ( ! function_exists( 'vc_map' ) ) {
			return;
		}

		$global = array(
			'' => __( 'Use global setting', 'scale-ring-size' ),
		);

		$toggle = array_merge(
			$global,
			array(
				'1' => __( 'Show', 'scale-ring-size' ),
				'0' => __( 'Hide', 'scale-ring-size' ),
			)
		);

		vc_map(
			array(
				'name'        => __( 'Ring Sizer', 'scale-ring-size' ),
				'base'        => SRSZ_Shortcode::TAG,
				'category'    => __( 'Scale Ring Size', 'scale-ring-size' ),
				'icon'        => SRSZ_URL . 'assets/img/wpbakery-icon.svg',
				'description' => __( 'Self-calibrating on-screen ring size finder.', 'scale-ring-size' ),
				'params'      => array(
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Layout', 'scale-ring-size' ),
						'param_name' => 'layout',
						'value'      => array_flip(
							array_merge(
								$global,
								array(
									'stepper' => __( 'Guided steps', 'scale-ring-size' ),
									'compact' => __( 'Measuring tool only', 'scale-ring-size' ),
								)
							)
						),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Measuring methods', 'scale-ring-size' ),
						'param_name' => 'methods',
						'value'      => array_flip(
							array_merge(
								$global,
								array(
									'ring,thread' => __( 'Ring on screen and thread', 'scale-ring-size' ),
									'ring'        => __( 'Ring on screen only', 'scale-ring-size' ),
									'thread'      => __( 'Thread only', 'scale-ring-size' ),
								)
							)
						),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Intro step', 'scale-ring-size' ),
						'param_name' => 'show_intro',
						'value'      => array_flip( $toggle ),
						'group'      => __( 'Sections', 'scale-ring-size' ),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Result step', 'scale-ring-size' ),
						'param_name' => 'show_result',
						'value'      => array_flip( $toggle ),
						'group'      => __( 'Sections', 'scale-ring-size' ),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Conversion table', 'scale-ring-size' ),
						'param_name' => 'show_table',
						'value'      => array_flip( $toggle ),
						'group'      => __( 'Sections', 'scale-ring-size' ),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Tips', 'scale-ring-size' ),
						'param_name' => 'show_tips',
						'value'      => array_flip( $toggle ),
						'group'      => __( 'Sections', 'scale-ring-size' ),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'FAQ', 'scale-ring-size' ),
						'param_name' => 'show_faq',
						'value'      => array_flip( $toggle ),
						'group'      => __( 'Sections', 'scale-ring-size' ),
					),
					array(
						'type'       => 'textfield',
						'heading'    => __( 'Title', 'scale-ring-size' ),
						'param_name' => 'title',
						'group'      => __( 'Content', 'scale-ring-size' ),
					),
					array(
						'type'       => 'textarea',
						'heading'    => __( 'Subtitle', 'scale-ring-size' ),
						'param_name' => 'subtitle',
						'group'      => __( 'Content', 'scale-ring-size' ),
					),
					array(
						'type'       => 'textfield',
						'heading'    => __( 'Button label', 'scale-ring-size' ),
						'param_name' => 'cta_text',
						'group'      => __( 'Content', 'scale-ring-size' ),
					),
					array(
						'type'       => 'textfield',
						'heading'    => __( 'Button link', 'scale-ring-size' ),
						'param_name' => 'cta_url',
						'group'      => __( 'Content', 'scale-ring-size' ),
					),
					array(
						'type'        => 'colorpicker',
						'heading'     => __( 'Accent colour', 'scale-ring-size' ),
						'param_name'  => 'primary',
						'description' => __( 'Leave empty to use the colour set under Tools → Ring Sizer.', 'scale-ring-size' ),
						'group'       => __( 'Design', 'scale-ring-size' ),
					),
					array(
						'type'       => 'textfield',
						'heading'    => __( 'Extra CSS class', 'scale-ring-size' ),
						'param_name' => 'class',
						'group'      => __( 'Design', 'scale-ring-size' ),
					),
				),
			)
		);
	}
}
