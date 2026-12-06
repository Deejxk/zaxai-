<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$zx_logged   = is_user_logged_in();
$zx_register = SWM_Plugin::instance()->registration_is_enabled();
$zx_start    = SWM_Site::url( $zx_logged ? 'app' : ( $zx_register ? 'register' : 'login' ) );
$zx_i        = array( 'SWM_Icons', 'svg' );
$zx_features = array(
	array( 'layers', __( 'Isolated browser profiles', 'zaxmultispace' ), __( 'Every device keeps its own cookies, storage and sign-ins. Nothing leaks between accounts.', 'zaxmultispace' ), 'violet' ),
	array( 'phone', __( 'Real Android cloud phones', 'zaxmultispace' ), __( 'Run native Android apps on cloud phones that remember your apps and data between sessions.', 'zaxmultispace' ), 'teal' ),
	array( 'network', __( 'A proxy for every device', 'zaxmultispace' ), __( 'Assign HTTP, HTTPS or SOCKS5 proxies per device. Credentials are encrypted with AES-256-GCM.', 'zaxmultispace' ), 'blue' ),
	array( 'clock', __( 'Session control & auto-stop', 'zaxmultispace' ), __( 'Start, resume and stop from any screen. Phones stop automatically after the session limit.', 'zaxmultispace' ), 'amber' ),
	array( 'chart', __( 'Usage analytics', 'zaxmultispace' ), __( '7 and 30-day charts show exactly where your browser and phone time goes.', 'zaxmultispace' ), 'pink' ),
	array( 'shield', __( 'Admin control center', 'zaxmultispace' ), __( 'Manage members, devices, sessions and the phone fleet from one secure panel.', 'zaxmultispace' ), 'green' ),
);
?>
<section class="zx-hero">
	<div class="zx-hero-bg" aria-hidden="true"><i class="zx-blob zx-blob-a"></i><i class="zx-blob zx-blob-b"></i><i class="zx-blob zx-blob-c"></i><i class="zx-grid-lines"></i></div>
	<div class="zx-wrap zx-hero-inner">
		<div class="zx-hero-copy" data-reveal>
			<span class="zx-pill"><i class="zx-live-dot"></i><?php esc_html_e( 'New · Android cloud phones are live', 'zaxmultispace' ); ?></span>
			<h1><?php esc_html_e( 'Every account in its own', 'zaxmultispace' ); ?> <span class="zx-gradient-text"><?php esc_html_e( 'private space.', 'zaxmultispace' ); ?></span></h1>
			<p class="zx-lead"><?php esc_html_e( 'Launch isolated browsers and real Android cloud phones — each with its own proxy, saved sign-ins and storage. One sleek dashboard for teams that manage many accounts responsibly.', 'zaxmultispace' ); ?></p>
			<div class="zx-hero-cta">
				<a class="zx-btn zx-btn-primary zx-btn-lg" href="<?php echo esc_url( $zx_start ); ?>"><span><?php echo $zx_logged ? esc_html__( 'Open my dashboard', 'zaxmultispace' ) : esc_html__( 'Get started', 'zaxmultispace' ); ?></span><?php echo call_user_func( $zx_i, 'arrow' ); // phpcs:ignore ?></a>
				<a class="zx-btn zx-btn-ghost zx-btn-lg" href="#how"><?php echo call_user_func( $zx_i, 'play' ); // phpcs:ignore ?><span><?php esc_html_e( 'See how it works', 'zaxmultispace' ); ?></span></a>
			</div>
			<ul class="zx-hero-ticks">
				<li><?php echo call_user_func( $zx_i, 'check' ); // phpcs:ignore ?><?php esc_html_e( 'No social passwords stored', 'zaxmultispace' ); ?></li>
				<li><?php echo call_user_func( $zx_i, 'check' ); // phpcs:ignore ?><?php esc_html_e( 'Works on desktop & mobile', 'zaxmultispace' ); ?></li>
				<li><?php echo call_user_func( $zx_i, 'check' ); // phpcs:ignore ?><?php esc_html_e( 'Encrypted proxy logins', 'zaxmultispace' ); ?></li>
			</ul>
		</div>
		<div class="zx-hero-visual" data-reveal aria-hidden="true">
			<div class="zx-mock">
				<div class="zx-mock-bar"><i></i><i></i><i></i><span>zaxmultispace.cloud/zaxms</span></div>
				<div class="zx-mock-body">
					<div class="zx-mock-side"><b></b><span class="is-on"></span><span></span><span></span><span></span></div>
					<div class="zx-mock-main">
						<div class="zx-mock-kpis"><div><small>Devices</small><strong>12</strong></div><div><small>Live</small><strong class="zx-mock-live">3</strong></div><div><small>Proxies</small><strong>12</strong></div></div>
						<div class="zx-mock-cards">
							<div class="zx-mock-card"><span style="--c:#1877F2">Fb</span><p><b>Brand support</b><small>SOCKS5 · Running</small></p><i class="zx-live-dot"></i></div>
							<div class="zx-mock-card"><span style="--c:#E1306C">Ig</span><p><b>Shop studio</b><small>HTTP · Idle</small></p></div>
							<div class="zx-mock-card"><span style="--c:#111827">Tk</span><p><b>Creator lab</b><small>Android · Running</small></p><i class="zx-live-dot"></i></div>
						</div>
						<div class="zx-mock-chart"><i style="--h:40%"></i><i style="--h:62%"></i><i style="--h:48%"></i><i style="--h:80%"></i><i style="--h:56%"></i><i style="--h:92%"></i><i style="--h:70%"></i></div>
					</div>
				</div>
			</div>
			<div class="zx-phone-mock"><div class="zx-phone-notch"></div><div class="zx-phone-screen"><div class="zx-phone-app" style="--c:#7C6CFF"></div><div class="zx-phone-app" style="--c:#2FD6C4"></div><div class="zx-phone-app" style="--c:#F59E0B"></div><div class="zx-phone-app" style="--c:#EC4899"></div><div class="zx-phone-app" style="--c:#3B82F6"></div><div class="zx-phone-app" style="--c:#10B981"></div><p>Android 13</p></div></div>
			<div class="zx-float-chip zx-float-a"><?php echo call_user_func( $zx_i, 'lock' ); // phpcs:ignore ?><span>AES-256 encrypted</span></div>
			<div class="zx-float-chip zx-float-b"><?php echo call_user_func( $zx_i, 'network' ); // phpcs:ignore ?><span>Proxy per device</span></div>
		</div>
	</div>
