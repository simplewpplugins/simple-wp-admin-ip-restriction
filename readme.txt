=== Simple WP Admin IP Restriction ===
Contributors: simplewpplugins, aswingiri
Tags: security, admin, ip restriction, access control, allowlist
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lock the WordPress admin area to trusted IP addresses. Enforcement is switched on from wp-config.php, so undoing a lockout takes one line.

== Description ==

**Simple WP Admin IP Restriction** keeps the WordPress dashboard (`/wp-admin/`) closed to every IP address except the ones you trust. Visitors from any other address get an HTTP 403 "Forbidden" response, even if they have a valid username, password or stolen login cookie.

The plugin is deliberately small. It has no firewall rules to tune, no external services and no tracking. It does one job: if the request is for the admin area and it does not come from an allowed IP address, it is refused.

= Why a wp-config.php switch? =

Most IP restriction plugins can lock you out the moment you click "Save". This plugin separates *configuring* the allowlist from *enforcing* it:

1. You save your trusted IP addresses on a normal settings screen. Nothing is blocked yet.
2. You turn enforcement on by adding one line to `wp-config.php`.
3. If anything ever goes wrong, you remove that line (by FTP, SFTP, SSH or your host's file manager) and access is restored immediately. No database editing, no plugin folder renaming.

= Features =

* Allowlist of individual IPv4 and IPv6 addresses, managed under **Settings > Admin IP Restriction**.
* Enforcement controlled only by the `SIMPLE_WP_ADMIN_IP_RESTRICTION` constant in `wp-config.php`.
* Shows your current IP address and whether enforcement is enabled.
* Lockout protection: while enforcement is on, you can't save a list that leaves out your own IP address.
* Every entry is validated. If any line is invalid, nothing is saved and you get a clear error.
* Addresses are normalized, so `2001:DB8:0:0::1` and `2001:db8::1`, or `::ffff:192.0.2.1` and `192.0.2.1`, are treated as the same address.
* Blocked requests get a non-cacheable HTTP 403 response.
* Front-end features that use `admin-ajax.php` or `admin-post.php` (forms, carts, live search and so on) keep working for visitors and regular users.
* Administrators are blocked from `admin-ajax.php` and `admin-post.php` too when they connect from an untrusted IP address, so a stolen admin session can't reach admin-only AJAX handlers.
* Trusts only the IP address reported by your web server (`REMOTE_ADDR`). Spoofable headers such as `X-Forwarded-For` are ignored.
* Translation ready.
* Removes its data when you delete the plugin.

= What this plugin does not do =

This plugin is an admin access gate, not a full firewall. Please read this list before relying on it:

* It does **not** restrict `wp-login.php`. Your login page is still reachable. Logging in from an untrusted IP succeeds, but the dashboard is then refused. Pair this plugin with strong passwords and two-factor authentication.
* It does **not** restrict the REST API (`/wp-json/`), XML-RPC, cron or static files.
* It does **not** support IP ranges or CIDR notation (for example `192.0.2.0/24`). Only exact addresses are accepted.
* `admin-ajax.php` and `admin-post.php` stay open to visitors and non-administrators, because many themes and plugins depend on them on the front end. The code behind them must check permissions and nonces itself, as WordPress requires.
* If your IP address changes often (for example on a home broadband connection or a mobile network), you'll need to update the list each time it changes, or use a VPN with a static IP address.

== Installation ==

**Before you start:** make sure you can edit `wp-config.php` by FTP, SFTP, SSH or your hosting control panel. That is your recovery route.

1. Install the plugin from **Plugins > Add New** by searching for "Simple WP Admin IP Restriction", or upload the plugin folder to `/wp-content/plugins/`.
2. Activate the plugin from the **Plugins** screen.
3. Go to **Settings > Admin IP Restriction**. Your current IP address is shown on the screen.
4. Enter every trusted IP address, one per line, **including your own**, and click **Save Changes**.
5. Open `wp-config.php` and add this line **above** the line that says `/* That's all, stop editing! */`:

`define( 'SIMPLE_WP_ADMIN_IP_RESTRICTION', true );`

6. Check that you can still open the dashboard. Then test from a different network (for example your phone with Wi-Fi switched off). You should see a "Forbidden" message there.

We recommend trying it on a staging site first.

== Frequently Asked Questions ==

= I'm locked out. How do I get back in? =

Edit `wp-config.php` by FTP, SFTP, SSH or your host's file manager, and either delete the `SIMPLE_WP_ADMIN_IP_RESTRICTION` line or change `true` to `false`. Enforcement stops immediately. Then update your allowed IP addresses and turn it back on.

If you have WP-CLI, you can also replace the list without logging in:

`wp option update wair_allowed_ips '["203.0.113.10"]' --format=json`

= Which IP address should I add? =

The settings screen shows the IP address WordPress sees for your connection. Add that one. If you work from several places (office, home, VPN), add each one.

= The settings screen shows the wrong IP address, or the same address for every visitor =

Your site is probably behind a proxy, load balancer or CDN such as Cloudflare. WordPress then sees the proxy's address instead of yours. The plugin deliberately ignores headers like `X-Forwarded-For`, because anyone can fake them.

The safe fix is to configure your web server to restore the real visitor IP into `REMOTE_ADDR`, for example with nginx's `real_ip` module, Apache's `mod_remoteip`, or your host's "real IP" setting. Your hosting provider can help. Do not enable restriction until the screen shows your real IP address.

= Does it support IP ranges or wildcards? =

No. Only exact IPv4 and IPv6 addresses are supported. This keeps the plugin simple and easy to audit.

= Who exactly gets blocked? =

When enforcement is on and the request comes from an IP address that isn't on the list:

* All `/wp-admin/` pages are refused with HTTP 403, for every user role.
* `admin-ajax.php` and `admin-post.php` requests are refused for administrators (users with the `manage_options` capability). Visitors and other roles can still use them, so front-end features keep working.
* Visitors who aren't logged in and try to open `/wp-admin/` are sent to the login page as usual.

= Can I change who is blocked on admin-ajax.php and admin-post.php? =

Yes. Developers can use the `simple_wp_admin_ip_restriction_endpoint_capability` filter to choose a different capability, or return an empty string to leave those two endpoints open to everyone:

`add_filter( 'simple_wp_admin_ip_restriction_endpoint_capability', function () { return 'edit_posts'; } );`

= Does it work on Multisite? =

Yes. Each site has its own allowlist, but the `wp-config.php` constant applies to the whole network. Before you enable it, save allowed IP addresses on **every** site whose dashboard you need, including the main site. The network admin screens use the main site's list.

= What happens if I save an empty list? =

If enforcement is off, the list is saved empty and nothing is blocked. If enforcement is on, the save is rejected because it would lock you out. (If the list is somehow empty while enforcement is on, every admin request is refused until you disable the constant.)

= Does the plugin slow down my site? =

No. It runs only on admin requests and does a single option lookup. It adds nothing to front-end page loads.

= Does it send data anywhere or use cookies? =

No. The plugin makes no external requests, sets no cookies and stores nothing except your allowlist in the WordPress options table.

= What happens when I delete the plugin? =

The saved allowlist is removed from the database (from every site on Multisite). The `wp-config.php` constant is not touched. You can remove it yourself; it does nothing without the plugin.

== Screenshots ==

1. The settings screen, showing enforcement status, your current IP address and the allowlist.

== Changelog ==

= 1.2.0 =
* Security: administrators connecting from an untrusted IP are now also blocked on `admin-ajax.php` and `admin-post.php`. Visitors and other roles are unaffected.
* Security: the access check now runs before every other `admin_init` callback.
* New: IPv4-mapped IPv6 addresses (`::ffff:192.0.2.1`) match their IPv4 entry.
* New: "Settings" link on the Plugins screen.
* New: `simple_wp_admin_ip_restriction_endpoint_capability` filter.
* Fix: allowlist values written outside the settings screen (for example with WP-CLI) are normalized before matching.
* Fix: the lockout check no longer blocks WP-CLI updates, where there is no client IP address.
* Code now follows the WordPress Coding Standards, with full inline documentation.

= 1.1.0 =
* Modular architecture, translation support, uninstall cleanup and documentation.

= 1.0.0 =
* Initial implementation.

== Upgrade Notice ==

= 1.2.0 =
Administrators on untrusted IP addresses are now also blocked on admin-ajax.php and admin-post.php. Front-end features for visitors are unaffected.
