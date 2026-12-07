<?php
/**
 * Access enforcement.
 *
 * @package SimpleWPAdminIPRestriction
 */

namespace SimpleWPAdminIPRestriction;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Blocks admin requests from IP addresses that are not on the allowlist.
 */
final class Access_Control {

	/**
	 * Enforces the allowlist on admin requests.
	 *
	 * Hooked to admin_init at the earliest priority.
	 *
	 * @return void
	 */
	public static function restrict_access() {
		if ( ! Plugin::enabled() || ! is_admin() ) {
			return;
		}

		if ( self::is_allowed( IP_Address::current() ) ) {
			return;
		}

		// admin-ajax.php and admin-post.php also serve front-end features for
		// visitors and ordinary users, so they stay open for them. Privileged
		// users are still blocked there to stop a stolen administrator session
		// from reaching admin-only handlers from an untrusted address.
		if ( self::is_shared_endpoint() && ! self::is_privileged_user() ) {
			return;
		}

		nocache_headers();
		wp_die(
			esc_html__( 'Access to the administration area is not permitted from your IP address.', 'simple-wp-admin-ip-restriction' ),
			esc_html__( 'Forbidden', 'simple-wp-admin-ip-restriction' ),
			array( 'response' => 403 )
		);
	}

	/**
	 * Whether an address is on the allowlist.
	 *
	 * @param string $ip Normalized IP address.
	 * @return bool
	 */
	private static function is_allowed( $ip ) {
		return '' !== $ip && in_array( $ip, Plugin::allowed_ips(), true );
	}

	/**
	 * Whether the request targets admin-ajax.php or admin-post.php.
	 *
	 * @return bool
	 */
	private static function is_shared_endpoint() {
		global $pagenow;

		return wp_doing_ajax() || in_array( $pagenow, array( 'admin-ajax.php', 'admin-post.php' ), true );
	}

	/**
	 * Whether the logged-in user holds the privileged capability.
	 *
	 * @return bool
	 */
	private static function is_privileged_user() {
		/**
		 * Filters the capability that is blocked on admin-ajax.php and
		 * admin-post.php from addresses outside the allowlist.
		 *
		 * Return an empty string to leave these endpoints open to everyone.
		 *
		 * @since 1.2.0
		 *
		 * @param string $capability Capability name. Default 'manage_options'.
		 */
		$capability = apply_filters( 'simple_wp_admin_ip_restriction_endpoint_capability', 'manage_options' );

		return is_string( $capability ) && '' !== $capability && is_user_logged_in() && current_user_can( $capability );
	}
}
