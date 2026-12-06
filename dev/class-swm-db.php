<?php
/**
 * LOCAL TEST STAND-IN ONLY. Never deploy this file.
 * The live site keeps its own includes/class-swm-db.php (not readable via the Hostinger API).
 * This mirrors the interface used by the rest of the plugin.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SWM_DB {
	private static function t( $n ) { global $wpdb; return $wpdb->prefix . 'swm_' . $n; }

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta( 'CREATE TABLE ' . self::t( 'workspaces' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			workspace_name varchar(120) NOT NULL,
			platform varchar(32) NOT NULL,
			account_label varchar(190) NOT NULL DEFAULT '',
			device_type varchar(20) NOT NULL DEFAULT 'desktop',
			proxy_scheme varchar(10) NOT NULL DEFAULT '',
			proxy_host varchar(255) NOT NULL DEFAULT '',
			proxy_port int(10) unsigned NOT NULL DEFAULT 0,
			proxy_username text NOT NULL,
			proxy_password text NOT NULL,
			provider_profile_id varchar(191) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id)
		) $c;" );
		dbDelta( 'CREATE TABLE ' . self::t( 'sessions' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			workspace_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			provider_session_id varchar(191) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'active',
			created_at datetime NOT NULL,
			expires_at datetime NULL,
			ended_at datetime NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id)
		) $c;" );
		return true;
	}

	public function get_workspaces( $user_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'workspaces' ) . ' WHERE user_id = %d ORDER BY id DESC', $user_id ), ARRAY_A );
	}
	public function count_workspaces( $user_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::t( 'workspaces' ) . ' WHERE user_id = %d', $user_id ) );
	}
	public function get_workspace( $id, $user_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'workspaces' ) . ' WHERE id = %d AND user_id = %d', $id, $user_id ), ARRAY_A );
	}
	public function insert_workspace( $data ) {
		global $wpdb;
		$now = current_time( 'mysql', true );
		$data = wp_parse_args( $data, array( 'proxy_username' => '', 'proxy_password' => '', 'provider_profile_id' => '' ) );
		$data['created_at'] = $now; $data['updated_at'] = $now;
		if ( false === $wpdb->insert( self::t( 'workspaces' ), $data ) ) { return new WP_Error( 'swm_db', 'Insert failed', array( 'status' => 500 ) ); }
		return (int) $wpdb->insert_id;
	}
	public function update_workspace( $id, $user_id, $data ) {
		global $wpdb;
		$data['updated_at'] = current_time( 'mysql', true );
		$r = $wpdb->update( self::t( 'workspaces' ), $data, array( 'id' => $id, 'user_id' => $user_id ) );
		return false === $r ? new WP_Error( 'swm_db', 'Update failed', array( 'status' => 500 ) ) : true;
	}
	public function delete_workspace( $id, $user_id ) {
		global $wpdb;
		$wpdb->delete( self::t( 'sessions' ), array( 'workspace_id' => $id, 'user_id' => $user_id ) );
		return (bool) $wpdb->delete( self::t( 'workspaces' ), array( 'id' => $id, 'user_id' => $user_id ) );
	}
	public function insert_session( $data ) {
		global $wpdb;
		$data['created_at'] = current_time( 'mysql', true );
		if ( false === $wpdb->insert( self::t( 'sessions' ), $data ) ) { return new WP_Error( 'swm_db', 'Insert failed', array( 'status' => 500 ) ); }
		return (int) $wpdb->insert_id;
	}
	public function get_session( $id, $user_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'sessions' ) . ' WHERE id = %d AND user_id = %d', $id, $user_id ), ARRAY_A );
	}
	public function get_user_sessions( $user_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT s.*, w.workspace_name, w.platform, w.device_type FROM ' . self::t( 'sessions' ) . ' s JOIN ' . self::t( 'workspaces' ) . ' w ON w.id = s.workspace_id WHERE s.user_id = %d ORDER BY s.id DESC LIMIT 50', $user_id ), ARRAY_A );
	}
	public function stop_session( $id, $user_id ) {
		global $wpdb;
		return false !== $wpdb->update( self::t( 'sessions' ), array( 'status' => 'stopped', 'ended_at' => current_time( 'mysql', true ) ), array( 'id' => $id, 'user_id' => $user_id ) );
	}
	public function finish_provider_session( $lease, $owner ) {
		global $wpdb;
		return false !== $wpdb->update( self::t( 'sessions' ), array( 'status' => 'stopped', 'ended_at' => current_time( 'mysql', true ) ), array( 'provider_session_id' => $lease, 'user_id' => $owner ) );
	}
	public function admin_stats() {
		global $wpdb;
		return array(
			'workspaces' => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::t( 'workspaces' ) ),
			'workspace_users' => (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT user_id) FROM ' . self::t( 'workspaces' ) ),
			'active_sessions' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . self::t( 'sessions' ) . " WHERE status = 'active'" ),
		);
	}
	public function admin_directory() {
		global $wpdb;
		$w = self::t( 'workspaces' ); $s = self::t( 'sessions' );
		return array(
			'workspaces' => $wpdb->get_results( "SELECT w.id, w.user_id, w.workspace_name, w.platform, w.account_label, w.device_type, w.proxy_scheme, w.proxy_host, w.proxy_port, w.provider_profile_id, w.created_at, u.display_name FROM $w w LEFT JOIN {$wpdb->users} u ON u.ID = w.user_id ORDER BY w.id DESC LIMIT 200", ARRAY_A ),
			'users' => $wpdb->get_results( "SELECT w.user_id, u.display_name, u.user_email, COUNT(w.id) AS workspace_count, MAX(w.updated_at) AS last_activity FROM $w w LEFT JOIN {$wpdb->users} u ON u.ID = w.user_id GROUP BY w.user_id, u.display_name, u.user_email ORDER BY last_activity DESC LIMIT 100", ARRAY_A ),
			'sessions' => $wpdb->get_results( "SELECT s.id, s.workspace_id, s.user_id, s.status, s.created_at, s.expires_at, w.workspace_name, w.platform, w.device_type, u.display_name FROM $s s LEFT JOIN $w w ON w.id = s.workspace_id LEFT JOIN {$wpdb->users} u ON u.ID = s.user_id ORDER BY s.id DESC LIMIT 100", ARRAY_A ),
		);
	}
}
