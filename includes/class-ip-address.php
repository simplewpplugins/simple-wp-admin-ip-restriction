<?php
/**
 * IP address helpers.
 *
 * @package SimpleWPAdminIPRestriction
 */

namespace SimpleWPAdminIPRestriction;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates, normalizes and detects IP addresses.
 */
final class IP_Address {

	/**
	 * Normalizes an IPv4 or IPv6 address to its canonical text form.
	 *
	 * IPv4-mapped IPv6 addresses (::ffff:192.0.2.1) are converted to plain
	 * IPv4 so dual-stack servers match IPv4 allowlist entries.
	 *
	 * @param mixed $ip Raw value.
	 * @return string Canonical address, or an empty string when invalid.
	 */
	public static function normalize( $ip ) {
		if ( ! is_string( $ip ) ) {
			return '';
		}

		$ip = trim( $ip, " \t\n\r\0\x0B" );
		if ( false === filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return '';
		}

		$packed = inet_pton( $ip );
		if ( false === $packed ) {
			return '';
		}

		if ( 16 === strlen( $packed ) && 0 === strpos( $packed, str_repeat( "\0", 10 ) . "\xff\xff" ) ) {
			$packed = substr( $packed, 12 );
		}

		$normalized = inet_ntop( $packed );

		return false === $normalized ? '' : $normalized;
	}

	/**
	 * Returns the current client IP address.
	 *
	 * Only REMOTE_ADDR is trusted. Forwarding headers such as
	 * X-Forwarded-For are client-controlled and are deliberately ignored.
	 *
	 * @return string Canonical address, or an empty string when unavailable.
	 */
	public static function current() {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		return self::normalize( $remote );
	}
}
