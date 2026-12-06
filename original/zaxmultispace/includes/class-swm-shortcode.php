<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SWM_Shortcode {
	public function __construct() {
		add_shortcode( 'zaxms', array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_for_page' ) );
	}

	public function enqueue_for_page() {
		global $post;
		if ( $post instanceof WP_Post && has_shortcode( $post->post_content, 'zaxms' ) ) {
			if ( ! is_user_logged_in() ) {
				wp_enqueue_style( 'zaxms-auth', SWM_URL . 'assets/css/auth.css', array(), SWM_VERSION );
				wp_enqueue_script( 'zaxms-auth', SWM_URL . 'assets/js/auth.js', array(), SWM_VERSION, true );
				return;
			}
			$requested_panel = isset( $_GET['zaxms_panel'] ) ? sanitize_key( wp_unslash( $_GET['zaxms_panel'] ) ) : 'user';
			SWM_Usage::enqueue();
			if ( 'admin' === $requested_panel && current_user_can( 'manage_options' ) ) {
				wp_enqueue_style( 'zaxms-admin', SWM_URL . 'assets/css/admin.css', array(), SWM_VERSION );
				wp_enqueue_script( 'zaxms-admin', SWM_URL . 'assets/js/admin.js', array(), SWM_VERSION, true );
			} else {
				wp_enqueue_style( 'swm-app', SWM_URL . 'assets/css/app.css', array(), SWM_VERSION );
				wp_enqueue_script( 'swm-app', SWM_URL . 'assets/js/app.js', array(), SWM_VERSION, true );
			}
		}
	}

	public function render( $atts = array() ) {
		$atts = shortcode_atts( array( 'auth' => '' ), $atts, 'zaxms' );
		$requested_panel = isset( $_GET['zaxms_panel'] ) ? sanitize_key( wp_unslash( $_GET['zaxms_panel'] ) ) : 'user';
		if ( 'admin' === $requested_panel && current_user_can( 'manage_options' ) ) {
			return do_shortcode( '[zaxms_admin]' );
		}

		if ( ! is_user_logged_in() ) {
			$mode = in_array( $atts['auth'], array( 'login', 'register', 'forgot', 'reset' ), true ) ? $atts['auth'] : 'login';
			return $this->render_auth( $mode );
		}

		wp_enqueue_style( 'swm-app', SWM_URL . 'assets/css/app.css', array(), SWM_VERSION );
		wp_enqueue_script( 'swm-app', SWM_URL . 'assets/js/app.js', array(), SWM_VERSION, true );
		SWM_Usage::enqueue();
		wp_localize_script(
			'swm-app',
			'SWM_APP',
			array(
				'apiBase'    => esc_url_raw( rest_url( SWM_REST::NAMESPACE ) ),
				'nonce'      => wp_create_nonce( 'wp_rest' ),
				'configured' => (bool) SWM_Plugin::instance()->provider_is_configured(),
				'phoneAvailable' => ( new SWM_GeeLark() )->available(),
				'phoneMinutes' => (int) ( new SWM_GeeLark() )->settings()['session_minutes'],
				'platforms'  => array(
					'facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok',
					'x' => 'X', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube',
					'pinterest' => 'Pinterest', 'reddit' => 'Reddit', 'other' => __( 'Other', 'zaxmultispace' ),
				),
				'i18n' => array(
					'loadError' => __( 'Could not load your ZaxMS data.', 'zaxmultispace' ),
					'saveError' => __( 'Could not save the device.', 'zaxmultispace' ),
					'deleteConfirm' => __( 'Delete this device and all its saved apps, sign-ins, and data? This cannot be undone.', 'zaxmultispace' ),
					'launching' => __( 'Opening your ZaxMS device…', 'zaxmultispace' ),
					'popupBlocked' => __( 'The session is ready. Use the Open session link.', 'zaxmultispace' ),
				),
			)
		);

		$current_user   = wp_get_current_user();
		$admin_page_url = add_query_arg( 'zaxms_panel', 'admin', remove_query_arg( 'zaxms_panel', get_permalink() ) );
		$nav_items      = array(
			'overview'   => array( __( 'Home', 'zaxmultispace' ), 'home' ),
			'workspaces' => array( __( 'Devices', 'zaxmultispace' ), 'spaces' ),
			'sessions'   => array( __( 'Sessions', 'zaxmultispace' ), 'pulse' ),
			'security'   => array( __( 'Security', 'zaxmultispace' ), 'shield' ),
			'profile'    => array( __( 'Profile', 'zaxmultispace' ), 'person' ),
		);

		ob_start();
		?>
		<div class="swm-app" data-swm-app>
			<div class="swm-app-layout">
				<aside class="swm-sidebar">
					<a class="swm-brand" href="<?php echo esc_url( home_url( '/zaxms/' ) ); ?>"><span>Z</span><strong>ZaxMS</strong></a>
					<nav class="swm-primary-nav" aria-label="<?php esc_attr_e( 'ZaxMS user navigation', 'zaxmultispace' ); ?>">
						<?php foreach ( $nav_items as $page => $item ) : ?>
							<button type="button" class="<?php echo 'overview' === $page ? 'is-active' : ''; ?>" data-nav="<?php echo esc_attr( $page ); ?>">
								<?php echo $this->icon( $item[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php echo esc_html( $item[0] ); ?></span>
							</button>
						<?php endforeach; ?>
					</nav>
					<div class="swm-sidebar-user">
						<?php echo get_avatar( $current_user->ID, 38 ); ?>
						<div><strong><?php echo esc_html( $current_user->display_name ); ?></strong><span><?php esc_html_e( 'ZaxMS member', 'zaxmultispace' ); ?></span></div>
					</div>
				</aside>

				<main class="swm-main">
					<div class="swm-main-topbar">
						<div class="swm-panel-label"><span><?php esc_html_e( 'USER PANEL', 'zaxmultispace' ); ?></span><strong><?php esc_html_e( 'My devices', 'zaxmultispace' ); ?></strong></div>
						<button type="button" class="swm-theme-toggle" data-theme-toggle aria-label="<?php esc_attr_e( 'Switch to dark mode', 'zaxmultispace' ); ?>" title="<?php esc_attr_e( 'Dark mode', 'zaxmultispace' ); ?>">
							<svg class="swm-theme-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3.5"/><path d="M12 2.5v2M12 19.5v2M4.5 4.5l1.4 1.4M18.1 18.1l1.4 1.4M2.5 12h2M19.5 12h2M4.5 19.5l1.4-1.4M18.1 5.9l1.4-1.4"/></svg>
							<svg class="swm-theme-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 15.2A8.4 8.4 0 0 1 8.8 4a8.5 8.5 0 1 0 11.2 11.2Z"/></svg>
						</button>
						<?php if ( current_user_can( 'manage_options' ) ) : ?>
							<a class="swm-panel-switch" href="<?php echo esc_url( $admin_page_url ); ?>" aria-label="<?php esc_attr_e( 'Open admin panel', 'zaxmultispace' ); ?>" title="<?php esc_attr_e( 'Open admin panel', 'zaxmultispace' ); ?>"><?php echo $this->icon( 'switch' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Admin panel', 'zaxmultispace' ); ?></span></a>
						<?php endif; ?>
					</div>
					<div class="swm-notice" data-notice hidden role="status" aria-live="polite"></div>

					<section class="swm-page is-active" data-page="overview">
						<header class="swm-page-header swm-overview-header">
							<div><p class="swm-eyebrow"><?php esc_html_e( 'YOUR PRIVATE ZAXMS SPACE', 'zaxmultispace' ); ?></p><h1><?php echo esc_html( sprintf( __( 'Good to see you, %s.', 'zaxmultispace' ), $current_user->display_name ) ); ?></h1><p><?php esc_html_e( 'Your browsers and Android phones, each with its own connection and saved sign-in.', 'zaxmultispace' ); ?></p></div>
							<div class="swm-header-actions">
								<button type="button" class="swm-button swm-button-primary" data-action="new"><?php esc_html_e( 'Create device', 'zaxmultispace' ); ?></button>
							</div>
						</header>

						<div class="swm-stats">
							<article><span class="swm-stat-icon is-green"><?php echo $this->icon( 'spaces' ); // phpcs:ignore ?></span><div><strong data-user-stat="workspaces">—</strong><span><?php esc_html_e( 'Devices', 'zaxmultispace' ); ?></span></div></article>
							<article><span class="swm-stat-icon is-orange"><?php echo $this->icon( 'pulse' ); // phpcs:ignore ?></span><div><strong data-user-stat="sessions">—</strong><span><?php esc_html_e( 'Active sessions', 'zaxmultispace' ); ?></span></div></article>
							<article><span class="swm-stat-icon is-blue"><?php echo $this->icon( 'network' ); // phpcs:ignore ?></span><div><strong data-user-stat="proxies">—</strong><span><?php esc_html_e( 'Assigned proxies', 'zaxmultispace' ); ?></span></div></article>
						</div>

						<?php SWM_Usage::render(); ?>
						<div class="swm-overview-grid">
							<article class="swm-surface"><div class="swm-surface-heading"><h2><?php esc_html_e( 'Recent devices', 'zaxmultispace' ); ?></h2><button data-nav="workspaces"><?php esc_html_e( 'View all', 'zaxmultispace' ); ?></button></div><div data-recent-workspaces></div></article>
							<article class="swm-surface swm-quick-card"><span class="swm-quick-orbit"></span><p class="swm-eyebrow"><?php esc_html_e( 'QUICK START', 'zaxmultispace' ); ?></p><h2><?php esc_html_e( 'Your next device in 3 steps.', 'zaxmultispace' ); ?></h2><ol class="swm-quick-steps"><li><b>1</b><span><?php esc_html_e( 'Name your device and choose browser or Android', 'zaxmultispace' ); ?></span></li><li><b>2</b><span><?php esc_html_e( 'Set its proxy — required for Android phones', 'zaxmultispace' ); ?></span></li><li><b>3</b><span><?php esc_html_e( 'Launch and sign in to your account', 'zaxmultispace' ); ?></span></li></ol><button class="swm-button swm-button-light" data-action="new"><?php esc_html_e( 'Create device', 'zaxmultispace' ); ?></button></article>
						</div>
					</section>

					<section class="swm-page" data-page="workspaces" hidden>
						<header class="swm-page-header"><div><p class="swm-eyebrow"><?php esc_html_e( 'MY DEVICES', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'My devices', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'Keep your accounts separate with private browsers and Android phones. Set a proxy for each device.', 'zaxmultispace' ); ?></p></div><button type="button" class="swm-button swm-button-primary" data-action="new"><?php esc_html_e( 'Create device', 'zaxmultispace' ); ?></button></header>
						<?php if ( ! SWM_Plugin::instance()->provider_is_configured() ) : ?><div class="swm-callout"><?php esc_html_e( 'Browser launch is unavailable until an administrator connects the browser service.', 'zaxmultispace' ); ?></div><?php endif; ?>
						<section class="swm-editor" data-editor hidden aria-labelledby="swm-editor-title">
							<div class="swm-editor-heading"><div><span class="swm-step">01</span><h2 id="swm-editor-title" data-editor-title><?php esc_html_e( 'Create device', 'zaxmultispace' ); ?></h2></div><button type="button" class="swm-icon-button" data-action="close-editor" aria-label="<?php esc_attr_e( 'Close', 'zaxmultispace' ); ?>">&times;</button></div>
							<form data-workspace-form>
								<input type="hidden" name="id" value="">
								<div class="swm-form-grid">
									<label><span><?php esc_html_e( 'Device name', 'zaxmultispace' ); ?></span><input name="workspace_name" maxlength="120" required placeholder="<?php esc_attr_e( 'e.g. Facebook support', 'zaxmultispace' ); ?>"></label>
									<label><span><?php esc_html_e( 'Platform', 'zaxmultispace' ); ?></span><select name="platform" required><option value="facebook">Facebook</option><option value="instagram">Instagram</option><option value="tiktok">TikTok</option><option value="x">X</option><option value="linkedin">LinkedIn</option><option value="youtube">YouTube</option><option value="pinterest">Pinterest</option><option value="reddit">Reddit</option><option value="other"><?php esc_html_e( 'Other', 'zaxmultispace' ); ?></option></select></label>
									<label><span><?php esc_html_e( 'Account name or @handle', 'zaxmultispace' ); ?></span><input name="account_label" maxlength="190" placeholder="e.g. @mybusiness"></label>
									<label><span><?php esc_html_e( 'Device', 'zaxmultispace' ); ?></span><select name="device_type"><option value="desktop">Desktop browser</option><option value="mobile">Mobile browser (websites only)</option><option value="tablet">Tablet browser (websites only)</option><?php if ( ( new SWM_GeeLark() )->available() ) : ?><option value="android">ZaxMS Android phone</option><?php endif; ?></select></label>
								</div>
								<p class="swm-secret-note" data-phone-note hidden>ZaxMS Android phone: install native apps in your phone screen. A separate proxy is required. Cloud-phone usage charges or plan minutes apply. Use the camera and mirror controls only when needed and grant access yourself. Select Stop phone when finished.</p>
								<div class="swm-proxy-heading"><span class="swm-step">02</span><div><h3><?php esc_html_e( 'Connection for this device', 'zaxmultispace' ); ?></h3><p data-proxy-help><?php esc_html_e( 'Optional for browsers. A saved proxy belongs to this device only.', 'zaxmultispace' ); ?></p></div></div>
								<label class="swm-proxy-toggle"><input name="use_proxy" type="checkbox" value="1" data-proxy-toggle><span><b><?php esc_html_e( 'Use a separate proxy for this device', 'zaxmultispace' ); ?></b><small><?php esc_html_e( 'Turn this on to enter the proxy supplied by your proxy provider.', 'zaxmultispace' ); ?></small></span><i aria-hidden="true"></i></label>
								<div class="swm-proxy-grid swm-proxy-fields" data-proxy-fields hidden>
									<label><span><?php esc_html_e( 'Type', 'zaxmultispace' ); ?></span><select name="proxy_scheme"><option value="http">HTTP</option><option value="https">HTTPS</option><option value="socks5">SOCKS5</option></select></label>
									<label class="swm-host"><span><?php esc_html_e( 'Host', 'zaxmultispace' ); ?></span><input name="proxy_host" placeholder="proxy.example.com"></label>
									<label><span><?php esc_html_e( 'Port', 'zaxmultispace' ); ?></span><input name="proxy_port" type="number" min="1" max="65535" placeholder="8000"></label>
									<label><span><?php esc_html_e( 'Username', 'zaxmultispace' ); ?></span><input name="proxy_username" autocomplete="off"></label>
									<label><span><?php esc_html_e( 'Password', 'zaxmultispace' ); ?></span><input name="proxy_password" type="password" autocomplete="new-password"></label>
									<label class="swm-check"><input name="clear_proxy_credentials" type="checkbox" value="1"><span><?php esc_html_e( 'Clear saved proxy login', 'zaxmultispace' ); ?></span></label>
								</div>
								<p class="swm-secret-note" data-secret-note hidden><?php esc_html_e( 'Saved proxy credentials are hidden. Leave login fields blank to keep them.', 'zaxmultispace' ); ?></p>
								<div class="swm-form-actions"><button class="swm-button swm-button-primary" type="submit" data-save><?php esc_html_e( 'Save device', 'zaxmultispace' ); ?></button><button class="swm-button swm-button-ghost" type="button" data-action="close-editor"><?php esc_html_e( 'Cancel', 'zaxmultispace' ); ?></button></div>
							</form>
						</section>
						<div class="swm-loading" data-loading><?php esc_html_e( 'Loading devices…', 'zaxmultispace' ); ?></div><div class="swm-grid" data-list></div><div class="swm-empty" data-empty hidden><div class="swm-empty-mark">+</div><h2><?php esc_html_e( 'No devices yet', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Create your first device and give each account its own space.', 'zaxmultispace' ); ?></p><button type="button" class="swm-button swm-button-primary" data-action="new"><?php esc_html_e( 'Create my first device', 'zaxmultispace' ); ?></button></div>
					</section>

					<section class="swm-page" data-page="sessions" hidden>
						<header class="swm-page-header"><div><p class="swm-eyebrow"><?php esc_html_e( 'LIVE ACTIVITY', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Sessions', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'See and stop your running browser and phone sessions.', 'zaxmultispace' ); ?></p></div></header>
						<div class="swm-session-list" data-session-list></div><div class="swm-empty swm-session-empty" data-session-empty><div class="swm-empty-mark"><?php echo $this->icon( 'pulse' ); // phpcs:ignore ?></div><h2><?php esc_html_e( 'Everything is quiet', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Devices you currently have open will appear here.', 'zaxmultispace' ); ?></p></div>
					</section>

					<section class="swm-page" data-page="security" hidden>
						<header class="swm-page-header"><div><p class="swm-eyebrow"><?php esc_html_e( 'SAFE OPERATIONS', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Security center', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'Simple rules that keep browser identities separate and recoverable.', 'zaxmultispace' ); ?></p></div></header>
						<div class="swm-guide-grid"><article><span>01</span><h2><?php esc_html_e( 'One account, one browser', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Do not reuse a browser for unrelated accounts. Each browser remembers its own sign-in.', 'zaxmultispace' ); ?></p></article><article><span>02</span><h2><?php esc_html_e( 'Use approved proxies', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Only use proxies you are allowed to use. ZaxMS keeps each saved proxy password encrypted.', 'zaxmultispace' ); ?></p></article><article><span>03</span><h2><?php esc_html_e( 'Stop when finished', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Close browsers you are not using to keep ZaxMS fast and secure.', 'zaxmultispace' ); ?></p></article><article><span>04</span><h2><?php esc_html_e( 'Respect platform rules', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Use ZaxMS for accounts you are allowed to operate and follow each platform’s terms.', 'zaxmultispace' ); ?></p></article></div>
					</section>

					<section class="swm-page" data-page="profile" hidden>
						<header class="swm-page-header"><div><p class="swm-eyebrow"><?php esc_html_e( 'YOUR ACCOUNT', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Profile', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'Your ZaxMS account gives you secure access to your private devices.', 'zaxmultispace' ); ?></p></div></header>
						<div class="swm-profile-card"><?php echo get_avatar( $current_user->ID, 86 ); ?><div><h2><?php echo esc_html( $current_user->display_name ); ?></h2><p><?php echo esc_html( $current_user->user_email ); ?></p><span><?php echo current_user_can( 'manage_options' ) ? esc_html__( 'Administrator', 'zaxmultispace' ) : esc_html__( 'Member', 'zaxmultispace' ); ?></span></div><a class="swm-button swm-button-ghost" href="<?php echo esc_url( wp_logout_url( home_url( '/zaxms/' ) ) ); ?>"><?php esc_html_e( 'Sign out', 'zaxmultispace' ); ?></a></div>
						<div class="swm-profile-note"><span><?php echo $this->icon( 'shield' ); // phpcs:ignore ?></span><div><h2><?php esc_html_e( 'Your social passwords stay out of WordPress', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Enter them only inside your ZaxMS browser. ZaxMS stores browser names and encrypted proxy details, never social account passwords.', 'zaxmultispace' ); ?></p></div></div>
					</section>
				</main>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	private function auth_url( $mode ) {
		$options = array(
			'login'    => 'zaxms_login_page_id',
			'register' => 'zaxms_register_page_id',
			'forgot'   => 'zaxms_forgot_page_id',
			'reset'    => 'zaxms_reset_page_id',
		);
		$slugs = array(
			'login'    => 'zaxms-sign-in',
			'register' => 'zaxms-register',
			'forgot'   => 'zaxms-forgot-password',
			'reset'    => 'zaxms-reset-password',
		);
		$page_id = absint( get_option( $options[ $mode ] ) );
		return $page_id ? get_permalink( $page_id ) : home_url( '/' . $slugs[ $mode ] . '/' );
	}

	private function render_auth( $mode ) {
		$login_url    = $this->auth_url( 'login' );
		$register_url = $this->auth_url( 'register' );
		$forgot_url   = $this->auth_url( 'forgot' );
		$reset_key    = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		$reset_login  = isset( $_GET['login'] ) ? sanitize_text_field( wp_unslash( $_GET['login'] ) ) : '';
		$registration = SWM_Plugin::instance()->registration_is_enabled();

		wp_enqueue_style( 'zaxms-auth', SWM_URL . 'assets/css/auth.css', array(), SWM_VERSION );
		wp_enqueue_script( 'zaxms-auth', SWM_URL . 'assets/js/auth.js', array(), SWM_VERSION, true );
		wp_localize_script(
			'zaxms-auth',
			'ZAXMS_AUTH',
			array(
				'apiBase' => esc_url_raw( rest_url( SWM_REST::NAMESPACE . '/auth' ) ),
				'nonce'   => wp_create_nonce( SWM_Auth::NONCE_ACTION ),
				'urls'    => array( 'login' => $login_url, 'register' => $register_url, 'forgot' => $forgot_url ),
			)
		);

		$titles = array(
			'login'    => array( __( 'Welcome back', 'zaxmultispace' ), __( 'Enter your ZaxMS details to open your private device hub.', 'zaxmultispace' ) ),
			'register' => array( __( 'Create your account', 'zaxmultispace' ), __( 'One secure account gives you a private home for all your devices.', 'zaxmultispace' ) ),
			'forgot'   => array( __( 'Recover your access', 'zaxmultispace' ), __( 'Tell us which account is yours and we will send a secure reset link.', 'zaxmultispace' ) ),
			'reset'    => array( __( 'Choose a new password', 'zaxmultispace' ), __( 'Make it memorable, unique, and at least 10 characters long.', 'zaxmultispace' ) ),
		);

		ob_start();
		?>
		<div class="zaxms-auth" data-zaxms-auth data-mode="<?php echo esc_attr( $mode ); ?>">
			<section class="zaxms-auth-story">
				<a class="zaxms-auth-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="ZaxMS"><span>Z</span><strong>Zax<span>MS</span></strong></a>
				<div class="zaxms-auth-story-copy">
					<p class="zaxms-auth-kicker"><?php esc_html_e( 'YOUR IDENTITIES. BEAUTIFULLY SEPARATED.', 'zaxmultispace' ); ?></p>
					<h1><?php esc_html_e( 'A private browser for every account.', 'zaxmultispace' ); ?></h1>
					<p><?php esc_html_e( 'Keep each account’s sign-in, browser data, and proxy separate.', 'zaxmultispace' ); ?></p>
					<div class="zaxms-auth-points"><span><?php echo $this->icon( 'shield' ); // phpcs:ignore ?><b><?php esc_html_e( 'Encrypted proxy passwords', 'zaxmultispace' ); ?></b></span><span><?php echo $this->icon( 'spaces' ); // phpcs:ignore ?><b><?php esc_html_e( 'Saved browser sign-ins', 'zaxmultispace' ); ?></b></span></div>
				</div>
				<div class="zaxms-auth-orbit" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
				<p class="zaxms-auth-legal"><?php esc_html_e( 'Built for responsible account operations.', 'zaxmultispace' ); ?></p>
			</section>

			<main class="zaxms-auth-panel">
				<div class="zaxms-auth-card">
					<div class="zaxms-auth-mobile-brand"><span>Z</span><strong>ZaxMS</strong></div>
					<p class="zaxms-auth-step"><?php echo esc_html( strtoupper( $mode ) ); ?> / ZAXMS</p>
					<h2><?php echo esc_html( $titles[ $mode ][0] ); ?></h2>
					<p class="zaxms-auth-subtitle"><?php echo esc_html( $titles[ $mode ][1] ); ?></p>
					<div class="zaxms-auth-notice" data-auth-notice hidden role="status" aria-live="polite"></div>
					<?php if ( 'login' === $mode ) : ?>
						<?php if ( isset( $_GET['reset'] ) && 'success' === sanitize_key( wp_unslash( $_GET['reset'] ) ) ) : ?><div class="zaxms-auth-notice is-success is-static"><?php esc_html_e( 'Password updated. Sign in with your new password.', 'zaxmultispace' ); ?></div><?php endif; ?>
						<form data-auth-form data-action="login">
							<label><span><?php esc_html_e( 'Email or username', 'zaxmultispace' ); ?></span><input name="identifier" autocomplete="username" required autofocus placeholder="you@example.com"></label>
							<label><span><?php esc_html_e( 'Password', 'zaxmultispace' ); ?><a href="<?php echo esc_url( $forgot_url ); ?>"><?php esc_html_e( 'Forgot?', 'zaxmultispace' ); ?></a></span><span class="zaxms-password-field"><input name="password" type="password" autocomplete="current-password" required><button type="button" data-toggle-password aria-label="<?php esc_attr_e( 'Show password', 'zaxmultispace' ); ?>"><?php esc_html_e( 'Show', 'zaxmultispace' ); ?></button></span></label>
							<label class="zaxms-auth-check"><input name="remember" type="checkbox" value="1"><span><?php esc_html_e( 'Keep me signed in on this device', 'zaxmultispace' ); ?></span></label>
							<button class="zaxms-auth-submit" type="submit"><span><?php esc_html_e( 'Open my ZaxMS', 'zaxmultispace' ); ?></span><b>→</b></button>
						</form>
						<?php if ( $registration ) : ?><p class="zaxms-auth-switch"><?php esc_html_e( 'New to ZaxMS?', 'zaxmultispace' ); ?> <a href="<?php echo esc_url( $register_url ); ?>"><?php esc_html_e( 'Create an account', 'zaxmultispace' ); ?></a></p><?php endif; ?>
					<?php elseif ( 'register' === $mode && $registration ) : ?>
						<form data-auth-form data-action="register">
							<div class="zaxms-auth-grid"><label><span><?php esc_html_e( 'First name', 'zaxmultispace' ); ?></span><input name="first_name" autocomplete="given-name" maxlength="80" required></label><label><span><?php esc_html_e( 'Last name', 'zaxmultispace' ); ?></span><input name="last_name" autocomplete="family-name" maxlength="80" required></label></div>
							<label><span><?php esc_html_e( 'Username', 'zaxmultispace' ); ?></span><input name="username" autocomplete="username" minlength="3" maxlength="60" pattern="[A-Za-z0-9._-]+" required></label>
							<label><span><?php esc_html_e( 'Email address', 'zaxmultispace' ); ?></span><input name="email" type="email" autocomplete="email" required></label>
							<label><span><?php esc_html_e( 'Create password', 'zaxmultispace' ); ?></span><span class="zaxms-password-field"><input name="password" type="password" autocomplete="new-password" minlength="10" required><button type="button" data-toggle-password><?php esc_html_e( 'Show', 'zaxmultispace' ); ?></button></span><small><?php esc_html_e( 'Use 10+ characters with a mix you can remember.', 'zaxmultispace' ); ?></small></label>
							<label><span><?php esc_html_e( 'Confirm password', 'zaxmultispace' ); ?></span><input name="password_confirm" type="password" autocomplete="new-password" minlength="10" required></label>
							<label class="zaxms-auth-check"><input name="terms" type="checkbox" required><span><?php esc_html_e( 'I will use ZaxMS only for accounts I am authorized to operate.', 'zaxmultispace' ); ?></span></label>
							<button class="zaxms-auth-submit" type="submit"><span><?php esc_html_e( 'Create my account', 'zaxmultispace' ); ?></span><b>→</b></button>
						</form>
						<p class="zaxms-auth-switch"><?php esc_html_e( 'Already have an account?', 'zaxmultispace' ); ?> <a href="<?php echo esc_url( $login_url ); ?>"><?php esc_html_e( 'Sign in', 'zaxmultispace' ); ?></a></p>
					<?php elseif ( 'register' === $mode ) : ?>
						<div class="zaxms-auth-closed"><span><?php echo $this->icon( 'shield' ); // phpcs:ignore ?></span><h3><?php esc_html_e( 'Registration is currently private', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'Ask your ZaxMS administrator to create or enable your account.', 'zaxmultispace' ); ?></p><a class="zaxms-auth-submit" href="<?php echo esc_url( $login_url ); ?>"><span><?php esc_html_e( 'Back to sign in', 'zaxmultispace' ); ?></span><b>→</b></a></div>
					<?php elseif ( 'forgot' === $mode ) : ?>
						<form data-auth-form data-action="forgot"><label><span><?php esc_html_e( 'Email or username', 'zaxmultispace' ); ?></span><input name="identifier" autocomplete="username" required autofocus placeholder="you@example.com"></label><button class="zaxms-auth-submit" type="submit"><span><?php esc_html_e( 'Send recovery link', 'zaxmultispace' ); ?></span><b>→</b></button></form>
						<p class="zaxms-auth-switch"><a href="<?php echo esc_url( $login_url ); ?>">← <?php esc_html_e( 'Back to sign in', 'zaxmultispace' ); ?></a></p>
					<?php elseif ( 'reset' === $mode && $reset_key && $reset_login ) : ?>
						<form data-auth-form data-action="reset"><input type="hidden" name="key" value="<?php echo esc_attr( $reset_key ); ?>"><input type="hidden" name="login" value="<?php echo esc_attr( $reset_login ); ?>"><label><span><?php esc_html_e( 'New password', 'zaxmultispace' ); ?></span><span class="zaxms-password-field"><input name="password" type="password" autocomplete="new-password" minlength="10" required autofocus><button type="button" data-toggle-password><?php esc_html_e( 'Show', 'zaxmultispace' ); ?></button></span></label><label><span><?php esc_html_e( 'Confirm password', 'zaxmultispace' ); ?></span><input name="password_confirm" type="password" autocomplete="new-password" minlength="10" required></label><button class="zaxms-auth-submit" type="submit"><span><?php esc_html_e( 'Update password', 'zaxmultispace' ); ?></span><b>→</b></button></form>
					<?php else : ?>
						<div class="zaxms-auth-closed"><span><?php echo $this->icon( 'shield' ); // phpcs:ignore ?></span><h3><?php esc_html_e( 'This reset link is incomplete', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'Request a fresh password recovery email to continue.', 'zaxmultispace' ); ?></p><a class="zaxms-auth-submit" href="<?php echo esc_url( $forgot_url ); ?>"><span><?php esc_html_e( 'Request a new link', 'zaxmultispace' ); ?></span><b>→</b></a></div>
					<?php endif; ?>
				</div>
			</main>
		</div>
		<?php
		return ob_get_clean();
	}

	private function icon( $name ) {
		$paths = array(
			'home' => '<path d="M3 11.5 12 4l9 7.5v8a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
			'spaces' => '<rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><path d="M17 14v6m-3-3h6"/>',
			'pulse' => '<path d="M3 12h4l2-6 4 12 2-6h6"/>',
			'shield' => '<path d="M12 3 20 6v5c0 5.2-3.4 8.3-8 10-4.6-1.7-8-4.8-8-10V6z"/><path d="m9 12 2 2 4-5"/>',
			'person' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/>',
			'network' => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="m8.3 10.8 7.4-3.6M8.3 13.2l7.4 3.6"/>',
			'switch' => '<path d="M7 7h11l-3-3m3 3-3 3M17 17H6l3 3m-3-3 3-3"/>',
		);

		return '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . ( isset( $paths[ $name ] ) ? $paths[ $name ] : $paths['home'] ) . '</svg>';
	}
}