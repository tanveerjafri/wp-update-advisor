<?php
/**
 * Rule-based risk check that works without any AI.
 *
 * @package Update_Advisor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Words that point at each kind of change.
 *
 * @return array
 */
function wpua_signals() {
	return apply_filters( 'wpua_signals', array(
		'security' => '/\b(security|vulnerab\w*|xss|csrf|sql injection|sqli|rce|remote code|privilege escalation|cve-\d{4}-\d+|sanitiz\w*|escap(e|ing) output|nonce check|authorization|authentication bypass)\b/i',
		'breaking' => '/\b(breaking|backward[s]? incompatib\w*|no longer (supports?|compatible)|removed?|drop(ped|s)? support|deprecat\w*|renamed?|replaced? .* with|requires? (php|wordpress|wp|woocommerce) \d|minimum (php|wordpress|wp|woocommerce)|migrat\w*|database (update|upgrade|change)|schema|data update)\b/i',
		'big'      => '/\b(rewrit\w*|refactor\w*|redesign\w*|new (ui|interface|editor|dashboard|admin)|major (release|update|version)|overhaul\w*|rebuil\w*)\b/i',
	) );
}

/**
 * Risk check for one pending update.
 *
 * @param array $update  From wpua_pending_updates().
 * @param array $entries Changelog entries between the versions.
 * @return array risk (low|medium|high|unknown), security (bool), reasons (string[]), highlights (string[]).
 */
function wpua_analyze( $update, $entries ) {
	global $wp_version;
	$reasons    = array();
	$highlights = array();
	$score      = 0;
	$security   = false;

	$from = explode( '.', $update['from'] );
	$to   = explode( '.', $update['to'] );
	if ( isset( $from[0], $to[0] ) && (int) $to[0] > (int) $from[0] ) {
		$score    += 3;
		$reasons[] = sprintf( /* translators: 1: old version, 2: new version. */ __( 'Major version change, %1$s to %2$s.', 'update-advisor' ), $update['from'], $update['to'] );
	} elseif ( isset( $from[1], $to[1] ) && (int) $to[0] === (int) $from[0] && (int) $to[1] > (int) $from[1] ) {
		$score += 1;
	}
	if ( count( $entries ) > 5 ) {
		$score    += 1;
		$reasons[] = sprintf( /* translators: %d: number of releases. */ __( '%d releases since your version.', 'update-advisor' ), count( $entries ) );
	}

	$signals = wpua_signals();
	foreach ( $entries as $version => $text ) {
		foreach ( preg_split( '/\n/', $text ) as $line ) {
			$line = trim( ltrim( $line, "-*• \t" ) );
			if ( '' === $line ) {
				continue;
			}
			if ( preg_match( $signals['security'], $line ) ) {
				$security     = true;
				$highlights[] = $version . ': ' . $line;
			} elseif ( preg_match( $signals['breaking'], $line ) ) {
				$score       += 2;
				$highlights[] = $version . ': ' . $line;
			} elseif ( preg_match( $signals['big'], $line ) ) {
				$score       += 1;
				$highlights[] = $version . ': ' . $line;
			}
		}
	}

	if ( '' !== $update['requires_php'] && version_compare( PHP_VERSION, $update['requires_php'], '<' ) ) {
		$score    += 5;
		$reasons[] = sprintf( /* translators: 1: required PHP version, 2: current PHP version. */ __( 'Needs PHP %1$s, and this site runs %2$s.', 'update-advisor' ), $update['requires_php'], PHP_VERSION );
	}
	if ( '' !== $update['requires'] && version_compare( $wp_version, $update['requires'], '<' ) ) {
		$score    += 5;
		$reasons[] = sprintf( /* translators: 1: required WordPress version, 2: current version. */ __( 'Needs WordPress %1$s, and this site runs %2$s.', 'update-advisor' ), $update['requires'], $wp_version );
	}
	if ( '' !== $update['tested'] && version_compare( wpua_major_minor( $wp_version ), wpua_major_minor( $update['tested'] ), '>' ) ) {
		$score    += 1;
		$reasons[] = sprintf( /* translators: 1: tested version, 2: current version. */ __( 'Tested up to WordPress %1$s, and this site runs %2$s.', 'update-advisor' ), $update['tested'], $wp_version );
	}

	$breaking_lines = 0;
	foreach ( $highlights as $h ) {
		if ( preg_match( $signals['breaking'], $h ) ) {
			++$breaking_lines;
		}
	}
	if ( $breaking_lines ) {
		$reasons[] = sprintf( /* translators: %d: number of changelog lines. */ _n( '%d changelog line mentions a removal, a new requirement or a data change.', '%d changelog lines mention removals, new requirements or data changes.', $breaking_lines, 'update-advisor' ), $breaking_lines );
	}
	if ( $security ) {
		$reasons[] = __( 'The changelog mentions a security fix, so updating soon is safer than waiting.', 'update-advisor' );
	}

	if ( ! $entries ) {
		$risk      = $score >= 3 ? 'medium' : 'unknown';
		$reasons[] = __( 'No public changelog found for these versions.', 'update-advisor' );
	} else {
		$risk = $score >= 5 ? 'high' : ( $score >= 2 ? 'medium' : 'low' );
	}

	return array(
		'risk'       => $risk,
		'security'   => $security,
		'reasons'    => $reasons,
		'highlights' => array_slice( array_unique( $highlights ), 0, 8 ),
	);
}

/**
 * "6.4.2" to "6.4".
 *
 * @param string $version Version.
 * @return string
 */
function wpua_major_minor( $version ) {
	$parts = explode( '.', (string) $version );
	return $parts[0] . '.' . ( isset( $parts[1] ) ? $parts[1] : '0' );
}

/**
 * Everything the page needs for one update, without AI.
 *
 * @param array $update From wpua_pending_updates().
 * @return array
 */
function wpua_report( $update ) {
	$all     = wpua_parse_changelog( wpua_fetch_changelog( $update['slug'] ) );
	$entries = wpua_entries_between( $all, $update['from'], $update['to'] );
	return array(
		'update'   => $update,
		'entries'  => $entries,
		'analysis' => wpua_analyze( $update, $entries ),
	);
}
