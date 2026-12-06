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
	}

	public function register_routes() {
		register_rest_route( SWM_REST::NAMESPACE, '/admin/overview', array( 'methods' => WP_REST_Server::READABLE, 'callback' => array( $this, 'overview' ), 'permission_callback' => array( $this, 'can_manage' ) ) );
		register_rest_route( SWM_REST::NAMESPACE, '/admin/settings', array( 'methods' => WP_REST_Server::EDITABLE, 'callback' => array( $this, 'save_settings' ), 'permission_callback' => array( $this, 'can_manage' ) ) );
		register_rest_route( SWM_REST::NAMESPACE, '/admin/site', array( 'methods' => WP_REST_Server::EDITABLE, 'callback' => array( $this, 'save_site' ), 'permission_callback' => array( $this, 'can_manage' ) ) );
	}

	public function can_manage() {
		return current_user_can( 'manage_options' );
	}

	private function site_public() {
		$s = SWM_Site::settings();
		return array(
			'support_email' => (string) $s['support_email'],
			'landing_home'  => (bool) $s['landing_home'],
			'logo'          => SWM_Icons::logo_id(),
			'home_url'      => SWM_Site::url( 'home' ),
		);
	}

	public function save_site( WP_REST_Request $request ) {
		$in    = (array) $request->get_json_params();
		$s     = SWM_Site::settings();
		$email = sanitize_email( $in['support_email'] ?? '' );
		if ( '' !== trim( (string) ( $in['support_email'] ?? '' ) ) && ! is_email( $email ) ) {
			return new WP_Error( 'zaxms_invalid_email', __( 'Enter a valid support email address or leave it empty.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		$logo = (string) ( $in['logo'] ?? $s['logo'] );
		$s['support_email'] = $email;
		$s['logo']          = isset( SWM_Icons::logos()[ $logo ] ) ? $logo : '05';
		update_option( SWM_Site::OPTION, $s, false );
		if ( (bool) ! empty( $in['landing_home'] ) !== (bool) $s['landing_home'] ) {
			SWM_Site::set_landing_home( ! empty( $in['landing_home'] ) );
		}
		return $this->site_public();
	}

	public function overview() {
		$settings     = $this->provider->settings();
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
		$counts = count_users();

		return rest_ensure_response(
			array(
				'stats'       => $this->db->admin_stats(),
				'members'     => (int) $counts['total_users'],
				'directory'   => $directory,
				'configured'  => $this->provider->is_configured(),
				'phones'      => ( new SWM_GeeLark() )->public_settings(),
				'proxies'     => ( new SWM_ProxySeller() )->public_settings(),
				'site'        => $this->site_public(),
				'userPageUrl' => SWM_Site::url( 'app' ),
				'settings'    => array(
					'backend_url'        => $settings['backend_url'],
					'api_token_set'      => ! empty( $settings['api_token'] ),
					'request_timeout'    => (int) $settings['request_timeout'],
					'max_workspaces'     => (int) $settings['max_workspaces'],
					'session_ttl'        => (int) $settings['session_ttl'],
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
				'backend_url'        => untrailingslashit( $url ),
				'api_token'          => $encrypted_token,
				'request_timeout'    => min( 60, max( 5, absint( isset( $input['request_timeout'] ) ? $input['request_timeout'] : 20 ) ) ),
				'max_workspaces'     => min( 100, max( 1, absint( isset( $input['max_workspaces'] ) ? $input['max_workspaces'] : 10 ) ) ),
				'session_ttl'        => min( 28800, max( 300, absint( isset( $input['session_ttl'] ) ? $input['session_ttl'] : 3600 ) ) ),
				'allow_registration' => ! empty( $input['allow_registration'] ) ? 1 : 0,
			),
			false
		);

		return $this->overview();
	}

	private function i( $name, $class = '' ) {
		return SWM_Icons::svg( $name, $class );
	}

	public function render() {
		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
			return '<div class="zx-gate">' . SWM_Icons::logo() . '<h1>' . esc_html__( 'Administrators only', 'zaxmultispace' ) . '</h1><p>' . esc_html__( 'Sign in with an administrator account to open the control center.', 'zaxmultispace' ) . '</p><a class="zx-btn zx-btn-primary" href="' . esc_url( SWM_Site::url( 'login' ) ) . '">' . esc_html__( 'Sign in', 'zaxmultispace' ) . '</a></div>';
		}

		SWM_Site::enqueue_core();
		SWM_Usage::enqueue();
		wp_enqueue_script( 'zaxms-admin', SWM_URL . 'assets/js/admin.js', array( 'zx-core' ), SWM_VERSION, true );
		wp_localize_script( 'zaxms-admin', 'ZAXMS_ADMIN', array(
			'apiBase' => esc_url_raw( rest_url( SWM_REST::NAMESPACE ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'logos'   => SWM_Icons::logos(),
			'logoBase' => SWM_URL . 'assets/logos/',
		) );

		$current_user = wp_get_current_user();
		$user_url     = SWM_Site::url( 'app' );
		$logout_url   = wp_logout_url( SWM_Site::url( 'login' ) );
		$nav          = array(
			__( 'Manage', 'zaxmultispace' ) => array(
				'overview'   => array( __( 'Overview', 'zaxmultispace' ), 'home' ),
				'users'      => array( __( 'Members', 'zaxmultispace' ), 'users' ),
				'workspaces' => array( __( 'Devices', 'zaxmultispace' ), 'devices' ),
				'sessions'   => array( __( 'Sessions', 'zaxmultispace' ), 'pulse' ),
				'phones'     => array( __( 'Cloud phones', 'zaxmultispace' ), 'phone' ),
				'proxies'    => array( __( 'Proxies', 'zaxmultispace' ), 'network' ),
			),
			__( 'Configure', 'zaxmultispace' ) => array(
				'connection' => array( __( 'Settings', 'zaxmultispace' ), 'settings' ),
				'security'   => array( __( 'Security', 'zaxmultispace' ), 'shield' ),
				'setup'      => array( __( 'Setup guide', 'zaxmultispace' ), 'rocket' ),
			),
		);

		ob_start();
		?>
		<div class="zx-app zx-admin" data-zaxms-admin data-panel="admin">
			<aside class="zx-side" aria-label="<?php esc_attr_e( 'Sidebar', 'zaxmultispace' ); ?>">
				<?php echo SWM_Site::brand( add_query_arg( 'zaxms_panel', 'admin', $user_url ) ); // phpcs:ignore ?>
				<span class="zx-side-chip"><?php echo $this->i( 'shield' ); // phpcs:ignore ?><?php esc_html_e( 'Admin control center', 'zaxmultispace' ); ?></span>
				<nav class="zx-side-nav" aria-label="<?php esc_attr_e( 'ZaxMS administration', 'zaxmultispace' ); ?>">
					<?php foreach ( $nav as $group => $items ) : ?>
						<p class="zx-side-label"><?php echo esc_html( $group ); ?></p>
						<?php foreach ( $items as $page => $item ) : ?>
							<button type="button" class="zx-side-link<?php echo 'overview' === $page ? ' is-active' : ''; ?>" data-admin-nav="<?php echo esc_attr( $page ); ?>"><?php echo $this->i( $item[1] ); // phpcs:ignore ?><span><?php echo esc_html( $item[0] ); ?></span><?php if ( 'sessions' === $page ) : ?><b class="zx-count" data-admin-count="live" hidden></b><?php endif; ?></button>
						<?php endforeach; ?>
					<?php endforeach; ?>
					<a class="zx-side-link" href="<?php echo esc_url( SWM_Site::url( 'home' ) ); ?>" target="_blank" rel="noopener"><?php echo $this->i( 'globe' ); // phpcs:ignore ?><span><?php esc_html_e( 'View website', 'zaxmultispace' ); ?></span><?php echo $this->i( 'external', 'zx-side-ext' ); // phpcs:ignore ?></a>
				</nav>
				<div class="zx-side-card">
					<span class="zx-side-card-icon"><?php echo $this->i( 'switch' ); // phpcs:ignore ?></span>
					<strong><?php esc_html_e( 'Member view', 'zaxmultispace' ); ?></strong>
					<p><?php esc_html_e( 'See ZaxMS exactly as your members do.', 'zaxmultispace' ); ?></p>
					<a class="zx-btn zx-btn-sm zx-btn-light" href="<?php echo esc_url( $user_url ); ?>"><?php esc_html_e( 'Open user panel', 'zaxmultispace' ); ?></a>
				</div>
				<div class="zx-side-user">
					<?php echo get_avatar( $current_user->ID, 40 ); ?>
					<div><strong><?php echo esc_html( $current_user->display_name ); ?></strong><span>ZaxMS v<?php echo esc_html( SWM_VERSION ); ?></span></div>
					<a class="zx-icon-btn zx-icon-btn-sm" href="<?php echo esc_url( $logout_url ); ?>" aria-label="<?php esc_attr_e( 'Sign out', 'zaxmultispace' ); ?>" title="<?php esc_attr_e( 'Sign out', 'zaxmultispace' ); ?>"><?php echo $this->i( 'logout' ); // phpcs:ignore ?></a>
				</div>
			</aside>

			<div class="zx-shell">
				<header class="zx-top" data-sticky-header>
					<div class="zx-top-left">
						<span class="zx-show-md"><?php echo SWM_Site::brand( add_query_arg( 'zaxms_panel', 'admin', $user_url ) ); // phpcs:ignore ?></span>
						<div class="zx-top-title zx-hide-md"><small><?php esc_html_e( 'Admin panel', 'zaxmultispace' ); ?></small><strong data-top-title><?php esc_html_e( 'Overview', 'zaxmultispace' ); ?></strong></div>
					</div>
					<div class="zx-top-right">
						<span class="zx-status" data-status><i></i><b><?php esc_html_e( 'Checking…', 'zaxmultispace' ); ?></b></span>
						<?php echo SWM_PWA::install_button( 'zx-hide-sm' ); // phpcs:ignore ?>
						<?php echo SWM_Site::theme_toggle(); // phpcs:ignore ?>
						<a class="zx-switch-pill" data-user-panel-link href="<?php echo esc_url( $user_url ); ?>" title="<?php esc_attr_e( 'Open user panel', 'zaxmultispace' ); ?>"><?php echo $this->i( 'switch' ); // phpcs:ignore ?><span><?php esc_html_e( 'User', 'zaxmultispace' ); ?></span></a>
					</div>
				</header>

				<main class="zx-content" id="zx-main">
					<!-- OVERVIEW -->
					<section class="zx-page is-active" data-admin-page="overview" data-title="<?php esc_attr_e( 'Overview', 'zaxmultispace' ); ?>">
						<div class="zx-welcome zx-welcome-admin">
							<div class="zx-welcome-glow" aria-hidden="true"></div>
							<div><p class="zx-eyebrow"><?php esc_html_e( 'Control center', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'System overview', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'Members, devices, Android phones and sessions — all in one place.', 'zaxmultispace' ); ?></p></div>
							<div class="zx-welcome-actions"><button type="button" class="zx-btn zx-btn-light" data-admin-nav="phones"><?php echo $this->i( 'phone' ); // phpcs:ignore ?><span><?php esc_html_e( 'Cloud phones', 'zaxmultispace' ); ?></span></button><button type="button" class="zx-btn zx-btn-glass" data-admin-nav="setup"><?php echo $this->i( 'rocket' ); // phpcs:ignore ?><span><?php esc_html_e( 'Setup guide', 'zaxmultispace' ); ?></span></button></div>
						</div>
						<div class="zx-kpis">
							<article class="zx-kpi zx-anim-host" data-admin-nav="users" role="button" tabindex="0"><span class="zx-kpi-icon is-blue"><?php echo $this->i( 'users' ); // phpcs:ignore ?></span><div><small><?php esc_html_e( 'Registered members', 'zaxmultispace' ); ?></small><strong data-stat="members">0</strong></div></article>
							<article class="zx-kpi zx-anim-host" data-admin-nav="workspaces" role="button" tabindex="0"><span class="zx-kpi-icon is-violet"><?php echo $this->i( 'devices' ); // phpcs:ignore ?></span><div><small><?php esc_html_e( 'Total devices', 'zaxmultispace' ); ?></small><strong data-stat="workspaces">0</strong></div></article>
							<article class="zx-kpi zx-anim-host" data-admin-nav="sessions" role="button" tabindex="0"><span class="zx-kpi-icon is-green"><?php echo $this->i( 'pulse' ); // phpcs:ignore ?></span><div><small><?php esc_html_e( 'Active sessions', 'zaxmultispace' ); ?></small><strong data-stat="active_sessions">0</strong></div></article>
							<article class="zx-kpi zx-anim-host" data-admin-nav="phones" role="button" tabindex="0"><span class="zx-kpi-icon is-teal"><?php echo $this->i( 'phone' ); // phpcs:ignore ?></span><div><small><?php esc_html_e( 'Phones running', 'zaxmultispace' ); ?></small><strong data-stat="phones_running">0</strong></div></article>
						</div>
						<div class="zx-grid-2">
							<article class="zx-card">
								<div class="zx-card-head"><h2><?php echo $this->i( 'bolt' ); // phpcs:ignore ?><?php esc_html_e( 'System health', 'zaxmultispace' ); ?></h2><span class="zx-badge" data-health-title>…</span></div>
								<ul class="zx-health">
									<li><span><?php echo $this->i( 'lock' ); // phpcs:ignore ?><?php esc_html_e( 'Encrypted secret storage', 'zaxmultispace' ); ?></span><b class="zx-badge is-ok"><?php esc_html_e( 'Ready', 'zaxmultispace' ); ?></b></li>
									<li><span><?php echo $this->i( 'server' ); // phpcs:ignore ?><?php esc_html_e( 'Browser backend', 'zaxmultispace' ); ?></span><b class="zx-badge" data-health-backend>…</b></li>
									<li><span><?php echo $this->i( 'phone' ); // phpcs:ignore ?><?php esc_html_e( 'GeeLark Android phones', 'zaxmultispace' ); ?></span><b class="zx-badge" data-health-phones>…</b></li>
									<li><span><?php echo $this->i( 'users' ); // phpcs:ignore ?><?php esc_html_e( 'Phone access for members', 'zaxmultispace' ); ?></span><b class="zx-badge" data-health-members>…</b></li>
									<li><span><?php echo $this->i( 'user' ); // phpcs:ignore ?><?php esc_html_e( 'Public registration', 'zaxmultispace' ); ?></span><b class="zx-badge" data-health-registration>…</b></li>
								</ul>
							</article>
							<article class="zx-card">
								<div class="zx-card-head"><h2><?php echo $this->i( 'devices' ); // phpcs:ignore ?><?php esc_html_e( 'Recent devices', 'zaxmultispace' ); ?></h2><button type="button" class="zx-link" data-admin-nav="workspaces"><?php esc_html_e( 'View all', 'zaxmultispace' ); ?><?php echo $this->i( 'chevron' ); // phpcs:ignore ?></button></div>
								<div class="zx-list" data-admin-recent><div class="zx-skel"></div><div class="zx-skel"></div><div class="zx-skel"></div></div>
							</article>
						</div>
						<?php SWM_Usage::render( true ); ?>
					</section>

					<!-- MEMBERS -->
					<section class="zx-page" data-admin-page="users" data-title="<?php esc_attr_e( 'Members', 'zaxmultispace' ); ?>" hidden>
						<header class="zx-page-head"><div><p class="zx-eyebrow"><?php esc_html_e( 'Access directory', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Members', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'Members who have created at least one device. Up to 100 most recent.', 'zaxmultispace' ); ?></p></div></header>
						<div class="zx-toolbar"><label class="zx-search"><?php echo $this->i( 'search' ); // phpcs:ignore ?><input type="search" data-table-search="users" placeholder="<?php esc_attr_e( 'Search members…', 'zaxmultispace' ); ?>"></label></div>
						<div class="zx-card zx-table-card"><table class="zx-table"><thead><tr><th><?php esc_html_e( 'Member', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Email', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Devices', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Last activity', 'zaxmultispace' ); ?></th></tr></thead><tbody data-admin-users></tbody></table></div>
					</section>

					<!-- DEVICES -->
					<section class="zx-page" data-admin-page="workspaces" data-title="<?php esc_attr_e( 'Devices', 'zaxmultispace' ); ?>" hidden>
						<header class="zx-page-head"><div><p class="zx-eyebrow"><?php esc_html_e( 'Device inventory', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Devices', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'Every browser and Android phone across your members. Proxy passwords are never shown.', 'zaxmultispace' ); ?></p></div></header>
						<div class="zx-toolbar"><label class="zx-search"><?php echo $this->i( 'search' ); // phpcs:ignore ?><input type="search" data-table-search="workspaces" placeholder="<?php esc_attr_e( 'Search devices, owners, proxies…', 'zaxmultispace' ); ?>"></label></div>
						<div class="zx-card zx-table-card"><table class="zx-table"><thead><tr><th><?php esc_html_e( 'Device', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Owner', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Type', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Proxy', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Status', 'zaxmultispace' ); ?></th></tr></thead><tbody data-admin-workspaces></tbody></table></div>
					</section>

					<!-- SESSIONS -->
					<section class="zx-page" data-admin-page="sessions" data-title="<?php esc_attr_e( 'Sessions', 'zaxmultispace' ); ?>" hidden>
						<header class="zx-page-head"><div><p class="zx-eyebrow"><?php esc_html_e( 'Runtime history', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Sessions', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'Recent browser and phone sessions and their status.', 'zaxmultispace' ); ?></p></div></header>
						<div class="zx-seg zx-seg-inline" role="group"><button type="button" class="is-active" data-session-filter="all"><?php esc_html_e( 'All', 'zaxmultispace' ); ?></button><button type="button" data-session-filter="active"><?php esc_html_e( 'Active', 'zaxmultispace' ); ?></button><button type="button" data-session-filter="stopped"><?php esc_html_e( 'Stopped', 'zaxmultispace' ); ?></button></div>
						<div class="zx-card zx-feed" data-admin-sessions></div>
					</section>

					<!-- CLOUD PHONES (GeeLark) -->
					<section class="zx-page" data-admin-page="phones" data-title="<?php esc_attr_e( 'Cloud phones', 'zaxmultispace' ); ?>" hidden>
						<header class="zx-page-head"><div><p class="zx-eyebrow"><?php esc_html_e( 'GeeLark integration', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Android cloud phones', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'Connect your GeeLark account so members can run real Android phones from ZaxMS.', 'zaxmultispace' ); ?></p></div><button type="button" class="zx-btn zx-btn-ghost" data-admin-nav="setup"><?php echo $this->i( 'help' ); // phpcs:ignore ?><span><?php esc_html_e( 'How to connect', 'zaxmultispace' ); ?></span></button></header>

						<div class="zx-connect zx-card" data-geelark-hero>
							<div class="zx-connect-art" aria-hidden="true"><span class="zx-connect-node"><?php echo SWM_Icons::mark_svg(); // phpcs:ignore ?></span><span class="zx-connect-wire"><i></i></span><span class="zx-connect-node is-gl"><?php echo $this->i( 'phone' ); // phpcs:ignore ?></span></div>
							<div><h2 data-geelark-headline><?php esc_html_e( 'Checking connection…', 'zaxmultispace' ); ?></h2><p data-geelark-status><?php esc_html_e( 'Loading GeeLark settings.', 'zaxmultispace' ); ?></p></div>
							<div class="zx-connect-stats"><div><small><?php esc_html_e( 'Running', 'zaxmultispace' ); ?></small><strong data-gl-running>—</strong></div><div><small><?php esc_html_e( 'Managed', 'zaxmultispace' ); ?></small><strong data-gl-managed>—</strong></div><div><small><?php esc_html_e( 'Slots', 'zaxmultispace' ); ?></small><strong data-gl-slots>—</strong></div></div>
						</div>

						<div class="zx-card zx-plan-card" data-gl-plan>
							<div class="zx-card-head"><h2><?php echo $this->i( 'chart' ); // phpcs:ignore ?><?php esc_html_e( 'Your GeeLark plan & limits', 'zaxmultispace' ); ?></h2><button type="button" class="zx-btn zx-btn-ghost zx-btn-sm" data-gl-plan-refresh><?php echo $this->i( 'refresh' ); // phpcs:ignore ?><span><?php esc_html_e( 'Refresh', 'zaxmultispace' ); ?></span></button></div>
							<div class="zx-plan-grid" data-gl-plan-grid>
								<div class="zx-plan-stat"><small><?php esc_html_e( 'Plan', 'zaxmultispace' ); ?></small><strong data-plan="name">—</strong><span data-plan="expires"></span></div>
								<div class="zx-plan-stat"><small><?php esc_html_e( 'Balance', 'zaxmultispace' ); ?></small><strong data-plan="balance">—</strong><span data-plan="gift"></span></div>
								<div class="zx-plan-stat"><small><?php esc_html_e( 'Phones you can still create', 'zaxmultispace' ); ?></small><strong data-plan="available">—</strong><span class="zx-plan-bar"><i data-plan="bar"></i></span><span data-plan="profiles"></span></div>
								<div class="zx-plan-stat"><small><?php esc_html_e( 'Run at once (no extra charge)', 'zaxmultispace' ); ?></small><strong data-plan="parallels">—</strong><span data-plan="site-limit"></span></div>
							</div>
							<p class="zx-note" data-gl-plan-note hidden></p>
							<div class="zx-row" data-gl-plan-match hidden><button type="button" class="zx-btn zx-btn-soft zx-btn-sm" data-gl-plan-apply><?php echo $this->i( 'check' ); // phpcs:ignore ?><span data-gl-plan-apply-label><?php esc_html_e( 'Match my plan', 'zaxmultispace' ); ?></span></button></div>
						</div>

						<div class="zx-grid-2 zx-grid-wide">
							<form class="zx-card zx-form" data-geelark-form>
								<div class="zx-card-head"><h2><?php echo $this->i( 'key' ); // phpcs:ignore ?><?php esc_html_e( 'Connection', 'zaxmultispace' ); ?></h2></div>
								<label class="zx-field"><span><?php esc_html_e( 'GeeLark API token', 'zaxmultispace' ); ?></span><span class="zx-input-icon zx-password"><?php echo $this->i( 'lock' ); // phpcs:ignore ?><input name="token" type="password" autocomplete="off" spellcheck="false" placeholder="<?php esc_attr_e( 'Paste your Bearer token here', 'zaxmultispace' ); ?>"><button type="button" data-toggle-password aria-label="<?php esc_attr_e( 'Show token', 'zaxmultispace' ); ?>"><?php echo $this->i( 'eye' ); // phpcs:ignore ?></button></span><small data-geelark-token-note><?php esc_html_e( 'GeeLark → API (GeeHub) → copy your token. It is verified without starting a phone.', 'zaxmultispace' ); ?></small></label>
								<div class="zx-form-grid">
									<label class="zx-field"><span><?php esc_html_e( 'Phone region', 'zaxmultispace' ); ?></span><select name="region"><option value="sgp"><?php esc_html_e( 'Singapore (sgp)', 'zaxmultispace' ); ?></option><option value="us"><?php esc_html_e( 'United States (us)', 'zaxmultispace' ); ?></option><option value="cn"><?php esc_html_e( 'China (cn)', 'zaxmultispace' ); ?></option></select></label>
									<label class="zx-field"><span><?php esc_html_e( 'Android version', 'zaxmultispace' ); ?></span><select name="android"><option>Android 12</option><option>Android 13</option><option>Android 14</option><option>Android 15</option><option>Android 16</option></select></label>
									<label class="zx-field"><span><?php esc_html_e( 'Phones running at once', 'zaxmultispace' ); ?></span><input name="max_sessions" type="number" min="1" max="20"><small><?php esc_html_e( 'Across all members (1–20).', 'zaxmultispace' ); ?></small></label>
									<label class="zx-field"><span><?php esc_html_e( 'Auto-stop after (minutes)', 'zaxmultispace' ); ?></span><input name="session_minutes" type="number" min="5" max="60"><small><?php esc_html_e( 'Limits charges (5–60).', 'zaxmultispace' ); ?></small></label>
								</div>
								<label class="zx-switch-row"><input type="checkbox" name="enabled"><span class="zx-switch" aria-hidden="true"></span><span><b><?php esc_html_e( 'Enable Android phones', 'zaxmultispace' ); ?></b><small><?php esc_html_e( 'Administrators can create and start phones.', 'zaxmultispace' ); ?></small></span></label>
								<label class="zx-switch-row"><input type="checkbox" name="members_enabled"><span class="zx-switch" aria-hidden="true"></span><span><b><?php esc_html_e( 'Let members use phones', 'zaxmultispace' ); ?></b><small><?php esc_html_e( 'Every signed-in member can create and start phones. Usage is billed to your GeeLark account.', 'zaxmultispace' ); ?></small></span></label>
								<div class="zx-row"><button class="zx-btn zx-btn-primary" type="submit" data-geelark-save><?php echo $this->i( 'check' ); // phpcs:ignore ?><span><?php esc_html_e( 'Save & verify', 'zaxmultispace' ); ?></span></button><button class="zx-btn zx-btn-ghost" type="button" data-geelark-test><?php echo $this->i( 'bolt' ); // phpcs:ignore ?><span><?php esc_html_e( 'Test connection', 'zaxmultispace' ); ?></span></button></div>
							</form>
							<div class="zx-stack">
								<div class="zx-card zx-steps-card">
									<div class="zx-card-head"><h2><?php echo $this->i( 'rocket' ); // phpcs:ignore ?><?php esc_html_e( 'Connect in 4 steps', 'zaxmultispace' ); ?></h2></div>
									<ol class="zx-num-list">
										<li><?php echo wp_kses( __( 'Sign in at <b>geelark.com</b> and open <b>API</b> (GeeHub) from the menu.', 'zaxmultispace' ), array( 'b' => array() ) ); ?></li>
										<li><?php echo wp_kses( __( 'Generate or copy your <b>API token</b>.', 'zaxmultispace' ), array( 'b' => array() ) ); ?></li>
										<li><?php echo wp_kses( __( 'Paste it in the token box, pick a region and Android version, and switch on <b>Enable Android phones</b>.', 'zaxmultispace' ), array( 'b' => array() ) ); ?></li>
										<li><?php echo wp_kses( __( 'Select <b>Save &amp; verify</b>. When the banner turns green you are connected.', 'zaxmultispace' ), array( 'b' => array() ) ); ?></li>
									</ol>
								</div>
								<div class="zx-card">
									<div class="zx-card-head"><h2><?php echo $this->i( 'sparkle' ); // phpcs:ignore ?><?php esc_html_e( 'White-label branding', 'zaxmultispace' ); ?></h2></div>
									<p class="zx-muted"><?php esc_html_e( 'Show the ZaxMS name and logo in the phone viewer. Requires GeeLark OEM access (50+ profiles). Nothing is purchased.', 'zaxmultispace' ); ?></p>
									<button type="button" class="zx-btn zx-btn-soft" data-geelark-brand><?php echo $this->i( 'sparkle' ); // phpcs:ignore ?><span><?php esc_html_e( 'Apply ZaxMS branding', 'zaxmultispace' ); ?></span></button>
									<p class="zx-fine" data-geelark-brand-status></p>
								</div>
							</div>
						</div>

						<div class="zx-card zx-table-card">
							<div class="zx-card-head zx-pad"><h2><?php echo $this->i( 'phone' ); // phpcs:ignore ?><?php esc_html_e( 'Phone fleet', 'zaxmultispace' ); ?></h2><button type="button" class="zx-btn zx-btn-ghost zx-btn-sm" data-geelark-refresh><?php echo $this->i( 'refresh' ); // phpcs:ignore ?><span><?php esc_html_e( 'Refresh', 'zaxmultispace' ); ?></span></button></div>
							<p class="zx-muted zx-pad" data-geelark-fleet-note><?php esc_html_e( 'Read-only list from your GeeLark account. Refreshing never starts or changes a phone.', 'zaxmultispace' ); ?></p>
							<table class="zx-table"><thead><tr><th><?php esc_html_e( 'Phone', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Status', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Managed by ZaxMS', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Member', 'zaxmultispace' ); ?></th></tr></thead><tbody data-geelark-fleet><tr><td colspan="4" class="zx-table-empty"><?php esc_html_e( 'Connect GeeLark to see your phones.', 'zaxmultispace' ); ?></td></tr></tbody></table>
						</div>
					</section>

					<!-- PROXIES (Proxy-Seller) -->
					<section class="zx-page" data-admin-page="proxies" data-title="<?php esc_attr_e( 'Proxies', 'zaxmultispace' ); ?>" hidden>
						<header class="zx-page-head"><div><p class="zx-eyebrow"><?php esc_html_e( 'Proxy-Seller integration', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Ready-made proxies', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'Connect your Proxy-Seller account so members can pick a proxy from a list instead of typing one in.', 'zaxmultispace' ); ?></p></div><button type="button" class="zx-btn zx-btn-ghost" data-admin-nav="setup"><?php echo $this->i( 'help' ); // phpcs:ignore ?><span><?php esc_html_e( 'How to connect', 'zaxmultispace' ); ?></span></button></header>

						<div class="zx-connect zx-card" data-ps-hero>
							<div class="zx-connect-art" aria-hidden="true"><span class="zx-connect-node"><?php echo SWM_Icons::mark_svg(); // phpcs:ignore ?></span><span class="zx-connect-wire"><i></i></span><span class="zx-connect-node is-gl"><?php echo $this->i( 'network' ); // phpcs:ignore ?></span></div>
							<div><h2 data-ps-headline><?php esc_html_e( 'Checking connection…', 'zaxmultispace' ); ?></h2><p data-ps-status><?php esc_html_e( 'Loading Proxy-Seller settings.', 'zaxmultispace' ); ?></p></div>
							<div class="zx-connect-stats"><div><small><?php esc_html_e( 'Balance', 'zaxmultispace' ); ?></small><strong data-ps-balance>—</strong></div><div><small><?php esc_html_e( 'Active', 'zaxmultispace' ); ?></small><strong data-ps-total>—</strong></div><div><small><?php esc_html_e( 'In use', 'zaxmultispace' ); ?></small><strong data-ps-used>—</strong></div></div>
						</div>

						<div class="zx-grid-2 zx-grid-wide">
							<form class="zx-card zx-form" data-ps-form>
								<div class="zx-card-head"><h2><?php echo $this->i( 'key' ); // phpcs:ignore ?><?php esc_html_e( 'Connection', 'zaxmultispace' ); ?></h2></div>
								<label class="zx-field"><span><?php esc_html_e( 'Proxy-Seller API key', 'zaxmultispace' ); ?></span><span class="zx-input-icon zx-password"><?php echo $this->i( 'lock' ); // phpcs:ignore ?><input name="key" type="password" autocomplete="off" spellcheck="false" placeholder="<?php esc_attr_e( 'Paste your API key here', 'zaxmultispace' ); ?>"><button type="button" data-toggle-password aria-label="<?php esc_attr_e( 'Show key', 'zaxmultispace' ); ?>"><?php echo $this->i( 'eye' ); // phpcs:ignore ?></button></span><small data-ps-key-note><?php esc_html_e( 'Proxy-Seller → API → Generate key. It is checked by reading your balance — nothing is bought.', 'zaxmultispace' ); ?></small></label>
								<label class="zx-check" data-ps-clear hidden><input name="clear_key" type="checkbox" value="1"><span><?php esc_html_e( 'Remove the saved key and switch the pool off', 'zaxmultispace' ); ?></span></label>
								<fieldset class="zx-field"><legend><?php esc_html_e( 'Proxy types members may pick', 'zaxmultispace' ); ?></legend><div class="zx-chip-row" data-ps-types>
									<?php foreach ( SWM_ProxySeller::type_labels() as $k => $label ) : ?>
										<label class="zx-chip-check"><input type="checkbox" name="types" value="<?php echo esc_attr( $k ); ?>"><span><?php echo esc_html( $label ); ?></span></label>
									<?php endforeach; ?>
								</div></fieldset>
								<label class="zx-switch-row"><input type="checkbox" name="enabled"><span class="zx-switch" aria-hidden="true"></span><span><b><?php esc_html_e( 'Let people pick ready-made proxies', 'zaxmultispace' ); ?></b><small><?php esc_html_e( 'Adds a “Pick a ready-made proxy” list to the device editor. Administrators can always use it once on.', 'zaxmultispace' ); ?></small></span></label>
								<label class="zx-switch-row"><input type="checkbox" name="members_enabled"><span class="zx-switch" aria-hidden="true"></span><span><b><?php esc_html_e( 'Include members', 'zaxmultispace' ); ?></b><small><?php esc_html_e( 'Turn off to keep the pool for administrators only while you test.', 'zaxmultispace' ); ?></small></span></label>
								<div class="zx-row"><button class="zx-btn zx-btn-primary" type="submit" data-ps-save><?php echo $this->i( 'check' ); // phpcs:ignore ?><span><?php esc_html_e( 'Save & verify', 'zaxmultispace' ); ?></span></button><button class="zx-btn zx-btn-ghost" type="button" data-ps-test><?php echo $this->i( 'bolt' ); // phpcs:ignore ?><span><?php esc_html_e( 'Test connection', 'zaxmultispace' ); ?></span></button></div>
							</form>
							<div class="zx-stack">
								<div class="zx-card zx-steps-card">
									<div class="zx-card-head"><h2><?php echo $this->i( 'rocket' ); // phpcs:ignore ?><?php esc_html_e( 'Connect in 4 steps', 'zaxmultispace' ); ?></h2></div>
									<ol class="zx-num-list">
										<li><?php echo wp_kses( __( 'Sign in at <b>proxy-seller.com</b> and buy the proxies you want to offer (IPv4, ISP, mobile…).', 'zaxmultispace' ), array( 'b' => array() ) ); ?></li>
										<li><?php echo wp_kses( __( 'Open <b>API</b> in your Proxy-Seller account and select <b>Generate key</b>. Copy it.', 'zaxmultispace' ), array( 'b' => array() ) ); ?></li>
										<li><?php echo wp_kses( __( 'Paste the key here and select <b>Save &amp; verify</b>. Your balance appears in the banner.', 'zaxmultispace' ), array( 'b' => array() ) ); ?></li>
										<li><?php echo wp_kses( __( 'Switch on <b>Let people pick ready-made proxies</b> and save. Done!', 'zaxmultispace' ), array( 'b' => array() ) ); ?></li>
									</ol>
								</div>
								<div class="zx-card">
									<div class="zx-card-head"><h2><?php echo $this->i( 'shield' ); // phpcs:ignore ?><?php esc_html_e( 'How it stays safe', 'zaxmultispace' ); ?></h2></div>
									<ul class="zx-check-list">
										<li><?php echo $this->i( 'check' ); // phpcs:ignore ?><?php esc_html_e( 'The API key is encrypted and only used by the server.', 'zaxmultispace' ); ?></li>
										<li><?php echo $this->i( 'check' ); // phpcs:ignore ?><?php esc_html_e( 'Members never see proxy passwords — they are copied straight into the device, encrypted.', 'zaxmultispace' ); ?></li>
										<li><?php echo $this->i( 'check' ); // phpcs:ignore ?><?php esc_html_e( 'Each proxy is given to one device at a time. Deleting the device frees it.', 'zaxmultispace' ); ?></li>
										<li><?php echo $this->i( 'check' ); // phpcs:ignore ?><?php esc_html_e( 'Read-only: ZaxMS never buys, renews or changes proxies in your account.', 'zaxmultispace' ); ?></li>
									</ul>
								</div>
							</div>
						</div>

						<div class="zx-card zx-table-card">
							<div class="zx-card-head zx-pad"><h2><?php echo $this->i( 'network' ); // phpcs:ignore ?><?php esc_html_e( 'Your proxies', 'zaxmultispace' ); ?></h2><button type="button" class="zx-btn zx-btn-ghost zx-btn-sm" data-ps-refresh><?php echo $this->i( 'refresh' ); // phpcs:ignore ?><span><?php esc_html_e( 'Refresh', 'zaxmultispace' ); ?></span></button></div>
							<p class="zx-muted zx-pad" data-ps-list-note><?php esc_html_e( 'Read-only list from your Proxy-Seller account.', 'zaxmultispace' ); ?></p>
							<table class="zx-table"><thead><tr><th><?php esc_html_e( 'Proxy', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Country', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Expires', 'zaxmultispace' ); ?></th><th><?php esc_html_e( 'Assigned to', 'zaxmultispace' ); ?></th></tr></thead><tbody data-ps-list><tr><td colspan="4" class="zx-table-empty"><?php esc_html_e( 'Connect Proxy-Seller to see your proxies.', 'zaxmultispace' ); ?></td></tr></tbody></table>
						</div>
					</section>

					<!-- SETTINGS -->
					<section class="zx-page" data-admin-page="connection" data-title="<?php esc_attr_e( 'Settings', 'zaxmultispace' ); ?>" hidden>
						<header class="zx-page-head"><div><p class="zx-eyebrow"><?php esc_html_e( 'System settings', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Settings', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'Browser service, member access, website and brand.', 'zaxmultispace' ); ?></p></div></header>
						<div class="zx-grid-2 zx-grid-wide">
							<form class="zx-card zx-form" data-settings-form>
								<div class="zx-card-head"><h2><?php echo $this->i( 'server' ); // phpcs:ignore ?><?php esc_html_e( 'Remote browser service', 'zaxmultispace' ); ?></h2></div>
								<p class="zx-muted"><?php esc_html_e( 'Desktop, mobile and tablet browsers run on a separate browser backend. Android phones use GeeLark instead.', 'zaxmultispace' ); ?></p>
								<label class="zx-field"><span><?php esc_html_e( 'Backend URL', 'zaxmultispace' ); ?></span><input name="backend_url" type="url" placeholder="https://browser.example.com" pattern="https://.*"><small><?php esc_html_e( 'Must start with https:// — do not add /v1 at the end.', 'zaxmultispace' ); ?></small></label>
								<label class="zx-field"><span><?php esc_html_e( 'API token', 'zaxmultispace' ); ?></span><span class="zx-input-icon zx-password"><?php echo $this->i( 'lock' ); // phpcs:ignore ?><input name="api_token" type="password" autocomplete="new-password"><button type="button" data-toggle-password aria-label="<?php esc_attr_e( 'Show token', 'zaxmultispace' ); ?>"><?php echo $this->i( 'eye' ); // phpcs:ignore ?></button></span><small data-token-note><?php esc_html_e( 'Enter the token supplied by your browser backend.', 'zaxmultispace' ); ?></small></label>
								<label class="zx-check" data-clear-token hidden><input name="clear_api_token" type="checkbox" value="1"><span><?php esc_html_e( 'Remove the saved token', 'zaxmultispace' ); ?></span></label>
								<div class="zx-form-grid zx-form-grid-3">
									<label class="zx-field"><span><?php esc_html_e( 'Devices per member', 'zaxmultispace' ); ?></span><input name="max_workspaces" type="number" min="1" max="100"></label>
									<label class="zx-field"><span><?php esc_html_e( 'Browser session (sec)', 'zaxmultispace' ); ?></span><input name="session_ttl" type="number" min="300" max="28800" step="60"></label>
									<label class="zx-field"><span><?php esc_html_e( 'API timeout (sec)', 'zaxmultispace' ); ?></span><input name="request_timeout" type="number" min="5" max="60"></label>
								</div>
								<label class="zx-switch-row"><input name="allow_registration" type="checkbox" value="1"><span class="zx-switch" aria-hidden="true"></span><span><b><?php esc_html_e( 'Allow public registration', 'zaxmultispace' ); ?></b><small><?php esc_html_e( 'Anyone can create a ZaxMS account from the website.', 'zaxmultispace' ); ?></small></span></label>
								<button class="zx-btn zx-btn-primary" type="submit" data-save><?php echo $this->i( 'check' ); // phpcs:ignore ?><span><?php esc_html_e( 'Save settings', 'zaxmultispace' ); ?></span></button>
							</form>
							<form class="zx-card zx-form" data-site-form>
								<div class="zx-card-head"><h2><?php echo $this->i( 'sparkle' ); // phpcs:ignore ?><?php esc_html_e( 'Website & brand', 'zaxmultispace' ); ?></h2></div>
								<fieldset class="zx-field"><legend><?php esc_html_e( 'Logo (also used for favicon, app icon and splash screen)', 'zaxmultispace' ); ?></legend><div class="zx-logo-picker" data-logo-picker></div></fieldset>
								<label class="zx-field"><span><?php esc_html_e( 'Public support email', 'zaxmultispace' ); ?> <em><?php esc_html_e( 'optional', 'zaxmultispace' ); ?></em></span><input name="support_email" type="email" placeholder="support@zaxmultispace.cloud"><small><?php esc_html_e( 'Shown on Contact and legal pages, and receives contact-form messages. Empty = messages go to the WordPress admin email, which stays hidden.', 'zaxmultispace' ); ?></small></label>
								<label class="zx-switch-row"><input name="landing_home" type="checkbox" value="1"><span class="zx-switch" aria-hidden="true"></span><span><b><?php esc_html_e( 'Use the ZaxMS landing page as the homepage', 'zaxmultispace' ); ?></b><small><?php esc_html_e( 'Turn off to restore your previous homepage.', 'zaxmultispace' ); ?></small></span></label>
								<button class="zx-btn zx-btn-primary" type="submit"><?php echo $this->i( 'check' ); // phpcs:ignore ?><span><?php esc_html_e( 'Save website & brand', 'zaxmultispace' ); ?></span></button>
							</form>
						</div>
					</section>

					<!-- SECURITY -->
					<section class="zx-page" data-admin-page="security" data-title="<?php esc_attr_e( 'Security', 'zaxmultispace' ); ?>" hidden>
						<header class="zx-page-head"><div><p class="zx-eyebrow"><?php esc_html_e( 'Trust & safety', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Security', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'The controls that keep member data, devices and secrets separated.', 'zaxmultispace' ); ?></p></div></header>
						<div class="zx-grid-2">
							<?php
							$rows = array(
								array( 'lock', __( 'Encrypted at rest', 'zaxmultispace' ), __( 'Proxy logins, the backend token, the GeeLark token and the Proxy-Seller API key use authenticated AES-256-GCM.', 'zaxmultispace' ), __( 'Enabled', 'zaxmultispace' ) ),
								array( 'users', __( 'Per-member ownership', 'zaxmultispace' ), __( 'Every API call scopes devices and sessions to the signed-in member.', 'zaxmultispace' ), __( 'Enabled', 'zaxmultispace' ) ),
								array( 'key', __( 'Social credentials excluded', 'zaxmultispace' ), __( 'ZaxMS never asks for or stores social-media passwords.', 'zaxmultispace' ), __( 'Enabled', 'zaxmultispace' ) ),
								array( 'clock', __( 'Short-lived sessions', 'zaxmultispace' ), __( 'Browser sessions expire automatically; phones auto-stop to limit charges.', 'zaxmultispace' ), '' ),
								array( 'fingerprint', __( 'Rate-limited sign-in', 'zaxmultispace' ), __( 'Sign-in, registration, recovery and contact are throttled per IP.', 'zaxmultispace' ), __( 'Enabled', 'zaxmultispace' ) ),
								array( 'shield', __( 'Duplicate-safe phone actions', 'zaxmultispace' ), __( 'Phone operations are locked and confirmed so a phone is never created twice.', 'zaxmultispace' ), __( 'Enabled', 'zaxmultispace' ) ),
							);
							foreach ( $rows as $r ) :
								?>
								<article class="zx-card zx-protect zx-anim-host"><span class="zx-kpi-icon is-green"><?php echo $this->i( $r[0] ); // phpcs:ignore ?></span><div><h3><?php echo esc_html( $r[1] ); ?></h3><p><?php echo esc_html( $r[2] ); ?></p></div><b class="zx-badge is-ok"<?php echo $r[3] ? '' : ' data-security-ttl'; ?>><?php echo esc_html( $r[3] ? $r[3] : '—' ); ?></b></article>
							<?php endforeach; ?>
						</div>
					</section>

					<!-- SETUP GUIDE (beginner friendly) -->
					<section class="zx-page" data-admin-page="setup" data-title="<?php esc_attr_e( 'Setup guide', 'zaxmultispace' ); ?>" hidden>
						<header class="zx-page-head"><div><p class="zx-eyebrow"><?php esc_html_e( 'Admin guide', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Set up ZaxMS step by step', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'Plain-language instructions for getting your platform ready for members. Green ticks update automatically.', 'zaxmultispace' ); ?></p></div></header>
						<ol class="zx-app-guide">
							<?php
							$steps = array(
								array( 'phones', 'phone', __( 'Connect GeeLark (Android phones)', 'zaxmultispace' ), array(
									__( 'Log in to your account at <b>geelark.com</b>. In the left menu open <b>API</b> (sometimes called GeeHub).', 'zaxmultispace' ),
									__( 'Copy your <b>API token</b> (a long code). Treat it like a password.', 'zaxmultispace' ),
									__( 'Here in ZaxMS, open <b>Cloud phones</b>, paste the token, choose a region close to your members and an Android version (Android 13 is a safe choice).', 'zaxmultispace' ),
									__( 'Switch on <b>Enable Android phones</b>, then select <b>Save &amp; verify</b>. ZaxMS checks the token without starting any phone.', 'zaxmultispace' ),
									__( 'The GeeLark API only works on a <b>paid GeeLark plan</b>. On a free plan every phone action fails with code 40011 — upgrade in GeeLark first and keep some balance.', 'zaxmultispace' ),
								), 'phones', __( 'Open Cloud phones', 'zaxmultispace' ) ),
								array( 'members', 'users', __( 'Decide who can use phones', 'zaxmultispace' ), array(
									__( 'By default only administrators can start phones — perfect for testing.', 'zaxmultispace' ),
									__( 'Start one phone yourself from the <b>User panel</b> to confirm it works, then stop it.', 'zaxmultispace' ),
									__( 'When you are happy, switch on <b>Let members use phones</b> on the Cloud phones page.', 'zaxmultispace' ),
									__( 'Set <b>Phones running at once</b> and <b>Auto-stop after</b> to control your GeeLark spending.', 'zaxmultispace' ),
								), 'phones', __( 'Phone access settings', 'zaxmultispace' ) ),
								array( 'proxies', 'network', __( 'Connect Proxy-Seller (ready-made proxies)', 'zaxmultispace' ), array(
									__( 'Sign in at <b>proxy-seller.com</b>, buy the proxies you want members to use, then open <b>API</b> in your account menu.', 'zaxmultispace' ),
									__( 'Select <b>Generate key</b> and copy it. If you restrict the key by IP, add your website server IP.', 'zaxmultispace' ),
									__( 'Here in ZaxMS, open <b>Proxies</b>, paste the key and select <b>Save &amp; verify</b>. Your balance and proxy count appear.', 'zaxmultispace' ),
									__( 'Switch on <b>Let people pick ready-made proxies</b>. Members now choose a proxy from a list — no typing hosts or passwords. Each proxy goes to one device only.', 'zaxmultispace' ),
								), 'proxies', __( 'Open Proxies', 'zaxmultispace' ) ),
								array( 'backend', 'server', __( 'Connect the browser service (optional)', 'zaxmultispace' ), array(
									__( 'Desktop, mobile and tablet browsers need a remote-browser backend from your provider.', 'zaxmultispace' ),
									__( 'Open <b>Settings</b>, paste the <b>Backend URL</b> (starts with https://) and <b>API token</b> your provider gave you.', 'zaxmultispace' ),
									__( 'Select <b>Save settings</b>. The status pill at the top turns green when it is configured.', 'zaxmultispace' ),
								), 'connection', __( 'Open Settings', 'zaxmultispace' ) ),
								array( 'brand', 'sparkle', __( 'Choose your logo & support email', 'zaxmultispace' ), array(
									__( 'In <b>Settings → Website &amp; brand</b>, tap one of the 10 logos. It updates the website, favicon, app icon and splash screen.', 'zaxmultispace' ),
									__( 'Add a <b>support email</b> so members can reach you from the Contact and policy pages.', 'zaxmultispace' ),
									__( 'Review the <b>Privacy</b>, <b>Refund</b> and <b>Terms</b> pages on your website and adjust them to your business.', 'zaxmultispace' ),
								), 'connection', __( 'Brand settings', 'zaxmultispace' ) ),
								array( 'invite', 'rocket', __( 'Invite your members', 'zaxmultispace' ), array(
									__( 'Make sure <b>Allow public registration</b> is on (Settings), or create accounts for members yourself in WordPress.', 'zaxmultispace' ),
									__( 'Share your website link. Members can follow the <b>Getting Started Guide</b> page — it explains everything step by step.', 'zaxmultispace' ),
									__( 'Members can install ZaxMS on their phone home screen with the <b>Install app</b> button.', 'zaxmultispace' ),
								), 'users', __( 'View members', 'zaxmultispace' ) ),
							);
							foreach ( $steps as $n => $st ) :
								?>
								<li class="zx-card zx-app-guide-step zx-anim-host" data-setup-step="<?php echo esc_attr( $st[0] ); ?>">
									<div class="zx-app-guide-num"><span><?php echo (int) $n + 1; ?></span><?php echo $this->i( 'check' ); // phpcs:ignore ?></div>
									<div class="zx-app-guide-body">
										<h3><?php echo $this->i( $st[1] ); // phpcs:ignore ?><?php echo esc_html( $st[2] ); ?></h3>
										<ul><?php foreach ( $st[3] as $line ) : ?><li><?php echo wp_kses( $line, array( 'b' => array() ) ); ?></li><?php endforeach; ?></ul>
										<button type="button" class="zx-btn zx-btn-soft zx-btn-sm" data-admin-nav="<?php echo esc_attr( $st[4] ); ?>"><?php echo esc_html( $st[5] ); ?><?php echo $this->i( 'arrow' ); // phpcs:ignore ?></button>
									</div>
								</li>
							<?php endforeach; ?>
						</ol>
					</section>
				</main>

				<footer class="zx-app-foot"><span>ZaxMS v<?php echo esc_html( SWM_VERSION ); ?></span><nav><a href="<?php echo esc_url( SWM_Site::url( 'home' ) ); ?>"><?php esc_html_e( 'Website', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( SWM_Site::url( 'guide' ) ); ?>"><?php esc_html_e( 'Member guide', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( SWM_Site::url( 'privacy' ) ); ?>"><?php esc_html_e( 'Privacy', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( SWM_Site::url( 'terms' ) ); ?>"><?php esc_html_e( 'Terms', 'zaxmultispace' ); ?></a></nav></footer>
			</div>

			<!-- Sticky mobile footer menu -->
			<nav class="zx-tabbar" aria-label="<?php esc_attr_e( 'Mobile navigation', 'zaxmultispace' ); ?>">
				<button type="button" class="zx-tab is-active" data-admin-nav="overview"><?php echo $this->i( 'home' ); // phpcs:ignore ?><span><?php esc_html_e( 'Overview', 'zaxmultispace' ); ?></span></button>
				<button type="button" class="zx-tab" data-admin-nav="users"><?php echo $this->i( 'users' ); // phpcs:ignore ?><span><?php esc_html_e( 'Members', 'zaxmultispace' ); ?></span></button>
				<button type="button" class="zx-tab zx-tab-fab" data-admin-nav="phones"><span class="zx-fab"><?php echo $this->i( 'phone' ); // phpcs:ignore ?></span><span><?php esc_html_e( 'Phones', 'zaxmultispace' ); ?></span></button>
				<button type="button" class="zx-tab" data-admin-nav="workspaces"><?php echo $this->i( 'devices' ); // phpcs:ignore ?><span><?php esc_html_e( 'Devices', 'zaxmultispace' ); ?></span></button>
				<button type="button" class="zx-tab" data-sheet-open="admin-more" data-more-tab><?php echo $this->i( 'menu' ); // phpcs:ignore ?><span><?php esc_html_e( 'More', 'zaxmultispace' ); ?></span></button>
			</nav>
			<div class="zx-sheet" data-sheet="admin-more" hidden>
				<div class="zx-sheet-backdrop" data-sheet-close></div>
				<div class="zx-sheet-panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'More', 'zaxmultispace' ); ?>">
					<div class="zx-sheet-grip" aria-hidden="true"></div>
					<div class="zx-sheet-grid">
						<button type="button" data-admin-nav="proxies" data-sheet-close><?php echo $this->i( 'network' ); // phpcs:ignore ?><span><?php esc_html_e( 'Proxies', 'zaxmultispace' ); ?></span></button>
						<button type="button" data-admin-nav="sessions" data-sheet-close><?php echo $this->i( 'pulse' ); // phpcs:ignore ?><span><?php esc_html_e( 'Sessions', 'zaxmultispace' ); ?></span></button>
						<button type="button" data-admin-nav="connection" data-sheet-close><?php echo $this->i( 'settings' ); // phpcs:ignore ?><span><?php esc_html_e( 'Settings', 'zaxmultispace' ); ?></span></button>
						<button type="button" data-admin-nav="security" data-sheet-close><?php echo $this->i( 'shield' ); // phpcs:ignore ?><span><?php esc_html_e( 'Security', 'zaxmultispace' ); ?></span></button>
						<button type="button" data-admin-nav="setup" data-sheet-close><?php echo $this->i( 'rocket' ); // phpcs:ignore ?><span><?php esc_html_e( 'Setup guide', 'zaxmultispace' ); ?></span></button>
						<a href="<?php echo esc_url( $user_url ); ?>"><?php echo $this->i( 'switch' ); // phpcs:ignore ?><span><?php esc_html_e( 'User panel', 'zaxmultispace' ); ?></span></a>
						<a href="<?php echo esc_url( SWM_Site::url( 'home' ) ); ?>"><?php echo $this->i( 'globe' ); // phpcs:ignore ?><span><?php esc_html_e( 'Website', 'zaxmultispace' ); ?></span></a>
					</div>
					<div class="zx-sheet-actions"><?php echo SWM_PWA::install_button( 'zx-btn zx-btn-soft zx-btn-block' ); // phpcs:ignore ?><a class="zx-btn zx-btn-ghost zx-btn-block" href="<?php echo esc_url( $logout_url ); ?>"><?php echo $this->i( 'logout' ); // phpcs:ignore ?><span><?php esc_html_e( 'Sign out', 'zaxmultispace' ); ?></span></a></div>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
