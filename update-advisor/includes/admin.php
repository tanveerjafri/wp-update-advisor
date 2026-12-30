<?php
/**
 * Dashboard > Update Advisor.
 *
 * @package Update_Advisor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	$count = count( wpua_pending_updates() );
	$label = __( 'Update Advisor', 'update-advisor' ) . ( $count ? ' <span class="awaiting-mod">' . (int) $count . '</span>' : '' );
	add_dashboard_page( __( 'Update Advisor', 'update-advisor' ), $label, 'update_plugins', 'update-advisor', 'wpua_render_page' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'dashboard_page_update-advisor' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'wpua-admin', WPUA_URL . 'assets/admin.css', array(), WPUA_VERSION );
	wp_enqueue_script( 'wpua-admin', WPUA_URL . 'assets/admin.js', array(), WPUA_VERSION, true );
	wp_localize_script( 'wpua-admin', 'wpuaData', array(
		'ajax'    => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'wpua_explain' ),
		'working' => __( 'Reading the changelog…', 'update-advisor' ),
		'failed'  => __( 'Could not get a summary.', 'update-advisor' ),
		'labels'  => array(
			'breaking' => __( 'Could break', 'update-advisor' ),
			'test'     => __( 'Check after updating', 'update-advisor' ),
			'security' => __( 'Includes a security fix', 'update-advisor' ),
			'risk'     => array(
				'low'    => __( 'Low risk', 'update-advisor' ),
				'medium' => __( 'Medium risk', 'update-advisor' ),
				'high'   => __( 'High risk', 'update-advisor' ),
			),
		),
	) );
} );

// Point to the advisor from the Updates and Plugins screens.
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'update-core', 'plugins' ), true ) || ! current_user_can( 'update_plugins' ) ) {
		return;
	}
	$count = count( wpua_pending_updates() );
	if ( ! $count ) {
		return;
	}
	printf(
		'<div class="notice notice-info"><p>%s <a href="%s">%s</a></p></div>',
		esc_html( sprintf( /* translators: %d: number of updates. */ _n( '%d plugin update is waiting.', '%d plugin updates are waiting.', $count, 'update-advisor' ), $count ) ),
		esc_url( admin_url( 'index.php?page=update-advisor' ) ),
		esc_html__( 'See what each one changes before you update', 'update-advisor' )
	);
} );

add_action( 'wp_ajax_wpua_explain', function () {
	check_ajax_referer( 'wpua_explain', 'nonce' );
	if ( ! current_user_can( 'update_plugins' ) ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'update-advisor' ) ), 403 );
	}
	$file = isset( $_POST['plugin'] ) ? sanitize_text_field( wp_unslash( $_POST['plugin'] ) ) : '';
	foreach ( wpua_pending_updates() as $update ) {
		if ( $update['file'] === $file ) {
			$result = wpua_ai_summary( wpua_report( $update ), ! empty( $_POST['fresh'] ) );
			if ( is_wp_error( $result ) ) {
				wp_send_json_error( array( 'message' => $result->get_error_message() ) );
			}
			wp_send_json_success( $result );
		}
	}
	wp_send_json_error( array( 'message' => __( 'That plugin has no update waiting.', 'update-advisor' ) ) );
} );

add_action( 'admin_post_wpua_settings', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'update-advisor' ) );
	}
	check_admin_referer( 'wpua_settings' );
	$current = wpua_settings();
	$key     = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
	$model   = isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : '';
	update_option( 'wpua_settings', array(
		// An empty field keeps the saved key; the remove box clears it.
		'api_key' => ! empty( $_POST['remove_key'] ) ? '' : ( '' !== $key ? $key : $current['api_key'] ),
		'model'   => array_key_exists( $model, wpua_models() ) ? $model : 'claude-opus-5-6',
		'digest'  => empty( $_POST['digest'] ) ? 0 : 1,
	), false );
	wpua_schedule_digest();
	wp_safe_redirect( admin_url( 'index.php?page=update-advisor&saved=1' ) );
	exit;
} );

add_action( 'admin_post_wpua_refresh', function () {
	if ( ! current_user_can( 'update_plugins' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'update-advisor' ) );
	}
	check_admin_referer( 'wpua_refresh' );
	foreach ( wpua_pending_updates() as $update ) {
		delete_transient( 'wpua_cl_' . md5( $update['slug'] ) );
	}
	delete_site_transient( 'update_plugins' );
	wp_update_plugins();
	wp_safe_redirect( admin_url( 'index.php?page=update-advisor' ) );
	exit;
} );

/**
 * Risk badge.
 *
 * @param string $risk low|medium|high|unknown.
 * @return string HTML.
 */
function wpua_badge( $risk ) {
	$labels = array(
		'low'     => __( 'Low risk', 'update-advisor' ),
		'medium'  => __( 'Medium risk', 'update-advisor' ),
		'high'    => __( 'High risk', 'update-advisor' ),
		'unknown' => __( 'Risk unknown', 'update-advisor' ),
	);
	return '<span class="wpua-badge wpua-' . esc_attr( $risk ) . '">' . esc_html( $labels[ $risk ] ?? $risk ) . '</span>';
}

