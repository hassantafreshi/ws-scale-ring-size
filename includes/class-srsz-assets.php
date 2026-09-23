<?php
/**
 * Script and style registration.
 *
 * @package WSScaleRingSize
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers assets and enqueues them only where the sizer appears.
 */
class SRSZ_Assets {

	const FRONT_STYLE  = 'srsz-front';
	const FRONT_SCRIPT = 'srsz-front';
	const ADMIN_STYLE  = 'srsz-admin';
	const ADMIN_SCRIPT = 'srsz-admin';
	const BLOCK_SCRIPT = 'srsz-block-editor';

	/**
	 * Settings repository.
	 *
	 * @var SRSZ_Settings
	 */
	protected $settings;

	/**
	 * Constructor.
	 *
	 * @param SRSZ_Settings $settings Settings repository.
	 */
	public function __construct( SRSZ_Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ) );
	}

	/**
	 * Registers every handle. Runs on init so the block editor can reuse them.
	 *
	 * @return void
	 */
	public function register() {
		wp_register_style(
			self::FRONT_STYLE,
			SRSZ_URL . 'assets/css/srsz-front.css',
			array(),
			SRSZ_VERSION
		);

		wp_register_script(
			self::FRONT_SCRIPT,
			SRSZ_URL . 'assets/js/srsz-front.js',
			array(),
			SRSZ_VERSION,
			true
		);

		wp_register_style(
			self::ADMIN_STYLE,
			SRSZ_URL . 'assets/css/srsz-admin.css',
			array( 'wp-color-picker' ),
			SRSZ_VERSION
		);

		wp_register_script(
			self::ADMIN_SCRIPT,
			SRSZ_URL . 'assets/js/srsz-admin.js',
			array( 'jquery', 'wp-color-picker' ),
			SRSZ_VERSION,
			true
		);
	}

	/**
	 * Enqueues the front-end bundle when the current document uses the sizer.
	 *
	 * @return void
	 */
	public function maybe_enqueue() {
		if ( is_admin() ) {
			return;
		}

		$post = get_post();

		if ( ! $post instanceof WP_Post ) {
			return;
		}

		$content = (string) $post->post_content;
		$needed  = has_block( 'ws-scale-ring-size/ring-sizer', $post )
			|| has_shortcode( $content, SRSZ_Shortcode::TAG )
			|| false !== strpos( $content, 'srsz_ring_sizer' );

		/**
		 * Filters whether the front-end assets should load on this document.
		 *
		 * @param bool    $needed Detection result.
		 * @param WP_Post $post   Current post.
		 */
		if ( apply_filters( 'srsz_enqueue_front', $needed, $post ) ) {
			self::enqueue_front();
		}
	}

	/**
	 * Enqueues the front-end bundle. Safe to call during rendering.
	 *
	 * @return void
	 */
	public static function enqueue_front() {
		if ( ! wp_style_is( self::FRONT_STYLE, 'registered' ) ) {
			return;
		}

		wp_enqueue_style( self::FRONT_STYLE );
		wp_enqueue_script( self::FRONT_SCRIPT );
	}
}
