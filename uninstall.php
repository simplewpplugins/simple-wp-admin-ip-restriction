<?php
/**
 * Removes plugin data when the plugin is deleted.
 *
 * The wp-config.php constant is left untouched.
 *
 * @package SimpleWPAdminIPRestriction
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	$wair_batch  = 100;
	$wair_offset = 0;

	do {
		$wair_site_ids = get_sites(
			array(
				'fields'  => 'ids',
				'number'  => $wair_batch,
				'offset'  => $wair_offset,
				'orderby' => 'id',
				'order'   => 'ASC',
			)
		);

		foreach ( $wair_site_ids as $wair_site_id ) {
			switch_to_blog( $wair_site_id );
			delete_option( 'wair_allowed_ips' );
			restore_current_blog();
		}

		$wair_offset += $wair_batch;
		$wair_count   = count( $wair_site_ids );
	} while ( $wair_count === $wair_batch );
} else {
	delete_option( 'wair_allowed_ips' );
}
