<?php
/**
 * WPBakery Page Builder integration.
 *
 * @package WSScaleRingSize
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
			'' => __( 'Use global setting', 'ws-scale-ring-size' ),
		);

		$toggle = array_merge(
			$global,
			array(
				'1' => __( 'Show', 'ws-scale-ring-size' ),
				'0' => __( 'Hide', 'ws-scale-ring-size' ),
			)
		);

		vc_map(
			array(
				'name'        => __( 'Ring Sizer', 'ws-scale-ring-size' ),
				'base'        => SRSZ_Shortcode::TAG,
				'category'    => __( 'WS Scale Ring Size', 'ws-scale-ring-size' ),
				'icon'        => SRSZ_URL . 'assets/img/wpbakery-icon.svg',
				'description' => __( 'Self-calibrating on-screen ring size finder.', 'ws-scale-ring-size' ),
				'params'      => array(
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Layout', 'ws-scale-ring-size' ),
						'param_name' => 'layout',
						'value'      => array_flip(
							array_merge(
								$global,
								array(
									'stepper' => __( 'Guided steps', 'ws-scale-ring-size' ),
									'compact' => __( 'Measuring tool only', 'ws-scale-ring-size' ),
								)
							)
						),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Measuring methods', 'ws-scale-ring-size' ),
						'param_name' => 'methods',
						'value'      => array_flip(
							array_merge(
								$global,
								array(
									'ring,thread' => __( 'Ring on screen and thread', 'ws-scale-ring-size' ),
									'ring'        => __( 'Ring on screen only', 'ws-scale-ring-size' ),
									'thread'      => __( 'Thread only', 'ws-scale-ring-size' ),
								)
							)
						),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Intro step', 'ws-scale-ring-size' ),
						'param_name' => 'show_intro',
						'value'      => array_flip( $toggle ),
						'group'      => __( 'Sections', 'ws-scale-ring-size' ),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Result step', 'ws-scale-ring-size' ),
						'param_name' => 'show_result',
						'value'      => array_flip( $toggle ),
						'group'      => __( 'Sections', 'ws-scale-ring-size' ),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Conversion table', 'ws-scale-ring-size' ),
						'param_name' => 'show_table',
						'value'      => array_flip( $toggle ),
						'group'      => __( 'Sections', 'ws-scale-ring-size' ),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Tips', 'ws-scale-ring-size' ),
						'param_name' => 'show_tips',
						'value'      => array_flip( $toggle ),
						'group'      => __( 'Sections', 'ws-scale-ring-size' ),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'FAQ', 'ws-scale-ring-size' ),
						'param_name' => 'show_faq',
						'value'      => array_flip( $toggle ),
						'group'      => __( 'Sections', 'ws-scale-ring-size' ),
					),
					array(
						'type'       => 'textfield',
						'heading'    => __( 'Title', 'ws-scale-ring-size' ),
						'param_name' => 'title',
						'group'      => __( 'Content', 'ws-scale-ring-size' ),
					),
					array(
						'type'       => 'textarea',
						'heading'    => __( 'Subtitle', 'ws-scale-ring-size' ),
						'param_name' => 'subtitle',
						'group'      => __( 'Content', 'ws-scale-ring-size' ),
					),
					array(
						'type'       => 'textfield',
						'heading'    => __( 'Button label', 'ws-scale-ring-size' ),
						'param_name' => 'cta_text',
						'group'      => __( 'Content', 'ws-scale-ring-size' ),
					),
					array(
						'type'       => 'textfield',
						'heading'    => __( 'Button link', 'ws-scale-ring-size' ),
						'param_name' => 'cta_url',
						'group'      => __( 'Content', 'ws-scale-ring-size' ),
					),
					array(
						'type'        => 'colorpicker',
						'heading'     => __( 'Accent colour', 'ws-scale-ring-size' ),
						'param_name'  => 'primary',
						'description' => __( 'Leave empty to use the colour set under Tools → Ring Sizer.', 'ws-scale-ring-size' ),
						'group'       => __( 'Design', 'ws-scale-ring-size' ),
					),
					array(
						'type'       => 'textfield',
						'heading'    => __( 'Extra CSS class', 'ws-scale-ring-size' ),
						'param_name' => 'class',
						'group'      => __( 'Design', 'ws-scale-ring-size' ),
					),
				),
			)
		);
	}
}
