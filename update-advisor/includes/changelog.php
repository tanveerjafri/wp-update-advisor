<?php
/**
 * Pending plugin updates and their changelogs.
 *
 * @package Update_Advisor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugins with an update waiting.
 *
 * @return array[] file, name, slug, from, to, tested, requires, requires_php, url.
 */
function wpua_pending_updates() {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$updates = get_site_transient( 'update_plugins' );
	$plugins = get_plugins();
	$list    = array();
	if ( empty( $updates->response ) || ! is_array( $updates->response ) ) {
		return $list;
	}
	foreach ( $updates->response as $file => $info ) {
		if ( ! isset( $plugins[ $file ] ) ) {
			continue;
		}
		$info   = (object) $info;
		$list[] = array(
			'file'         => $file,
			'name'         => $plugins[ $file ]['Name'],
			'slug'         => isset( $info->slug ) ? (string) $info->slug : dirname( $file ),
			'from'         => (string) $plugins[ $file ]['Version'],
			'to'           => isset( $info->new_version ) ? (string) $info->new_version : '',
			'tested'       => isset( $info->tested ) ? (string) $info->tested : '',
			'requires'     => isset( $info->requires ) ? (string) $info->requires : '',
			'requires_php' => isset( $info->requires_php ) ? (string) $info->requires_php : '',
			'url'          => isset( $info->url ) ? (string) $info->url : '',
			'active'       => is_plugin_active( $file ),
		);
	}
	usort( $list, function ( $a, $b ) {
		return strcasecmp( $a['name'], $b['name'] );
	} );
	return apply_filters( 'wpua_pending_updates', $list );
}

/**
 * Raw changelog HTML for a plugin from WordPress.org, cached for 12 hours.
 *
 * @param string $slug Plugin slug.
 * @return string Empty when there is none.
 */
function wpua_fetch_changelog( $slug ) {
	$key    = 'wpua_cl_' . md5( $slug );
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return (string) $cached;
	}
	if ( ! function_exists( 'plugins_api' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
	}
	$info = plugins_api( 'plugin_information', array(
		'slug'   => $slug,
		'fields' => array( 'sections' => true, 'description' => false, 'reviews' => false, 'banners' => false, 'icons' => false ),
	) );
	$html = '';
	if ( ! is_wp_error( $info ) && ! empty( $info->sections ) ) {
		$sections = (array) $info->sections;
		$html     = isset( $sections['changelog'] ) ? (string) $sections['changelog'] : '';
	}
	$html = (string) apply_filters( 'wpua_changelog_html', $html, $slug );
	set_transient( $key, $html, 12 * HOUR_IN_SECONDS );
	return $html;
}

/**
 * Split changelog HTML into versions.
 *
 * Handles the usual readme.txt styles: "= 1.2.3 =" (rendered as h4), "### 1.2.3", "**1.2.3**", "1.2.3 - date".
 *
 * @param string $html Changelog HTML or text.
 * @return array Version => plain text.
 */
function wpua_parse_changelog( $html ) {
	$text = (string) $html;
	// Put each heading or bold version on its own line, marked, before stripping tags.
	$text = preg_replace( '#<(h[1-6]|strong|b)[^>]*>\s*(.*?)\s*</\1>#is', "\n@@V@@ $2\n", $text );
	$text = preg_replace( '#<li[^>]*>#i', "\n- ", $text );
	$text = preg_replace( '#<(br|/p|/li|/ul|/ol|p)[^>]*>#i', "\n", $text );
	$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
	$lines   = preg_split( '/\r\n|\r|\n/', $text );
	$entries = array();
	$current = null;
	foreach ( $lines as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$is_heading = 0 === strpos( $line, '@@V@@' ) || preg_match( '/^(=+|#+)\s*v?\d/i', $line ) || preg_match( '/^v?\d+(\.\d+){1,3}\b\s*([-–—(:]|$)/u', $line );
		if ( $is_heading && preg_match( '/v?(\d+(?:\.\d+){1,3}(?:[-.]?(?:beta|rc|alpha)\.?\d*)?)/i', $line, $m ) ) {
			$current = $m[1];
			if ( ! isset( $entries[ $current ] ) ) {
				$entries[ $current ] = '';
			}
			continue;
		}
		$line = str_replace( '@@V@@ ', '', $line );
		if ( null !== $current ) {
			$entries[ $current ] .= ( '' === $entries[ $current ] ? '' : "\n" ) . $line;
		}
	}
	return $entries;
}

/**
 * Changelog entries between the installed version (exclusive) and the new one (inclusive).
 *
 * @param array  $entries Version => text.
 * @param string $from    Installed version.
 * @param string $to      New version.
 * @return array Version => text, newest first.
 */
function wpua_entries_between( $entries, $from, $to ) {
	$picked = array();
	foreach ( $entries as $version => $text ) {
		if ( version_compare( $version, $from, '>' ) && ( '' === $to || version_compare( $version, $to, '<=' ) ) ) {
			$picked[ $version ] = $text;
		}
	}
	uksort( $picked, function ( $a, $b ) {
		return version_compare( $b, $a );
	} );
	return $picked;
}
