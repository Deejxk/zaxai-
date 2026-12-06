<?php
/**
 * ZaxMS keeps data by default so accidental plugin removal is recoverable.
 * Define ZAXMS_REMOVE_DATA as true in wp-config.php before uninstalling to purge it.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! defined( 'ZAXMS_REMOVE_DATA' ) || true !== ZAXMS_REMOVE_DATA ) {
	return;
}

global $wpdb;
$workspaces_table = $wpdb->prefix . 'swm_workspaces';
$sessions_table   = $wpdb->prefix . 'swm_sessions';

$wpdb->query( "DROP TABLE IF EXISTS {$sessions_table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( "DROP TABLE IF EXISTS {$workspaces_table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange

delete_option( 'swm_settings' );
delete_option( 'swm_db_version' );
delete_option( 'zaxms_user_page_id' );
delete_option( 'zaxms_admin_page_id' );