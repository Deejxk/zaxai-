<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$zx_groups = array(
	'start' => array( 'rocket', __( 'Getting started', 'zaxmultispace' ), array(
		array( __( 'How do I create my first device?', 'zaxmultispace' ), __( 'Sign in, open Devices and select Create device. Give it a name, choose the platform and device type, optionally add a proxy, then save. Select Launch whenever you are ready to use it.', 'zaxmultispace' ) ),
		array( __( 'Which device type should I choose?', 'zaxmultispace' ), __( 'Choose Desktop, Mobile or Tablet browser for websites. Choose Android phone when you need native mobile apps. You cannot convert a browser into a phone later — create a new device instead.', 'zaxmultispace' ) ),
		array( __( 'Do I need to install anything?', 'zaxmultispace' ), __( 'No. Devices run in the cloud and open in a new browser tab on your computer, tablet or phone.', 'zaxmultispace' ) ),
	) ),
	'devices' => array( 'network', __( 'Devices & proxies', 'zaxmultispace' ), array(
		array( __( 'Can each device use its own proxy?', 'zaxmultispace' ), __( 'Yes. Every device stores its own HTTP, HTTPS or SOCKS5 proxy. A proxy belongs to one device only and is never shared with your other devices.', 'zaxmultispace' ) ),
		array( __( 'Are my proxy passwords safe?', 'zaxmultispace' ), __( 'Proxy usernames and passwords are encrypted with AES-256-GCM before they are saved and are never shown again in the dashboard. Leave the login fields blank when editing to keep them.', 'zaxmultispace' ) ),
		array( __( 'Will my sign-ins be remembered?', 'zaxmultispace' ), __( 'Yes. Each device has persistent storage, so cookies and sign-ins remain available the next time you launch it — until you delete the device.', 'zaxmultispace' ) ),
		array( __( 'What happens when I delete a device?', 'zaxmultispace' ), __( 'The device, its saved sign-ins, storage and apps are permanently removed. This cannot be undone.', 'zaxmultispace' ) ),
	) ),
	'phones' => array( 'phone', __( 'Android phones', 'zaxmultispace' ), array(
		array( __( 'Why does an Android phone need a proxy?', 'zaxmultispace' ), __( 'Each cloud phone needs its own public network connection so that it stays separate from your other devices. Use a public HTTP, HTTPS or SOCKS5 proxy you are authorized to use.', 'zaxmultispace' ) ),
		array( __( 'Does running a phone cost money?', 'zaxmultispace' ), __( 'Cloud-phone usage is metered while a phone is running. Creating or saving a phone does not start it. Always select Stop phone when you are finished — phones also stop automatically after the session limit set by the administrator.', 'zaxmultispace' ) ),
		array( __( 'Can I use my camera with the phone?', 'zaxmultispace' ), __( 'The phone viewer includes camera and mirroring controls. Your browser will ask for permission — grant it only when you need it.', 'zaxmultispace' ) ),
		array( __( 'The phone says it is busy or already running. What should I do?', 'zaxmultispace' ), __( 'Close any other tab that is showing the phone, then select Stop phone and wait a few seconds before opening it again.', 'zaxmultispace' ) ),
	) ),
	'billing' => array( 'receipt', __( 'Billing & refunds', 'zaxmultispace' ), array(
		array( __( 'How do refunds work?', 'zaxmultispace' ), __( 'Refund eligibility depends on what was purchased and how much was used. Read the Refund Policy for the details, then contact us with your account email to request one.', 'zaxmultispace' ) ),
		array( __( 'Is session time the same as my bill?', 'zaxmultispace' ), __( 'No. Usage analytics show recorded session time to help you plan. They are not an invoice.', 'zaxmultispace' ) ),
	) ),
	'account' => array( 'user', __( 'Account & security', 'zaxmultispace' ), array(
		array( __( 'I forgot my password.', 'zaxmultispace' ), __( 'Use the Forgot password link on the sign-in page. We will email you a secure, time-limited reset link.', 'zaxmultispace' ) ),
		array( __( 'How do I sign out of other devices?', 'zaxmultispace' ), __( 'Open Profile in your dashboard and select Sign out other sessions. Your current session stays signed in.', 'zaxmultispace' ) ),
		array( __( 'Does ZaxMS store my social-media passwords?', 'zaxmultispace' ), __( 'Never. You type them only inside the remote browser or phone.', 'zaxmultispace' ) ),
		array( __( 'How can I delete my account or data?', 'zaxmultispace' ), __( 'Delete devices from your dashboard at any time. To close your account entirely, contact us from the email address on the account.', 'zaxmultispace' ) ),
	) ),
);
?>
<section class="zx-page-hero">
	<div class="zx-hero-bg" aria-hidden="true"><i class="zx-blob zx-blob-a"></i><i class="zx-blob zx-blob-b"></i></div>
	<div class="zx-wrap zx-narrow" data-reveal>
		<span class="zx-eyebrow"><?php esc_html_e( 'Help center', 'zaxmultispace' ); ?></span>
		<h1><?php esc_html_e( 'How can we help?', 'zaxmultispace' ); ?></h1>
		<label class="zx-search-xl"><?php echo SWM_Icons::svg( 'search' ); // phpcs:ignore ?><input type="search" placeholder="<?php esc_attr_e( 'Search questions — e.g. proxy, refund, password', 'zaxmultispace' ); ?>" data-help-search aria-label="<?php esc_attr_e( 'Search help articles', 'zaxmultispace' ); ?>"></label>
		<div class="zx-chip-row" data-help-chips>
			<button type="button" class="zx-chip is-active" data-help-filter="all"><?php esc_html_e( 'All topics', 'zaxmultispace' ); ?></button>
			<?php foreach ( $zx_groups as $key => $group ) : ?>
				<button type="button" class="zx-chip" data-help-filter="<?php echo esc_attr( $key ); ?>"><?php echo SWM_Icons::svg( $group[0] ); // phpcs:ignore ?><?php echo esc_html( $group[1] ); ?></button>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<section class="zx-section zx-section-tight">
	<div class="zx-wrap zx-narrow">
		<?php foreach ( $zx_groups as $key => $group ) : ?>
			<div class="zx-help-group" data-help-group="<?php echo esc_attr( $key ); ?>" data-reveal>
				<h2><span class="zx-help-icon"><?php echo SWM_Icons::svg( $group[0] ); // phpcs:ignore ?></span><?php echo esc_html( $group[1] ); ?></h2>
				<div class="zx-faq">
					<?php foreach ( $group[2] as $qa ) : ?>
						<details data-help-item><summary><?php echo esc_html( $qa[0] ); ?><?php echo SWM_Icons::svg( 'chevdown' ); // phpcs:ignore ?></summary><p><?php echo esc_html( $qa[1] ); ?></p></details>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>
		<div class="zx-empty-state" data-help-empty hidden><?php echo SWM_Icons::svg( 'search', 'zx-i-xl' ); // phpcs:ignore ?><h3><?php esc_html_e( 'No matching answers', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'Try another word, or send us a message.', 'zaxmultispace' ); ?></p></div>
		<div class="zx-help-contact" data-reveal>
			<span class="zx-feature-icon is-violet"><?php echo SWM_Icons::svg( 'support' ); // phpcs:ignore ?></span>
			<div><h3><?php esc_html_e( 'Still need help?', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'Our team will get back to you by email.', 'zaxmultispace' ); ?></p></div>
			<a class="zx-btn zx-btn-primary" href="<?php echo esc_url( SWM_Site::url( 'contact' ) ); ?>"><span><?php esc_html_e( 'Contact support', 'zaxmultispace' ); ?></span><?php echo SWM_Icons::svg( 'arrow' ); // phpcs:ignore ?></a>
		</div>
	</div>
</section>
