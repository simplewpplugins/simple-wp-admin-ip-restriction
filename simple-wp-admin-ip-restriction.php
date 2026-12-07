<?php
/**
 * Plugin Name:       Simple WP Admin IP Restriction
 * Plugin URI:        https://wordpress.org/plugins/simple-wp-admin-ip-restriction/
 * Description:       Restrict WordPress admin pages to trusted IP addresses, with enforcement switched on only through a wp-config.php constant.
 * Version:           1.2.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Simple Plugins
 * Author URI:        https://github.com/simplewpplugins
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       simple-wp-admin-ip-restriction
 * Domain Path:       /languages
 *
 * @package SimpleWPAdminIPRestriction
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SIMPLE_WP_ADMIN_IP_RESTRICTION_VERSION', '1.2.0' );
define( 'SIMPLE_WP_ADMIN_IP_RESTRICTION_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-plugin.php';
require_once __DIR__ . '/includes/class-ip-address.php';
require_once __DIR__ . '/includes/class-access-control.php';
require_once __DIR__ . '/includes/class-settings.php';

\SimpleWPAdminIPRestriction\Plugin::init();
