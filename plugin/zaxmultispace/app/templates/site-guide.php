<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$zx_logged   = is_user_logged_in();
$zx_register = SWM_Plugin::instance()->registration_is_enabled();
$zx_steps = array(
	array( 'user', __( 'Create your account', 'zaxmultispace' ), __( 'about 1 minute', 'zaxmultispace' ),
		__( 'Your ZaxMS account is your key to everything. You only need to do this once.', 'zaxmultispace' ),
		array(
			__( 'Select <b>Get started</b> at the top of this page.', 'zaxmultispace' ),
			__( 'Type your first name, last name, a username and your email address.', 'zaxmultispace' ),
			__( 'Choose a password with at least 10 characters. The colour bar shows how strong it is.', 'zaxmultispace' ),
			__( 'Tick the box to accept the Terms, then select <b>Create my account</b>. You are taken straight to your dashboard.', 'zaxmultispace' ),
		),
		__( 'Already have an account? Use <b>Sign in</b> instead. Forgot your password? Select <b>Forgot?</b> on the sign-in page.', 'zaxmultispace' ),
	),
	array( 'plus', __( 'Create your first device', 'zaxmultispace' ), __( 'about 1 minute', 'zaxmultispace' ),
		__( 'A “device” is a private browser or phone for <b>one</b> account. Think of it as a separate computer that only that account ever uses.', 'zaxmultispace' ),
		array(
			__( 'In your dashboard, select the big <b>+ Create device</b> button (on phones it is the round <b>+</b> in the bottom menu).', 'zaxmultispace' ),
			__( '<b>Device name</b> — anything that helps you recognise it, e.g. “Shop Instagram”.', 'zaxmultispace' ),
			__( '<b>Platform</b> — tap the logo of the site or app you will use it for.', 'zaxmultispace' ),
			__( '<b>Account name</b> (optional) — e.g. @myshop. It is only a label for you; it is not a password.', 'zaxmultispace' ),
			__( '<b>Device type</b> — pick one of the cards: Desktop, Mobile or Tablet browser for websites, or Android phone for real mobile apps.', 'zaxmultispace' ),
		),
		__( 'Not sure which type? Start with <b>Desktop browser</b>. You can always create more devices later.', 'zaxmultispace' ),
	),
	array( 'network', __( 'Add a proxy (optional for browsers)', 'zaxmultispace' ), __( 'about 1 minute', 'zaxmultispace' ),
		__( 'A proxy gives the device its own internet address, so each account looks like it is on its own connection. Your proxy company gives you these details.', 'zaxmultispace' ),
		array(
			__( 'Turn on the switch <b>Use a separate proxy for this device</b>.', 'zaxmultispace' ),
			__( '<b>Easiest:</b> if you see <b>Ready-made proxy</b>, just tap a country in the list and skip to the last step — everything is filled in for you.', 'zaxmultispace' ),
			__( 'Using your own proxy? Select <b>My own proxy</b> and choose the <b>Type</b> your provider told you: HTTP, HTTPS or SOCKS5.', 'zaxmultispace' ),
			__( 'Copy the <b>Host</b> (e.g. proxy.example.com) and <b>Port</b> (e.g. 8000).', 'zaxmultispace' ),
			__( 'If your proxy has a <b>Username</b> and <b>Password</b>, enter them too. They are encrypted and hidden after saving.', 'zaxmultispace' ),
			__( 'Select <b>Save device</b>. Your new device now appears in the Devices list.', 'zaxmultispace' ),
		),
		__( 'Android phones always need a proxy, so the switch turns on automatically for them. Use one proxy per device — never share it between devices.', 'zaxmultispace' ),
	),
	array( 'play', __( 'Launch it and sign in', 'zaxmultispace' ), __( 'a few seconds', 'zaxmultispace' ),
		__( 'Now you can use the device like a normal browser or phone.', 'zaxmultispace' ),
		array(
			__( 'Select <b>Launch</b> on the device card. It opens in a new browser tab.', 'zaxmultispace' ),
			__( 'If nothing opens, your browser blocked the pop-up. Select <b>Open</b> on the card, or allow pop-ups for this site.', 'zaxmultispace' ),
			__( 'Go to your social site or app and sign in <b>inside the device</b>. ZaxMS never sees that password.', 'zaxmultispace' ),
			__( 'Next time you launch the same device you will still be signed in.', 'zaxmultispace' ),
		),
		__( 'A green pulsing dot on a card means the device is running right now.', 'zaxmultispace' ),
	),
	array( 'phone', __( 'Using an Android phone', 'zaxmultispace' ), __( 'about 1 minute to start', 'zaxmultispace' ),
		__( 'Android phones are real phones in the cloud. They can install apps from the app store.', 'zaxmultispace' ),
		array(
			__( 'Select <b>Start phone</b>. A box explains that cloud-phone time is charged while the phone runs — select <b>Start phone</b> again to agree.', 'zaxmultispace' ),
			__( 'The phone screen opens in a new tab. Use your mouse or finger just like a real phone.', 'zaxmultispace' ),
			__( 'Install the apps you need. They stay on this phone for next time.', 'zaxmultispace' ),
			__( 'When you are done, close the phone tab and select <b>Stop phone</b>. This stops the charges.', 'zaxmultispace' ),
		),
		__( 'Forgot to stop? Phones stop automatically after the time limit set by your administrator — but it is best to stop them yourself.', 'zaxmultispace' ),
	),
	array( 'stop', __( 'Stop, edit or delete', 'zaxmultispace' ), __( 'anytime', 'zaxmultispace' ),
		__( 'Keep things tidy and secure by stopping devices you are not using.', 'zaxmultispace' ),
		array(
			__( 'Open <b>Sessions</b> to see everything that is running, with a live timer. Select <b>Stop</b> to close it.', 'zaxmultispace' ),
			__( 'To change a device, open the <b>⋯</b> menu on its card and select <b>Edit</b>. Leave proxy login fields blank to keep the saved ones.', 'zaxmultispace' ),
			__( 'To remove a device for good, open the <b>⋯</b> menu and select <b>Delete</b>. Its saved sign-ins and apps are deleted too.', 'zaxmultispace' ),
		),
		__( 'Your Home page shows charts of how much time each device was used over the last 7 or 30 days.', 'zaxmultispace' ),
	),
	array( 'phone', __( 'Install the app on your phone (optional)', 'zaxmultispace' ), __( 'about 30 seconds', 'zaxmultispace' ),
		__( 'ZaxMultiSpace can live on your home screen like a normal app — no app store needed.', 'zaxmultispace' ),
		array(
			__( '<b>iPhone / iPad:</b> open this site in Safari, tap the <b>Share</b> button, then <b>Add to Home Screen</b> and <b>Add</b>.', 'zaxmultispace' ),
			__( '<b>Android:</b> open this site in Chrome, tap the <b>⋮</b> menu, then <b>Install app</b> and <b>Install</b>.', 'zaxmultispace' ),
			__( '<b>Computer:</b> in Chrome or Edge, click the install icon at the right of the address bar.', 'zaxmultispace' ),
			__( 'Or simply tap the <b>Install app</b> button whenever you see it on this site.', 'zaxmultispace' ),
		),
		__( 'The installed app opens full-screen with a short animated welcome screen, and works on any phone size.', 'zaxmultispace' ),
	),
);
$zx_glossary = array(
	array( __( 'Device', 'zaxmultispace' ), __( 'A private browser or Android phone for one account.', 'zaxmultispace' ) ),
	array( __( 'Session', 'zaxmultispace' ), __( 'One period of time a device is running — from Launch until Stop.', 'zaxmultispace' ) ),
	array( __( 'Proxy', 'zaxmultispace' ), __( 'A separate internet connection for a device. You get one from a proxy provider.', 'zaxmultispace' ) ),
	array( __( 'Host & port', 'zaxmultispace' ), __( 'The address and number of your proxy, e.g. proxy.example.com and 8000.', 'zaxmultispace' ) ),
	array( __( 'Light / dark mode', 'zaxmultispace' ), __( 'Use the sun/moon switch at the top of any page to change the colours.', 'zaxmultispace' ) ),
);
?>
<section class="zx-page-hero">
	<div class="zx-hero-bg" aria-hidden="true"><i class="zx-blob zx-blob-a"></i><i class="zx-blob zx-blob-c"></i></div>
	<div class="zx-wrap zx-narrow" data-reveal>
		<span class="zx-eyebrow"><?php esc_html_e( 'Beginner guide', 'zaxmultispace' ); ?></span>
		<h1><?php esc_html_e( 'Get started with ZaxMS in 7 easy steps', 'zaxmultispace' ); ?></h1>
		<p class="zx-lead"><?php esc_html_e( 'No technical skills needed. Follow the steps in order — most people are up and running in under five minutes.', 'zaxmultispace' ); ?></p>
		<div class="zx-guide-jump">
			<?php foreach ( $zx_steps as $n => $step ) : ?>
				<a href="#step-<?php echo (int) $n + 1; ?>"><b><?php echo (int) $n + 1; ?></b><?php echo esc_html( $step[1] ); ?></a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<section class="zx-section zx-section-tight">
	<div class="zx-wrap zx-narrow">
		<ol class="zx-guide">
			<?php foreach ( $zx_steps as $n => $step ) : ?>
				<li class="zx-guide-step zx-anim-host" id="step-<?php echo (int) $n + 1; ?>" data-reveal>
					<div class="zx-guide-rail"><span class="zx-guide-num"><?php echo (int) $n + 1; ?></span></div>
					<div class="zx-card zx-guide-card">
						<header><span class="zx-feature-icon is-violet"><?php echo SWM_Icons::svg( $step[0] ); // phpcs:ignore ?></span><div><h2><?php echo esc_html( $step[1] ); ?></h2><small><?php echo SWM_Icons::svg( 'clock' ); // phpcs:ignore ?><?php echo esc_html( $step[2] ); ?></small></div></header>
						<p class="zx-guide-why"><?php echo wp_kses( $step[3], array( 'b' => array() ) ); ?></p>
						<ol class="zx-guide-list">
							<?php foreach ( $step[4] as $line ) : ?><li><?php echo wp_kses( $line, array( 'b' => array() ) ); ?></li><?php endforeach; ?>
						</ol>
						<p class="zx-tip"><?php echo SWM_Icons::svg( 'sparkle' ); // phpcs:ignore ?><span><b><?php esc_html_e( 'Tip:', 'zaxmultispace' ); ?></b> <?php echo wp_kses( $step[5], array( 'b' => array() ) ); ?></span></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>

		<div class="zx-card zx-glossary" data-reveal>
			<h2><?php echo SWM_Icons::svg( 'doc' ); // phpcs:ignore ?><?php esc_html_e( 'Words you will see', 'zaxmultispace' ); ?></h2>
			<dl><?php foreach ( $zx_glossary as $g ) : ?><div><dt><?php echo esc_html( $g[0] ); ?></dt><dd><?php echo esc_html( $g[1] ); ?></dd></div><?php endforeach; ?></dl>
		</div>

		<div class="zx-card zx-glossary" data-reveal>
			<h2><?php echo SWM_Icons::svg( 'alert' ); // phpcs:ignore ?><?php esc_html_e( 'Something not working?', 'zaxmultispace' ); ?></h2>
			<dl>
				<div><dt><?php esc_html_e( 'Nothing opens when I select Launch', 'zaxmultispace' ); ?></dt><dd><?php esc_html_e( 'Your browser blocked the new tab. Allow pop-ups for zaxmultispace.cloud, or select Open on the device card.', 'zaxmultispace' ); ?></dd></div>
				<div><dt><?php esc_html_e( '“The proxy is unavailable”', 'zaxmultispace' ); ?></dt><dd><?php esc_html_e( 'Check the host, port, username and password with your proxy provider, then Edit the device and save again.', 'zaxmultispace' ); ?></dd></div>
				<div><dt><?php esc_html_e( '“This phone is already in use”', 'zaxmultispace' ); ?></dt><dd><?php esc_html_e( 'Close every other tab showing the phone, select Stop phone, wait a few seconds and start it again.', 'zaxmultispace' ); ?></dd></div>
				<div><dt><?php esc_html_e( 'I cannot see the Android phone option', 'zaxmultispace' ); ?></dt><dd><?php esc_html_e( 'Android phones are switched on by the administrator. Contact support to request access.', 'zaxmultispace' ); ?></dd></div>
			</dl>
		</div>

		<div class="zx-cta-band" data-reveal>
			<div class="zx-cta-glow" aria-hidden="true"></div>
			<div><h2><?php esc_html_e( 'Ready? Let’s create your first device.', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'You can come back to this guide at any time from the Guide menu.', 'zaxmultispace' ); ?></p></div>
			<a class="zx-btn zx-btn-light zx-btn-lg" href="<?php echo esc_url( SWM_Site::url( $zx_logged ? 'app' : ( $zx_register ? 'register' : 'login' ) ) ); ?>"><span><?php echo $zx_logged ? esc_html__( 'Open my dashboard', 'zaxmultispace' ) : esc_html__( 'Get started', 'zaxmultispace' ); ?></span><?php echo SWM_Icons::svg( 'arrow' ); // phpcs:ignore ?></a>
		</div>
	</div>
</section>
