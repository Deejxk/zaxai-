<?php
/**
 * Plugin Name: zaxmultispace (ZaxMS)
 * Description: ZaxMS gives each user isolated remote-browser workspaces and GeeLark Android cloud phones, each with its own proxy configuration.
 * Version: 1.1.1
 * Author: ZaxMS
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Text Domain: zaxmultispace
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Version 1.0 ships its code in the app/ directory so a release switches over atomically
 * when this loader is replaced. The database layer stays in includes/class-swm-db.php.
 */
define( 'SWM_VERSION', '1.1.1' );
define( 'SWM_FILE', __FILE__ );
define( 'SWM_ROOT', plugin_dir_path( __FILE__ ) );
define( 'SWM_DIR', SWM_ROOT . 'app/' );
define( 'SWM_URL', plugin_dir_url( __FILE__ ) . 'app/' );

require_once SWM_DIR . 'includes/class-swm-crypto.php';
require_once SWM_ROOT . 'includes/class-swm-db.php';
require_once SWM_DIR . 'includes/class-swm-icons.php';
require_once SWM_DIR . 'includes/class-swm-geelark.php';
require_once SWM_DIR . 'includes/class-swm-proxyseller.php';
require_once SWM_DIR . 'includes/class-swm-provider.php';
require_once SWM_DIR . 'includes/class-swm-auth.php';
require_once SWM_DIR . 'includes/class-swm-rest.php';
require_once SWM_DIR . 'includes/class-swm-usage.php';
require_once SWM_DIR . 'includes/class-swm-account.php';
require_once SWM_DIR . 'includes/class-swm-site.php';
require_once SWM_DIR . 'includes/class-swm-pwa.php';
require_once SWM_DIR . 'includes/class-swm-admin.php';
require_once SWM_DIR . 'includes/class-swm-shortcode.php';
require_once SWM_DIR . 'includes/class-swm-plugin.php';

register_activation_hook( __FILE__, array( 'SWM_Plugin', 'activate' ) );
add_action( 'plugins_loaded', array( 'SWM_Plugin', 'instance' ) );
add_action( 'plugins_loaded', array( 'SWM_GeeLark', 'boot' ) );
add_action( 'plugins_loaded', array( 'SWM_ProxySeller', 'boot' ) );
add_action( 'plugins_loaded', array( 'SWM_Usage', 'boot' ) );
add_action( 'plugins_loaded', array( 'SWM_Account', 'boot' ) );
add_action( 'plugins_loaded', array( 'SWM_Site', 'boot' ) );
add_action( 'plugins_loaded', array( 'SWM_PWA', 'boot' ) );
