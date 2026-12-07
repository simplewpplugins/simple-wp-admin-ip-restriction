<?php
/**
 * Plugin bootstrap and shared helpers.
 *
 * @package SimpleWPAdminIPRestriction
 */

namespace SimpleWPAdminIPRestriction;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers hooks and exposes plugin-wide helpers.
 */
final class Plugin {

	/**
	 * Option name that stores the allowlist.
	 *
	 * @var string
	 */
	public const OPTION = 'wair_allowed_ips';

	/**
	 * Settings group used by the Settings API.
	 *
	 * @var string
	 */
	public const GROUP = 'wair_settings';

	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	public const PAGE = 'wair-settings';

	/**
	 * Hooks the plugin into WordPress.
	 *
	 * @return void
	 */
	public static function init() {
		// Run before every other admin_init callback so nothing executes for blocked requests.
		add_action( 'admin_init', array( Access_Control::class, 'restrict_access' ), PHP_INT_MIN );
		add_action( 'admin_init', array( Settings::class, 'register' ) );
		add_action( 'admin_menu', array( Settings::class, 'menu' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SIMPLE_WP_ADMIN_IP_RESTRICTION_FILE ), array( Settings::class, 'action_links' ) );
	}

	/**
	 * Whether enforcement is switched on in wp-config.php.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return defined( 'SIMPLE_WP_ADMIN_IP_RESTRICTION' ) && true === SIMPLE_WP_ADMIN_IP_RESTRICTION;
	}

	/**
	 * Returns the saved allowlist as normalized IP addresses.
	 *
	 * Entries are normalized again on read so values written outside the
	 * settings screen (for example with WP-CLI) still match reliably.
	 *
	 * @return string[]
	 */
	public static function allowed_ips() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			return array();
		}

		$ips = array();
		foreach ( $saved as $entry ) {
			$ip = IP_Address::normalize( $entry );
			if ( '' !== $ip ) {
				$ips[] = $ip;
			}
		}

		return array_values( array_unique( $ips ) );
	}
}
