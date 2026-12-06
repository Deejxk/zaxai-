<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SWM_Shortcode {
	public function __construct() {
		add_shortcode( 'zaxms', array( $this, 'render' ) );
	}

	private function i( $name, $class = '' ) {
		return SWM_Icons::svg( $name, $class );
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

		return $this->render_app();
	}

	/* ================================================================== USER PANEL */

	private function render_app() {
		$geelark      = new SWM_GeeLark();
		$phone_ok     = $geelark->available();
		$pool_ok      = ( new SWM_ProxySeller() )->available();
		$current_user = wp_get_current_user();
		$is_admin     = current_user_can( 'manage_options' );
		$admin_url    = add_query_arg( 'zaxms_panel', 'admin', remove_query_arg( 'zaxms_panel', get_permalink() ) );
		$logout_url   = wp_logout_url( SWM_Site::url( 'login' ) );
		$platforms    = array(
			'facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'x' => 'X', 'linkedin' => 'LinkedIn',
			'youtube' => 'YouTube', 'pinterest' => 'Pinterest', 'reddit' => 'Reddit', 'other' => __( 'Other', 'zaxmultispace' ),
		);

		SWM_Site::enqueue_core();
		SWM_Usage::enqueue();
		wp_enqueue_script( 'swm-app', SWM_URL . 'assets/js/app.js', array( 'zx-core' ), SWM_VERSION, true );
		wp_localize_script(
			'swm-app',
			'SWM_APP',
			array(
				'apiBase'        => esc_url_raw( rest_url( SWM_REST::NAMESPACE ) ),
				'nonce'          => wp_create_nonce( 'wp_rest' ),
				'configured'     => (bool) SWM_Plugin::instance()->provider_is_configured(),
				'phoneAvailable' => $phone_ok,
				'poolAvailable'  => $pool_ok,
				'phoneMinutes'   => (int) $geelark->settings()['session_minutes'],
				'platforms'      => $platforms,
				'userId'         => (int) $current_user->ID,
				'i18n'           => array(
					'loadError'     => __( 'Could not load your ZaxMS data.', 'zaxmultispace' ),
					'saveError'     => __( 'Could not save the device.', 'zaxmultispace' ),
					'launching'     => __( 'Opening your ZaxMS device…', 'zaxmultispace' ),
					'popupBlocked'  => __( 'Your device is ready. Your browser blocked the new tab — select Open on the device card.', 'zaxmultispace' ),
				),
			)
		);

		$nav = array(
			__( 'Workspace', 'zaxmultispace' ) => array(
				'overview'   => array( __( 'Home', 'zaxmultispace' ), 'home', '' ),
				'workspaces' => array( __( 'Devices', 'zaxmultispace' ), 'devices', 'devices' ),
				'sessions'   => array( __( 'Sessions', 'zaxmultispace' ), 'pulse', 'live' ),
			),
			__( 'Learn', 'zaxmultispace' ) => array(
				'guide' => array( __( 'Getting started', 'zaxmultispace' ), 'rocket', 'guide' ),
			),
			__( 'Account', 'zaxmultispace' ) => array(
				'security' => array( __( 'Security', 'zaxmultispace' ), 'shield', '' ),
				'profile'  => array( __( 'Profile', 'zaxmultispace' ), 'user', '' ),
			),
		);

		ob_start();
		?>
		<div class="zx-app" data-zx-app data-panel="user">
			<aside class="zx-side" aria-label="<?php esc_attr_e( 'Sidebar', 'zaxmultispace' ); ?>">
				<?php echo SWM_Site::brand( SWM_Site::url( 'app' ) ); // phpcs:ignore ?>
				<nav class="zx-side-nav" aria-label="<?php esc_attr_e( 'ZaxMS user navigation', 'zaxmultispace' ); ?>">
					<?php foreach ( $nav as $group => $items ) : ?>
						<p class="zx-side-label"><?php echo esc_html( $group ); ?></p>
						<?php foreach ( $items as $page => $item ) : ?>
							<button type="button" class="zx-side-link<?php echo 'overview' === $page ? ' is-active' : ''; ?>" data-nav="<?php echo esc_attr( $page ); ?>"><?php echo $this->i( $item[1] ); // phpcs:ignore ?><span><?php echo esc_html( $item[0] ); ?></span><?php if ( $item[2] ) : ?><b class="zx-count" data-count="<?php echo esc_attr( $item[2] ); ?>" hidden></b><?php endif; ?></button>
						<?php endforeach; ?>
					<?php endforeach; ?>
					<a class="zx-side-link" href="<?php echo esc_url( SWM_Site::url( 'help' ) ); ?>"><?php echo $this->i( 'help' ); // phpcs:ignore ?><span><?php esc_html_e( 'Help center', 'zaxmultispace' ); ?></span><?php echo $this->i( 'external', 'zx-side-ext' ); // phpcs:ignore ?></a>
				</nav>
				<div class="zx-side-card">
					<span class="zx-side-card-icon"><?php echo $this->i( 'support' ); // phpcs:ignore ?></span>
					<strong><?php esc_html_e( 'Need a hand?', 'zaxmultispace' ); ?></strong>
					<p><?php esc_html_e( 'Follow the step-by-step guide or message our team.', 'zaxmultispace' ); ?></p>
					<button type="button" class="zx-btn zx-btn-sm zx-btn-light" data-nav="guide"><?php esc_html_e( 'Open guide', 'zaxmultispace' ); ?></button>
				</div>
				<div class="zx-side-user">
					<?php echo get_avatar( $current_user->ID, 40 ); ?>
					<div><strong data-user-name><?php echo esc_html( $current_user->display_name ); ?></strong><span><?php echo $is_admin ? esc_html__( 'Administrator', 'zaxmultispace' ) : esc_html__( 'Member', 'zaxmultispace' ); ?></span></div>
					<a class="zx-icon-btn zx-icon-btn-sm" href="<?php echo esc_url( $logout_url ); ?>" aria-label="<?php esc_attr_e( 'Sign out', 'zaxmultispace' ); ?>" title="<?php esc_attr_e( 'Sign out', 'zaxmultispace' ); ?>"><?php echo $this->i( 'logout' ); // phpcs:ignore ?></a>
				</div>
			</aside>

			<div class="zx-shell">
				<header class="zx-top" data-sticky-header>
					<div class="zx-top-left">
						<span class="zx-show-md"><?php echo SWM_Site::brand( SWM_Site::url( 'app' ) ); // phpcs:ignore ?></span>
						<div class="zx-top-title zx-hide-md"><small><?php esc_html_e( 'User panel', 'zaxmultispace' ); ?></small><strong data-top-title><?php esc_html_e( 'Home', 'zaxmultispace' ); ?></strong></div>
					</div>
					<div class="zx-top-right">
						<button type="button" class="zx-btn zx-btn-primary zx-btn-sm zx-hide-md" data-action="new"><?php echo $this->i( 'plus' ); // phpcs:ignore ?><span><?php esc_html_e( 'Create device', 'zaxmultispace' ); ?></span></button>
						<?php echo SWM_PWA::install_button( 'zx-hide-sm' ); // phpcs:ignore ?>
						<?php echo SWM_Site::theme_toggle(); // phpcs:ignore ?>
						<?php if ( $is_admin ) : ?>
							<a class="zx-switch-pill" href="<?php echo esc_url( $admin_url ); ?>" title="<?php esc_attr_e( 'Open admin panel', 'zaxmultispace' ); ?>"><?php echo $this->i( 'switch' ); // phpcs:ignore ?><span><?php esc_html_e( 'Admin', 'zaxmultispace' ); ?></span></a>
						<?php endif; ?>
						<div class="zx-menu" data-menu>
							<button type="button" class="zx-avatar-btn" data-menu-toggle aria-haspopup="true" aria-expanded="false" aria-label="<?php esc_attr_e( 'Account menu', 'zaxmultispace' ); ?>"><?php echo get_avatar( $current_user->ID, 36 ); ?></button>
							<div class="zx-menu-panel" data-menu-panel hidden>
								<div class="zx-menu-head"><strong data-user-name><?php echo esc_html( $current_user->display_name ); ?></strong><small><?php echo esc_html( $current_user->user_email ); ?></small></div>
								<button type="button" data-nav="profile"><?php echo $this->i( 'user' ); // phpcs:ignore ?><?php esc_html_e( 'Profile & password', 'zaxmultispace' ); ?></button>
								<button type="button" data-nav="guide"><?php echo $this->i( 'rocket' ); // phpcs:ignore ?><?php esc_html_e( 'Getting started', 'zaxmultispace' ); ?></button>
								<a href="<?php echo esc_url( SWM_Site::url( 'help' ) ); ?>"><?php echo $this->i( 'help' ); // phpcs:ignore ?><?php esc_html_e( 'Help center', 'zaxmultispace' ); ?></a>
								<a href="<?php echo esc_url( SWM_Site::url( 'contact' ) ); ?>"><?php echo $this->i( 'mail' ); // phpcs:ignore ?><?php esc_html_e( 'Contact support', 'zaxmultispace' ); ?></a>
								<hr>
								<a class="is-danger" href="<?php echo esc_url( $logout_url ); ?>"><?php echo $this->i( 'logout' ); // phpcs:ignore ?><?php esc_html_e( 'Sign out', 'zaxmultispace' ); ?></a>
							</div>
						</div>
					</div>
				</header>

				<main class="zx-content" id="zx-main">
					<?php if ( ! SWM_Plugin::instance()->provider_is_configured() && ! $phone_ok ) : ?>
						<div class="zx-banner"><?php echo $this->i( 'info' ); // phpcs:ignore ?><span><?php esc_html_e( 'You can create and set up devices now. Launching becomes available as soon as the administrator connects the device service.', 'zaxmultispace' ); ?></span></div>
					<?php endif; ?>

					<!-- HOME -->
					<section class="zx-page is-active" data-page="overview" data-title="<?php esc_attr_e( 'Home', 'zaxmultispace' ); ?>">
						<div class="zx-welcome">
							<div class="zx-welcome-glow" aria-hidden="true"></div>
							<div>
								<p class="zx-eyebrow" data-greeting><?php esc_html_e( 'Welcome back', 'zaxmultispace' ); ?></p>
								<h1><?php echo esc_html( sprintf( __( 'Hi, %s', 'zaxmultispace' ), $current_user->display_name ) ); ?> <span class="zx-wave" aria-hidden="true">👋</span></h1>
								<p><?php esc_html_e( 'Your private browsers and Android phones — each with its own connection and saved sign-in.', 'zaxmultispace' ); ?></p>
							</div>
							<div class="zx-welcome-actions">
								<button type="button" class="zx-btn zx-btn-light" data-action="new"><?php echo $this->i( 'plus' ); // phpcs:ignore ?><span><?php esc_html_e( 'Create device', 'zaxmultispace' ); ?></span></button>
								<button type="button" class="zx-btn zx-btn-glass" data-nav="guide"><?php echo $this->i( 'rocket' ); // phpcs:ignore ?><span><?php esc_html_e( 'How it works', 'zaxmultispace' ); ?></span></button>
							</div>
						</div>

						<div class="zx-card zx-onboard" data-onboard hidden>
							<div class="zx-onboard-head">
								<div><h2><?php esc_html_e( 'Finish setting up', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Three quick steps to your first live device. Each step ticks itself when done.', 'zaxmultispace' ); ?></p></div>
								<div class="zx-ring-progress" data-onboard-ring style="--p:0"><span data-onboard-pct>0%</span></div>
							</div>
							<ol class="zx-onboard-steps">
								<li data-step="device"><span class="zx-step-check"><?php echo $this->i( 'check' ); // phpcs:ignore ?></span><div><strong><?php esc_html_e( 'Create a device', 'zaxmultispace' ); ?></strong><small><?php esc_html_e( 'Give one account its own private browser or phone.', 'zaxmultispace' ); ?></small></div><button type="button" class="zx-btn zx-btn-sm zx-btn-soft" data-action="new"><?php esc_html_e( 'Create', 'zaxmultispace' ); ?></button></li>
								<li data-step="proxy"><span class="zx-step-check"><?php echo $this->i( 'check' ); // phpcs:ignore ?></span><div><strong><?php esc_html_e( 'Add a proxy', 'zaxmultispace' ); ?></strong><small><?php esc_html_e( 'Optional for browsers, required for Android phones.', 'zaxmultispace' ); ?></small></div><button type="button" class="zx-btn zx-btn-sm zx-btn-soft" data-nav="workspaces"><?php esc_html_e( 'Open devices', 'zaxmultispace' ); ?></button></li>
								<li data-step="launch"><span class="zx-step-check"><?php echo $this->i( 'check' ); // phpcs:ignore ?></span><div><strong><?php esc_html_e( 'Launch and sign in', 'zaxmultispace' ); ?></strong><small><?php esc_html_e( 'Select Launch on a device card, then sign in inside it.', 'zaxmultispace' ); ?></small></div><button type="button" class="zx-btn zx-btn-sm zx-btn-soft" data-nav="workspaces"><?php esc_html_e( 'Launch', 'zaxmultispace' ); ?></button></li>
							</ol>
						</div>

						<div class="zx-kpis">
							<article class="zx-kpi zx-anim-host" data-nav="workspaces" role="button" tabindex="0"><span class="zx-kpi-icon is-violet"><?php echo $this->i( 'devices' ); // phpcs:ignore ?></span><div><small><?php esc_html_e( 'Devices', 'zaxmultispace' ); ?></small><strong data-user-stat="workspaces">0</strong></div></article>
							<article class="zx-kpi zx-anim-host" data-nav="sessions" role="button" tabindex="0"><span class="zx-kpi-icon is-green"><?php echo $this->i( 'pulse' ); // phpcs:ignore ?></span><div><small><?php esc_html_e( 'Running now', 'zaxmultispace' ); ?></small><strong data-user-stat="sessions">0</strong></div></article>
							<article class="zx-kpi zx-anim-host"><span class="zx-kpi-icon is-blue"><?php echo $this->i( 'network' ); // phpcs:ignore ?></span><div><small><?php esc_html_e( 'Proxies assigned', 'zaxmultispace' ); ?></small><strong data-user-stat="proxies">0</strong></div></article>
							<article class="zx-kpi zx-anim-host"><span class="zx-kpi-icon is-teal"><?php echo $this->i( 'phone' ); // phpcs:ignore ?></span><div><small><?php esc_html_e( 'Android phones', 'zaxmultispace' ); ?></small><strong data-user-stat="phones">0</strong></div></article>
						</div>

						<div class="zx-grid-2">
							<article class="zx-card">
								<div class="zx-card-head"><h2><?php echo $this->i( 'devices' ); // phpcs:ignore ?><?php esc_html_e( 'Recent devices', 'zaxmultispace' ); ?></h2><button type="button" class="zx-link" data-nav="workspaces"><?php esc_html_e( 'View all', 'zaxmultispace' ); ?><?php echo $this->i( 'chevron' ); // phpcs:ignore ?></button></div>
								<div class="zx-list" data-recent-workspaces><div class="zx-skel"></div><div class="zx-skel"></div><div class="zx-skel"></div></div>
							</article>
							<article class="zx-card">
								<div class="zx-card-head"><h2><?php echo $this->i( 'pulse' ); // phpcs:ignore ?><?php esc_html_e( 'Running now', 'zaxmultispace' ); ?></h2><button type="button" class="zx-link" data-nav="sessions"><?php esc_html_e( 'Sessions', 'zaxmultispace' ); ?><?php echo $this->i( 'chevron' ); // phpcs:ignore ?></button></div>
								<div class="zx-list" data-live-mini><div class="zx-skel"></div><div class="zx-skel"></div></div>
							</article>
						</div>

						<?php SWM_Usage::render(); ?>
					</section>

					<!-- DEVICES -->
					<section class="zx-page" data-page="workspaces" data-title="<?php esc_attr_e( 'Devices', 'zaxmultispace' ); ?>" hidden>
						<header class="zx-page-head">
							<div><p class="zx-eyebrow"><?php esc_html_e( 'My devices', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Devices', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'One private browser or Android phone per account. Each keeps its own sign-in, storage and proxy.', 'zaxmultispace' ); ?></p></div>
							<button type="button" class="zx-btn zx-btn-primary" data-action="new"><?php echo $this->i( 'plus' ); // phpcs:ignore ?><span><?php esc_html_e( 'Create device', 'zaxmultispace' ); ?></span></button>
						</header>
						<div class="zx-toolbar">
							<label class="zx-search"><?php echo $this->i( 'search' ); // phpcs:ignore ?><input type="search" data-device-search placeholder="<?php esc_attr_e( 'Search devices…', 'zaxmultispace' ); ?>" aria-label="<?php esc_attr_e( 'Search devices', 'zaxmultispace' ); ?>"></label>
							<div class="zx-seg" role="group" aria-label="<?php esc_attr_e( 'Filter devices', 'zaxmultispace' ); ?>">
								<button type="button" class="is-active" data-device-filter="all"><?php esc_html_e( 'All', 'zaxmultispace' ); ?></button>
								<button type="button" data-device-filter="browser"><?php esc_html_e( 'Browsers', 'zaxmultispace' ); ?></button>
								<button type="button" data-device-filter="android"><?php esc_html_e( 'Android', 'zaxmultispace' ); ?></button>
								<button type="button" data-device-filter="running"><?php esc_html_e( 'Running', 'zaxmultispace' ); ?></button>
							</div>
						</div>
						<div class="zx-device-grid" data-list><div class="zx-skel zx-skel-card"></div><div class="zx-skel zx-skel-card"></div><div class="zx-skel zx-skel-card"></div></div>
						<div class="zx-empty-state" data-empty hidden>
							<div class="zx-empty-art"><?php echo $this->i( 'devices', 'zx-i-xl zx-i-loop' ); // phpcs:ignore ?></div>
							<h2><?php esc_html_e( 'No devices yet', 'zaxmultispace' ); ?></h2>
							<p><?php esc_html_e( 'Create your first device — it takes less than a minute. Not sure where to start? Open the guide.', 'zaxmultispace' ); ?></p>
							<div class="zx-row-center"><button type="button" class="zx-btn zx-btn-primary" data-action="new"><?php echo $this->i( 'plus' ); // phpcs:ignore ?><span><?php esc_html_e( 'Create my first device', 'zaxmultispace' ); ?></span></button><button type="button" class="zx-btn zx-btn-ghost" data-nav="guide"><?php esc_html_e( 'Show me how', 'zaxmultispace' ); ?></button></div>
						</div>
						<div class="zx-empty-state zx-empty-sm" data-no-match hidden><?php echo $this->i( 'search', 'zx-i-xl' ); // phpcs:ignore ?><h2><?php esc_html_e( 'No devices match', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Try another search or filter.', 'zaxmultispace' ); ?></p></div>
					</section>

					<!-- SESSIONS -->
					<section class="zx-page" data-page="sessions" data-title="<?php esc_attr_e( 'Sessions', 'zaxmultispace' ); ?>" hidden>
						<header class="zx-page-head"><div><p class="zx-eyebrow"><?php esc_html_e( 'Live activity', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Sessions', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'Everything that is running right now, with a live timer. Stop devices you are not using.', 'zaxmultispace' ); ?></p></div></header>
						<h2 class="zx-subhead"><i class="zx-live-dot"></i><?php esc_html_e( 'Running now', 'zaxmultispace' ); ?></h2>
						<div class="zx-session-list" data-session-list></div>
						<div class="zx-empty-state zx-empty-sm" data-session-empty hidden><div class="zx-empty-art"><?php echo $this->i( 'pulse', 'zx-i-xl zx-i-loop' ); // phpcs:ignore ?></div><h2><?php esc_html_e( 'Everything is quiet', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Devices you launch will appear here while they run.', 'zaxmultispace' ); ?></p><button type="button" class="zx-btn zx-btn-ghost" data-nav="workspaces"><?php esc_html_e( 'Go to devices', 'zaxmultispace' ); ?></button></div>
						<h2 class="zx-subhead"><?php echo $this->i( 'clock' ); // phpcs:ignore ?><?php esc_html_e( 'Recent history', 'zaxmultispace' ); ?></h2>
						<div class="zx-card zx-history" data-session-history></div>
					</section>

					<!-- GUIDE -->
					<section class="zx-page" data-page="guide" data-title="<?php esc_attr_e( 'Getting started', 'zaxmultispace' ); ?>" hidden>
						<header class="zx-page-head"><div><p class="zx-eyebrow"><?php esc_html_e( 'Beginner guide', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Getting started', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'New to ZaxMS? Follow these steps in order. Your progress is tracked automatically.', 'zaxmultispace' ); ?></p></div><a class="zx-btn zx-btn-ghost" href="<?php echo esc_url( SWM_Site::url( 'guide' ) ); ?>" target="_blank" rel="noopener"><?php echo $this->i( 'doc' ); // phpcs:ignore ?><span><?php esc_html_e( 'Full illustrated guide', 'zaxmultispace' ); ?></span></a></header>
						<div class="zx-card zx-guide-progress"><div><strong data-guide-count>0 / 4</strong><span><?php esc_html_e( 'steps complete', 'zaxmultispace' ); ?></span></div><div class="zx-bar"><i data-guide-bar style="width:0%"></i></div></div>
						<ol class="zx-app-guide">
							<?php
							$guide = array(
								array( 'device', 'plus', __( 'Create a device', 'zaxmultispace' ), array( __( 'Select <b>Create device</b> (top right, or the round <b>+</b> button at the bottom on phones).', 'zaxmultispace' ), __( 'Type a name you will recognise, like “Shop Instagram”.', 'zaxmultispace' ), __( 'Tap the <b>platform</b> logo and pick a <b>device type</b>: Desktop, Mobile or Tablet browser for websites, or Android phone for apps.', 'zaxmultispace' ) ), array( 'new', __( 'Create a device', 'zaxmultispace' ) ) ),
								array( 'proxy', 'network', __( 'Give it its own proxy', 'zaxmultispace' ), array( __( 'In the same window, switch on <b>Use a separate proxy for this device</b>.', 'zaxmultispace' ), __( 'Tap <b>Ready-made proxy</b> and pick a country from the list — nothing to type. (Or choose <b>My own proxy</b> and copy the details from your provider.)', 'zaxmultispace' ), __( 'Select <b>Save device</b>. Logins are encrypted and hidden after saving.', 'zaxmultispace' ) ), array( 'nav:workspaces', __( 'Open my devices', 'zaxmultispace' ) ) ),
								array( 'launch', 'play', __( 'Launch it and sign in', 'zaxmultispace' ), array( __( 'Select <b>Launch</b> (or <b>Start phone</b>) on the device card. It opens in a new tab.', 'zaxmultispace' ), __( 'If nothing opens, allow pop-ups for this site or select <b>Open</b> on the card.', 'zaxmultispace' ), __( 'Sign in to your account <b>inside</b> the device. Next time you will still be signed in.', 'zaxmultispace' ) ), array( 'nav:workspaces', __( 'Go to devices', 'zaxmultispace' ) ) ),
								array( 'stop', 'stop', __( 'Stop when you are done', 'zaxmultispace' ), array( __( 'Open <b>Sessions</b> to see what is running and for how long.', 'zaxmultispace' ), __( 'Select <b>Stop</b> (or <b>Stop phone</b>) to close it. Android phones are charged while they run.', 'zaxmultispace' ), __( 'Your apps, sign-ins and data stay saved for next time.', 'zaxmultispace' ) ), array( 'nav:sessions', __( 'View sessions', 'zaxmultispace' ) ) ),
							);
							foreach ( $guide as $n => $g ) :
								?>
								<li class="zx-card zx-app-guide-step zx-anim-host" data-guide-step="<?php echo esc_attr( $g[0] ); ?>">
									<div class="zx-app-guide-num"><span><?php echo (int) $n + 1; ?></span><?php echo $this->i( 'check' ); // phpcs:ignore ?></div>
									<div class="zx-app-guide-body">
										<h3><?php echo $this->i( $g[1] ); // phpcs:ignore ?><?php echo esc_html( $g[2] ); ?></h3>
										<ul><?php foreach ( $g[3] as $line ) : ?><li><?php echo wp_kses( $line, array( 'b' => array() ) ); ?></li><?php endforeach; ?></ul>
										<?php if ( 0 === strpos( $g[4][0], 'nav:' ) ) : ?>
											<button type="button" class="zx-btn zx-btn-soft zx-btn-sm" data-nav="<?php echo esc_attr( substr( $g[4][0], 4 ) ); ?>"><?php echo esc_html( $g[4][1] ); ?><?php echo $this->i( 'arrow' ); // phpcs:ignore ?></button>
										<?php else : ?>
											<button type="button" class="zx-btn zx-btn-primary zx-btn-sm" data-action="<?php echo esc_attr( $g[4][0] ); ?>"><?php echo $this->i( 'plus' ); // phpcs:ignore ?><span><?php echo esc_html( $g[4][1] ); ?></span></button>
										<?php endif; ?>
									</div>
								</li>
							<?php endforeach; ?>
						</ol>
						<div class="zx-grid-3">
							<div class="zx-card zx-tip-card"><?php echo $this->i( 'shield' ); // phpcs:ignore ?><h3><?php esc_html_e( 'One account per device', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'Never reuse a device for a different account — that is what keeps them separate.', 'zaxmultispace' ); ?></p></div>
							<div class="zx-card zx-tip-card"><?php echo $this->i( 'key' ); // phpcs:ignore ?><h3><?php esc_html_e( 'Passwords stay with you', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'Type social passwords only inside the device. ZaxMS never stores them.', 'zaxmultispace' ); ?></p></div>
							<div class="zx-card zx-tip-card"><?php echo $this->i( 'phone' ); // phpcs:ignore ?><h3><?php esc_html_e( 'Install the app', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'Add ZaxMS to your phone or computer home screen for one-tap access.', 'zaxmultispace' ); ?></p><button type="button" class="zx-btn zx-btn-soft zx-btn-sm" data-sheet-open="install"><?php esc_html_e( 'Show me how', 'zaxmultispace' ); ?></button></div>
							<div class="zx-card zx-tip-card"><?php echo $this->i( 'sun' ); // phpcs:ignore ?><h3><?php esc_html_e( 'Light or dark', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'Use the sun/moon switch at the top to change colours. Your choice is remembered.', 'zaxmultispace' ); ?></p></div>
						</div>
					</section>

					<!-- SECURITY -->
					<section class="zx-page" data-page="security" data-title="<?php esc_attr_e( 'Security', 'zaxmultispace' ); ?>" hidden>
						<header class="zx-page-head"><div><p class="zx-eyebrow"><?php esc_html_e( 'Safe operations', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Security center', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'How ZaxMS protects your devices — and simple habits that keep your accounts safe.', 'zaxmultispace' ); ?></p></div></header>
						<div class="zx-sec-score zx-card"><div class="zx-shield-mini"><?php echo $this->i( 'shield', 'zx-i-xl zx-i-loop' ); // phpcs:ignore ?></div><div><h2><?php esc_html_e( 'Your workspace is protected', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Encryption, per-user isolation and short-lived links are switched on for every device.', 'zaxmultispace' ); ?></p></div></div>
						<div class="zx-grid-2">
							<?php
							$protections = array(
								array( 'lock', __( 'Encrypted proxy logins', 'zaxmultispace' ), __( 'Proxy usernames and passwords are encrypted with AES-256-GCM and never shown again.', 'zaxmultispace' ) ),
								array( 'users', __( 'Private to you', 'zaxmultispace' ), __( 'Your devices and sessions are visible only to your account.', 'zaxmultispace' ) ),
								array( 'key', __( 'No social passwords stored', 'zaxmultispace' ), __( 'You sign in inside the device. ZaxMS never asks for or saves those passwords.', 'zaxmultispace' ) ),
								array( 'clock', __( 'Short-lived links', 'zaxmultispace' ), __( 'Each session gets its own expiring viewer link that stops working after Stop.', 'zaxmultispace' ) ),
							);
							foreach ( $protections as $p ) :
								?>
								<article class="zx-card zx-protect zx-anim-host"><span class="zx-kpi-icon is-green"><?php echo $this->i( $p[0] ); // phpcs:ignore ?></span><div><h3><?php echo esc_html( $p[1] ); ?></h3><p><?php echo esc_html( $p[2] ); ?></p></div><b class="zx-badge is-ok"><?php echo $this->i( 'check' ); // phpcs:ignore ?><?php esc_html_e( 'On', 'zaxmultispace' ); ?></b></article>
							<?php endforeach; ?>
						</div>
						<div class="zx-card">
							<div class="zx-card-head"><h2><?php echo $this->i( 'sparkle' ); // phpcs:ignore ?><?php esc_html_e( 'Good habits', 'zaxmultispace' ); ?></h2></div>
							<ul class="zx-checklist">
								<li><?php echo $this->i( 'check' ); // phpcs:ignore ?><?php esc_html_e( 'Use one device for one account only.', 'zaxmultispace' ); ?></li>
								<li><?php echo $this->i( 'check' ); // phpcs:ignore ?><?php esc_html_e( 'Use only proxies you are allowed to use, and one per device.', 'zaxmultispace' ); ?></li>
								<li><?php echo $this->i( 'check' ); // phpcs:ignore ?><?php esc_html_e( 'Stop devices when you are finished.', 'zaxmultispace' ); ?></li>
								<li><?php echo $this->i( 'check' ); // phpcs:ignore ?><?php esc_html_e( 'Follow the rules of every platform you use.', 'zaxmultispace' ); ?></li>
							</ul>
						</div>
					</section>

					<!-- PROFILE -->
					<section class="zx-page" data-page="profile" data-title="<?php esc_attr_e( 'Profile', 'zaxmultispace' ); ?>" hidden>
						<header class="zx-page-head"><div><p class="zx-eyebrow"><?php esc_html_e( 'Your account', 'zaxmultispace' ); ?></p><h1><?php esc_html_e( 'Profile', 'zaxmultispace' ); ?></h1><p><?php esc_html_e( 'Update your name and password, and manage where you are signed in.', 'zaxmultispace' ); ?></p></div></header>
						<div class="zx-card zx-profile-hero">
							<?php echo get_avatar( $current_user->ID, 88 ); ?>
							<div><h2 data-user-name><?php echo esc_html( $current_user->display_name ); ?></h2><p><?php echo esc_html( $current_user->user_email ); ?></p><span class="zx-badge"><?php echo $is_admin ? esc_html__( 'Administrator', 'zaxmultispace' ) : esc_html__( 'Member', 'zaxmultispace' ); ?></span></div>
							<a class="zx-btn zx-btn-ghost" href="<?php echo esc_url( $logout_url ); ?>"><?php echo $this->i( 'logout' ); // phpcs:ignore ?><span><?php esc_html_e( 'Sign out', 'zaxmultispace' ); ?></span></a>
						</div>
						<div class="zx-grid-2">
							<form class="zx-card zx-form" data-profile-form>
								<div class="zx-card-head"><h2><?php echo $this->i( 'user' ); // phpcs:ignore ?><?php esc_html_e( 'Personal details', 'zaxmultispace' ); ?></h2></div>
								<div class="zx-form-grid">
									<label class="zx-field"><span><?php esc_html_e( 'First name', 'zaxmultispace' ); ?></span><input name="first_name" maxlength="80" value="<?php echo esc_attr( $current_user->first_name ); ?>" autocomplete="given-name"></label>
									<label class="zx-field"><span><?php esc_html_e( 'Last name', 'zaxmultispace' ); ?></span><input name="last_name" maxlength="80" value="<?php echo esc_attr( $current_user->last_name ); ?>" autocomplete="family-name"></label>
								</div>
								<label class="zx-field"><span><?php esc_html_e( 'Display name', 'zaxmultispace' ); ?></span><input name="display_name" maxlength="100" required value="<?php echo esc_attr( $current_user->display_name ); ?>"><small><?php esc_html_e( 'This is the name shown in your dashboard.', 'zaxmultispace' ); ?></small></label>
								<label class="zx-field"><span><?php esc_html_e( 'Email', 'zaxmultispace' ); ?></span><input value="<?php echo esc_attr( $current_user->user_email ); ?>" disabled><small><?php esc_html_e( 'Need to change your email? Contact support.', 'zaxmultispace' ); ?></small></label>
								<button class="zx-btn zx-btn-primary" type="submit"><?php echo $this->i( 'check' ); // phpcs:ignore ?><span><?php esc_html_e( 'Save details', 'zaxmultispace' ); ?></span></button>
							</form>
							<div class="zx-stack">
								<form class="zx-card zx-form" data-password-form>
									<div class="zx-card-head"><h2><?php echo $this->i( 'lock' ); // phpcs:ignore ?><?php esc_html_e( 'Change password', 'zaxmultispace' ); ?></h2></div>
									<label class="zx-field"><span><?php esc_html_e( 'Current password', 'zaxmultispace' ); ?></span><input name="current_password" type="password" required autocomplete="current-password"></label>
									<label class="zx-field"><span><?php esc_html_e( 'New password', 'zaxmultispace' ); ?></span><input name="new_password" type="password" minlength="10" required autocomplete="new-password" data-strength-input><span class="zx-strength" data-strength><i></i><i></i><i></i><i></i></span><small data-strength-label><?php esc_html_e( 'At least 10 characters.', 'zaxmultispace' ); ?></small></label>
									<button class="zx-btn zx-btn-primary" type="submit"><?php echo $this->i( 'key' ); // phpcs:ignore ?><span><?php esc_html_e( 'Update password', 'zaxmultispace' ); ?></span></button>
								</form>
								<div class="zx-card zx-form">
									<div class="zx-card-head"><h2><?php echo $this->i( 'globe' ); // phpcs:ignore ?><?php esc_html_e( 'Signed-in browsers', 'zaxmultispace' ); ?></h2></div>
									<p class="zx-muted"><?php esc_html_e( 'Signed in on a shared or lost computer? Sign out everywhere except this browser.', 'zaxmultispace' ); ?></p>
									<button class="zx-btn zx-btn-ghost" type="button" data-action="logout-others"><?php echo $this->i( 'logout' ); // phpcs:ignore ?><span><?php esc_html_e( 'Sign out other sessions', 'zaxmultispace' ); ?></span></button>
								</div>
							</div>
						</div>
					</section>
				</main>

				<footer class="zx-app-foot">
					<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> ZaxMS</span>
					<nav><a href="<?php echo esc_url( SWM_Site::url( 'guide' ) ); ?>"><?php esc_html_e( 'Guide', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( SWM_Site::url( 'help' ) ); ?>"><?php esc_html_e( 'Help', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( SWM_Site::url( 'privacy' ) ); ?>"><?php esc_html_e( 'Privacy', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( SWM_Site::url( 'refund' ) ); ?>"><?php esc_html_e( 'Refunds', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( SWM_Site::url( 'terms' ) ); ?>"><?php esc_html_e( 'Terms', 'zaxmultispace' ); ?></a></nav>
				</footer>
			</div>

			<!-- Sticky mobile footer menu -->
			<nav class="zx-tabbar" aria-label="<?php esc_attr_e( 'Mobile navigation', 'zaxmultispace' ); ?>">
				<button type="button" class="zx-tab is-active" data-nav="overview"><?php echo $this->i( 'home' ); // phpcs:ignore ?><span><?php esc_html_e( 'Home', 'zaxmultispace' ); ?></span></button>
				<button type="button" class="zx-tab" data-nav="workspaces"><?php echo $this->i( 'devices' ); // phpcs:ignore ?><span><?php esc_html_e( 'Devices', 'zaxmultispace' ); ?></span></button>
				<button type="button" class="zx-tab zx-tab-fab" data-action="new" aria-label="<?php esc_attr_e( 'Create device', 'zaxmultispace' ); ?>"><span class="zx-fab"><?php echo $this->i( 'plus' ); // phpcs:ignore ?></span><span><?php esc_html_e( 'Create', 'zaxmultispace' ); ?></span></button>
				<button type="button" class="zx-tab" data-nav="sessions"><?php echo $this->i( 'pulse' ); // phpcs:ignore ?><span><?php esc_html_e( 'Sessions', 'zaxmultispace' ); ?></span><b class="zx-tab-dot" data-count="live-dot" hidden></b></button>
				<button type="button" class="zx-tab" data-sheet-open="app-more" data-more-tab><?php echo $this->i( 'menu' ); // phpcs:ignore ?><span><?php esc_html_e( 'More', 'zaxmultispace' ); ?></span></button>
			</nav>
			<div class="zx-sheet" data-sheet="app-more" hidden>
				<div class="zx-sheet-backdrop" data-sheet-close></div>
				<div class="zx-sheet-panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'More', 'zaxmultispace' ); ?>">
					<div class="zx-sheet-grip" aria-hidden="true"></div>
					<div class="zx-sheet-user"><?php echo get_avatar( $current_user->ID, 44 ); ?><div><strong data-user-name><?php echo esc_html( $current_user->display_name ); ?></strong><small><?php echo esc_html( $current_user->user_email ); ?></small></div></div>
					<div class="zx-sheet-grid">
						<button type="button" data-nav="guide" data-sheet-close><?php echo $this->i( 'rocket' ); // phpcs:ignore ?><span><?php esc_html_e( 'Guide', 'zaxmultispace' ); ?></span></button>
						<button type="button" data-nav="security" data-sheet-close><?php echo $this->i( 'shield' ); // phpcs:ignore ?><span><?php esc_html_e( 'Security', 'zaxmultispace' ); ?></span></button>
						<button type="button" data-nav="profile" data-sheet-close><?php echo $this->i( 'user' ); // phpcs:ignore ?><span><?php esc_html_e( 'Profile', 'zaxmultispace' ); ?></span></button>
						<a href="<?php echo esc_url( SWM_Site::url( 'help' ) ); ?>"><?php echo $this->i( 'help' ); // phpcs:ignore ?><span><?php esc_html_e( 'Help', 'zaxmultispace' ); ?></span></a>
						<a href="<?php echo esc_url( SWM_Site::url( 'contact' ) ); ?>"><?php echo $this->i( 'mail' ); // phpcs:ignore ?><span><?php esc_html_e( 'Contact', 'zaxmultispace' ); ?></span></a>
						<?php if ( $is_admin ) : ?><a href="<?php echo esc_url( $admin_url ); ?>"><?php echo $this->i( 'switch' ); // phpcs:ignore ?><span><?php esc_html_e( 'Admin', 'zaxmultispace' ); ?></span></a><?php endif; ?>
					</div>
					<div class="zx-sheet-links">
						<a href="<?php echo esc_url( SWM_Site::url( 'privacy' ) ); ?>"><?php echo $this->i( 'lock' ); // phpcs:ignore ?><span><?php esc_html_e( 'Privacy Policy', 'zaxmultispace' ); ?></span><?php echo $this->i( 'chevron', 'zx-sheet-chev' ); // phpcs:ignore ?></a>
						<a href="<?php echo esc_url( SWM_Site::url( 'refund' ) ); ?>"><?php echo $this->i( 'receipt' ); // phpcs:ignore ?><span><?php esc_html_e( 'Refund Policy', 'zaxmultispace' ); ?></span><?php echo $this->i( 'chevron', 'zx-sheet-chev' ); // phpcs:ignore ?></a>
						<a href="<?php echo esc_url( SWM_Site::url( 'terms' ) ); ?>"><?php echo $this->i( 'doc' ); // phpcs:ignore ?><span><?php esc_html_e( 'Terms of Service', 'zaxmultispace' ); ?></span><?php echo $this->i( 'chevron', 'zx-sheet-chev' ); // phpcs:ignore ?></a>
					</div>
					<div class="zx-sheet-actions"><?php echo SWM_PWA::install_button( 'zx-btn zx-btn-soft zx-btn-block' ); // phpcs:ignore ?><a class="zx-btn zx-btn-ghost zx-btn-block" href="<?php echo esc_url( $logout_url ); ?>"><?php echo $this->i( 'logout' ); // phpcs:ignore ?><span><?php esc_html_e( 'Sign out', 'zaxmultispace' ); ?></span></a></div>
				</div>
			</div>

			<!-- Create / edit device -->
			<div class="zx-modal" data-editor hidden>
				<div class="zx-modal-backdrop" data-action="close-editor"></div>
				<section class="zx-modal-panel zx-drawer" role="dialog" aria-modal="true" aria-labelledby="zx-editor-title">
					<header class="zx-modal-head">
						<div><p class="zx-eyebrow" data-editor-kicker><?php esc_html_e( 'New device', 'zaxmultispace' ); ?></p><h2 id="zx-editor-title" data-editor-title><?php esc_html_e( 'Create device', 'zaxmultispace' ); ?></h2></div>
						<button type="button" class="zx-icon-btn" data-action="close-editor" aria-label="<?php esc_attr_e( 'Close', 'zaxmultispace' ); ?>"><?php echo $this->i( 'x' ); // phpcs:ignore ?></button>
					</header>
					<form class="zx-modal-body" data-workspace-form novalidate>
						<input type="hidden" name="id" value="">
						<div class="zx-form-step">
							<h3><span>1</span><?php esc_html_e( 'Name & platform', 'zaxmultispace' ); ?></h3>
							<label class="zx-field"><span><?php esc_html_e( 'Device name', 'zaxmultispace' ); ?></span><input name="workspace_name" maxlength="120" required placeholder="<?php esc_attr_e( 'e.g. Shop Instagram', 'zaxmultispace' ); ?>"><small><?php esc_html_e( 'Any name that helps you recognise it.', 'zaxmultispace' ); ?></small></label>
							<fieldset class="zx-field"><legend><?php esc_html_e( 'Platform', 'zaxmultispace' ); ?></legend>
								<div class="zx-platform-picker">
									<?php foreach ( $platforms as $key => $label ) : ?>
										<label class="zx-platform-opt"><input type="radio" name="platform" value="<?php echo esc_attr( $key ); ?>"<?php checked( 'facebook', $key ); ?>><span class="zx-plat" style="--c:<?php echo esc_attr( SWM_Icons::platform_colors()[ $key ] ); ?>"><?php echo esc_html( SWM_Icons::platform_short()[ $key ] ?? mb_substr( $label, 0, 2 ) ); ?></span><small><?php echo esc_html( $label ); ?></small></label>
									<?php endforeach; ?>
								</div>
							</fieldset>
							<label class="zx-field"><span><?php esc_html_e( 'Account name or @handle', 'zaxmultispace' ); ?> <em><?php esc_html_e( 'optional', 'zaxmultispace' ); ?></em></span><input name="account_label" maxlength="190" placeholder="@mybusiness"><small><?php esc_html_e( 'Just a label for you — never your password.', 'zaxmultispace' ); ?></small></label>
						</div>
						<div class="zx-form-step">
							<h3><span>2</span><?php esc_html_e( 'Device type', 'zaxmultispace' ); ?></h3>
							<div class="zx-type-picker">
								<?php
								$types = array(
									'desktop' => array( 'monitor', __( 'Desktop browser', 'zaxmultispace' ), __( 'Websites, full size', 'zaxmultispace' ) ),
									'mobile'  => array( 'mobile', __( 'Mobile browser', 'zaxmultispace' ), __( 'Websites, phone view', 'zaxmultispace' ) ),
									'tablet'  => array( 'tablet', __( 'Tablet browser', 'zaxmultispace' ), __( 'Websites, tablet view', 'zaxmultispace' ) ),
									'android' => array( 'phone', __( 'Android phone', 'zaxmultispace' ), $phone_ok ? __( 'Real apps · usage charged', 'zaxmultispace' ) : __( 'Not enabled for you yet', 'zaxmultispace' ) ),
								);
								foreach ( $types as $key => $t ) :
									$locked = 'android' === $key && ! $phone_ok;
									?>
									<label class="zx-type-opt<?php echo $locked ? ' is-locked' : ''; ?>"><input type="radio" name="device_type" value="<?php echo esc_attr( $key ); ?>"<?php checked( 'desktop', $key ); ?><?php disabled( $locked ); ?>><span class="zx-type-card zx-anim-host"><?php echo $this->i( $t[0] ); // phpcs:ignore ?><strong><?php echo esc_html( $t[1] ); ?></strong><small><?php echo esc_html( $t[2] ); ?></small><i class="zx-type-tick"><?php echo $this->i( 'check' ); // phpcs:ignore ?></i></span></label>
								<?php endforeach; ?>
							</div>
							<p class="zx-note is-warn" data-phone-note hidden><?php echo $this->i( 'info' ); // phpcs:ignore ?><span><?php echo esc_html( sprintf( __( 'Android phones run real apps in the cloud. A proxy is required, and usage is charged while the phone runs (each start lasts up to %d minutes). Always select Stop phone when finished.', 'zaxmultispace' ), (int) $geelark->settings()['session_minutes'] ) ); ?></span></p>
						</div>
						<div class="zx-form-step">
							<h3><span>3</span><?php esc_html_e( 'Connection', 'zaxmultispace' ); ?></h3>
							<label class="zx-switch-row"><input name="use_proxy" type="checkbox" value="1" data-proxy-toggle><span class="zx-switch" aria-hidden="true"></span><span><b><?php esc_html_e( 'Use a separate proxy for this device', 'zaxmultispace' ); ?></b><small data-proxy-help><?php esc_html_e( 'Optional for browsers. The proxy belongs to this device only.', 'zaxmultispace' ); ?></small></span></label>
							<?php if ( $pool_ok ) : ?>
							<div class="zx-proxy-source" data-proxy-source hidden>
								<div class="zx-seg zx-seg-block" role="tablist" aria-label="<?php esc_attr_e( 'Proxy source', 'zaxmultispace' ); ?>">
									<button type="button" role="tab" class="is-active" data-source="pool"><?php echo $this->i( 'sparkle' ); // phpcs:ignore ?><?php esc_html_e( 'Ready-made proxy', 'zaxmultispace' ); ?></button>
									<button type="button" role="tab" data-source="own"><?php echo $this->i( 'key' ); // phpcs:ignore ?><?php esc_html_e( 'My own proxy', 'zaxmultispace' ); ?></button>
								</div>
							</div>
							<div class="zx-pool" data-pool hidden>
								<p class="zx-fine"><?php esc_html_e( 'Pick one — the address, port and login are filled in for you and stay hidden. Each proxy is only ever used by one device.', 'zaxmultispace' ); ?></p>
								<div class="zx-pool-tools zx-field">
									<label class="zx-input-icon"><?php echo $this->i( 'search' ); // phpcs:ignore ?><input type="search" data-pool-search placeholder="<?php esc_attr_e( 'Search country or type', 'zaxmultispace' ); ?>" aria-label="<?php esc_attr_e( 'Search proxies', 'zaxmultispace' ); ?>"></label>
									<select name="pool_scheme" aria-label="<?php esc_attr_e( 'Connection type', 'zaxmultispace' ); ?>"><option value="http">HTTP</option><option value="socks5">SOCKS5</option></select>
								</div>
								<div class="zx-pool-list" data-pool-list role="radiogroup" aria-label="<?php esc_attr_e( 'Available proxies', 'zaxmultispace' ); ?>"></div>
							</div>
							<?php endif; ?>
							<div class="zx-proxy-fields" data-proxy-fields hidden>
								<label class="zx-field"><span><?php esc_html_e( 'Type', 'zaxmultispace' ); ?></span><select name="proxy_scheme"><option value="http">HTTP</option><option value="https">HTTPS</option><option value="socks5">SOCKS5</option></select></label>
								<label class="zx-field zx-col-2"><span><?php esc_html_e( 'Host', 'zaxmultispace' ); ?></span><input name="proxy_host" placeholder="proxy.example.com" autocapitalize="off" spellcheck="false"></label>
								<label class="zx-field"><span><?php esc_html_e( 'Port', 'zaxmultispace' ); ?></span><input name="proxy_port" type="number" inputmode="numeric" min="1" max="65535" placeholder="8000"></label>
								<label class="zx-field"><span><?php esc_html_e( 'Username', 'zaxmultispace' ); ?></span><input name="proxy_username" autocomplete="off" autocapitalize="off"></label>
								<label class="zx-field"><span><?php esc_html_e( 'Password', 'zaxmultispace' ); ?></span><input name="proxy_password" type="password" autocomplete="new-password"></label>
								<label class="zx-check zx-col-all"><input name="clear_proxy_credentials" type="checkbox" value="1"><span><?php esc_html_e( 'Remove the saved proxy username and password', 'zaxmultispace' ); ?></span></label>
							</div>
							<p class="zx-note" data-secret-note hidden><?php echo $this->i( 'lock' ); // phpcs:ignore ?><span><?php esc_html_e( 'A proxy login is saved and encrypted. Leave the username and password empty to keep it.', 'zaxmultispace' ); ?></span></p>
						</div>
					</form>
					<footer class="zx-modal-foot">
						<button class="zx-btn zx-btn-ghost" type="button" data-action="close-editor"><?php esc_html_e( 'Cancel', 'zaxmultispace' ); ?></button>
						<button class="zx-btn zx-btn-primary" type="button" data-save><?php echo $this->i( 'check' ); // phpcs:ignore ?><span><?php esc_html_e( 'Save device', 'zaxmultispace' ); ?></span></button>
					</footer>
				</section>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/* ================================================================== AUTH PAGES */

	private function auth_url( $mode ) {
		return SWM_Site::url( $mode );
	}

	private function render_auth( $mode ) {
		$login_url    = $this->auth_url( 'login' );
		$register_url = $this->auth_url( 'register' );
		$forgot_url   = $this->auth_url( 'forgot' );
		$reset_key    = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		$reset_login  = isset( $_GET['login'] ) ? sanitize_text_field( wp_unslash( $_GET['login'] ) ) : '';
		$registration = SWM_Plugin::instance()->registration_is_enabled();

		SWM_Site::enqueue_core();
		wp_enqueue_script( 'zaxms-auth', SWM_URL . 'assets/js/auth.js', array( 'zx-core' ), SWM_VERSION, true );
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
			'login'    => array( __( 'Welcome back', 'zaxmultispace' ), __( 'Sign in to open your private device hub.', 'zaxmultispace' ), 'user' ),
			'register' => array( __( 'Create your account', 'zaxmultispace' ), __( 'One secure account for all your private devices. It takes a minute.', 'zaxmultispace' ), 'sparkle' ),
			'forgot'   => array( __( 'Forgot your password?', 'zaxmultispace' ), __( 'No problem. Enter your email or username and we will send you a secure reset link.', 'zaxmultispace' ), 'key' ),
			'reset'    => array( __( 'Choose a new password', 'zaxmultispace' ), __( 'Make it memorable, unique and at least 10 characters long.', 'zaxmultispace' ), 'lock' ),
		);
		$terms_label = sprintf(
			/* translators: 1: terms URL, 2: privacy URL */
			__( 'I agree to the <a href="%1$s" target="_blank">Terms of Service</a> and <a href="%2$s" target="_blank">Privacy Policy</a>, and will use ZaxMS only for accounts I am authorized to operate.', 'zaxmultispace' ),
			esc_url( SWM_Site::url( 'terms' ) ),
			esc_url( SWM_Site::url( 'privacy' ) )
		);

		ob_start();
		?>
		<div class="zx-auth" data-zaxms-auth data-mode="<?php echo esc_attr( $mode ); ?>">
			<header class="zx-site-header zx-auth-header" data-sticky-header>
				<div class="zx-site-header-inner">
					<?php echo SWM_Site::brand( SWM_Site::url( 'home' ) ); // phpcs:ignore ?>
					<nav class="zx-site-nav" aria-label="<?php esc_attr_e( 'Primary', 'zaxmultispace' ); ?>"><a href="<?php echo esc_url( SWM_Site::url( 'home' ) ); ?>"><?php esc_html_e( 'Home', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( SWM_Site::url( 'guide' ) ); ?>"><?php esc_html_e( 'Guide', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( SWM_Site::url( 'help' ) ); ?>"><?php esc_html_e( 'Help center', 'zaxmultispace' ); ?></a></nav>
					<div class="zx-site-actions"><?php echo SWM_Site::theme_toggle(); // phpcs:ignore ?>
						<?php if ( 'login' === $mode && $registration ) : ?><a class="zx-btn zx-btn-ghost zx-btn-sm" href="<?php echo esc_url( $register_url ); ?>"><?php esc_html_e( 'Create account', 'zaxmultispace' ); ?></a><?php elseif ( 'login' !== $mode ) : ?><a class="zx-btn zx-btn-ghost zx-btn-sm" href="<?php echo esc_url( $login_url ); ?>"><?php esc_html_e( 'Sign in', 'zaxmultispace' ); ?></a><?php endif; ?>
					</div>
				</div>
			</header>
			<div class="zx-auth-grid">
				<section class="zx-auth-art" aria-hidden="true">
					<div class="zx-hero-bg"><i class="zx-blob zx-blob-a"></i><i class="zx-blob zx-blob-b"></i><i class="zx-grid-lines"></i></div>
					<div class="zx-auth-art-inner">
						<span class="zx-pill"><i class="zx-live-dot"></i><?php esc_html_e( 'Private browsers · Android cloud phones', 'zaxmultispace' ); ?></span>
						<h1><?php esc_html_e( 'A private space for', 'zaxmultispace' ); ?> <span class="zx-gradient-text"><?php esc_html_e( 'every account.', 'zaxmultispace' ); ?></span></h1>
						<p><?php esc_html_e( 'Each device keeps its own sign-in, storage and proxy — so your accounts never mix.', 'zaxmultispace' ); ?></p>
						<ul class="zx-auth-points">
							<li class="zx-anim-host"><span><?php echo $this->i( 'layers' ); // phpcs:ignore ?></span><div><b><?php esc_html_e( 'Isolated devices', 'zaxmultispace' ); ?></b><small><?php esc_html_e( 'Cookies and sign-ins never leak between accounts.', 'zaxmultispace' ); ?></small></div></li>
							<li class="zx-anim-host"><span><?php echo $this->i( 'lock' ); // phpcs:ignore ?></span><div><b><?php esc_html_e( 'Encrypted proxy logins', 'zaxmultispace' ); ?></b><small><?php esc_html_e( 'AES-256-GCM at rest, never shown again.', 'zaxmultispace' ); ?></small></div></li>
							<li class="zx-anim-host"><span><?php echo $this->i( 'phone' ); // phpcs:ignore ?></span><div><b><?php esc_html_e( 'Real Android apps', 'zaxmultispace' ); ?></b><small><?php esc_html_e( 'Cloud phones that remember your apps.', 'zaxmultispace' ); ?></small></div></li>
						</ul>
					</div>
				</section>

				<main class="zx-auth-panel" id="zx-main">
					<div class="zx-auth-card">
						<span class="zx-auth-icon"><?php echo $this->i( $titles[ $mode ][2], 'zx-i-loop' ); // phpcs:ignore ?></span>
						<h2><?php echo esc_html( $titles[ $mode ][0] ); ?></h2>
						<p class="zx-auth-sub"><?php echo esc_html( $titles[ $mode ][1] ); ?></p>
						<div class="zx-alert" data-auth-notice hidden role="status" aria-live="polite"></div>
						<?php if ( 'login' === $mode ) : ?>
							<?php if ( isset( $_GET['reset'] ) && 'success' === sanitize_key( wp_unslash( $_GET['reset'] ) ) ) : ?><div class="zx-alert is-success"><?php esc_html_e( 'Password updated. Sign in with your new password.', 'zaxmultispace' ); ?></div><?php endif; ?>
							<form class="zx-form" data-auth-form data-action="login">
								<label class="zx-field"><span><?php esc_html_e( 'Email or username', 'zaxmultispace' ); ?></span><span class="zx-input-icon"><?php echo $this->i( 'mail' ); // phpcs:ignore ?><input name="identifier" autocomplete="username" required autofocus placeholder="you@example.com"></span></label>
								<label class="zx-field"><span class="zx-field-row"><?php esc_html_e( 'Password', 'zaxmultispace' ); ?><a href="<?php echo esc_url( $forgot_url ); ?>"><?php esc_html_e( 'Forgot?', 'zaxmultispace' ); ?></a></span><span class="zx-input-icon zx-password"><?php echo $this->i( 'lock' ); // phpcs:ignore ?><input name="password" type="password" autocomplete="current-password" required placeholder="••••••••••"><button type="button" data-toggle-password aria-label="<?php esc_attr_e( 'Show password', 'zaxmultispace' ); ?>"><?php echo $this->i( 'eye' ); // phpcs:ignore ?></button></span></label>
								<label class="zx-check"><input name="remember" type="checkbox" value="1" checked><span><?php esc_html_e( 'Keep me signed in on this device', 'zaxmultispace' ); ?></span></label>
								<button class="zx-btn zx-btn-primary zx-btn-lg zx-btn-block" type="submit"><span><?php esc_html_e( 'Sign in', 'zaxmultispace' ); ?></span><?php echo $this->i( 'arrow' ); // phpcs:ignore ?></button>
							</form>
							<?php if ( $registration ) : ?><p class="zx-auth-switch"><?php esc_html_e( 'New to ZaxMS?', 'zaxmultispace' ); ?> <a href="<?php echo esc_url( $register_url ); ?>"><?php esc_html_e( 'Create an account', 'zaxmultispace' ); ?></a></p><?php endif; ?>
						<?php elseif ( 'register' === $mode && $registration ) : ?>
							<form class="zx-form" data-auth-form data-action="register">
								<div class="zx-form-grid"><label class="zx-field"><span><?php esc_html_e( 'First name', 'zaxmultispace' ); ?></span><input name="first_name" autocomplete="given-name" maxlength="80" required></label><label class="zx-field"><span><?php esc_html_e( 'Last name', 'zaxmultispace' ); ?></span><input name="last_name" autocomplete="family-name" maxlength="80" required></label></div>
								<label class="zx-field"><span><?php esc_html_e( 'Username', 'zaxmultispace' ); ?></span><span class="zx-input-icon"><?php echo $this->i( 'user' ); // phpcs:ignore ?><input name="username" autocomplete="username" minlength="3" maxlength="60" pattern="[A-Za-z0-9._\-]+" required placeholder="e.g. alex.smith"></span><small><?php esc_html_e( 'Letters, numbers, dots, dashes and underscores.', 'zaxmultispace' ); ?></small></label>
								<label class="zx-field"><span><?php esc_html_e( 'Email address', 'zaxmultispace' ); ?></span><span class="zx-input-icon"><?php echo $this->i( 'mail' ); // phpcs:ignore ?><input name="email" type="email" autocomplete="email" required placeholder="you@example.com"></span></label>
								<label class="zx-field"><span><?php esc_html_e( 'Create password', 'zaxmultispace' ); ?></span><span class="zx-input-icon zx-password"><?php echo $this->i( 'lock' ); // phpcs:ignore ?><input name="password" type="password" autocomplete="new-password" minlength="10" required data-strength-input><button type="button" data-toggle-password aria-label="<?php esc_attr_e( 'Show password', 'zaxmultispace' ); ?>"><?php echo $this->i( 'eye' ); // phpcs:ignore ?></button></span><span class="zx-strength" data-strength><i></i><i></i><i></i><i></i></span><small data-strength-label><?php esc_html_e( 'Use 10+ characters. Mix words, numbers and symbols.', 'zaxmultispace' ); ?></small></label>
								<label class="zx-field"><span><?php esc_html_e( 'Confirm password', 'zaxmultispace' ); ?></span><span class="zx-input-icon"><?php echo $this->i( 'lock' ); // phpcs:ignore ?><input name="password_confirm" type="password" autocomplete="new-password" minlength="10" required></span></label>
								<label class="zx-check"><input name="terms" type="checkbox" required><span><?php echo wp_kses( $terms_label, array( 'a' => array( 'href' => array(), 'target' => array() ) ) ); ?></span></label>
								<button class="zx-btn zx-btn-primary zx-btn-lg zx-btn-block" type="submit"><span><?php esc_html_e( 'Create my account', 'zaxmultispace' ); ?></span><?php echo $this->i( 'arrow' ); // phpcs:ignore ?></button>
							</form>
							<p class="zx-auth-switch"><?php esc_html_e( 'Already have an account?', 'zaxmultispace' ); ?> <a href="<?php echo esc_url( $login_url ); ?>"><?php esc_html_e( 'Sign in', 'zaxmultispace' ); ?></a></p>
						<?php elseif ( 'register' === $mode ) : ?>
							<div class="zx-auth-closed"><?php echo $this->i( 'shield', 'zx-i-xl' ); // phpcs:ignore ?><h3><?php esc_html_e( 'Registration is currently private', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'Ask your ZaxMS administrator to create your account, or contact us.', 'zaxmultispace' ); ?></p><a class="zx-btn zx-btn-primary zx-btn-block" href="<?php echo esc_url( $login_url ); ?>"><span><?php esc_html_e( 'Back to sign in', 'zaxmultispace' ); ?></span><?php echo $this->i( 'arrow' ); // phpcs:ignore ?></a></div>
						<?php elseif ( 'forgot' === $mode ) : ?>
							<form class="zx-form" data-auth-form data-action="forgot"><label class="zx-field"><span><?php esc_html_e( 'Email or username', 'zaxmultispace' ); ?></span><span class="zx-input-icon"><?php echo $this->i( 'mail' ); // phpcs:ignore ?><input name="identifier" autocomplete="username" required autofocus placeholder="you@example.com"></span></label><button class="zx-btn zx-btn-primary zx-btn-lg zx-btn-block" type="submit"><span><?php esc_html_e( 'Send reset link', 'zaxmultispace' ); ?></span><?php echo $this->i( 'arrow' ); // phpcs:ignore ?></button></form>
							<p class="zx-auth-switch"><a href="<?php echo esc_url( $login_url ); ?>">← <?php esc_html_e( 'Back to sign in', 'zaxmultispace' ); ?></a></p>
						<?php elseif ( 'reset' === $mode && $reset_key && $reset_login ) : ?>
							<form class="zx-form" data-auth-form data-action="reset"><input type="hidden" name="key" value="<?php echo esc_attr( $reset_key ); ?>"><input type="hidden" name="login" value="<?php echo esc_attr( $reset_login ); ?>"><label class="zx-field"><span><?php esc_html_e( 'New password', 'zaxmultispace' ); ?></span><span class="zx-input-icon zx-password"><?php echo $this->i( 'lock' ); // phpcs:ignore ?><input name="password" type="password" autocomplete="new-password" minlength="10" required autofocus data-strength-input><button type="button" data-toggle-password aria-label="<?php esc_attr_e( 'Show password', 'zaxmultispace' ); ?>"><?php echo $this->i( 'eye' ); // phpcs:ignore ?></button></span><span class="zx-strength" data-strength><i></i><i></i><i></i><i></i></span><small data-strength-label><?php esc_html_e( 'At least 10 characters.', 'zaxmultispace' ); ?></small></label><label class="zx-field"><span><?php esc_html_e( 'Confirm password', 'zaxmultispace' ); ?></span><span class="zx-input-icon"><?php echo $this->i( 'lock' ); // phpcs:ignore ?><input name="password_confirm" type="password" autocomplete="new-password" minlength="10" required></span></label><button class="zx-btn zx-btn-primary zx-btn-lg zx-btn-block" type="submit"><span><?php esc_html_e( 'Update password', 'zaxmultispace' ); ?></span><?php echo $this->i( 'arrow' ); // phpcs:ignore ?></button></form>
						<?php else : ?>
							<div class="zx-auth-closed"><?php echo $this->i( 'alert', 'zx-i-xl' ); // phpcs:ignore ?><h3><?php esc_html_e( 'This reset link is incomplete', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'Request a fresh password recovery email to continue.', 'zaxmultispace' ); ?></p><a class="zx-btn zx-btn-primary zx-btn-block" href="<?php echo esc_url( $forgot_url ); ?>"><span><?php esc_html_e( 'Request a new link', 'zaxmultispace' ); ?></span><?php echo $this->i( 'arrow' ); // phpcs:ignore ?></a></div>
						<?php endif; ?>
						<div class="zx-auth-help"><?php echo $this->i( 'help' ); // phpcs:ignore ?><span><?php esc_html_e( 'First time here?', 'zaxmultispace' ); ?> <a href="<?php echo esc_url( SWM_Site::url( 'guide' ) ); ?>"><?php esc_html_e( 'Read the beginner guide', 'zaxmultispace' ); ?></a></span></div>
					</div>
					<p class="zx-auth-legal"><a href="<?php echo esc_url( SWM_Site::url( 'privacy' ) ); ?>"><?php esc_html_e( 'Privacy', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( SWM_Site::url( 'terms' ) ); ?>"><?php esc_html_e( 'Terms', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( SWM_Site::url( 'refund' ) ); ?>"><?php esc_html_e( 'Refunds', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( SWM_Site::url( 'contact' ) ); ?>"><?php esc_html_e( 'Contact', 'zaxmultispace' ); ?></a></p>
				</main>
			</div>
			<?php echo SWM_Site::mobile_nav( '' ); // phpcs:ignore ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
