<?php
/**
 * Remove settings, cached changelogs and the weekly email.
 *
 * @package Update_Advisor
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
global $wpdb;
delete_option( 'wpua_settings' );
wp_clear_scheduled_hook( 'wpua_weekly_digest' );
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_wpua\\_%' OR option_name LIKE '\\_transient\\_timeout\\_wpua\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