</section>

<section class="zx-strip">
	<div class="zx-wrap zx-strip-inner" data-reveal>
		<div><?php echo call_user_func( $zx_i, 'monitor' ); // phpcs:ignore ?><span><?php esc_html_e( 'Desktop browser', 'zaxmultispace' ); ?></span></div>
		<div><?php echo call_user_func( $zx_i, 'mobile' ); // phpcs:ignore ?><span><?php esc_html_e( 'Mobile browser', 'zaxmultispace' ); ?></span></div>
		<div><?php echo call_user_func( $zx_i, 'tablet' ); // phpcs:ignore ?><span><?php esc_html_e( 'Tablet browser', 'zaxmultispace' ); ?></span></div>
		<div><?php echo call_user_func( $zx_i, 'phone' ); // phpcs:ignore ?><span><?php esc_html_e( 'Android cloud phone', 'zaxmultispace' ); ?></span></div>
	</div>
</section>

<section class="zx-section" id="features">
	<div class="zx-wrap">
		<header class="zx-section-head" data-reveal>
			<span class="zx-eyebrow"><?php esc_html_e( 'Features', 'zaxmultispace' ); ?></span>
			<h2><?php esc_html_e( 'Everything you need to run accounts separately', 'zaxmultispace' ); ?></h2>
			<p><?php esc_html_e( 'Purpose-built tools that keep identities apart, connections private and your team in control.', 'zaxmultispace' ); ?></p>
		</header>
		<div class="zx-feature-grid">
			<?php foreach ( $zx_features as $n => $f ) : ?>
				<article class="zx-feature zx-anim-host" data-reveal style="--d:<?php echo (int) $n * 70; ?>ms">
					<span class="zx-feature-icon is-<?php echo esc_attr( $f[3] ); ?>"><?php echo call_user_func( $zx_i, $f[0] ); // phpcs:ignore ?></span>
					<h3><?php echo esc_html( $f[1] ); ?></h3>
					<p><?php echo esc_html( $f[2] ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="zx-section zx-section-alt" id="how">
	<div class="zx-wrap">
		<header class="zx-section-head" data-reveal>
			<span class="zx-eyebrow"><?php esc_html_e( 'How it works', 'zaxmultispace' ); ?></span>
			<h2><?php esc_html_e( 'From sign-up to live device in three steps', 'zaxmultispace' ); ?></h2>
		</header>
		<ol class="zx-steps">
			<li data-reveal style="--d:0ms"><b>1</b><span class="zx-step-icon"><?php echo call_user_func( $zx_i, 'plus' ); // phpcs:ignore ?></span><h3><?php esc_html_e( 'Create a device', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'Name it, pick the platform and choose a desktop, mobile or tablet browser — or an Android phone.', 'zaxmultispace' ); ?></p></li>
			<li data-reveal style="--d:90ms"><b>2</b><span class="zx-step-icon"><?php echo call_user_func( $zx_i, 'network' ); // phpcs:ignore ?></span><h3><?php esc_html_e( 'Attach its proxy', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'Give the device its own connection. Logins are encrypted and never shared with other devices.', 'zaxmultispace' ); ?></p></li>
			<li data-reveal style="--d:180ms"><b>3</b><span class="zx-step-icon"><?php echo call_user_func( $zx_i, 'rocket' ); // phpcs:ignore ?></span><h3><?php esc_html_e( 'Launch & sign in', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'Open it in one click and sign in once. Your session, apps and data are there next time.', 'zaxmultispace' ); ?></p></li>
		</ol>
	</div>
</section>

<section class="zx-section">
	<div class="zx-wrap zx-split">
		<div data-reveal>
			<span class="zx-eyebrow"><?php esc_html_e( 'Security first', 'zaxmultispace' ); ?></span>
			<h2><?php esc_html_e( 'Private by design, not by promise', 'zaxmultispace' ); ?></h2>
			<p class="zx-muted"><?php esc_html_e( 'ZaxMS never asks for your social-media passwords. You sign in inside the remote device itself, and the only secrets we keep — proxy logins and service tokens — are encrypted at rest.', 'zaxmultispace' ); ?></p>
			<ul class="zx-checklist">
				<li><?php echo call_user_func( $zx_i, 'check' ); // phpcs:ignore ?><?php esc_html_e( 'Authenticated AES-256-GCM encryption for every proxy credential', 'zaxmultispace' ); ?></li>
				<li><?php echo call_user_func( $zx_i, 'check' ); // phpcs:ignore ?><?php esc_html_e( 'Every device and session is scoped to its owner', 'zaxmultispace' ); ?></li>
				<li><?php echo call_user_func( $zx_i, 'check' ); // phpcs:ignore ?><?php esc_html_e( 'Short-lived, one-time viewer links for each session', 'zaxmultispace' ); ?></li>
				<li><?php echo call_user_func( $zx_i, 'check' ); // phpcs:ignore ?><?php esc_html_e( 'Rate-limited sign-in, registration and recovery', 'zaxmultispace' ); ?></li>
			</ul>
		</div>
		<div class="zx-shield-art" data-reveal aria-hidden="true">
			<div class="zx-ring zx-ring-1"></div><div class="zx-ring zx-ring-2"></div><div class="zx-ring zx-ring-3"></div>
			<div class="zx-shield-core"><?php echo call_user_func( $zx_i, 'shield', 'zx-i-xl zx-i-loop' ); // phpcs:ignore ?></div>
			<span class="zx-orbit-chip" style="--a:0deg"><?php echo call_user_func( $zx_i, 'lock' ); // phpcs:ignore ?></span>
			<span class="zx-orbit-chip" style="--a:120deg"><?php echo call_user_func( $zx_i, 'key' ); // phpcs:ignore ?></span>
			<span class="zx-orbit-chip" style="--a:240deg"><?php echo call_user_func( $zx_i, 'fingerprint' ); // phpcs:ignore ?></span>
		</div>
	</div>
</section>

<section class="zx-section zx-section-alt">
	<div class="zx-wrap zx-narrow">
		<header class="zx-section-head" data-reveal>
			<span class="zx-eyebrow"><?php esc_html_e( 'FAQ', 'zaxmultispace' ); ?></span>
			<h2><?php esc_html_e( 'Quick answers', 'zaxmultispace' ); ?></h2>
		</header>
		<div class="zx-faq" data-reveal>
			<details><summary><?php esc_html_e( 'Do you store my social-media passwords?', 'zaxmultispace' ); ?><?php echo call_user_func( $zx_i, 'chevdown' ); // phpcs:ignore ?></summary><p><?php esc_html_e( 'No. You sign in inside the remote browser or phone. ZaxMS only stores device names, settings and encrypted proxy details.', 'zaxmultispace' ); ?></p></details>
			<details><summary><?php esc_html_e( 'What is the difference between a browser and an Android phone?', 'zaxmultispace' ); ?><?php echo call_user_func( $zx_i, 'chevdown' ); // phpcs:ignore ?></summary><p><?php esc_html_e( 'Browsers open websites in desktop, mobile or tablet views. Android phones are real cloud devices that run native apps from an app store.', 'zaxmultispace' ); ?></p></details>
			<details><summary><?php esc_html_e( 'Can every device use a different proxy?', 'zaxmultispace' ); ?><?php echo call_user_func( $zx_i, 'chevdown' ); // phpcs:ignore ?></summary><p><?php esc_html_e( 'Yes. Each device has its own HTTP, HTTPS or SOCKS5 proxy. Android phones always need one.', 'zaxmultispace' ); ?></p></details>
			<details><summary><?php esc_html_e( 'Can I get a refund?', 'zaxmultispace' ); ?><?php echo call_user_func( $zx_i, 'chevdown' ); // phpcs:ignore ?></summary><p><?php printf( wp_kses( __( 'Yes, in the situations described in our <a href="%s">Refund Policy</a>.', 'zaxmultispace' ), array( 'a' => array( 'href' => array() ) ) ), esc_url( SWM_Site::url( 'refund' ) ) ); ?></p></details>
		</div>
		<p class="zx-center" data-reveal><a class="zx-link-arrow" href="<?php echo esc_url( SWM_Site::url( 'help' ) ); ?>"><?php esc_html_e( 'Visit the help center', 'zaxmultispace' ); ?><?php echo call_user_func( $zx_i, 'arrow' ); // phpcs:ignore ?></a></p>
	</div>
</section>

<section class="zx-section">
	<div class="zx-wrap">
		<div class="zx-cta-band" data-reveal>
			<div class="zx-cta-glow" aria-hidden="true"></div>
			<div><h2><?php esc_html_e( 'Ready to give every account its own space?', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Create your first device in under a minute.', 'zaxmultispace' ); ?></p></div>
			<a class="zx-btn zx-btn-light zx-btn-lg" href="<?php echo esc_url( $zx_start ); ?>"><span><?php echo $zx_logged ? esc_html__( 'Open dashboard', 'zaxmultispace' ) : esc_html__( 'Get started', 'zaxmultispace' ); ?></span><?php echo call_user_func( $zx_i, 'arrow' ); // phpcs:ignore ?></a>
		</div>
	</div>
</section>
