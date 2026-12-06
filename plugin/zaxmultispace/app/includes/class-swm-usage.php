<?php
/** Private, local session-time analytics. Not a provider billing ledger. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SWM_Usage {
	const ROW_LIMIT = 5000;

	public static function boot() {
		add_action( 'rest_api_init', function () {
			register_rest_route( SWM_REST::NAMESPACE, '/usage', array(
				'methods' => 'GET', 'permission_callback' => function () { return is_user_logged_in(); },
				'callback' => function ( $request ) { return self::report( $request, false ); },
			) );
			register_rest_route( SWM_REST::NAMESPACE, '/admin/usage', array(
				'methods' => 'GET', 'permission_callback' => function () { return current_user_can( 'manage_options' ); },
				'callback' => function ( $request ) { return self::report( $request, true ); },
			) );
		} );
	}

	public static function enqueue() {
		wp_enqueue_style( 'zaxms-usage', SWM_URL . 'assets/css/usage.css', array(), SWM_VERSION );
		wp_enqueue_script( 'zaxms-usage', SWM_URL . 'assets/js/usage.js', array(), SWM_VERSION, true );
		wp_localize_script( 'zaxms-usage', 'ZAXMS_USAGE', array( 'apiBase' => esc_url_raw( rest_url( SWM_REST::NAMESPACE ) ), 'nonce' => wp_create_nonce( 'wp_rest' ) ) );
	}

	public static function render( $admin = false ) {
		include SWM_DIR . 'templates/usage.php';
	}

	public static function report( $request, $admin = false ) {
		if ( ! is_user_logged_in() || ( $admin && ! current_user_can( 'manage_options' ) ) ) {
			return new WP_Error( 'zaxms_usage_denied', 'You cannot view this usage report.', array( 'status' => 403 ) );
		}
		$days = (int) $request->get_param( 'days' );
		if ( ! in_array( $days, array( 7, 30 ), true ) ) { $days = 7; }
		$now = time();
		$start = strtotime( gmdate( 'Y-m-d', $now ) . ' UTC' ) - ( $days - 1 ) * 86400;
		global $wpdb;
		$table = $wpdb->prefix . 'swm_sessions';
		$workspaces = $wpdb->prefix . 'swm_workspaces';
		$where_owner = $admin ? '' : $wpdb->prepare( ' AND s.user_id = %d', get_current_user_id() );
		// Only aggregate metadata is returned. Never select viewer URLs, tokens, or proxy credentials.
		$query = $wpdb->prepare(
			"SELECT s.id, s.user_id, s.workspace_id, s.provider_session_id, s.status, s.created_at, s.expires_at, s.ended_at,
				w.workspace_name, w.device_type, u.display_name
			FROM {$table} s
			LEFT JOIN {$workspaces} w ON w.id = s.workspace_id AND w.user_id = s.user_id
			LEFT JOIN {$wpdb->users} u ON u.ID = s.user_id
			WHERE s.created_at <= %s {$where_owner}
			AND (s.created_at >= %s OR s.ended_at >= %s OR (s.status = 'active' AND (w.device_type = 'android' OR s.expires_at IS NULL OR s.expires_at >= %s)))
			ORDER BY s.created_at DESC, s.id DESC LIMIT %d",
			gmdate( 'Y-m-d H:i:s', $now ), gmdate( 'Y-m-d H:i:s', $start ), gmdate( 'Y-m-d H:i:s', $start ), gmdate( 'Y-m-d H:i:s', $start ), self::ROW_LIMIT + 1
		);
		$rows = $wpdb->get_results( $query, ARRAY_A );
		if ( ! is_array( $rows ) || ! empty( $wpdb->last_error ) ) { return new WP_Error( 'zaxms_usage_unavailable', 'Usage could not be loaded. Please try again.', array( 'status' => 503 ) ); }
		$partial = count( $rows ) > self::ROW_LIMIT;
		$data = self::summarize( array_slice( $rows, 0, self::ROW_LIMIT ), $days, $now, $admin );
		$data['partial'] = $partial;
		$data['row_limit'] = self::ROW_LIMIT;
		$response = new WP_REST_Response( $data );
		$response->header( 'Cache-Control', 'private, no-store' );
		return $response;
	}

	private static function stamp( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value ) ) { return null; }
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $value, new DateTimeZone( 'UTC' ) );
		return $date && $date->format( 'Y-m-d H:i:s' ) === $value ? $date->getTimestamp() : null;
	}

	public static function summarize( array $rows, $days, $now, $admin = false ) {
		$days = in_array( (int) $days, array( 7, 30 ), true ) ? (int) $days : 7;
		$today = strtotime( gmdate( 'Y-m-d', $now ) . ' UTC' );
		$start = $today - ( $days - 1 ) * 86400;
		$daily = array();
		for ( $i = 0; $i < $days; $i++ ) {
			$date = gmdate( 'Y-m-d', $start + $i * 86400 );
			$daily[ $date ] = array( 'date' => $date, 'browser_seconds' => 0, 'phone_seconds' => 0 );
		}
		// Older versions created a second local row on Resume. Count the provider lease once.
		$leases = array();
		foreach ( $rows as $row ) {
			$created = self::stamp( $row['created_at'] ?? '' );
			if ( null === $created || $created > $now ) { continue; }
			$id = (string) ( $row['provider_session_id'] ?? '' );
			$key = (int) ( $row['user_id'] ?? 0 ) . ':' . (int) ( $row['workspace_id'] ?? 0 ) . ':' . ( $id ?: 'local-' . (int) $row['id'] );
			$entry = array( 'row' => $row, 'start' => $created, 'end' => self::stamp( $row['ended_at'] ?? '' ), 'expires' => self::stamp( $row['expires_at'] ?? '' ), 'active' => ( $row['status'] ?? '' ) === 'active' );
			if ( isset( $leases[ $key ] ) ) {
				$prior = $leases[ $key ];
				$entry['start'] = min( $prior['start'], $entry['start'] );
				$entry['end'] = null === $prior['end'] ? $entry['end'] : ( null === $entry['end'] ? $prior['end'] : max( $prior['end'], $entry['end'] ) );
				$entry['active'] = $prior['active'] || $entry['active'];
				if ( null !== $prior['expires'] ) { $entry['expires'] = null === $entry['expires'] ? $prior['expires'] : min( $prior['expires'], $entry['expires'] ); }
			}
			$leases[ $key ] = $entry;
		}
		$totals = array( 'seconds' => 0, 'browser_seconds' => 0, 'phone_seconds' => 0, 'sessions' => 0, 'estimated_sessions' => 0, 'unknown_sessions' => 0 );
		$devices = array();
		foreach ( $leases as $entry ) {
			$row = $entry['row'];
			$phone = ( $row['device_type'] ?? '' ) === 'android';
			$estimated = null === $entry['end'];
			if ( $estimated && ! $entry['active'] ) { $totals['unknown_sessions']++; continue; }
			$end = null === $entry['end'] ? $now : min( $now, $entry['end'] );
			// Browser expiry is a scheduled limit, not a confirmed stop observation.
			if ( ! $phone && null !== $entry['expires'] && $entry['expires'] < $end ) { $end = $entry['expires']; $estimated = true; }
			$from = max( $start, $entry['start'] );
			if ( $end <= $from ) { continue; }
			$seconds = $end - $from;
			$field = $phone ? 'phone_seconds' : 'browser_seconds';
			$totals['seconds'] += $seconds;
			$totals[ $field ] += $seconds;
			$totals['sessions']++;
			if ( $estimated ) { $totals['estimated_sessions']++; }
			$key = (int) $row['user_id'] . ':' . (int) $row['workspace_id'];
			if ( ! isset( $devices[ $key ] ) ) {
				$devices[ $key ] = array( 'id' => (int) $row['workspace_id'], 'name' => (string) ( $row['workspace_name'] ?? 'Deleted device' ), 'kind' => $phone ? 'phone' : 'browser', 'seconds' => 0, 'sessions' => 0 );
				if ( $admin ) { $devices[ $key ]['owner'] = (string) ( $row['display_name'] ?? 'Unknown user' ); }
			}
			$devices[ $key ]['seconds'] += $seconds;
			$devices[ $key ]['sessions']++;
			foreach ( $daily as $date => &$day ) {
				$day_start = strtotime( $date . ' UTC' );
				$day[ $field ] += max( 0, min( $end, $day_start + 86400 ) - max( $from, $day_start ) );
			}
			unset( $day );
		}
		usort( $devices, function ( $a, $b ) { return $b['seconds'] <=> $a['seconds']; } );
		return array( 'days' => $days, 'timezone' => 'UTC', 'from' => gmdate( 'Y-m-d', $start ), 'to' => gmdate( 'Y-m-d', $now ), 'as_of' => gmdate( 'c', $now ), 'totals' => $totals, 'daily' => array_values( $daily ), 'devices' => array_slice( $devices, 0, 10 ), 'device_count' => count( $devices ), 'partial' => false );
	}
}