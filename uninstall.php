<?php
/**
 * Removes every trace of the plugin.
 *
 * @package WSScaleRingSize
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Deletes the plugin option, across every site on a network install.
 *
 * The work is wrapped in a function so the loop variables stay out of the
 * global scope, which is shared with whatever else runs during uninstall.
 *
 * @return void
 */
function srsz_uninstall_cleanup() {
	$option = 'srsz_settings';

	if ( ! is_multisite() ) {
		delete_option( $option );

		return;
	}

	$sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $sites as $site ) {
		switch_to_blog( $site );
		delete_option( $option );
		restore_current_blog();
	}
}

srsz_uninstall_cleanup();
