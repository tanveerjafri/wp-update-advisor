<?php
/**
 * Plugin Name:       Update Advisor
 * Plugin URI:        https://github.com/tanveerjafri/wp-update-advisor
 * Description:       Reads the changelog of every plugin waiting to update and tells you, in plain words, what changes, whether it fixes a security issue and how risky it is. Optional plain-English summaries by Claude.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Tanveer Jafri
 * Author URI:        https://tanveerjafri.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       update-advisor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPUA_VERSION', '1.0.0' );
define( 'WPUA_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPUA_URL', plugin_dir_url( __FILE__ ) );

require_once WPUA_DIR . 'includes/changelog.php';
require_once WPUA_DIR . 'includes/analyze.php';
require_once WPUA_DIR . 'includes/claude.php';
require_once WPUA_DIR . 'includes/admin.php';
require_once WPUA_DIR . 'includes/digest.php';

register_activation_hook( __FILE__, 'wpua_schedule_digest' );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'wpua_weekly_digest' );
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'index.php?page=update-advisor' ) ) . '">' . esc_html__( 'Check updates', 'update-advisor' ) . '</a>' );
	return $links;
} );
