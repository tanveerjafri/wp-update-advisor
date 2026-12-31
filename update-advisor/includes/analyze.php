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
		// Always counted: words that almost only appear when an update can break a site.
		'breaking' => '/\b(breaking( change)?s?|backward[s]?[ -]incompatib\w*|no longer (supports?|compatible|works? with)|drop(ped|s|ping)? support|end of support|requires? (php|wordpress|wp|woocommerce) (version )?\d|minimum (required )?(php|wordpress|wp|woocommerce)( version)? (is now |raised to |increased to |bumped to |to |now )?\d|(bump|rais|increas)\w* (the )?minimum|database (update|upgrade|migration|change)s?|data migration)\b/i',
		// Counted unless the line describes a fix: removals and renames of things a site can depend on.
		'changed'  => '/\b(remov(e|ed|es|ing)|deprecat\w*|renam(e|ed|es|ing)|replac(e|ed|es|ing))\b.{0,40}\b(option|setting|feature|support|shortcode|hook|filter|action|function|method|class|block|widget|endpoint|api|integration|field|template|parameter|argument|constant)s?\b|\bmigrat\w*|\b(db|database) schema|\bschema (change|update)s?\b/i',
		'big'      => '/\b(rewrit\w*|refactor\w*|redesign\w*|new (ui|interface|editor|dashboard|admin)|major (release|update|version)|overhaul\w*|rebuil\w*)\b/i',
	) );
}

/**
 * Whether a changelog line describes a fix, such as "Fix: ..." or "Fixed ...".
 *
 * A fix that mentions removing or renaming something is usually tidying up, not a change a site depends on.
 *
 * @param string $line Changelog line.
 * @return bool
 */
function wpua_is_fix_line( $line ) {
	return (bool) preg_match( '/^(\[?\s*)?(fix(ed|es)?|bug ?fix(ed|es)?|hotfix|tweak(ed|s)?|dev|chore|internal|cleanup|clean up|code cleanup)\b/i', $line );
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

	$signals        = wpua_signals();
	$breaking_lines = 0;
	foreach ( $entries as $version => $text ) {
		foreach ( preg_split( '/\n/', $text ) as $line ) {
			$line = trim( ltrim( $line, "-*• \t" ) );
			if ( '' === $line ) {
				continue;
			}
			if ( preg_match( $signals['security'], $line ) ) {
				$security     = true;
				$highlights[] = $version . ': ' . $line;
			} elseif ( preg_match( $signals['breaking'], $line ) || ( ! wpua_is_fix_line( $line ) && preg_match( $signals['changed'], $line ) ) ) {
				$score       += 2;
				$highlights[] = $version . ': ' . $line;
				++$breaking_lines;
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
