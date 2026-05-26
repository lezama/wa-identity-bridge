<?php
/**
 * Plugin Name: WA Identity Bridge
 * Plugin URI: https://github.com/lezama/wa-identity-bridge
 * Description: Signed magic-link primitives + optional WP_User resolver for plugins that want a WhatsApp-as-auth flow. Lets bot-driven plugins (Mantia, WP Carpeta, anything on openclawp + agents-api) offer chat-to-web continuity without rebuilding the crypto, the lockout, or the user-management plumbing.
 * Version: 0.3.0
 * Author: Miguel Lezama
 * Author URI: https://github.com/lezama
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wa-identity-bridge
 * Requires PHP: 8.1
 * Requires at least: 6.4
 *
 * @package WA_Identity_Bridge
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'WA_IDENTITY_BRIDGE_LOADED' ) || class_exists( 'WA_Identity_Bridge', false ) ) {
	// Another copy of the library is already loaded (e.g. an older in-tree
	// vendored copy inside Mantia). First one wins — same classes, same
	// version constant, no double-boot. The class_exists fallback handles
	// installs where an older Mantia copy ran require_once on the
	// in-tree files BEFORE this plugin file got loaded (plugin load
	// order is alphabetical and mantia ships before wa-identity-bridge).
	return;
}
define( 'WA_IDENTITY_BRIDGE_LOADED', true );
define( 'WA_IDENTITY_BRIDGE_VERSION', '0.3.0' );
define( 'WA_IDENTITY_BRIDGE_PATH', plugin_dir_path( __FILE__ ) );
define( 'WA_IDENTITY_BRIDGE_URL', plugin_dir_url( __FILE__ ) );

require_once WA_IDENTITY_BRIDGE_PATH . 'includes/class-wa-identity-bridge.php';

// Consumers (Mantia, WP Carpeta, …) decide WHEN to call ::boot() and
// with what filters. We don't auto-boot here — that would force the
// default 'whatsapp_user' role on installs that haven't configured
// their own slug/whitelist/endpoint. Activation is consumer-driven by
// design.
//
// Convention for consumers:
//   1. Configure via wa_identity_bridge_* filters BEFORE init.
//   2. Call WA_Identity_Bridge::boot() from the plugin's bootstrap.
//   3. Attach to wa_identity_bridge_redemption if you want your own
//      identity resolution (the library has a sane default that find-
//      or-creates a WP_User from the phone payload).
//
// See README.md and the consumer example for Mantia in the same file.

/**
 * Helper for consumers that just want a "give me a boot if no one
 * else booted it" — useful for the WP Carpeta path where a passive
 * dependency on the library makes sense even before consumer code is
 * wired. Idempotent.
 */
function wa_identity_bridge_boot_if_unbooted(): void {
	if ( class_exists( 'WA_Identity_Bridge' ) ) {
		WA_Identity_Bridge::boot();
	}
}
