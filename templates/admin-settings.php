<?php
/**
 * Settings page template.
 *
 * @package SimpleWPAdminIPRestriction
 */

namespace SimpleWPAdminIPRestriction;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wair_current_ip = IP_Address::current();
?>
<div class="wrap">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<p>
		<strong><?php esc_html_e( 'Status:', 'simple-wp-admin-ip-restriction' ); ?></strong>
		<?php echo Plugin::enabled() ? esc_html__( 'Enabled', 'simple-wp-admin-ip-restriction' ) : esc_html__( 'Disabled', 'simple-wp-admin-ip-restriction' ); ?>
	</p>
	<p>
		<strong><?php esc_html_e( 'Current IP address:', 'simple-wp-admin-ip-restriction' ); ?></strong>
		<code><?php echo esc_html( '' !== $wair_current_ip ? $wair_current_ip : __( 'Unavailable', 'simple-wp-admin-ip-restriction' ) ); ?></code>
	</p>
	<p><?php esc_html_e( 'Save your allowed IP addresses before enabling restriction in wp-config.php.', 'simple-wp-admin-ip-restriction' ); ?></p>
	<p><code>define( 'SIMPLE_WP_ADMIN_IP_RESTRICTION', true );</code></p>
	<p><?php esc_html_e( 'Set the constant to false or remove it to disable enforcement.', 'simple-wp-admin-ip-restriction' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( Plugin::GROUP ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="wair_allowed_ips"><?php esc_html_e( 'Allowed IP addresses', 'simple-wp-admin-ip-restriction' ); ?></label>
				</th>
				<td>
					<textarea name="<?php echo esc_attr( Plugin::OPTION ); ?>" id="wair_allowed_ips" rows="10" cols="50" class="large-text code" aria-describedby="wair-allowed-ips-description"><?php echo esc_textarea( implode( "\n", Plugin::allowed_ips() ) ); ?></textarea>
					<p class="description" id="wair-allowed-ips-description"><?php esc_html_e( 'Enter one IPv4 or IPv6 address per line. Exact addresses only. An empty list blocks all admin access when enabled.', 'simple-wp-admin-ip-restriction' ); ?></p>
				</td>
			</tr>
		</table>
		<?php submit_button(); ?>
	</form>
</div>
