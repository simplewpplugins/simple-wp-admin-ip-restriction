# simple-wp-admin-ip-restriction

## Description

# Simple WP Admin IP Restriction

[![WordPress Plugin Version](https://img.shields.io/wordpress/plugin/v/simple-wp-admin-ip-restriction)](https://wordpress.org/plugins/simple-wp-admin-ip-restriction/)
[![WordPress Tested](https://img.shields.io/wordpress/plugin/tested/simple-wp-admin-ip-restriction)](https://wordpress.org/plugins/simple-wp-admin-ip-restriction/)
[![PHP](https://img.shields.io/badge/php-%E2%89%A5%207.4-8892bf)](https://www.php.net/)
[![License: GPL v2+](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](https://www.gnu.org/licenses/gpl-2.0.html)
[![Coding Standards](https://github.com/simplewpplugins/simple-wp-admin-ip-restriction/actions/workflows/phpcs.yml/badge.svg)](https://github.com/simplewpplugins/simple-wp-admin-ip-restriction/actions/workflows/phpcs.yml)

Lock the WordPress admin area (`/wp-admin/`) to a list of trusted IP addresses. Requests from any other address get **HTTP 403 Forbidden**, even with a valid password or a stolen login cookie.

Enforcement is switched on **only** from `wp-config.php`, so saving a bad list in the dashboard can never lock you out, and recovering from a lockout means editing one line.

![Settings screen](.wordpress-org/screenshot-1.png)

---

## Contents

- [Features](#features)
- [How it works](#how-it-works)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Recovering from a lockout](#recovering-from-a-lockout)
- [Behind a proxy, load balancer or Cloudflare](#behind-a-proxy-load-balancer-or-cloudflare)
- [Who is blocked, exactly?](#who-is-blocked-exactly)
- [Multisite](#multisite)
- [WP-CLI](#wp-cli)
- [Hooks](#hooks)
- [Security model and limitations](#security-model-and-limitations)
- [Development](#development)
- [Releasing to WordPress.org](#releasing-to-wordpressorg)
- [Contributing](#contributing)
- [License](#license)

---

## Features

- Allowlist of exact **IPv4 and IPv6** addresses, managed under **Settings → Admin IP Restriction**.
- **Two-step safety:** save the list in the dashboard, then enable enforcement with a `wp-config.php` constant.
- **Lockout protection:** while enforcement is on, a list that leaves out your current IP address is rejected.
- **All-or-nothing validation:** one invalid line means nothing is saved, and you see a clear error.
- **Normalization:** `2001:DB8:0:0::1` → `2001:db8::1` and `::ffff:192.0.2.1` → `192.0.2.1`, so equivalent addresses always match.
- **Spoof-resistant:** trusts only `REMOTE_ADDR` and never `X-Forwarded-For` or similar headers.
- **Front end keeps working:** `admin-ajax.php` and `admin-post.php` stay open to visitors and ordinary users, but are closed to administrators on untrusted IP addresses.
- Non-cacheable 403 responses.
- No external requests, no tracking, no cookies, and no custom database tables.
- Translation-ready. Removes its data on uninstall (on every site in Multisite).

## How it works

```
Request to /wp-admin/*
        │
        ▼
Is SIMPLE_WP_ADMIN_IP_RESTRICTION === true ? ── no ──► allow (plugin inactive)
        │ yes
        ▼
Is REMOTE_ADDR on the allowlist? ─────────────── yes ─► allow
        │ no
        ▼
Is it admin-ajax.php / admin-post.php
and the user is NOT an administrator? ────────── yes ─► allow (front-end features)
        │ no
        ▼
   403 Forbidden
```

The check runs on `admin_init` at the earliest possible priority (`PHP_INT_MIN`), so no other `admin_init` callback runs for a blocked request. Visitors who aren't logged in still get WordPress's normal redirect to `wp-login.php`, which runs before `admin_init`.

## Requirements

| | Minimum |
|---|---|
| WordPress | 6.2 |
| PHP | 7.4 |
| Tested up to | WordPress 7.1 |

## Installation

> **Before you start**, make sure you can edit `wp-config.php` by SFTP, SSH or your host's file manager. That is your recovery route.

### From WordPress.org (recommended)

1. In your dashboard go to **Plugins → Add New**, search for **Simple WP Admin IP Restriction**, then install and activate it.

### From GitHub

1. Download the latest release ZIP from the [Releases page](https://github.com/simplewpplugins/simple-wp-admin-ip-restriction/releases).
2. Upload it via **Plugins → Add New → Upload Plugin**, then activate it.

Or clone it directly:

```bash
cd wp-content/plugins
git clone https://github.com/simplewpplugins/simple-wp-admin-ip-restriction.git
```

## Configuration

### 1. Save your allowlist

Go to **Settings → Admin IP Restriction**. The screen shows the IP address WordPress currently sees for you. Enter every trusted address, one per line (commas and spaces also work), **including your own**, and click **Save Changes**.

```
203.0.113.10
198.51.100.24
2001:db8:85a3::8a2e:370:7334
```

### 2. Turn on enforcement

Add this to `wp-config.php` **above** `/* That's all, stop editing! */`:

```php
define( 'SIMPLE_WP_ADMIN_IP_RESTRICTION', true );
```

Only the boolean `true` enables enforcement. `'true'`, `1` or any other value leaves it off.

### 3. Test it

- Reload the dashboard. It should still work.
- Open `/wp-admin/` from a different network (for example your phone with Wi-Fi off). You should see **"Access to the administration area is not permitted from your IP address."**

Try it on staging first if you can.

## Recovering from a lockout

Edit `wp-config.php` and either delete the line or set it to `false`:

```php
define( 'SIMPLE_WP_ADMIN_IP_RESTRICTION', false );
```

Access is restored immediately. Fix the list, then turn enforcement back on.

With WP-CLI you can also replace the list directly (see [WP-CLI](#wp-cli)).

## Behind a proxy, load balancer or Cloudflare

If the settings screen shows your proxy's address, or the same address for everyone, your site sits behind a reverse proxy. The plugin **deliberately ignores** `X-Forwarded-For`, `CF-Connecting-IP` and similar headers, because any client can send them.

Fix it at the web server so that `REMOTE_ADDR` holds the real client IP, and accept the header **only from your proxy's IP ranges**:

**nginx** ([`ngx_http_realip_module`](https://nginx.org/en/docs/http/ngx_http_realip_module.html))

```nginx
# Repeat for each of your proxy's / CDN's published ranges.
set_real_ip_from 173.245.48.0/20;
real_ip_header   CF-Connecting-IP;   # or X-Forwarded-For
```

**Apache** ([`mod_remoteip`](https://httpd.apache.org/docs/current/mod/mod_remoteip.html))

```apache
RemoteIPHeader CF-Connecting-IP
RemoteIPTrustedProxy 173.245.48.0/20
```

Many managed hosts have a "real IP" or "Cloudflare" toggle that does this for you. **Don't enable enforcement until the settings screen shows your real public IP address.**

## Who is blocked, exactly?

With enforcement on and a request from an address **not** on the list:

| Request | Not logged in | Subscriber / Editor / etc. | Administrator (`manage_options`) |
|---|---|---|---|
| `/wp-admin/*` pages | Redirected to login | **403** | **403** |
| `admin-ajax.php` | Allowed | Allowed | **403** |
| `admin-post.php` | Allowed | Allowed | **403** |
| Front end, `wp-login.php`, REST API, XML-RPC | Allowed | Allowed | Allowed |

The capability used for the `admin-ajax.php` / `admin-post.php` rule can be changed with a [filter](#hooks).

## Multisite

- Each site keeps its **own** allowlist (`wair_allowed_ips` option).
- The `wp-config.php` constant applies to the **whole network**.
- Network Admin screens (`/wp-admin/network/`) use the **main site's** list.
- Before enabling, save allowed addresses on every site whose dashboard you need.
- On uninstall, the option is removed from every site.

## WP-CLI

```bash
# Show the list
wp option get wair_allowed_ips --format=json

# Replace the list
wp option update wair_allowed_ips '["203.0.113.10","2001:db8::1"]' --format=json

# Multisite: a specific site
wp option update wair_allowed_ips '["203.0.113.10"]' --format=json --url=example.com/site2
```

Values written this way are normalized whenever they are read, so letter case and IPv4-mapped forms still match.

## Hooks

### `simple_wp_admin_ip_restriction_endpoint_capability`

Filters the capability that is blocked on `admin-ajax.php` and `admin-post.php` from untrusted IP addresses. Default: `manage_options`.

```php
// Also block editors and authors on admin-ajax/admin-post from untrusted IPs.
add_filter( 'simple_wp_admin_ip_restriction_endpoint_capability', function () {
	return 'edit_posts';
} );

// Restore pre-1.2.0 behaviour: never block these endpoints.
add_filter( 'simple_wp_admin_ip_restriction_endpoint_capability', '__return_empty_string' );
```

Put customizations in a must-use plugin (`wp-content/mu-plugins/`) so they load before this plugin.

## Security model and limitations

This plugin is a focused **admin access gate**, not a web application firewall.

**What it protects:** every `/wp-admin/` screen for every role, plus admin-only AJAX and `admin-post` handlers for administrators. Even with a stolen admin session cookie, nobody on an untrusted IP can reach the dashboard.

**What it does not protect:**

- **`wp-login.php`**: login still works from any IP (the dashboard is then refused). Use strong passwords and 2FA.
- **REST API (`/wp-json/`)** and **XML-RPC**: unaffected. Consider disabling XML-RPC and limiting REST access with a separate tool if that matters to you.
- **IP ranges / CIDR**: not supported, by design.
- **Dynamic IPs**: if your IP address changes, you'll need to update the list each time. A VPN with a static exit IP address avoids this.
- Server-level protection (web server rules or a WAF) is still the strongest layer. This plugin is a convenient, auditable layer inside WordPress.

**Implementation notes for reviewers:**

- No direct database queries; storage uses the Options API via `register_setting()` with a strict `sanitize_callback`.
- The form posts to `options.php`, so the nonce (`settings_fields()`) and `manage_options` capability checks are handled by core.
- All output is escaped (`esc_html`, `esc_attr`, `esc_textarea`, `esc_url`).
- `$_SERVER['REMOTE_ADDR']` is unslashed, sanitized, then validated with `FILTER_VALIDATE_IP` and canonicalized with `inet_pton`/`inet_ntop`.
- `show_in_rest` is `false`, so the allowlist is never exposed through the REST API.

Found a security issue? Please **don't** open a public issue. Email the maintainers or use [GitHub private vulnerability reporting](https://github.com/simplewpplugins/simple-wp-admin-ip-restriction/security/advisories/new).

## Development

```
simple-wp-admin-ip-restriction/
├── simple-wp-admin-ip-restriction.php   # Plugin header + bootstrap
├── uninstall.php                        # Removes the option (all sites)
├── includes/
│   ├── class-plugin.php                 # Hooks, constant check, allowlist read
│   ├── class-ip-address.php             # Validation + normalization + REMOTE_ADDR
│   ├── class-access-control.php         # The 403 gate
│   └── class-settings.php               # Settings API, sanitization, menu
├── templates/admin-settings.php         # Settings screen markup
├── languages/                           # .pot file
├── readme.txt                           # WordPress.org readme
└── .wordpress-org/                      # Screenshots, banners, icons for the directory
```

### Coding standards

```bash
composer install
composer lint        # PHPCS with WordPress Coding Standards + PHPCompatibilityWP
composer lint:fix    # Auto-fix what PHPCBF can
```

CI runs the same checks on every push and pull request (`.github/workflows/phpcs.yml`).

Before each release, also run the official [Plugin Check](https://wordpress.org/plugins/plugin-check/) plugin on a test site.

### Translations

Regenerate the template after changing strings:

```bash
wp i18n make-pot . languages/simple-wp-admin-ip-restriction.pot
```

Once the plugin is live, translations are managed on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/simple-wp-admin-ip-restriction/).

## Releasing to WordPress.org

Files listed in `.distignore` (this README, CI config, Composer files and so on) are never shipped to WordPress.org.

1. Bump the version in **three places**: the `Version:` header and `SIMPLE_WP_ADMIN_IP_RESTRICTION_VERSION` in `simple-wp-admin-ip-restriction.php`, and `Stable tag:` in `readme.txt`.
2. Add a `== Changelog ==` entry (and an `== Upgrade Notice ==` if relevant) in `readme.txt`.
3. Commit, then tag and push: `git tag 1.2.1 && git push origin 1.2.1`.
4. The **Deploy to WordPress.org** workflow publishes the tag to SVN `trunk/` and `tags/<version>/`, and syncs `.wordpress-org/` to SVN `assets/`.

One-time setup: add `SVN_USERNAME` and `SVN_PASSWORD` as repository secrets (**Settings → Secrets and variables → Actions**). The password is the SVN password from your WordPress.org profile (**Account & Security**).

To update only `readme.txt` or assets (for example to bump "Tested up to"), push to `main`. The **Update readme/assets** workflow handles it without a new release.

### Directory assets (`.wordpress-org/`)

| File | Size | Purpose |
|---|---|---|
| `screenshot-1.png` | any | Matches `1.` under `== Screenshots ==` |
| `banner-772x250.png` | 772×250 | Plugin page header |
| `banner-1544x500.png` | 1544×500 | Retina header |
| `icon-128x128.png` | 128×128 | Search results icon |
| `icon-256x256.png` | 256×256 | Retina icon |

## Contributing

Issues and pull requests are welcome.

1. Fork and create a branch: `git checkout -b fix/my-change`.
2. Keep `composer lint` passing.
3. Describe what you changed and how you tested it (ideally on both an allowed and a blocked IP address).

For support questions, please use the [WordPress.org support forum](https://wordpress.org/support/plugin/simple-wp-admin-ip-restriction/).

## License

GPL-2.0-or-later. See [GNU GPL v2](https://www.gnu.org/licenses/gpl-2.0.html).

Made by [Simple Plugins](https://github.com/simplewpplugins).

## Installation

## Installation

> **Before you start:** make sure you can edit `wp-config.php` by SFTP, SSH or your host's file manager. That is your recovery route if you ever lock yourself out.

### Step 1: Install the plugin

Choose one method.

**A. From the WordPress dashboard (recommended)**
1. Go to **Plugins → Add New Plugin**.
2. Search for **Simple WP Admin IP Restriction**.
3. Click **Install Now**, then **Activate**.

**B. Upload the ZIP**
1. Download `simple-wp-admin-ip-restriction-1.2.0.zip` from the [Releases page](https://github.com/simplewpplugins/simple-wp-admin-ip-restriction/releases).
2. Go to **Plugins → Add New Plugin → Upload Plugin**, choose the ZIP and click **Install Now**.
3. Click **Activate**.

**C. WP-CLI**

    wp plugin install simple-wp-admin-ip-restriction --activate

**D. Git (for developers)**

    cd wp-content/plugins
    git clone https://github.com/simplewpplugins/simple-wp-admin-ip-restriction.git
    wp plugin activate simple-wp-admin-ip-restriction

Activating the plugin **does not block anything yet**.

### Step 2: Save your trusted IP addresses

1. Go to **Settings → Admin IP Restriction**.
2. Note the **Current IP address** shown on the screen. That's the address WordPress sees for you.
3. In **Allowed IP addresses**, enter every trusted address, one per line, **including your own**:

        203.0.113.10
        198.51.100.24
        2001:db8:85a3::8a2e:370:7334

4. Click **Save Changes**.

Only exact IPv4 and IPv6 addresses are accepted. Ranges and CIDR notation (`192.0.2.0/24`) aren't supported. If any line is invalid, nothing is saved and you'll see an error.

> **Behind Cloudflare, a load balancer or a reverse proxy?** If the screen shows your proxy's IP address, or the same address for everyone, **stop here**. Configure your web server to pass the real visitor IP in `REMOTE_ADDR` first (nginx `real_ip`, Apache `mod_remoteip`, or your host's "real IP" setting). See the README section *Behind a proxy, load balancer or Cloudflare*.

### Step 3: Turn on enforcement

Open `wp-config.php` in your site's root folder and add this line **above** `/* That's all, stop editing! Happy publishing. */`:

    define( 'SIMPLE_WP_ADMIN_IP_RESTRICTION', true );

Save the file. Enforcement starts immediately.

Only the boolean `true` turns it on. `'true'` (in quotes) or `1` leaves it off.

### Step 4: Test it

1. **From an allowed IP:** reload your dashboard. It should work normally, and the settings screen should show **Status: Enabled**.
2. **From another network** (for example your phone with Wi-Fi turned off): open `https://your-site.com/wp-admin/` and log in. You should see:
   > Access to the administration area is not permitted from your IP address.

Try it on a staging site first if you can.

### Multisite

- Each site has its **own** allowlist, but the `wp-config.php` constant applies to the **whole network**.
- Before Step 3, save allowed IP addresses on **every** site whose dashboard you need, including the main site. Network Admin screens use the main site's list.

### Locked out?

Edit `wp-config.php` and remove the line, or change it to:

    define( 'SIMPLE_WP_ADMIN_IP_RESTRICTION', false );

Access is restored straight away. Or, with WP-CLI, replace the list without logging in:

    wp option update wair_allowed_ips '["203.0.113.10"]' --format=json

### Changing the list later

Go to **Settings → Admin IP Restriction**, edit the list and save. While enforcement is on, the plugin won't let you save a list that leaves out your current IP address, to protect you from locking yourself out.

### Uninstalling

1. Remove the `SIMPLE_WP_ADMIN_IP_RESTRICTION` line from `wp-config.php` (optional, since it does nothing without the plugin).
2. Go to **Plugins**, then **Deactivate** and **Delete**.

Deleting the plugin removes the saved allowlist from the database (from every site on Multisite).

## Usage

## Usage

### The settings screen

Go to **Settings → Admin IP Restriction**.

| Item | What it shows |
|---|---|
| **Status** | `Enabled` if `SIMPLE_WP_ADMIN_IP_RESTRICTION` is `true` in `wp-config.php`, otherwise `Disabled`. |
| **Current IP address** | The IP address WordPress sees for your connection. This is the one to add. |
| **Allowed IP addresses** | Your allowlist, one address per line. |

Only administrators (users with `manage_options`) can open this screen.

### Adding an IP address

1. Open **Settings → Admin IP Restriction**.
2. Add the address on a new line.
3. Click **Save Changes**.

The new address can reach the dashboard straight away. There's no cache to clear.

Accepted formats:

    203.0.113.10                     ✔ IPv4
    2001:db8::1                      ✔ IPv6
    2001:DB8:0:0:0:0:0:1             ✔ saved as 2001:db8::1
    ::ffff:203.0.113.10              ✔ saved as 203.0.113.10
    203.0.113.10, 198.51.100.24      ✔ commas and spaces also separate entries
    203.0.113.0/24                   ✘ ranges are not supported
    203.0.113.*                      ✘ wildcards are not supported
    office.example.com               ✘ hostnames are not supported

Duplicates are removed automatically. If **any** line is invalid, nothing is saved and you'll see an error, so a typo can never silently wipe your list.

### Removing an IP address

Delete the line and click **Save Changes**. While enforcement is on, you can't remove **your own** current IP address. The save is rejected with *"Keep your current IP address in the list while restriction is enabled."* To remove it, do so from another allowed address, or turn enforcement off first.

### Turning enforcement on and off

Enforcement is controlled **only** from `wp-config.php`, never from the dashboard:

    // On
    define( 'SIMPLE_WP_ADMIN_IP_RESTRICTION', true );

    // Off (or delete the line)
    define( 'SIMPLE_WP_ADMIN_IP_RESTRICTION', false );

Changes take effect on the next request. Your allowlist is kept either way, so you can switch enforcement off for maintenance and back on without re-entering anything.

### What a blocked user sees

Anyone on an address that isn't allowed who opens a dashboard page gets an **HTTP 403** page:

> **Forbidden**
> Access to the administration area is not permitted from your IP address.

Visitors who aren't logged in are sent to `wp-login.php` as usual. They can log in, but the dashboard is then refused.

### Who is blocked

With enforcement **on**, for a request from an address **not** on the list:

| Request | Not logged in | Subscriber, Author, Editor… | Administrator |
|---|---|---|---|
| `/wp-admin/` pages | Redirected to login | 403 | 403 |
| `admin-ajax.php` | Allowed | Allowed | 403 |
| `admin-post.php` | Allowed | Allowed | 403 |
| Front end, `wp-login.php`, REST API, XML-RPC | Allowed | Allowed | Allowed |

Requests from addresses on the list are never blocked.

### Common scenarios

**Working from several places.** Add each location's public IP address: office, home, co-working space.

**Your home IP changes.** Most home broadband and mobile IP addresses change from time to time. Either update the list when it changes (from an allowed location or by WP-CLI), or use a VPN or business connection with a **static** IP address and allow only that.

**Giving a developer or agency temporary access.** Ask them for their IP address (they can see it at a site like `ifconfig.me`), add it, and remove it when the work is done.

**Customers or members who use the dashboard.** If users such as WooCommerce customers or forum members need `/wp-admin/` (for example their profile page), they'll be blocked too. This plugin suits sites where only staff use the dashboard.

**Maintenance from an unknown location.** Set the constant to `false` over SFTP or SSH, do the work, then set it back to `true`.

### Managing the list with WP-CLI

    # View the current list
    wp option get wair_allowed_ips --format=json

    # Replace the whole list
    wp option update wair_allowed_ips '["203.0.113.10","2001:db8::1"]' --format=json

    # Multisite: a specific site
    wp option update wair_allowed_ips '["203.0.113.10"]' --format=json --url=example.com/site2

WP-CLI works even when you're locked out of the dashboard. Addresses written this way are normalized when they are read.

### Multisite

- Each site has its own list under that site's **Settings → Admin IP Restriction**.
- The `wp-config.php` constant switches enforcement on or off for the **whole network**.
- **Network Admin** (`/wp-admin/network/`) uses the **main site's** list, so make sure your address is saved there.

### For developers: the filter

By default, `admin-ajax.php` and `admin-post.php` are blocked only for users with `manage_options`. You can change this in a must-use plugin (`wp-content/mu-plugins/`):

    // Also block authors and editors on these endpoints from untrusted IPs.
    add_filter( 'simple_wp_admin_ip_restriction_endpoint_capability', function () {
        return 'edit_posts';
    } );

    // Never block these endpoints (pre-1.2.0 behaviour).
    add_filter( 'simple_wp_admin_ip_restriction_endpoint_capability', '__return_empty_string' );

### Troubleshooting

| Problem | Cause and fix |
|---|---|
| Locked out | Set the constant to `false` in `wp-config.php`, or update the list with WP-CLI. |
| **Current IP address** shows a proxy or server IP, or the same IP for everyone | The site is behind Cloudflare, a load balancer or a proxy. Configure the web server to put the real visitor IP in `REMOTE_ADDR` (nginx `real_ip`, Apache `mod_remoteip`, or your host's "real IP" option). The plugin deliberately ignores `X-Forwarded-For`. |
| **Current IP address** shows `Unavailable` | The server isn't providing `REMOTE_ADDR`. Contact your host. Don't enable enforcement until an address shows. |
| **Status** says `Disabled` after adding the constant | Check that it is the boolean `true` (no quotes), spelled exactly `SIMPLE_WP_ADMIN_IP_RESTRICTION`, and placed **above** the "stop editing" line. |
| Allowed, but still blocked | Your IP address has changed since you saved it. Compare it with **Current IP address**. Also check that your browser isn't using a VPN or private relay with a different exit IP address. |
| *"An invalid IP address was entered"* | One line isn't an exact IPv4 or IPv6 address (a range, wildcard, hostname or typo). Fix it and save again. |
| A front-end feature stopped working for admins | An administrator on an untrusted IP address is blocked on `admin-ajax.php`. Add their IP address, or adjust the filter above. |

## Changelog

### 1.2.0 — 2026-12-07

## Simple WP Admin IP Restriction 1.2.0

The first public release on WordPress.org. It locks `/wp-admin/` to a list of trusted IP addresses. Enforcement is turned on with a single `wp-config.php` constant, so undoing a lockout takes one line.

**Requires:** WordPress 6.2+ · PHP 7.4+ · **Tested up to:** WordPress 7.1

### ⚠️ Behaviour change

Administrators (users with `manage_options`) connecting from an IP address **not** on the allowlist are now also blocked on `admin-ajax.php` and `admin-post.php`. Before, these endpoints were open to everyone, so a stolen admin session could still reach admin-only AJAX handlers from anywhere.

Visitors and other user roles are **not affected**, so front-end forms, carts and live search keep working.

To change the capability, or to restore the old behaviour:

    add_filter( 'simple_wp_admin_ip_restriction_endpoint_capability', '__return_empty_string' );

### Security
- Admin-only AJAX and `admin-post` handlers are now protected from administrators on untrusted IPs (see above).
- The IP check now runs before every other `admin_init` callback (`PHP_INT_MIN` priority), so no other plugin's admin code runs on a blocked request.

### New
- IPv4-mapped IPv6 addresses (`::ffff:192.0.2.1`) now match their IPv4 entry. This fixes false blocks on some dual-stack servers.
- A **Settings** link on the Plugins screen.
- New filter: `simple_wp_admin_ip_restriction_endpoint_capability`.

### Fixes
- Allowlist values written outside the settings screen (for example with WP-CLI) are now normalized before matching, so letter case and other formatting differences no longer cause false blocks.
- The "keep your current IP" lockout guard no longer rejects WP-CLI updates, which have no client IP.

### Under the hood
- Code now passes the WordPress Coding Standards and PHPCompatibility (PHP 7.4+) checks with zero findings, and has full inline documentation.
- Translation template regenerated.
- Tested end to end on WordPress 7.1.5.

### Upgrading
No settings migration needed. Your allowlist and `wp-config.php` constant work exactly as before.

### Recovering from a lockout
Remove `define( 'SIMPLE_WP_ADMIN_IP_RESTRICTION', true );` from `wp-config.php`, or set it to `false`.

**Full docs:** see the [README](https://github.com/simplewpplugins/simple-wp-admin-ip-restriction#readme).

# Changelog

All notable changes to this project are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [1.2.0] - 2026-12-07

### Security
- Administrators (`manage_options`) on untrusted IP addresses are now also blocked on `admin-ajax.php` and `admin-post.php`. Visitors and other roles are unaffected.
- The IP check now runs before every other `admin_init` callback (`PHP_INT_MIN` priority).

### Added
- IPv4-mapped IPv6 addresses (`::ffff:192.0.2.1`) match their IPv4 entry.
- A "Settings" link on the Plugins screen.
- The `simple_wp_admin_ip_restriction_endpoint_capability` filter.

### Fixed
- Allowlist values written outside the settings screen (for example with WP-CLI) are normalized before matching.
- The lockout check no longer rejects WP-CLI updates, which have no client IP address.

### Changed
- Code follows the WordPress Coding Standards, with full inline documentation.
- Regenerated the translation template.

## [1.1.0]

### Added
- Separate classes for bootstrap (`Plugin`), IP handling (`IP_Address`), enforcement (`Access_Control`) and settings (`Settings`).
- Translation support with the `simple-wp-admin-ip-restriction` text domain and a `.pot` template.
- Uninstall cleanup that removes the `wair_allowed_ips` option, including from every site on Multisite (processed in batches of 100).
- The settings screen shows the enforcement status and your current IP address.
- Lockout protection: while enforcement is enabled, a list without your current IP address is rejected.
- IPv6 support, with addresses normalized via `inet_pton`/`inet_ntop`.
- All-or-nothing validation: one invalid entry means nothing is saved, and an error is shown.
- Documentation: installation steps, FAQ and recovery instructions.

### Security
- Only `REMOTE_ADDR` is trusted. Forwarding headers are ignored.
- Blocked requests get a non-cacheable HTTP 403 response (`nocache_headers()`).
- The setting is registered with `show_in_rest => false`.

## [1.0.0]

### Added
- Initial release: restrict WordPress admin pages to an allowlist of IP addresses, with enforcement controlled by the `SIMPLE_WP_ADMIN_IP_RESTRICTION` constant in `wp-config.php`.
