<?php
/**
 * Standalone, edge-to-edge template for every ZaxMS screen: website, sign-in, user panel and admin panel.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="description" content="<?php esc_attr_e( 'ZaxMS gives every account its own private browser or Android cloud phone, with a separate proxy and saved sign-ins.', 'zaxmultispace' ); ?>">
	<meta name="theme-color" content="#0B0F1E" media="(prefers-color-scheme: dark)">
	<meta name="theme-color" content="#F6F7FB" media="(prefers-color-scheme: light)">
	<script>document.documentElement.classList.add('zx-js');(function(){try{var t=localStorage.getItem('zaxms-ui-theme');if(t!=='dark'&&t!=='light'){t=window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}document.documentElement.setAttribute('data-zaxms-theme',t);}catch(e){document.documentElement.setAttribute('data-zaxms-theme','light');}})();</script>
	<?php SWM_PWA::head(); ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'zaxms-standalone-page' ); ?>>
<?php wp_body_open(); ?>
<?php SWM_PWA::splash(); ?>
<a class="zx-skip" href="#zx-main"><?php esc_html_e( 'Skip to content', 'zaxmultispace' ); ?></a>
<div id="zaxms-app-root">
	<?php
	while ( have_posts() ) {
		the_post();
		the_content();
	}
	?>
</div>
<div class="zx-toasts" data-toasts aria-live="polite" aria-atomic="false"></div>
<?php SWM_PWA::install_sheet(); ?>
<?php wp_footer(); ?>
</body>
</html>
