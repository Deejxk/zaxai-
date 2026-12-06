<?php
/**
 * Plugin Name: zaxmultispace (ZaxMS)
 * Description: ZaxMS gives each user isolated remote-browser workspaces with a separate proxy configuration for every social account.
 * Version: 0.6.3
 * Author: ZaxMS
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Text Domain: zaxmultispace
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SWM_VERSION', '0.6.3' );
define( 'SWM_FILE', __FILE__ );
define( 'SWM_DIR', plugin_dir_path( __FILE__ ) );
define( 'SWM_URL', plugin_dir_url( __FILE__ ) );

require_once SWM_DIR . 'includes/class-swm-crypto.php';
require_once SWM_DIR . 'includes/class-swm-db.php';
require_once SWM_DIR . 'includes/class-swm-geelark.php';
require_once SWM_DIR . 'includes/class-swm-provider.php';
require_once SWM_DIR . 'includes/class-swm-auth.php';
require_once SWM_DIR . 'includes/class-swm-rest.php';
require_once SWM_DIR . 'includes/class-swm-usage.php';
require_once SWM_DIR . 'includes/class-swm-admin.php';
require_once SWM_DIR . 'includes/class-swm-shortcode.php';
require_once SWM_DIR . 'includes/class-swm-plugin.php';

register_activation_hook( __FILE__, array( 'SWM_Plugin', 'activate' ) );
add_action( 'plugins_loaded', array( 'SWM_Plugin', 'instance' ) );
add_action( 'plugins_loaded', array( 'SWM_GeeLark', 'boot' ) );
add_action( 'plugins_loaded', array( 'SWM_Usage', 'boot' ) );