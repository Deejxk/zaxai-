<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$zx_contact = esc_url( SWM_Site::url( 'contact' ) );
$zx_privacy = esc_url( SWM_Site::url( 'privacy' ) );
$zx_refund  = esc_url( SWM_Site::url( 'refund' ) );
$zx_terms   = esc_url( SWM_Site::url( 'terms' ) );
$zx_mail    = is_email( $s['support_email'] ) ? antispambot( $s['support_email'] ) : '';
$zx_reach   = $zx_mail ? sprintf( 'email <a href="mailto:%1$s">%1$s</a> or use our <a href="%2$s">contact page</a>', esc_attr( $zx_mail ), $zx_contact ) : sprintf( 'use our <a href="%s">contact page</a>', $zx_contact );
$zx_updated = 'December 6, 2026';

$zx_docs = array(
	'privacy' => array(
		'icon'  => 'lock',
		'title' => 'Privacy Policy',
		'intro' => 'This policy explains what information ZaxMS (“we”, “us”) collects when you use zaxmultispace.cloud and the ZaxMS dashboard, why we collect it, and the choices you have.',
		'sections' => array(
			array( 'summary', 'The short version', '<ul><li>We collect only what we need to run your account, devices and sessions.</li><li><strong>We never collect or store your social-media passwords.</strong> You type them only inside the remote browser or phone.</li><li>Proxy usernames and passwords are encrypted at rest with AES-256-GCM.</li><li>We do not sell your personal information.</li></ul>' ),
			array( 'collect', 'Information we collect', '<p><strong>Account information.</strong> Your name, username, email address and a securely hashed password when you register.</p><p><strong>Device and workspace settings.</strong> Device names, the platform you selected, optional account labels (for example “@mybrand”), device type, and the proxy type, host and port you enter. Proxy usernames and passwords are encrypted before they are saved.</p><p><strong>Session records.</strong> When a device starts and stops, its expiry time and its status, which power your Sessions and Usage analytics screens.</p><p><strong>Support messages.</strong> The name, email address and message you send through our contact form.</p><p><strong>Technical data.</strong> IP addresses are processed temporarily to rate-limit sign-in, registration, password recovery and contact requests and to protect the service from abuse. Our hosting provider may keep standard server logs.</p>' ),
			array( 'not', 'Information we do not collect', '<p>We do not ask for, store or have access to the passwords of the social-media or other accounts you sign in to inside a device. We do not record what you do or view inside a remote browser or phone.</p>' ),
			array( 'use', 'How we use information', '<ul><li>To create and secure your account and authenticate you.</li><li>To create, launch, stop and delete your browsers and Android phones, and to apply the proxy you configured.</li><li>To show you session history and usage analytics.</li><li>To respond to support requests and send essential service emails such as password resets.</li><li>To detect, prevent and investigate abuse, fraud and security incidents, and to comply with legal obligations.</li></ul>' ),
			array( 'cookies', 'Cookies and local storage', '<p>We use essential WordPress authentication cookies to keep you signed in. Your light or dark theme preference is saved in your browser’s local storage. We do not use advertising cookies.</p>' ),
			array( 'share', 'How information is shared', '<p>We share information only with service providers that help us operate ZaxMS, and only as needed for that purpose:</p><ul><li><strong>Hosting</strong> — our web host stores the website and its database.</li><li><strong>Cloud device infrastructure</strong> — the providers that run remote browsers and Android cloud phones receive the device settings and proxy details required to start your device.</li><li><strong>Email delivery</strong> — to send password-reset and support emails.</li></ul><p>We may also disclose information if required by law, or to protect the rights, safety and security of our users and the service. If ZaxMS is involved in a merger or acquisition, information may be transferred as part of that transaction.</p>' ),
			array( 'retention', 'Data retention', '<p>Account information is kept while your account is active. Devices and their stored browser data are deleted when you delete the device. Session records are retained to provide usage history and may be deleted when your account is closed. Support messages are retained as long as needed to resolve your request.</p>' ),
			array( 'security', 'Security', '<p>We use HTTPS, encrypted storage for proxy credentials, per-user access controls on every request, short-lived viewer links and rate limiting. No method of transmission or storage is completely secure, but we work to protect your information and to respond promptly to any incident.</p>' ),
			array( 'rights', 'Your rights and choices', '<p>Depending on where you live, you may have the right to access, correct, export or delete your personal information, and to object to or restrict certain processing. You can update most information and delete devices directly in your dashboard. For anything else, ' . $zx_reach . ' from the email address on your account. We may need to verify your identity before acting on a request.</p>' ),
			array( 'transfers', 'International transfers', '<p>Our providers may process information in countries other than your own. Where required, we rely on appropriate safeguards for those transfers.</p>' ),
			array( 'children', 'Children', '<p>ZaxMS is not intended for anyone under 18, and we do not knowingly collect information from children.</p>' ),
			array( 'changes', 'Changes to this policy', '<p>We may update this policy from time to time. We will change the “Last updated” date above and, for significant changes, let you know through the dashboard or by email.</p>' ),
			array( 'contact', 'Contact us', '<p>Questions or requests about privacy? Please ' . $zx_reach . '.</p>' ),
		),
	),
	'refund' => array(
		'icon'  => 'receipt',
		'title' => 'Refund Policy',
		'intro' => 'We want you to be happy with ZaxMS. This policy explains when purchases are eligible for a refund and how to request one.',
		'sections' => array(
			array( 'summary', 'At a glance', '<ul><li><strong>New purchases:</strong> request a full refund within 7 days of your first purchase.</li><li><strong>Usage already consumed</strong> — such as Android cloud-phone time — is not refundable.</li><li><strong>Service problems on our side</strong> are credited or refunded pro rata.</li><li>Approved refunds go back to your original payment method.</li></ul>' ),
			array( 'first', 'First purchase guarantee', '<p>If ZaxMS is not right for you, you may request a full refund of your first subscription or plan payment within <strong>7 days</strong> of purchase, provided the account has not been used in breach of our <a href="' . $zx_terms . '">Terms of Service</a>. Any usage-based charges incurred during that time (see below) may be deducted.</p>' ),
			array( 'usage', 'Usage-based charges', '<p>Android cloud phones and similar resources are metered while they run, and these costs are incurred with our infrastructure providers in real time. Time or credits that have already been consumed are therefore <strong>non-refundable</strong>. Remember to select <em>Stop phone</em> when you finish; phones also stop automatically after the session limit.</p>' ),
			array( 'renewals', 'Renewals and cancellations', '<p>You can cancel at any time to stop future renewals; you keep access until the end of the current billing period. Renewal payments are generally non-refundable, but if you forgot to cancel and have not used the service since the renewal, contact us within <strong>48 hours</strong> of the renewal charge and we will review your request.</p>' ),
			array( 'outages', 'Service issues', '<p>If ZaxMS is unavailable for an extended period because of a problem on our side, or a device repeatedly fails to start for reasons within our control, we will provide a pro-rata credit or refund for the affected time. Problems caused by third-party proxies you supply, platform restrictions, or your own network are not covered.</p>' ),
			array( 'not', 'Non-refundable situations', '<ul><li>Accounts suspended or terminated for violating our Terms of Service or acceptable-use rules.</li><li>Partial billing periods after the first 7 days, except as described above.</li><li>Fees charged by your bank or payment provider.</li><li>Promotional or discounted purchases marked as final sale.</li></ul>' ),
			array( 'request', 'How to request a refund', '<p>Please ' . $zx_reach . ' with the subject “Refund request”, using the email address on your account. Include the purchase date, amount and a short reason. We aim to review requests within 5 business days. Approved refunds are issued to the original payment method and usually appear within 5–10 business days, depending on your bank.</p>' ),
			array( 'chargebacks', 'Chargebacks', '<p>Please contact us before opening a dispute with your bank — we can usually resolve issues faster. Accounts with open chargebacks may be paused while the dispute is reviewed.</p>' ),
			array( 'changes', 'Changes to this policy', '<p>We may update this policy. Changes apply to purchases made after the “Last updated” date. Your statutory consumer rights are not affected.</p>' ),
		),
	),
	'terms' => array(
		'icon'  => 'doc',
		'title' => 'Terms of Service',
		'intro' => 'These terms govern your use of ZaxMS, including zaxmultispace.cloud, the dashboard, remote browsers and Android cloud phones. By creating an account or using the service you agree to them.',
		'sections' => array(
			array( 'account', 'Your account', '<p>You must be at least 18 and provide accurate information. You are responsible for keeping your password safe and for all activity under your account. Tell us promptly if you suspect unauthorized access.</p>' ),
			array( 'service', 'The service', '<p>ZaxMS lets you create isolated remote browsers and Android cloud phones, each with its own optional proxy. Devices run on infrastructure operated by us and our providers. Features, limits and availability may change as we improve the service.</p>' ),
			array( 'acceptable', 'Acceptable use', '<p>You may use ZaxMS only for accounts and activities you are authorized to operate. You must not use the service to:</p><ul><li>break the law or the terms, policies or access rules of any platform you use through ZaxMS;</li><li>send spam, run fraud, phishing, scams or deceptive engagement schemes;</li><li>access accounts or data without permission, or evade bans, rate limits or security systems;</li><li>distribute malware or attack, probe or overload any network or system;</li><li>store or share content that is illegal, infringing or abusive.</li></ul><p>We may suspend devices or accounts that put users, platforms or our infrastructure at risk.</p>' ),
			array( 'proxies', 'Proxies you supply', '<p>You are responsible for the proxies you configure and for having the right to use them. We encrypt proxy credentials but are not responsible for the availability, speed or behaviour of third-party proxies.</p>' ),
			array( 'charges', 'Fees and usage charges', '<p>Some features, including Android cloud phones, are billed or metered while in use. You agree to pay the fees shown at the time of purchase. Refunds are handled under our <a href="' . $zx_refund . '">Refund Policy</a>.</p>' ),
			array( 'data', 'Your data', '<p>You keep ownership of the content and data you put into ZaxMS. You grant us the limited rights needed to host and process it to provide the service. Our <a href="' . $zx_privacy . '">Privacy Policy</a> explains how we handle personal information.</p>' ),
			array( 'ip', 'Our intellectual property', '<p>ZaxMS, its software, design and branding are owned by us or our licensors. These terms do not grant you any rights to them except to use the service as intended.</p>' ),
			array( 'termination', 'Suspension and termination', '<p>You can stop using ZaxMS and delete your devices at any time. We may suspend or terminate access if you breach these terms, create risk or legal exposure, or if required by law. Where reasonable, we will give notice.</p>' ),
			array( 'disclaimer', 'Disclaimers', '<p>The service is provided “as is” and “as available”. To the fullest extent permitted by law, we disclaim all implied warranties, including merchantability, fitness for a particular purpose and non-infringement. We do not guarantee that third-party platforms will allow or continue to allow access from remote devices.</p>' ),
			array( 'liability', 'Limitation of liability', '<p>To the fullest extent permitted by law, we are not liable for indirect, incidental, special, consequential or punitive damages, or for lost profits, data or accounts. Our total liability for any claim is limited to the amount you paid us in the 3 months before the event giving rise to the claim.</p>' ),
			array( 'changes', 'Changes to these terms', '<p>We may update these terms. If changes are material we will notify you before they take effect. Continuing to use ZaxMS after that means you accept the updated terms.</p>' ),
			array( 'contact', 'Contact', '<p>Questions about these terms? Please ' . $zx_reach . '.</p>' ),
		),
	),
);
$zx_doc = $zx_docs[ $doc ];
?>
<section class="zx-page-hero zx-legal-hero">
	<div class="zx-hero-bg" aria-hidden="true"><i class="zx-blob zx-blob-a"></i><i class="zx-blob zx-blob-b"></i></div>
	<div class="zx-wrap" data-reveal>
		<span class="zx-legal-badge"><?php echo SWM_Icons::svg( $zx_doc['icon'] ); // phpcs:ignore ?></span>
		<h1><?php echo esc_html( $zx_doc['title'] ); ?></h1>
		<p class="zx-lead"><?php echo esc_html( $zx_doc['intro'] ); ?></p>
		<p class="zx-legal-meta"><?php echo SWM_Icons::svg( 'clock' ); // phpcs:ignore ?><?php echo esc_html( sprintf( __( 'Last updated %s', 'zaxmultispace' ), $zx_updated ) ); ?></p>
	</div>
