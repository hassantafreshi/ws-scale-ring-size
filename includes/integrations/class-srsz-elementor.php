<?php
/**
 * Elementor integration.
 *
 * @package WSScaleRingSize
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Elementor widget and its category.
 */
class SRSZ_Elementor {

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
	}

	/**
	 * Adds a widget category.
	 *
	 * @param object $manager Elementor elements manager.
	 * @return void
	 */
	public function register_category( $manager ) {
		if ( ! is_object( $manager ) || ! method_exists( $manager, 'add_category' ) ) {
			return;
		}

		$manager->add_category(
			'ws-scale-ring-size',
			array(
				'title' => __( 'WS Scale Ring Size', 'ws-scale-ring-size' ),
				'icon'  => 'eicon-circle-o',
			)
		);
	}

	/**
	 * Registers the widget class.
	 *
	 * @param object $widgets_manager Elementor widgets manager.
	 * @return void
	 */
	public function register_widget( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		require_once __DIR__ . '/class-srsz-elementor-widget.php';

		$widgets_manager->register( new SRSZ_Elementor_Widget() );
	}
}
