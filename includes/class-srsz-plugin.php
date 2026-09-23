<?php
/**
 * Plugin bootstrapper.
 *
 * @package WSScaleRingSize
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires every subsystem to WordPress.
 */
class SRSZ_Plugin {

	/**
	 * Settings repository.
	 *
	 * @var SRSZ_Settings
	 */
	public $settings;

	/**
	 * Asset manager.
	 *
	 * @var SRSZ_Assets
	 */
	public $assets;

	/**
	 * Markup renderer.
	 *
	 * @var SRSZ_Render
	 */
	public $render;

	/**
	 * Structured data emitter.
	 *
	 * @var SRSZ_Schema
	 */
	public $schema;

	/**
	 * Registers hooks. Safe to call once.
	 *
	 * @return void
	 */
	public function boot() {
		static $booted = false;

		if ( $booted ) {
			return;
		}

		$booted = true;

		$this->settings = new SRSZ_Settings();
		$this->render   = new SRSZ_Render( $this->settings );
		$this->assets   = new SRSZ_Assets( $this->settings );
		$this->schema   = new SRSZ_Schema( $this->settings );

		$this->assets->hooks();
		$this->schema->hooks();

		( new SRSZ_Block( $this->render ) )->hooks();
		( new SRSZ_Shortcode( $this->render ) )->hooks();
		( new SRSZ_Admin( $this->settings, $this->render ) )->hooks();
		( new SRSZ_Elementor() )->hooks();
		( new SRSZ_WPBakery() )->hooks();

		add_filter( 'plugin_action_links_' . SRSZ_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Adds a settings shortcut on the plugins screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url = admin_url( 'tools.php?page=' . SRSZ_Admin::PAGE_SLUG );

		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( $url ),
				esc_html__( 'Settings', 'ws-scale-ring-size' )
			)
		);

		return $links;
	}
}