</section>
<section class="zx-section zx-section-tight">
	<div class="zx-wrap zx-legal">
		<aside class="zx-legal-toc">
			<p><?php esc_html_e( 'On this page', 'zaxmultispace' ); ?></p>
			<nav data-toc>
				<?php foreach ( $zx_doc['sections'] as $n => $section ) : ?>
					<a href="#<?php echo esc_attr( $section[0] ); ?>"><b><?php echo esc_html( str_pad( (string) ( $n + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></b><?php echo esc_html( $section[1] ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="zx-legal-other">
				<?php foreach ( array( 'privacy' => 'Privacy Policy', 'refund' => 'Refund Policy', 'terms' => 'Terms of Service' ) as $k => $label ) : if ( $k === $doc ) { continue; } ?>
					<a href="<?php echo esc_url( SWM_Site::url( $k ) ); ?>"><?php echo SWM_Icons::svg( $zx_docs[ $k ]['icon'] ); // phpcs:ignore ?><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</div>
		</aside>
		<article class="zx-legal-body">
			<?php foreach ( $zx_doc['sections'] as $n => $section ) : ?>
				<section id="<?php echo esc_attr( $section[0] ); ?>" class="zx-legal-section" data-reveal>
					<h2><span><?php echo esc_html( str_pad( (string) ( $n + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span><?php echo esc_html( $section[1] ); ?></h2>
					<?php echo wp_kses_post( $section[2] ); ?>
				</section>
			<?php endforeach; ?>
		</article>
	</div>
</section>
