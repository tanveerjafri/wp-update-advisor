<?php
/**
 * Weekly email of waiting updates, using the rule-based check only.
 *
 * @package Update_Advisor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Schedule or clear the weekly email to match the setting. */
function wpua_schedule_digest() {
	$on   = ! empty( wpua_settings()['digest'] );
	$next = wp_next_scheduled( 'wpua_weekly_digest' );
	if ( $on && ! $next ) {
		wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', 'wpua_weekly_digest' );
	} elseif ( ! $on && $next ) {
		wp_clear_scheduled_hook( 'wpua_weekly_digest' );
	}
}

/**
 * Build the email text, or an empty string when nothing is waiting.
 *
 * @return string
 */
function wpua_digest_text() {
	$updates = wpua_pending_updates();
	if ( ! $updates ) {
		return '';
	}
	$labels = array( 'low' => 'Low risk', 'medium' => 'Medium risk', 'high' => 'High risk', 'unknown' => 'Risk unknown' );
	$lines  = array();
	foreach ( $updates as $update ) {
		$a       = wpua_report( $update )['analysis'];
		$lines[] = sprintf( '- %s %s → %s: %s%s', $update['name'], $update['from'], $update['to'], $labels[ $a['risk'] ], $a['security'] ? ', includes a security fix' : '' );
	}
	return sprintf( "%d plugin updates are waiting on %s.\n\n%s\n\nSee the details: %s\n", count( $updates ), home_url( '/' ), implode( "\n", $lines ), admin_url( 'index.php?page=update-advisor' ) );
}

add_action( 'wpua_weekly_digest', function () {
	$text = wpua_digest_text();
	if ( '' !== $text ) {
		/* translators: %s: site name. */
		wp_mail( get_option( 'admin_email' ), sprintf( __( '[%s] Plugin updates waiting', 'update-advisor' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ), $text );
	}
} );