/** Print the page. */
function wpua_render_page() {
	if ( ! current_user_can( 'update_plugins' ) ) {
		return;
	}
	$updates  = wpua_pending_updates();
	$settings = wpua_settings();
	$has_key  = '' !== wpua_api_key();
	?>
	<div class="wrap wpua-wrap">
		<h1><?php esc_html_e( 'Update Advisor', 'update-advisor' ); ?></h1>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'update-advisor' ); ?></p></div>
		<?php endif; ?>
		<p class="wpua-intro">
			<?php esc_html_e( 'What each waiting plugin update changes, read from its public changelog. Updates marked high risk are worth trying on a staging site or after a backup.', 'update-advisor' ); ?>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wpua_refresh' ), 'wpua_refresh' ) ); ?>"><?php esc_html_e( 'Check again', 'update-advisor' ); ?></a>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>"><?php esc_html_e( 'Go to Updates', 'update-advisor' ); ?></a>
		</p>

		<?php if ( ! $updates ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Every plugin is up to date.', 'update-advisor' ); ?></p></div>
		<?php endif; ?>

		<?php foreach ( $updates as $update ) : ?>
			<?php $report = wpua_report( $update ); $a = $report['analysis']; ?>
			<div class="wpua-card" data-plugin="<?php echo esc_attr( $update['file'] ); ?>">
				<div class="wpua-head">
					<h2><?php echo esc_html( $update['name'] ); ?></h2>
					<span class="wpua-versions"><?php echo esc_html( $update['from'] . ' → ' . $update['to'] ); ?></span>
					<?php echo wpua_badge( $a['risk'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php if ( $a['security'] ) : ?><span class="wpua-badge wpua-security"><?php esc_html_e( 'Security fix', 'update-advisor' ); ?></span><?php endif; ?>
					<?php if ( ! $update['active'] ) : ?><span class="wpua-muted"><?php esc_html_e( 'Inactive', 'update-advisor' ); ?></span><?php endif; ?>
				</div>
				<?php if ( $a['reasons'] ) : ?>
					<ul class="wpua-reasons"><?php foreach ( $a['reasons'] as $reason ) : ?><li><?php echo esc_html( $reason ); ?></li><?php endforeach; ?></ul>
				<?php endif; ?>
				<?php if ( $a['highlights'] ) : ?>
					<p class="wpua-label"><?php esc_html_e( 'Changelog lines to look at', 'update-advisor' ); ?></p>
					<ul class="wpua-highlights"><?php foreach ( $a['highlights'] as $line ) : ?><li><?php echo esc_html( $line ); ?></li><?php endforeach; ?></ul>
				<?php endif; ?>
				<div class="wpua-ai"></div>
				<p class="wpua-actions">
					<?php if ( $has_key && $report['entries'] ) : ?>
						<button type="button" class="button wpua-explain"><?php esc_html_e( 'Explain with Claude', 'update-advisor' ); ?></button>
					<?php endif; ?>
					<?php if ( $report['entries'] ) : ?>
						<details><summary><?php echo esc_html( sprintf( /* translators: %d: number of releases. */ _n( 'Full changelog (%d release)', 'Full changelog (%d releases)', count( $report['entries'] ), 'update-advisor' ), count( $report['entries'] ) ) ); ?></summary>
							<?php foreach ( $report['entries'] as $version => $text ) : ?>
								<h4><?php echo esc_html( $version ); ?></h4>
								<pre><?php echo esc_html( $text ); ?></pre>
							<?php endforeach; ?>
						</details>
					<?php endif; ?>
				</p>
			</div>
		<?php endforeach; ?>

		<h2><?php esc_html_e( 'Settings', 'update-advisor' ); ?></h2>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="wpua_settings">
			<?php wp_nonce_field( 'wpua_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wpua-key"><?php esc_html_e( 'Anthropic API key', 'update-advisor' ); ?></label></th>
					<td>
						<?php if ( defined( 'WPUA_ANTHROPIC_API_KEY' ) && WPUA_ANTHROPIC_API_KEY ) : ?>
							<p><?php esc_html_e( 'Set in wp-config.php.', 'update-advisor' ); ?></p>
						<?php else : ?>
							<input type="password" class="regular-text" id="wpua-key" name="api_key" autocomplete="off" value="" placeholder="<?php echo esc_attr( $settings['api_key'] ? __( 'Saved. Type a new key to replace it.', 'update-advisor' ) : 'sk-ant-…' ); ?>">
							<?php if ( $settings['api_key'] ) : ?><label><input type="checkbox" name="remove_key" value="1"> <?php esc_html_e( 'Remove the saved key', 'update-advisor' ); ?></label><?php endif; ?>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Optional. With a key, each update gets a plain-English summary from Claude. Only the plugin name, the version numbers, your WordPress and PHP versions and the public changelog are sent. You can also define WPUA_ANTHROPIC_API_KEY in wp-config.php.', 'update-advisor' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wpua-model"><?php esc_html_e( 'Model', 'update-advisor' ); ?></label></th>
					<td><select id="wpua-model" name="model"><?php foreach ( wpua_models() as $id => $label ) : ?><option value="<?php echo esc_attr( $id ); ?>" <?php selected( $settings['model'], $id ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Weekly email', 'update-advisor' ); ?></th>
					<td><label><input type="checkbox" name="digest" value="1" <?php checked( $settings['digest'] ); ?>> <?php esc_html_e( 'Email the site admin a weekly list of waiting updates with their risk', 'update-advisor' ); ?></label></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php endif; ?>
	</div>
	<?php
}
