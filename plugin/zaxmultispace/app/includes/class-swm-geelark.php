<?php
/** Server-side GeeLark adapter. No provider credentials are sent to a viewer. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SWM_GeeLark_Failure extends RuntimeException {
	public $status;
	public function __construct( $message, $status = 502 ) {
		parent::__construct( $message );
		$this->status = $status;
	}
}

class SWM_GeeLark {
	const SETTINGS = 'zaxms_geelark_settings';
	const STATE = 'zaxms_geelark_phones';
	const CRON = 'zaxms_geelark_stop_lease';
	private $crypto;
	private $db;

	public function __construct() {
		$this->crypto = new SWM_Crypto();
		$this->db = new SWM_DB();
	}

	public static function boot() {
		$self = new self();
		add_action( 'rest_api_init', array( $self, 'routes' ) );
		add_action( self::CRON, array( $self, 'expire' ), 10, 1 );
	}

	public function settings() {
		return wp_parse_args( get_option( self::SETTINGS, array() ), array(
			'token' => '', 'region' => 'sgp', 'android' => 'Android 13',
			'enabled' => false, 'members_enabled' => false, 'max_sessions' => 1,
			'session_minutes' => 15, 'verified_at' => '',
		) );
	}

	public function available() {
		$s = $this->settings();
		// Administrators always have access once connected; members only when the administrator opts in.
		return ! empty( $s['token'] ) && ! empty( $s['enabled'] ) && is_user_logged_in() && ( current_user_can( 'manage_options' ) || ! empty( $s['members_enabled'] ) );
	}

	public function routes() {
		register_rest_route( SWM_REST::NAMESPACE, '/workspaces/(?P<id>\d+)/phone-stop', array(
			'methods' => 'POST', 'callback' => array( $this, 'stop_workspace' ), 'permission_callback' => function () { return is_user_logged_in(); },
		) );
		register_rest_route( SWM_REST::NAMESPACE, '/admin/geelark', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'public_settings' ), 'permission_callback' => array( $this, 'admin' ) ),
			array( 'methods' => 'PUT', 'callback' => array( $this, 'save_settings' ), 'permission_callback' => array( $this, 'admin' ) ),
		) );
		register_rest_route( SWM_REST::NAMESPACE, '/admin/geelark/test', array(
			'methods' => 'POST', 'callback' => array( $this, 'test_connection' ), 'permission_callback' => array( $this, 'admin' ),
		) );
		register_rest_route( SWM_REST::NAMESPACE, '/admin/geelark/account', array(
			'methods' => 'GET', 'callback' => array( $this, 'account' ), 'permission_callback' => array( $this, 'admin' ),
		) );
		register_rest_route( SWM_REST::NAMESPACE, '/admin/geelark/phones', array(
			'methods' => 'GET', 'callback' => array( $this, 'phones' ), 'permission_callback' => array( $this, 'admin' ),
		) );
		register_rest_route( SWM_REST::NAMESPACE, '/admin/geelark/branding', array(
			'methods' => 'POST', 'callback' => array( $this, 'apply_branding' ), 'permission_callback' => array( $this, 'admin' ),
		) );
	}

	public function apply_branding() {
		return $this->locked( function () {
			// Official OEM operation only. It does not buy or change a subscription.
			$this->call( '/phone/customization', array(
				'title' => 'ZaxMS', 'logo' => SWM_Icons::logo_url( 'svg' ), 'hideHeader' => false,
			) );
			return array( 'message' => 'ZaxMS branding was accepted by the phone provider. Reopen the viewer to see it. Camera and other toolbar controls are preserved.' );
		} );
	}

	public static function display_width( array $viewport = array() ) {
		if ( ! isset( $viewport['width'], $viewport['height'] ) || ! is_numeric( $viewport['width'] ) || ! is_numeric( $viewport['height'] ) || ! is_finite( (float) $viewport['width'] ) || ! is_finite( (float) $viewport['height'] ) ) { return 336; }
		$width = min( 8192, max( 1, (float) $viewport['width'] ) );
		$height = min( 8192, max( 1, (float) $viewport['height'] ) );
		// Measured live viewer: 30px header, 42px tools, 2:1 portrait display.
		// Keep a small safety inset; narrow screens are width-limited, not stretched.
		return min( 600, max( 200, (int) floor( min( $width - 48, ( $height - 34 ) / 2 ) ) ) );
	}

	public function admin() { return current_user_can( 'manage_options' ); }

	public function public_settings() {
		$s = $this->settings();
		return array(
			'token_set' => ! empty( $s['token'] ), 'enabled' => (bool) $s['enabled'],
			'members_enabled' => (bool) $s['members_enabled'], 'region' => $s['region'],
			'android' => $s['android'], 'max_sessions' => (int) $s['max_sessions'],
			'session_minutes' => (int) $s['session_minutes'], 'verified_at' => $s['verified_at'],
			'managed' => count( $this->state() ),
			'running' => count( array_filter( $this->state(), function ( $r ) { return ! empty( $r['lease'] ); } ) ),
		);
	}

	public function save_settings( $request ) {
		return $this->locked( function () use ( $request ) {
			$in = (array) $request->get_json_params();
			$s = $this->settings();
			$token = isset( $in['token'] ) ? trim( (string) $in['token'] ) : '';
			if ( ! in_array( $in['region'] ?? '', array( 'sgp', 'us', 'cn' ), true ) || ! in_array( $in['android'] ?? '', array( 'Android 12', 'Android 13', 'Android 14', 'Android 15', 'Android 16' ), true ) ) {
				throw new SWM_GeeLark_Failure( 'Choose a supported phone region and Android version.', 400 );
			}
			if ( '' !== $token ) {
				if ( strlen( $token ) < 24 || strlen( $token ) > 4096 || preg_match( '/\s/', $token ) ) { throw new SWM_GeeLark_Failure( 'Enter a valid GeeLark Bearer token.', 400 ); }
				// Replacing an account token could orphan saved phones. Keep it an explicit migration.
				if ( ! empty( $s['token'] ) && $this->state() && $token !== $this->secret( $s['token'] ) ) { throw new SWM_GeeLark_Failure( 'Existing phones are bound to the saved credential. Contact the administrator before changing GeeLark accounts or rotating this token.', 409 ); }
				$this->call( '/phone/list', array( 'page' => 1, 'pageSize' => 1 ), $token );
				$s['token'] = $this->encrypt( $token );
				$s['verified_at'] = gmdate( 'c' );
			}
			$s['region'] = $in['region'];
			$s['android'] = $in['android'];
			$s['enabled'] = ! empty( $in['enabled'] );
			$s['members_enabled'] = ! empty( $in['members_enabled'] );
			$s['max_sessions'] = min( 20, max( 1, (int) ( $in['max_sessions'] ?? 1 ) ) );
			$s['session_minutes'] = min( 60, max( 5, (int) ( $in['session_minutes'] ?? 15 ) ) );
			if ( $s['enabled'] && empty( $s['token'] ) ) { throw new SWM_GeeLark_Failure( 'Save and verify the GeeLark token before enabling phones.', 400 ); }
			update_option( self::SETTINGS, $s, false );
			return $this->public_settings();
		} );
	}

	public function test_connection() {
		try {
			$data = $this->call( '/phone/list', array( 'page' => 1, 'pageSize' => 1 ) );
			return array( 'connected' => true, 'message' => 'GeeLark API verified. No phone was created or started.', 'profiles' => isset( $data['total'] ) ? (int) $data['total'] : null );
		} catch ( SWM_GeeLark_Failure $e ) { return $this->error( $e ); }
	}

	/** Read-only fleet view: lists GeeLark phones and their power state. Never starts or changes a phone. */
	/**
	 * Read-only plan limits and wallet balance (pay/plan/info + pay/wallet).
	 * Cached for a minute: the wallet endpoint allows only 10 requests per minute.
	 */
	public function account( $request = null ) {
		if ( empty( $this->settings()['token'] ) ) { return array( 'connected' => false ); }
		$cache = 'zaxms_gl_account';
		$fresh = $request instanceof WP_REST_Request && $request->get_param( 'fresh' );
		if ( ! $fresh ) { $hit = get_transient( $cache ); if ( is_array( $hit ) ) { return $hit; } }
		$out = array( 'connected' => true, 'plan' => null, 'wallet' => null, 'plan_error' => '', 'wallet_error' => '', 'checked_at' => gmdate( 'c' ) );
		try {
			$p = $this->call( '/pay/plan/info', new stdClass() );
			$out['plan'] = array(
				'name'               => 1 === (int) ( $p['plan'] ?? -1 ) ? 'Pro' : 'Basic',
				'profiles'           => (int) ( $p['profiles'] ?? 0 ),
				'available_profiles' => (int) ( $p['availableProfiles'] ?? 0 ),
				'parallels'          => (int) ( $p['parallels'] ?? 0 ),
				'monthly_rental'     => (int) ( $p['monthlyRental'] ?? 0 ),
				'monthly_fee'        => (float) ( $p['monthlyFee'] ?? 0 ),
				'expires'            => ! empty( $p['expirationTime'] ) ? gmdate( 'c', (int) $p['expirationTime'] ) : '',
			);
		} catch ( SWM_GeeLark_Failure $e ) { $out['plan_error'] = $e->getMessage(); }
		try {
			$w = $this->call( '/pay/wallet', new stdClass() );
			$out['wallet'] = array(
				'balance'  => (float) ( $w['balance'] ?? 0 ),
				'gift'     => (float) ( $w['giftMoney'] ?? 0 ),
				'time_add' => (int) ( $w['availableTimeAddOn'] ?? 0 ),
			);
		} catch ( SWM_GeeLark_Failure $e ) { $out['wallet_error'] = $e->getMessage(); }
		set_transient( $cache, $out, MINUTE_IN_SECONDS );
		return $out;
	}

	public function phones() {
		try {
			$list  = $this->call( '/phone/list', array( 'page' => 1, 'pageSize' => 100 ) );
			$items = isset( $list['items'] ) && is_array( $list['items'] ) ? $list['items'] : array();
			$ids   = array_values( array_filter( array_map( function ( $p ) { return isset( $p['id'] ) ? (string) $p['id'] : ''; }, $items ) ) );
			$power = array();
			if ( $ids ) {
				$status = $this->call( '/phone/status', array( 'ids' => $ids ) );
				foreach ( $status['successDetails'] ?? array() as $row ) { $power[ (string) ( $row['id'] ?? '' ) ] = (int) ( $row['status'] ?? -1 ); }
			}
			$owners = array();
			foreach ( $this->state() as $workspace_id => $r ) {
				if ( ! empty( $r['phone'] ) ) { $owners[ (string) $r['phone'] ] = array( 'workspace' => (int) $workspace_id, 'owner' => (int) $r['owner'], 'leased' => ! empty( $r['lease'] ) ); }
			}
			$labels = array( 0 => 'running', 1 => 'starting', 2 => 'off', 3 => 'expired' );
			$phones = array();
			foreach ( $items as $p ) {
				$id    = (string) ( $p['id'] ?? '' );
				$owner = $owners[ $id ] ?? null;
				$user  = $owner ? get_userdata( $owner['owner'] ) : null;
				$phones[] = array(
					'id'      => sanitize_text_field( $id ),
					'name'    => sanitize_text_field( (string) ( $p['serialName'] ?? ( $p['profileName'] ?? $id ) ) ),
					'serial'  => sanitize_text_field( (string) ( $p['serialNo'] ?? '' ) ),
					'remark'  => sanitize_text_field( (string) ( $p['remark'] ?? '' ) ),
					'status'  => $labels[ $power[ $id ] ?? -1 ] ?? 'unknown',
					'managed' => (bool) $owner,
					'owner'   => $user ? $user->display_name : '',
				);
			}
			return array( 'total' => isset( $list['total'] ) ? (int) $list['total'] : count( $phones ), 'phones' => $phones );
		} catch ( SWM_GeeLark_Failure $e ) { return $this->error( $e ); }
	}

	private function error( $e ) { return new WP_Error( 'zaxms_phone_error', self::public_text( $e->getMessage() ), array( 'status' => $e->status ) ); }

	private static function admin_context() {
		if ( ! current_user_can( 'manage_options' ) ) { return false; }
		$route = isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : '';
		if ( '' === $route && isset( $_SERVER['REQUEST_URI'] ) ) { $route = (string) wp_unslash( $_SERVER['REQUEST_URI'] ); }
		return false !== strpos( $route, '/' . SWM_REST::NAMESPACE . '/admin/' );
	}

	/**
	 * Members never see the upstream provider's name: only administrators get the raw wording.
	 */
	public static function public_text( $text ) {
		// Raw provider wording only inside the admin panel; the user panel never shows it, even to administrators.
		if ( self::admin_context() ) { return $text; }
		$friendly = array(
			40007 => 'Too many requests right now. Please wait a minute and try again.',
			40011 => 'Android phones are not available on the current plan yet. Please contact support.',
			40015 => 'Android phones are not available on the current plan yet. Please contact support.',
			41001 => 'Android phones are temporarily unavailable. Please contact support.',
			42001 => 'This phone is no longer available. Delete it and create a new Android phone.',
			43004 => 'This phone has expired. Delete it and create a new Android phone.',
			44002 => 'The maximum number of Android phones has been reached. Please contact support.',
			45002 => 'The phone could not connect through its proxy. Edit the device and check or change its proxy.',
			45004 => 'The phone could not connect through its proxy. Edit the device and check or change its proxy.',
			47002 => 'No Android phones are free right now. Please try again in a few minutes.',
			40003 => 'Android phones are temporarily unavailable. Please contact support.',
			40012 => 'Android phones are temporarily unavailable. Please contact support.',
			40014 => 'Android phones are temporarily unavailable. Please try again later.',
			43029 => 'This phone model is under maintenance. Please try again later.',
			44001 => 'Another phone is being set up. Please try again in a minute.',
			44004 => 'No new Android phones can be created today. Please try again tomorrow.',
		);
		if ( preg_match( '/Provider code:\s*(-?\d+)/i', (string) $text, $m ) && isset( $friendly[ (int) $m[1] ] ) ) { return $friendly[ (int) $m[1] ]; }
		$text = preg_replace( '/\s*Provider code:\s*-?\d+/i', '', (string) $text );
		$text = preg_replace( '/Official ZaxMS white-label branding requires[^.]*\.\s*(no plan upgrade was purchased\.)?/i', '', $text );
		$text = preg_replace( '/\bThe GeeLark (plan|account)\b/i', 'The cloud phone service', $text );
		$text = preg_replace( '/\bin GeeLark\b/i', '', $text );
		$text = preg_replace( '/\bGeeLark profile limit\b/i', 'cloud phone limit', $text );
		$text = preg_replace( '/\bGeeLark\b/i', 'The cloud phone service', $text );
		$text = preg_replace( '/(^|[.!?]\s+)the cloud phone service/', '$1The cloud phone service', $text );
		$text = preg_replace( '/([a-z,]\s)The cloud phone service/', '$1the cloud phone service', $text );
		$text = trim( preg_replace( array( '/\s{2,}/', '/\s+([.,!?])/' ), array( ' ', '$1' ), $text ) );
		$text = str_replace( 'phone-provider plan', 'cloud phone plan', $text );
		if ( preg_match( '/GeeLark/i', $text ) || '' === $text ) { return 'The cloud phone service could not complete this request. Please try again shortly or contact support.'; }
		return $text;
	}
	private function secret( $value ) {
		$result = $this->crypto->decrypt( $value );
		if ( is_wp_error( $result ) ) { throw new SWM_GeeLark_Failure( 'The saved credential cannot be decrypted. Check the WordPress salts.', 500 ); }
		return $result;
	}
	private function encrypt( $value ) {
		$result = $this->crypto->encrypt( $value );
		if ( is_wp_error( $result ) ) { throw new SWM_GeeLark_Failure( 'Secure credential storage is unavailable.', 500 ); }
		return $result;
	}
	private function state() { return (array) get_option( self::STATE, array() ); }
	private function persist( $state ) {
		if ( $state === $this->state() ) { return; }
		if ( ! update_option( self::STATE, $state, false ) ) { throw new SWM_GeeLark_Failure( 'Phone state could not be saved. Do not start another phone; contact the administrator.', 500 ); }
	}

	private function locked( $operation ) {
		global $wpdb;
		$key = 'zaxms_gl_' . substr( hash( 'sha256', home_url( '/' ) ), 0, 32 );
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $key ) ) ) { return new WP_Error( 'zaxms_phone_busy', 'Another phone operation is in progress. Please try again shortly.', array( 'status' => 409 ) ); }
		try { return $operation(); }
		catch ( SWM_GeeLark_Failure $e ) { return $this->error( $e ); }
		finally { $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $key ) ); }
	}

	private function call( $path, $body, $token = null ) {
		if ( null === $token ) { $token = $this->secret( $this->settings()['token'] ); }
		if ( '' === $token ) { throw new SWM_GeeLark_Failure( 'GeeLark has not been connected by the administrator.', 503 ); }
		// Fixed HTTPS origin, no redirects, no raw provider errors or token logging.
		$response = wp_safe_remote_post( 'https://openapi.geelark.com/open/v1' . $path, array(
			'timeout' => 25, 'redirection' => 0, 'limit_response_size' => 2097152,
			'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json', 'traceId' => strtoupper( str_replace( '-', '', wp_generate_uuid4() ) ) ),
			'body' => wp_json_encode( $body ),
		) );
		if ( is_wp_error( $response ) ) { throw new SWM_GeeLark_Failure( 'GeeLark did not confirm the request. Check the phone status before retrying.' ); }
		$http = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $http < 200 || $http >= 300 || ! is_array( $data ) || ! isset( $data['code'] ) || ! is_int( $data['code'] ) ) { throw new SWM_GeeLark_Failure( 'GeeLark returned an unavailable or invalid response.' ); }
		if ( 0 !== (int) $data['code'] ) { $this->provider_failure( $data['code'] ); }
		return isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();
	}

	private function provider_failure( $code ) {
		$messages = array(
			40007 => 'GeeLark is rate limiting requests. Wait before trying again.',
			40003 => 'GeeLark rejected the API credentials. Copy a fresh token from GeeLark → GeeHub and save it again.',
			40011 => 'The GeeLark API is only available on paid GeeLark plans. Upgrade your GeeLark plan (or add balance), then try again.',
			40012 => 'This GeeLark token has been replaced. Copy the new token from GeeLark → GeeHub and save it again.',
			40014 => 'GeeLark locked API access for two hours after too many failed sign-ins. Check the token and try again later.',
			43029 => 'The selected Android phone model is under maintenance. Please try again later.',
			44001 => 'The GeeLark Basic plan creates one phone at a time. Wait for the current phone to finish, or upgrade to Pro.',
			44004 => 'The daily phone-creation limit of the GeeLark plan has been reached. Try again tomorrow.',
			40015 => 'Your phone-provider plan does not permit this operation. Official ZaxMS white-label branding requires GeeLark OEM access with 50 or more profiles; no plan upgrade was purchased.',
			41001 => 'The GeeLark account has insufficient balance.',
			42001 => 'The cloud phone no longer exists in GeeLark.',
			43004 => 'This cloud phone has expired.',
			43005 => 'The cloud phone is busy with another task.',
			43006 => 'Close the remote phone viewer, then select Stop again.',
			43007 => 'This cloud phone is already in use. Close its other viewer first.',
			44002 => 'The GeeLark profile limit has been reached.',
			45002 => 'The phone proxy is unavailable. Check its connection details.',
			45004 => 'GeeLark could not verify this proxy.',
			47002 => 'The GeeLark concurrency limit has been reached. Stop a running phone or try again shortly.',
		);
		throw new SWM_GeeLark_Failure( ( $messages[ (int) $code ] ?? 'GeeLark rejected this operation.' ) . ' Provider code: ' . (int) $code, 502 );
	}

	private function one_result( $data, $id ) {
		foreach ( $data['failDetails'] ?? array() as $failure ) { if ( (string) ( $failure['id'] ?? '' ) === $id ) { $this->provider_failure( $failure['code'] ?? -1 ); } }
		foreach ( $data['successDetails'] ?? array() as $result ) { if ( (string) ( $result['id'] ?? '' ) === $id ) { return $result; } }
		throw new SWM_GeeLark_Failure( 'GeeLark did not confirm this phone operation.' );
	}

	public function proxy( $workspace ) {
		$host = trim( (string) $workspace['proxy_host'], '[]' );
		$types = array( 'socks5' => 1, 'http' => 2, 'https' => 3 );
		$scheme = $workspace['proxy_scheme'];
		if ( ! $host || ! isset( $types[ $scheme ] ) || (int) $workspace['proxy_port'] < 1 || (int) $workspace['proxy_port'] > 65535 ) { throw new SWM_GeeLark_Failure( 'An Android phone needs its own valid HTTP, HTTPS, or SOCKS5 proxy.', 400 ); }
		if ( filter_var( $host, FILTER_VALIDATE_IP ) && ! filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) { throw new SWM_GeeLark_Failure( 'Use a publicly reachable proxy, not a private or local IP address.', 400 ); }
		if ( ! filter_var( $host, FILTER_VALIDATE_IP ) && ( ! preg_match( '/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/i', $host ) || preg_match( '/\.(?:local|localhost|internal)$/i', $host ) ) ) { throw new SWM_GeeLark_Failure( 'Use a public proxy hostname or IP address.', 400 ); }
		return array( 'typeId' => $types[ $scheme ], 'server' => $host, 'port' => (int) $workspace['proxy_port'], 'username' => $this->secret( $workspace['proxy_username'] ), 'password' => $this->secret( $workspace['proxy_password'] ) );
	}

	public static function viewer_url( $url ) {
		$parts = wp_parse_url( $url );
		$host = strtolower( $parts['host'] ?? '' );
		if ( ( $parts['scheme'] ?? '' ) !== 'https' || isset( $parts['user'] ) || isset( $parts['pass'] ) || ( isset( $parts['port'] ) && 443 !== $parts['port'] ) || ! preg_match( '/(?:^|\.)geelark\.com$/', $host ) ) {
			throw new SWM_GeeLark_Failure( 'GeeLark returned an untrusted remote-view URL.' );
		}
		return $url;
	}

	public function launch( $workspace, array $viewport = array() ) {
		if ( ! $this->available() ) { return new WP_Error( 'zaxms_phone_disabled', 'Android phones are not enabled for your account. Ask the administrator to enable access.', array( 'status' => 403 ) ); }
		return $this->locked( function () use ( $workspace, $viewport ) {
			$s = $this->settings();
			$state = $this->state();
			$key = (string) $workspace['id'];
			$proxy = $this->proxy( $workspace );
			$proxy_hash = hash_hmac( 'sha256', wp_json_encode( $proxy ), wp_salt( 'auth' ) );
			$record = $state[ $key ] ?? null;
			if ( $record && (int) $record['owner'] !== (int) $workspace['user_id'] ) { throw new SWM_GeeLark_Failure( 'This phone belongs to another workspace owner.', 403 ); }
			if ( $record && ! empty( $record['lease'] ) ) {
				if ( $record['proxy_hash'] !== $proxy_hash ) { throw new SWM_GeeLark_Failure( 'Stop this phone before applying a different proxy.', 409 ); }
				if ( $record['expires'] <= time() || empty( $record['url'] ) ) { throw new SWM_GeeLark_Failure( 'This phone is stopping or its launch is unconfirmed. Close its viewer and use Stop before reopening.', 409 ); }
				$result = $this->one_result( $this->call( '/phone/status', array( 'ids' => array( $record['phone'] ) ) ), $record['phone'] );
				if ( 0 !== (int) ( $result['status'] ?? -1 ) ) { throw new SWM_GeeLark_Failure( 'This phone is not running. Use Stop to synchronize its session before reopening.', 409 ); }
				return $this->session_result( $key, $record );
			}
			$running = array_filter( $state, function ( $r ) { return ! empty( $r['lease'] ); } );
			if ( count( $running ) >= $s['max_sessions'] ) { throw new SWM_GeeLark_Failure( 'All Android phone slots are in use right now. Stop a running phone or try again shortly.', 409 ); }
			if ( ! $record ) {
				$record = array( 'owner' => (int) $workspace['user_id'], 'phone' => '', 'phase' => 'creating', 'proxy_hash' => $proxy_hash, 'lease' => '', 'url' => '', 'expires' => 0 );
				$state[ $key ] = $record;
				$this->persist( $state );
				// Persist a local ownership pointer BEFORE any remote resource can be created.
				$updated = $this->db->update_workspace( $workspace['id'], $workspace['user_id'], array( 'provider_profile_id' => 'glp_' . $key ) );
				if ( is_wp_error( $updated ) ) { unset( $state[ $key ] ); $this->persist( $state ); throw new SWM_GeeLark_Failure( 'The phone ownership record could not be saved.', 500 ); }
				$auth = '' !== $proxy['username'] || '' !== $proxy['password'] ? rawurlencode( $proxy['username'] ) . ':' . rawurlencode( $proxy['password'] ) . '@' : '';
				$host = strpos( $proxy['server'], ':' ) !== false ? '[' . $proxy['server'] . ']' : $proxy['server'];
				$remote_name = 'ZaxMS-' . substr( hash( 'sha256', home_url( '/' ) ), 0, 10 ) . '-' . $key;
				$data = $this->call( '/phone/addNew', array( 'mobileType' => $s['android'], 'chargeMode' => 0, 'region' => $s['region'], 'data' => array( array( 'profileName' => $remote_name, 'profileNote' => 'Managed by ZaxMS. Do not reassign this phone between users.', 'proxyInformation' => $workspace['proxy_scheme'] . '://' . $auth . $host . ':' . $proxy['port'] ) ) ) );
				$detail = $data['details'][0] ?? array();
				if ( ! array_key_exists( 'code', $detail ) || 0 !== (int) $detail['code'] || empty( $detail['id'] ) || ! preg_match( '/^[a-zA-Z0-9_-]{1,100}$/', (string) $detail['id'] ) ) {
					// A definite per-item failure created no resource; an incomplete response stays quarantined.
					if ( isset( $detail['code'] ) && 0 !== (int) $detail['code'] ) { unset( $state[ $key ] ); $this->persist( $state ); $this->provider_failure( $detail['code'] ); }
					throw new SWM_GeeLark_Failure( 'Phone creation was not confirmed. Ask the administrator to reconcile it in GeeLark before retrying.' );
				}
				$record['phone'] = (string) $detail['id'];
				$record['phase'] = 'ready';
				$state[ $key ] = $record;
				$this->persist( $state );
			} elseif ( empty( $record['phone'] ) ) {
				throw new SWM_GeeLark_Failure( 'An earlier creation was not confirmed. The administrator must reconcile the phone in GeeLark; no duplicate will be created.', 409 );
			}
			$status = $this->one_result( $this->call( '/phone/status', array( 'ids' => array( $record['phone'] ) ) ), $record['phone'] );
			if ( 2 !== (int) ( $status['status'] ?? -1 ) ) { throw new SWM_GeeLark_Failure( 'This phone is already running, starting, or unavailable in GeeLark. Stop it there before opening it in ZaxMS.', 409 ); }
			$this->call( '/phone/detail/update', array( 'id' => $record['phone'], 'proxyConfig' => $proxy ) );
			$record['proxy_hash'] = $proxy_hash;
			$record['lease'] = 'gls_' . wp_generate_uuid4();
			$record['expires'] = time() + (int) $s['session_minutes'] * 60;
			$record['url'] = '';
			$record['phase'] = 'starting';
			$record['display_width'] = self::display_width( $viewport );
			$state[ $key ] = $record;
			$this->persist( $state );
			$scheduled = wp_schedule_single_event( $record['expires'], self::CRON, array( $record['lease'] ), true );
			if ( is_wp_error( $scheduled ) || ! $scheduled ) { $state[ $key ]['lease'] = ''; $this->persist( $state ); throw new SWM_GeeLark_Failure( 'Automatic shutdown could not be scheduled; the phone was not started.', 500 ); }
			try {
				$ready = $this->one_result( $this->call( '/phone/start', array( 'ids' => array( $record['phone'] ), 'width' => $record['display_width'], 'center' => 1, 'energySavingMode' => 1 ) ), $record['phone'] );
				$url = self::viewer_url( $ready['url'] ?? '' );
				$record['url'] = $this->encrypt( $url );
				$record['phase'] = 'running';
				$state[ $key ] = $record;
				$this->persist( $state );
				return $this->session_result( $key, $record );
			} catch ( SWM_GeeLark_Failure $e ) {
				// Even an interrupted HTTP response may have started billing: retain the lease and attempt shutdown.
				$this->stop_record( $state, $key );
				throw $e;
			}
		} );
	}

	private function session_result( $key, $record ) {
		return array( 'profile_id' => 'glp_' . $key, 'session_id' => $record['lease'], 'session_url' => self::viewer_url( $this->secret( $record['url'] ) ), 'expires_at' => gmdate( 'c', $record['expires'] ) );
	}

	private function stop_record( &$state, $key ) {
		$r = $state[ $key ];
		try {
			$status = $this->one_result( $this->call( '/phone/status', array( 'ids' => array( $r['phone'] ) ) ), $r['phone'] );
			if ( 2 !== (int) ( $status['status'] ?? -1 ) ) {
				$data = $this->call( '/phone/stop', array( 'ids' => array( $r['phone'] ) ) );
				if ( (int) ( $data['successAmount'] ?? 0 ) !== 1 || (int) ( $data['failAmount'] ?? 0 ) !== 0 ) {
					$this->provider_failure( $data['failDetails'][0]['code'] ?? -1 );
				}
				$confirmed = $this->one_result( $this->call( '/phone/status', array( 'ids' => array( $r['phone'] ) ) ), $r['phone'] );
				if ( 2 !== (int) ( $confirmed['status'] ?? -1 ) ) { throw new SWM_GeeLark_Failure( 'Shutdown is requested but not yet confirmed. Close the viewer and select Stop again shortly.', 409 ); }
			}
			if ( ! $this->db->finish_provider_session( $r['lease'], (int) $r['owner'] ) ) { throw new SWM_GeeLark_Failure( 'Phone shutdown is confirmed but its usage record could not be saved. Select Stop again to finish synchronizing.', 500 ); }
			$state[ $key ]['lease'] = '';
			$state[ $key ]['url'] = '';
			$state[ $key ]['expires'] = 0;
			$state[ $key ]['phase'] = 'ready';
			$this->persist( $state );
			wp_clear_scheduled_hook( self::CRON, array( $r['lease'] ) );
			return true;
		} catch ( SWM_GeeLark_Failure $e ) {
			wp_schedule_single_event( time() + 60, self::CRON, array( $r['lease'] ) );
			throw $e;
		}
	}

	public function stop( $lease ) {
		return $this->locked( function () use ( $lease ) {
			$state = $this->state();
			foreach ( $state as $key => $r ) { if ( ! empty( $r['lease'] ) && $r['lease'] === $lease ) { return $this->stop_record( $state, $key ); } }
			return true;
		} );
	}

	public function stop_workspace( $request ) {
		$workspace = $this->db->get_workspace( (int) $request['id'], get_current_user_id() );
		if ( ! $workspace || 'android' !== $workspace['device_type'] ) { return new WP_Error( 'zaxms_phone_not_found', 'Phone not found.', array( 'status' => 404 ) ); }
		$r = $this->state()[ (string) $workspace['id'] ] ?? null;
		if ( ! $r || empty( $r['lease'] ) ) { return array( 'stopped' => true ); }
		$result = $this->stop( $r['lease'] );
		return is_wp_error( $result ) ? $result : array( 'stopped' => true );
	}

	public function expire( $lease ) {
		$result = $this->stop( $lease );
		if ( is_wp_error( $result ) && ! wp_next_scheduled( self::CRON, array( $lease ) ) ) { wp_schedule_single_event( time() + 60, self::CRON, array( $lease ) ); }
	}

	public function delete_profile( $profile ) {
		return $this->locked( function () use ( $profile ) {
			$key = substr( $profile, 4 );
			$state = $this->state();
			if ( ! isset( $state[ $key ] ) ) { return true; }
			$r = $state[ $key ];
			if ( ! empty( $r['lease'] ) || empty( $r['phone'] ) ) { throw new SWM_GeeLark_Failure( 'Stop the phone and resolve any unconfirmed operation before deleting it.', 409 ); }
			$status = $this->one_result( $this->call( '/phone/status', array( 'ids' => array( $r['phone'] ) ) ), $r['phone'] );
			if ( 2 !== (int) ( $status['status'] ?? -1 ) ) { throw new SWM_GeeLark_Failure( 'Shut down the phone in GeeLark before deleting it.', 409 ); }
			$data = $this->call( '/phone/delete', array( 'ids' => array( $r['phone'] ) ) );
			if ( (int) ( $data['successAmount'] ?? 0 ) !== 1 || (int) ( $data['failAmount'] ?? 0 ) !== 0 ) { $this->provider_failure( $data['failDetails'][0]['code'] ?? -1 ); }
			unset( $state[ $key ] );
			$this->persist( $state );
			return true;
		} );
	}
}