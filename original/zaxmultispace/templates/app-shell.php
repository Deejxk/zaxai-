<?php
/**
 * Standalone, edge-to-edge template for the ZaxMS user and admin panels.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
	<link rel="icon" type="image/svg+xml" href="<?php echo esc_url( SWM_URL . 'assets/zaxms-mark.svg' ); ?>">
</head>
<body <?php body_class( 'zaxms-standalone-page' ); ?>>
<?php wp_body_open(); ?>
<main id="zaxms-app-root">
	<?php
	while ( have_posts() ) {
		the_post();
		the_content();
	}
	?>
</main>
<?php wp_footer(); ?>
</body>
</html>