<?php
/**
 * Plugin bootstrapper.
 *
 * @package ScaleRingSize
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

		$this->register_translations();

		add_filter( 'plugin_action_links_' . SRSZ_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Points WordPress at the bundled translations.
	 *
	 * Since 4.6 WordPress loads a text domain the first time a string is asked
	 * for, so load_plugin_textdomain() is unnecessary work and loads the
	 * catalogue earlier than needed. All the loader is missing is the location
	 * of the files that ship with the plugin, which is what this registers.
	 * Translations installed into wp-content/languages/plugins still win.
	 *
	 * @return void
	 */
	public function register_translations() {
		if ( ! isset( $GLOBALS['wp_textdomain_registry'] ) ) {
			return;
		}

		$registry = $GLOBALS['wp_textdomain_registry'];

		if ( ! is_object( $registry ) || ! method_exists( $registry, 'set_custom_path' ) ) {
			return;
		}

		$registry->set_custom_path( 'scale-ring-size', SRSZ_DIR . 'languages' );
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
				esc_html__( 'Settings', 'scale-ring-size' )
			)
		);

		return $links;
	}
}
