<?php
/**
 * Settings screen.
 *
 * @package SimpleWPAdminIPRestriction
 */

namespace SimpleWPAdminIPRestriction;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the allowlist setting.
 */
final class Settings {

	/**
	 * Registers the option with the Settings API.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			Plugin::GROUP,
			Plugin::OPTION,
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitizes the submitted allowlist.
	 *
	 * Rejects the whole submission when any entry is invalid, or when saving
	 * it would lock out the current user while enforcement is enabled.
	 *
	 * @param mixed $value Submitted value (string from the form, or array).
	 * @return string[] Sanitized allowlist, or the previous list on error.
	 */
	public static function sanitize( $value ) {
		$entries = is_string( $value ) ? preg_split( '/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY ) : $value;
		if ( ! is_array( $entries ) ) {
			return Plugin::allowed_ips();
		}

		$ips = array();
		foreach ( $entries as $entry ) {
			$ip = IP_Address::normalize( $entry );
			if ( '' === $ip ) {
				self::error( 'invalid_ip', __( 'An invalid IP address was entered. No changes were saved.', 'simple-wp-admin-ip-restriction' ) );
				return Plugin::allowed_ips();
			}
			$ips[] = $ip;
		}

		$ips     = array_values( array_unique( $ips ) );
		$current = IP_Address::current();

		// Skip the check when there is no client address (for example WP-CLI).
		if ( Plugin::enabled() && '' !== $current && ! in_array( $current, $ips, true ) ) {
			self::error( 'lockout', __( 'Keep your current IP address in the list while restriction is enabled. No changes were saved.', 'simple-wp-admin-ip-restriction' ) );
			return Plugin::allowed_ips();
		}

		return $ips;
	}

	/**
	 * Adds the settings page under Settings.
	 *
	 * @return void
	 */
	public static function menu() {
		add_options_page(
			__( 'Admin IP Restriction', 'simple-wp-admin-ip-restriction' ),
			__( 'Admin IP Restriction', 'simple-wp-admin-ip-restriction' ),
			'manage_options',
			Plugin::PAGE,
			array( self::class, 'render' )
		);
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $links;
		}

		$url = admin_url( 'options-general.php?page=' . Plugin::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'simple-wp-admin-ip-restriction' ) . '</a>' );

		return $links;
	}

	/**
	 * Renders the settings page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		require dirname( __DIR__ ) . '/templates/admin-settings.php';
	}

	/**
	 * Records a settings error when the admin helpers are loaded.
	 *
	 * @param string $code    Error code.
	 * @param string $message Translated message.
	 * @return void
	 */
	private static function error( $code, $message ) {
		if ( function_exists( 'add_settings_error' ) ) {
			add_settings_error( Plugin::OPTION, $code, $message );
		}
	}
}
