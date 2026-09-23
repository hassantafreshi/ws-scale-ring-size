<?php
/**
 * Plugin Name:       WS Scale Ring Size
 * Plugin URI:        https://tafreshi.art/scale-ring-size/
 * Description:       A self-calibrating on-screen ring sizer. It reads the screen size and pixel density from the device, draws the circle at its true physical size, and lets visitors measure with a ring or a piece of thread. Ships Gutenberg, Elementor and WPBakery elements plus product-aware JSON-LD schema.
 * Version:           1.0.0
 * Requires at least: 6.1
 * Requires PHP:      7.4
 * Author:            tafreshi.art
 * Author URI:        https://tafreshi.art
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ws-scale-ring-size
 * Domain Path:       /languages
 *
 * @package WSScaleRingSize
 */

defined( 'ABSPATH' ) || exit;

define( 'SRSZ_VERSION', '1.0.0' );
define( 'SRSZ_FILE', __FILE__ );
define( 'SRSZ_DIR', plugin_dir_path( __FILE__ ) );
define( 'SRSZ_URL', plugin_dir_url( __FILE__ ) );
define( 'SRSZ_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Where the plugin is sold and downloaded. Used for the plugin row link, the
 * readme, and the optional credit line on the front end.
 */
define( 'SRSZ_PRODUCT_URL', 'https://tafreshi.art/scale-ring-size/' );

require_once SRSZ_DIR . 'includes/class-srsz-devices.php';
require_once SRSZ_DIR . 'includes/class-srsz-settings.php';
require_once SRSZ_DIR . 'includes/class-srsz-sizes.php';
require_once SRSZ_DIR . 'includes/class-srsz-render.php';
require_once SRSZ_DIR . 'includes/class-srsz-assets.php';
require_once SRSZ_DIR . 'includes/class-srsz-schema.php';
require_once SRSZ_DIR . 'includes/class-srsz-block.php';
require_once SRSZ_DIR . 'includes/class-srsz-shortcode.php';
require_once SRSZ_DIR . 'includes/class-srsz-admin.php';
require_once SRSZ_DIR . 'includes/integrations/class-srsz-elementor.php';
require_once SRSZ_DIR . 'includes/integrations/class-srsz-wpbakery.php';
require_once SRSZ_DIR . 'includes/class-srsz-plugin.php';

/**
 * Main plugin instance.
 *
 * @return SRSZ_Plugin
 */
function srsz() {
	static $instance = null;

	if ( null === $instance ) {
		$instance = new SRSZ_Plugin();
	}

	return $instance;
}

srsz()->boot();

register_activation_hook( __FILE__, array( 'SRSZ_Settings', 'on_activate' ) );
