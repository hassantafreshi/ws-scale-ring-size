<?php
/**
 * Gutenberg block registration.
 *
 * @package WSScaleRingSize
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the dynamic ring-sizer block.
 */
class SRSZ_Block {

	const NAME = 'ws-scale-ring-size/ring-sizer';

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
		add_action( 'init', array( $this, 'register' ), 20 );
		add_filter( 'block_categories_all', array( $this, 'category' ), 10, 1 );
	}

	/**
	 * Adds a dedicated block category.
	 *
	 * @param array $categories Registered categories.
	 * @return array
	 */
	public function category( $categories ) {
		foreach ( $categories as $category ) {
			if ( isset( $category['slug'] ) && 'ws-scale-ring-size' === $category['slug'] ) {
				return $categories;
			}
		}

		$categories[] = array(
			'slug'  => 'ws-scale-ring-size',
			'title' => __( 'WS Scale Ring Size', 'ws-scale-ring-size' ),
			'icon'  => null,
		);

		return $categories;
	}

	/**
	 * Registers the block from its metadata file.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		register_block_type(
			SRSZ_DIR . 'blocks/ring-sizer',
			array(
				'render_callback' => array( $this, 'render_callback' ),
			)
		);
	}

	/**
	 * Server-side render.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_callback( $attributes ) {
		SRSZ_Assets::enqueue_front();

		$attributes = is_array( $attributes ) ? $attributes : array();

		$atts = array(
			'layout'         => isset( $attributes['layout'] ) ? sanitize_key( $attributes['layout'] ) : '',
			'show_intro'     => self::tri( $attributes, 'showIntro' ),
			'show_result'    => self::tri( $attributes, 'showResult' ),
			'show_table'     => self::tri( $attributes, 'showTable' ),
			'show_tips'      => self::tri( $attributes, 'showTips' ),
			'show_faq'       => self::tri( $attributes, 'showFaq' ),
			'methods'        => isset( $attributes['methods'] ) ? $attributes['methods'] : '',
			'title'          => isset( $attributes['title'] ) ? $attributes['title'] : '',
			'subtitle'       => isset( $attributes['subtitle'] ) ? $attributes['subtitle'] : '',
			'cta_text'       => isset( $attributes['ctaText'] ) ? $attributes['ctaText'] : '',
			'cta_url'        => isset( $attributes['ctaUrl'] ) ? $attributes['ctaUrl'] : '',
			'primary'        => isset( $attributes['primary'] ) ? $attributes['primary'] : '',
		);

		$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes() : '';

		return sprintf( '<div %1$s>%2$s</div>', $wrapper, $this->render->render( $atts ) );
	}

	/**
	 * Reads a three-state toggle: inherit, on or off.
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $key        Attribute name.
	 * @return string Empty string to inherit, otherwise '1' or '0'.
	 */
	protected static function tri( $attributes, $key ) {
		if ( ! array_key_exists( $key, $attributes ) || null === $attributes[ $key ] || '' === $attributes[ $key ] ) {
			return '';
		}

		return in_array( $attributes[ $key ], array( '1', 1, true, 'true' ), true ) ? '1' : '0';
	}
}
