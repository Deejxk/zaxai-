<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$zx_user  = wp_get_current_user();
$zx_email = is_email( $s['support_email'] ) ? $s['support_email'] : '';
?>
<section class="zx-page-hero">
	<div class="zx-hero-bg" aria-hidden="true"><i class="zx-blob zx-blob-a"></i><i class="zx-blob zx-blob-c"></i></div>
	<div class="zx-wrap zx-narrow" data-reveal>
		<span class="zx-eyebrow"><?php esc_html_e( 'Contact', 'zaxmultispace' ); ?></span>
		<h1><?php esc_html_e( 'Talk to the ZaxMS team', 'zaxmultispace' ); ?></h1>
		<p class="zx-lead"><?php esc_html_e( 'Questions about devices, Android phones, billing or privacy? Send us a message and we will reply by email.', 'zaxmultispace' ); ?></p>
	</div>
</section>
<section class="zx-section zx-section-tight">
	<div class="zx-wrap zx-contact-grid">
		<form class="zx-card zx-contact-form" data-contact-form novalidate data-reveal>
			<div class="zx-form-grid">
				<label class="zx-field"><span><?php esc_html_e( 'Your name', 'zaxmultispace' ); ?></span><input name="name" required maxlength="120" autocomplete="name" value="<?php echo esc_attr( $zx_user->exists() ? $zx_user->display_name : '' ); ?>"></label>
				<label class="zx-field"><span><?php esc_html_e( 'Email address', 'zaxmultispace' ); ?></span><input name="email" type="email" required autocomplete="email" value="<?php echo esc_attr( $zx_user->exists() ? $zx_user->user_email : '' ); ?>"></label>
			</div>
			<label class="zx-field"><span><?php esc_html_e( 'Topic', 'zaxmultispace' ); ?></span>
				<select name="topic">
					<option value="general"><?php esc_html_e( 'General question', 'zaxmultispace' ); ?></option>
					<option value="account"><?php esc_html_e( 'Account & sign-in', 'zaxmultispace' ); ?></option>
					<option value="devices"><?php esc_html_e( 'Devices & proxies', 'zaxmultispace' ); ?></option>
					<option value="phones"><?php esc_html_e( 'Android phones', 'zaxmultispace' ); ?></option>
					<option value="billing"><?php esc_html_e( 'Billing & refunds', 'zaxmultispace' ); ?></option>
					<option value="privacy"><?php esc_html_e( 'Privacy request', 'zaxmultispace' ); ?></option>
				</select>
			</label>
			<label class="zx-field"><span><?php esc_html_e( 'Message', 'zaxmultispace' ); ?></span><textarea name="message" rows="6" required minlength="10" maxlength="5000" placeholder="<?php esc_attr_e( 'How can we help?', 'zaxmultispace' ); ?>"></textarea></label>
			<label class="zx-hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
			<div class="zx-alert" data-contact-notice hidden role="status" aria-live="polite"></div>
			<button class="zx-btn zx-btn-primary zx-btn-lg" type="submit"><span><?php esc_html_e( 'Send message', 'zaxmultispace' ); ?></span><?php echo SWM_Icons::svg( 'arrow' ); // phpcs:ignore ?></button>
			<p class="zx-fine"><?php printf( wp_kses( __( 'By sending this form you agree that we process your message as described in our <a href="%s">Privacy Policy</a>.', 'zaxmultispace' ), array( 'a' => array( 'href' => array() ) ) ), esc_url( SWM_Site::url( 'privacy' ) ) ); ?></p>
		</form>
		<aside class="zx-contact-side">
			<a class="zx-card zx-contact-card zx-anim-host" href="<?php echo esc_url( SWM_Site::url( 'help' ) ); ?>" data-reveal><span class="zx-feature-icon is-violet"><?php echo SWM_Icons::svg( 'help' ); // phpcs:ignore ?></span><div><h3><?php esc_html_e( 'Help center', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'Instant answers to common questions.', 'zaxmultispace' ); ?></p></div><?php echo SWM_Icons::svg( 'chevron' ); // phpcs:ignore ?></a>
			<?php if ( $zx_email ) : ?>
				<a class="zx-card zx-contact-card zx-anim-host" href="mailto:<?php echo esc_attr( antispambot( $zx_email ) ); ?>" data-reveal><span class="zx-feature-icon is-teal"><?php echo SWM_Icons::svg( 'mail' ); // phpcs:ignore ?></span><div><h3><?php esc_html_e( 'Email', 'zaxmultispace' ); ?></h3><p><?php echo esc_html( antispambot( $zx_email ) ); ?></p></div><?php echo SWM_Icons::svg( 'chevron' ); // phpcs:ignore ?></a>
			<?php endif; ?>
			<div class="zx-card zx-contact-card" data-reveal><span class="zx-feature-icon is-amber"><?php echo SWM_Icons::svg( 'clock' ); // phpcs:ignore ?></span><div><h3><?php esc_html_e( 'Response time', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'We aim to reply within two business days.', 'zaxmultispace' ); ?></p></div></div>
			<div class="zx-card zx-contact-card" data-reveal><span class="zx-feature-icon is-green"><?php echo SWM_Icons::svg( 'shield' ); // phpcs:ignore ?></span><div><h3><?php esc_html_e( 'Never send passwords', 'zaxmultispace' ); ?></h3><p><?php esc_html_e( 'We will never ask for your social-media or proxy passwords.', 'zaxmultispace' ); ?></p></div></div>
		</aside>
	</div>
</section>
