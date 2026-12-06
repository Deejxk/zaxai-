<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SWM_Admin {
	private $provider;
	private $crypto;
	private $db;

	public function __construct( SWM_Provider $provider, SWM_Crypto $crypto, SWM_DB $db ) {
		$this->provider = $provider;
		$this->crypto   = $crypto;
		$this->db       = $db;
		add_shortcode( 'zaxms_admin', array( $this, 'render' ) );
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_for_page' ) );
	}

	public function enqueue_for_page() {
		global $post;
		if ( ! is_user_logged_in() ) {
			return;
		}
		$requested_panel = isset( $_GET['zaxms_panel'] ) ? sanitize_key( wp_unslash( $_GET['zaxms_panel'] ) ) : '';
		$is_unified_page = $post instanceof WP_Post && has_shortcode( $post->post_content, 'zaxms' ) && 'admin' === $requested_panel;
		if ( $post instanceof WP_Post && ( has_shortcode( $post->post_content, 'zaxms_admin' ) || $is_unified_page ) ) {
			SWM_Usage::enqueue();
			wp_enqueue_style( 'zaxms-admin', SWM_URL . 'assets/css/admin.css', array(), SWM_VERSION );
			wp_enqueue_script( 'zaxms-admin', SWM_URL . 'assets/js/admin.js', array(), SWM_VERSION, true );
		}
	}

	public function register_routes() {
		register_rest_route(
			SWM_REST::NAMESPACE,
			'/admin/overview',
			array(
				'methods' => WP_REST_Server::READABLE,
				'callback' => array( $this, 'overview' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			SWM_REST::NAMESPACE,
			'/admin/settings',
			array(
				'methods' => WP_REST_Server::EDITABLE,
				'callback' => array( $this, 'save_settings' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
	}

	public function can_manage() {
		return current_user_can( 'manage_options' );
	}

	public function overview() {
		$settings     = $this->provider->settings();
		$user_page_id = absint( get_option( 'zaxms_user_page_id' ) );
		$directory    = $this->db->admin_directory();

		foreach ( $directory['workspaces'] as &$workspace ) {
			$workspace['id']            = (int) $workspace['id'];
			$workspace['user_id']       = (int) $workspace['user_id'];
			$workspace['proxy_port']    = (int) $workspace['proxy_port'];
			$workspace['profile_ready'] = ! empty( $workspace['provider_profile_id'] );
			unset( $workspace['provider_profile_id'] );
		}
		unset( $workspace );
		foreach ( $directory['users'] as &$user ) {
			$user['user_id']         = (int) $user['user_id'];
			$user['workspace_count'] = (int) $user['workspace_count'];
		}
		unset( $user );
		foreach ( $directory['sessions'] as &$session ) {
			$session['id']           = (int) $session['id'];
			$session['workspace_id'] = (int) $session['workspace_id'];
			$session['user_id']      = (int) $session['user_id'];
		}
		unset( $session );

		return rest_ensure_response(
			array(
				'stats' => $this->db->admin_stats(),
				'directory' => $directory,
				'configured' => $this->provider->is_configured(),
				'userPageUrl' => $user_page_id ? get_permalink( $user_page_id ) : home_url( '/zaxms/' ),
				'settings' => array(
					'backend_url' => $settings['backend_url'],
					'api_token_set' => ! empty( $settings['api_token'] ),
					'request_timeout' => (int) $settings['request_timeout'],
					'max_workspaces' => (int) $settings['max_workspaces'],
					'session_ttl' => (int) $settings['session_ttl'],
					'allow_registration' => ! empty( $settings['allow_registration'] ),
				),
			)
		);
	}

	public function save_settings( WP_REST_Request $request ) {
		$input   = (array) $request->get_json_params();
		$current = $this->provider->settings();
		$raw_url = isset( $input['backend_url'] ) ? trim( (string) $input['backend_url'] ) : '';
		$url     = esc_url_raw( $raw_url, array( 'https' ) );
		if ( '' !== $raw_url && '' === $url ) {
			return new WP_Error( 'zaxms_invalid_url', __( 'Enter a valid HTTPS backend URL.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}

		$token = isset( $input['api_token'] ) ? trim( (string) $input['api_token'] ) : '';
		if ( ! empty( $input['clear_api_token'] ) ) {
			$encrypted_token = '';
		} elseif ( '' !== $token ) {
			$encrypted_token = $this->crypto->encrypt( $token );
			if ( is_wp_error( $encrypted_token ) ) {
				return $encrypted_token;
			}
		} else {
			$encrypted_token = $current['api_token'];
		}

		update_option(
			SWM_Provider::OPTION,
			array(
				'backend_url' => untrailingslashit( $url ),
				'api_token' => $encrypted_token,
				'request_timeout' => min( 60, max( 5, absint( isset( $input['request_timeout'] ) ? $input['request_timeout'] : 20 ) ) ),
				'max_workspaces' => min( 100, max( 1, absint( isset( $input['max_workspaces'] ) ? $input['max_workspaces'] : 10 ) ) ),
				'session_ttl' => min( 28800, max( 300, absint( isset( $input['session_ttl'] ) ? $input['session_ttl'] : 3600 ) ) ),
				'allow_registration' => ! empty( $input['allow_registration'] ) ? 1 : 0,
			),
			false
		);

		return $this->overview();
	}

	public function render() {
		if ( ! is_user_logged_in() ) {
			return sprintf(
				'<div class="zaxms-gate"><div class="zaxms-gate-logo">Z</div><h1>%s</h1><p>%s</p><a class="zaxms-admin-button" href="%s">%s</a></div>',
				esc_html__( 'ZaxMS administrator sign-in', 'zaxmultispace' ),
				esc_html__( 'Sign in with an administrator account to open the control center.', 'zaxmultispace' ),
				esc_url( wp_login_url( get_permalink() ) ),
				esc_html__( 'Sign in securely', 'zaxmultispace' )
			);
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return '<div class="zaxms-gate"><h1>' . esc_html__( 'Access denied', 'zaxmultispace' ) . '</h1><p>' . esc_html__( 'This ZaxMS panel is restricted to site administrators.', 'zaxmultispace' ) . '</p></div>';
		}

		wp_enqueue_style( 'zaxms-admin', SWM_URL . 'assets/css/admin.css', array(), SWM_VERSION );
		wp_enqueue_script( 'zaxms-admin', SWM_URL . 'assets/js/admin.js', array(), SWM_VERSION, true );
		wp_enqueue_script( 'zaxms-geelark-admin', SWM_URL . 'assets/js/geelark-admin.js', array( 'zaxms-admin' ), SWM_VERSION, true );
		SWM_Usage::enqueue();
		wp_localize_script( 'zaxms-admin', 'ZAXMS_ADMIN', array( 'apiBase' => esc_url_raw( rest_url( SWM_REST::NAMESPACE ) ), 'nonce' => wp_create_nonce( 'wp_rest' ) ) );

		$user_page_id  = absint( get_option( 'zaxms_user_page_id' ) );
		$user_page_url = remove_query_arg( 'zaxms_panel', $user_page_id ? get_permalink( $user_page_id ) : get_permalink() );
		$nav_items     = array(
			'overview' => array( __( 'Overview', 'zaxmultispace' ), 'home' ),
			'users' => array( __( 'Users', 'zaxmultispace' ), 'people' ),
			'workspaces' => array( __( 'Devices', 'zaxmultispace' ), 'spaces' ),
			'sessions' => array( __( 'Sessions', 'zaxmultispace' ), 'pulse' ),
			'connection' => array( __( 'Settings', 'zaxmultispace' ), 'sliders' ),
			'security' => array( __( 'Security', 'zaxmultispace' ), 'shield' ),
		);

		ob_start();
		?>
		<div class="zaxms-admin" data-zaxms-admin>
			<aside class="zaxms-admin-sidebar">
				<a class="zaxms-admin-brand" href="#overview"><span>Z</span><strong>ZaxMS</strong></a>
				<nav aria-label="<?php esc_attr_e( 'ZaxMS administration', 'zaxmultispace' ); ?>">
					<?php foreach ( $nav_items as $page => $item ) : ?>
						<button class="<?php echo 'overview' === $page ? 'is-active' : ''; ?><?php echo 'security' === $page ? ' is-secondary' : ''; ?>" type="button" data-admin-nav="<?php echo esc_attr( $page ); ?>"><?php echo $this->icon( $item[1] ); // phpcs:ignore ?><span><?php echo esc_html( $item[0] ); ?></span></button>
					<?php endforeach; ?>
				</nav>
				<p class="zaxms-admin-version">ZaxMS v<?php echo esc_html( SWM_VERSION ); ?></p>
			</aside>

			<main class="zaxms-admin-main">
				<div class="zaxms-admin-topbar">
					<div class="zaxms-admin-panel-label"><span><?php esc_html_e( 'ADMIN PANEL', 'zaxmultispace' ); ?></span><strong><?php esc_html_e( 'Control center', 'zaxmultispace' ); ?></strong></div>
					<button type="button" class="zaxms-theme-toggle" data-theme-toggle aria-label="<?php esc_attr_e( 'Switch to dark mode', 'zaxmultispace' ); ?>" title="<?php esc_attr_e( 'Dark mode', 'zaxmultispace' ); ?>">
						<svg class="zaxms-theme-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3.5"/><path d="M12 2.5v2M12 19.5v2M4.5 4.5l1.4 1.4M18.1 18.1l1.4 1.4M2.5 12h2M19.5 12h2M4.5 19.5l1.4-1.4M18.1 5.9l1.4-1.4"/></svg>
						<svg class="zaxms-theme-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 15.2A8.4 8.4 0 0 1 8.8 4a8.5 8.5 0 1 0 11.2 11.2Z"/></svg>
					</button>
					<div class="zaxms-admin-status" data-status><i></i><b><?php esc_html_e( 'Checking backend…', 'zaxmultispace' ); ?></b></div>
					<a class="zaxms-panel-switch" data-user-panel-link href="<?php echo esc_url( $user_page_url ); ?>" aria-label="<?php esc_attr_e( 'Open user panel', 'zaxmultispace' ); ?>"><?php echo $this->icon( 'switch' ); // phpcs:ignore ?><span><?php esc_html_e( 'User panel', 'zaxmultispace' ); ?></span></a>
				</div>
				<div class="zaxms-admin-notice" data-notice hidden role="status" aria-live="polite"></div>

				<section class="zaxms-admin-page is-active" data-admin-page="overview">
					<header class="zaxms-admin-page-header"><p><?php esc_html_e( 'CONTROL CENTER', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'System overview', 'zaxmultispace' ); ?></h1><span><?php esc_html_e( 'Manage ZaxMS users, devices, proxies, and sessions from one place.', 'zaxmultispace' ); ?></span></header>
					<?php SWM_Usage::render( true ); ?>
					<div class="zaxms-stats"><article><span><?php esc_html_e( 'Total devices', 'zaxmultispace' ); ?></span><strong data-stat="workspaces">—</strong><i class="is-lime"><?php echo $this->icon( 'spaces' ); // phpcs:ignore ?></i></article><article><span><?php esc_html_e( 'ZaxMS users', 'zaxmultispace' ); ?></span><strong data-stat="workspace_users">—</strong><i class="is-blue"><?php echo $this->icon( 'people' ); // phpcs:ignore ?></i></article><article><span><?php esc_html_e( 'Active sessions', 'zaxmultispace' ); ?></span><strong data-stat="active_sessions">—</strong><i class="is-coral"><?php echo $this->icon( 'pulse' ); // phpcs:ignore ?></i></article></div>
					<div class="zaxms-overview-grid"><article class="zaxms-surface"><div class="zaxms-surface-title"><h2><?php esc_html_e( 'Recent devices', 'zaxmultispace' ); ?></h2><button data-admin-nav="workspaces"><?php esc_html_e( 'View all', 'zaxmultispace' ); ?></button></div><div data-admin-recent></div></article><article class="zaxms-surface zaxms-health-card"><p><?php esc_html_e( 'SYSTEM HEALTH', 'zaxmultispace' ); ?></p><h2 data-health-title><?php esc_html_e( 'Checking configuration', 'zaxmultispace' ); ?></h2><div><span><?php esc_html_e( 'WordPress authorization', 'zaxmultispace' ); ?></span><b>Ready</b></div><div><span><?php esc_html_e( 'Encrypted secret storage', 'zaxmultispace' ); ?></span><b>Ready</b></div><div><span><?php esc_html_e( 'Browser backend', 'zaxmultispace' ); ?></span><b data-health-backend>Checking</b></div></article></div>
				</section>

				<section class="zaxms-admin-page" data-admin-page="users" hidden>
					<header class="zaxms-admin-page-header"><p><?php esc_html_e( 'ACCESS DIRECTORY', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Users', 'zaxmultispace' ); ?></h1><span><?php esc_html_e( 'Members who have created at least one ZaxMS device.', 'zaxmultispace' ); ?></span></header>
					<div class="zaxms-table-shell"><div class="zaxms-table-title"><h2><?php esc_html_e( 'Device users', 'zaxmultispace' ); ?></h2><span><?php esc_html_e( 'Up to 100 recent members', 'zaxmultispace' ); ?></span></div><div class="zaxms-table-scroll"><table><thead><tr><th><?php esc_html_e( 'Member', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Email', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Devices', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Last activity', 'zaxmultispace' ); ?></th></tr></thead><tbody data-admin-users></tbody></table></div></div>
				</section>

				<section class="zaxms-admin-page" data-admin-page="workspaces" hidden>
					<header class="zaxms-admin-page-header"><p><?php esc_html_e( 'DEVICE INVENTORY', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Devices', 'zaxmultispace' ); ?></h1><span><?php esc_html_e( 'See your browsers and Android phones without exposing proxy passwords.', 'zaxmultispace' ); ?></span></header>
					<div class="zaxms-table-shell"><div class="zaxms-table-title"><h2><?php esc_html_e( 'All devices', 'zaxmultispace' ); ?></h2><span><?php esc_html_e( 'Up to 200 recent devices', 'zaxmultispace' ); ?></span></div><div class="zaxms-table-scroll"><table><thead><tr><th><?php esc_html_e( 'Device', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Owner', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Platform', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Proxy', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Profile', 'zaxmultispace' ); ?></th></tr></thead><tbody data-admin-workspaces></tbody></table></div></div>
				</section>

				<section class="zaxms-admin-page" data-admin-page="sessions" hidden>
					<header class="zaxms-admin-page-header"><p><?php esc_html_e( 'RUNTIME HISTORY', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Sessions', 'zaxmultispace' ); ?></h1><span><?php esc_html_e( 'Recent device sessions and their lifecycle status.', 'zaxmultispace' ); ?></span></header>
					<div class="zaxms-session-feed" data-admin-sessions></div>
				</section>

				<section class="zaxms-admin-page" data-admin-page="connection" hidden>
					<header class="zaxms-admin-page-header"><p><?php esc_html_e( 'SYSTEM SETTINGS', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Device connections', 'zaxmultispace' ); ?></h1><span><?php esc_html_e( 'Configure the services behind your ZaxMS browsers and Android phones.', 'zaxmultispace' ); ?></span></header>
					<section class="zaxms-settings-card"><div class="zaxms-settings-intro"><span><?php echo $this->icon( 'network' ); // phpcs:ignore ?></span><div><h2><?php esc_html_e( 'Backend API', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Social passwords remain inside the remote browser and are never saved by WordPress.', 'zaxmultispace' ); ?></p></div></div><form data-settings-form><div class="zaxms-field-wide"><label for="zaxms-backend-url"><?php esc_html_e( 'Backend URL', 'zaxmultispace' ); ?></label><input id="zaxms-backend-url" name="backend_url" type="url" placeholder="https://browser.example.com" pattern="https://.*"><small><?php esc_html_e( 'Do not include /v1 at the end.', 'zaxmultispace' ); ?></small></div><div class="zaxms-field-wide"><label for="zaxms-api-token"><?php esc_html_e( 'API token', 'zaxmultispace' ); ?></label><input id="zaxms-api-token" name="api_token" type="password" autocomplete="new-password"><small data-token-note><?php esc_html_e( 'Enter the token supplied by your browser backend.', 'zaxmultispace' ); ?></small></div><label class="zaxms-admin-check" data-clear-token hidden><input name="clear_api_token" type="checkbox" value="1"><span><?php esc_html_e( 'Remove the saved token', 'zaxmultispace' ); ?></span></label><div class="zaxms-settings-grid"><div><label for="zaxms-limit"><?php esc_html_e( 'Devices per user', 'zaxmultispace' ); ?></label><input id="zaxms-limit" name="max_workspaces" type="number" min="1" max="100"></div><div><label for="zaxms-ttl"><?php esc_html_e( 'Session lifetime (seconds)', 'zaxmultispace' ); ?></label><input id="zaxms-ttl" name="session_ttl" type="number" min="300" max="28800" step="60"></div><div><label for="zaxms-timeout"><?php esc_html_e( 'API timeout (seconds)', 'zaxmultispace' ); ?></label><input id="zaxms-timeout" name="request_timeout" type="number" min="5" max="60"></div></div><label class="zaxms-admin-check zaxms-registration-toggle"><input name="allow_registration" type="checkbox" value="1"><span><?php esc_html_e( 'Allow new users to create a ZaxMS account', 'zaxmultispace' ); ?></span></label><button class="zaxms-admin-button" type="submit" data-save><?php esc_html_e( 'Save configuration', 'zaxmultispace' ); ?></button></form></section>
					<?php include SWM_DIR . 'templates/geelark-settings.php'; ?>
				</section>

				<section class="zaxms-admin-page" data-admin-page="security" hidden>
					<header class="zaxms-admin-page-header"><p><?php esc_html_e( 'TRUST & SAFETY', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Security', 'zaxmultispace' ); ?></h1><span><?php esc_html_e( 'The controls that keep tenant data, profiles, and proxy secrets separated.', 'zaxmultispace' ); ?></span></header>
					<div class="zaxms-security-grid"><article><span><?php echo $this->icon( 'lock' ); // phpcs:ignore ?></span><div><h2><?php esc_html_e( 'Encrypted at rest', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Proxy logins and the backend token use authenticated AES-256-GCM encryption.', 'zaxmultispace' ); ?></p></div><b>Enabled</b></article><article><span><?php echo $this->icon( 'person-check' ); // phpcs:ignore ?></span><div><h2><?php esc_html_e( 'Per-user ownership', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Every REST operation scopes browser and session records to the signed-in user.', 'zaxmultispace' ); ?></p></div><b>Enabled</b></article><article><span><?php echo $this->icon( 'key' ); // phpcs:ignore ?></span><div><h2><?php esc_html_e( 'Social credentials excluded', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'ZaxMS never asks for or stores social-media passwords in WordPress.', 'zaxmultispace' ); ?></p></div><b>Enabled</b></article><article><span><?php echo $this->icon( 'clock' ); // phpcs:ignore ?></span><div><h2><?php esc_html_e( 'Short-lived sessions', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'The connected backend receives a strict session lifetime and must invalidate live URLs on stop.', 'zaxmultispace' ); ?></p></div><b data-security-ttl>—</b></article></div>
				</section>
			</main>
		</div>
		<?php
		return ob_get_clean();
	}

	private function icon( $name ) {
		$paths = array(
			'home' => '<path d="M3 11.5 12 4l9 7.5v8a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
			'people' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M15 5.5a3 3 0 0 1 0 5.8M17 14a5.5 5.5 0 0 1 4.5 5.4"/>',
			'spaces' => '<rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><path d="M17 14v6m-3-3h6"/>',
			'pulse' => '<path d="M3 12h4l2-6 4 12 2-6h6"/>',
			'sliders' => '<path d="M4 7h10m4 0h2M4 17h2m4 0h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
			'shield' => '<path d="M12 3 20 6v5c0 5.2-3.4 8.3-8 10-4.6-1.7-8-4.8-8-10V6z"/><path d="m9 12 2 2 4-5"/>',
			'switch' => '<path d="M7 7h11l-3-3m3 3-3 3M17 17H6l3 3m-3-3 3-3"/>',
			'network' => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="m8.3 10.8 7.4-3.6M8.3 13.2l7.4 3.6"/>',
			'lock' => '<rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/>',
			'person-check' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 11.2-4.5m1.3 2 2 2 4-5"/>',
			'key' => '<circle cx="8" cy="15" r="4"/><path d="m11 12 8-8m-3 3 2 2"/>',
			'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		);
		return '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . ( isset( $paths[ $name ] ) ? $paths[ $name ] : $paths['home'] ) . '</svg>';
	}
}