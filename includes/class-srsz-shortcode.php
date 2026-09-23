<?php
/**
 * Shortcode entry point, also used by WPBakery.
 *
 * @package WSScaleRingSize
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers [ws_scale_ring_size].
 */
class SRSZ_Shortcode {

	const TAG = 'ws_scale_ring_size';

	/**
	 * Markup renderer.
	 *
	 * @var SRSZ_Render
	 */
	protected $render;

	/**
	 * Constructor.
	 *
	 * @param SRSZ_Render $render Markup renderer.
	 */
	public function __construct( SRSZ_Render $render ) {
		$this->render = $render;
	}

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_shortcode( self::TAG, array( $this, 'handle' ) );
		add_shortcode( 'srsz_ring_sizer', array( $this, 'handle' ) );
	}

	/**
	 * Renders the shortcode.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function handle( $atts ) {
		SRSZ_Assets::enqueue_front();

		$atts = shortcode_atts( SRSZ_Render::default_atts(), is_array( $atts ) ? $atts : array(), self::TAG );

		return $this->render->render( $atts );
	}
}
