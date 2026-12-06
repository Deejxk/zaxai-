<?php
/**
 * Proxy pool backed by the administrator's Proxy-Seller account (API v2).
 *
 * The API key never leaves the server. Members only see an opaque pool id plus
 * country / type / expiry; the real login and password are copied server-side
 * into the device (encrypted) when the device is saved. A proxy can belong to
 * one device at a time.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SWM_ProxySeller {
	const OPTION = 'zaxms_proxyseller';
	const CACHE  = 'zaxms_ps_cache';
	const BASE   = 'https://proxy-seller.com/personal/api/v2/';
	const TYPES  = array( 'ipv4', 'ipv6', 'mobile', 'isp', 'mix', 'mix_isp', 'resident' );

	private $crypto;

	public function __construct() {
		$this->crypto = new SWM_Crypto();
	}

	public static function boot() {
		$self = new self();
		add_action( 'rest_api_init', array( $self, 'routes' ) );
	}

	public static function type_labels() {
		return array(
			'ipv4'     => __( 'Datacenter IPv4', 'zaxmultispace' ),
			'ipv6'     => __( 'Datacenter IPv6', 'zaxmultispace' ),
			'mobile'   => __( 'Mobile 4G/5G', 'zaxmultispace' ),
			'isp'      => __( 'Static residential (ISP)', 'zaxmultispace' ),
			'mix'      => __( 'Mixed IPv4', 'zaxmultispace' ),
			'mix_isp'  => __( 'Mixed ISP', 'zaxmultispace' ),
			'resident' => __( 'Residential', 'zaxmultispace' ),
		);
	}

	public function settings() {
		return wp_parse_args( get_option( self::OPTION, array() ), array(
			'key'             => '',
			'enabled'         => false,
			'members_enabled' => true,
			'types'           => array( 'ipv4', 'ipv6', 'mobile', 'isp', 'mix', 'mix_isp' ),
			'verified_at'     => '',
			'balance'         => null,
		) );
	}

	/** Can the current user pick proxies from the pool? */
	public function available() {
		$s = $this->settings();
		return ! empty( $s['key'] ) && ! empty( $s['enabled'] ) && is_user_logged_in() && ( current_user_can( 'manage_options' ) || ! empty( $s['members_enabled'] ) );
	}

	public function admin() { return current_user_can( 'manage_options' ); }

	public function routes() {
		register_rest_route( SWM_REST::NAMESPACE, '/proxy-pool', array(
			'methods' => 'GET', 'callback' => array( $this, 'member_list' ), 'permission_callback' => function () { return is_user_logged_in(); },
		) );
		register_rest_route( SWM_REST::NAMESPACE, '/admin/proxyseller', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'public_settings' ), 'permission_callback' => array( $this, 'admin' ) ),
			array( 'methods' => 'PUT', 'callback' => array( $this, 'save_settings' ), 'permission_callback' => array( $this, 'admin' ) ),
		) );
		register_rest_route( SWM_REST::NAMESPACE, '/admin/proxyseller/test', array(
			'methods' => 'POST', 'callback' => array( $this, 'test_connection' ), 'permission_callback' => array( $this, 'admin' ),
		) );
		register_rest_route( SWM_REST::NAMESPACE, '/admin/proxyseller/proxies', array(
			'methods' => 'GET', 'callback' => array( $this, 'admin_list' ), 'permission_callback' => array( $this, 'admin' ),
		) );
	}

	/* ------------------------------------------------------------------ admin */

	public function public_settings() {
		$s = $this->settings();
		return array(
			'key_set'         => ! empty( $s['key'] ),
			'enabled'         => ! empty( $s['enabled'] ),
			'members_enabled' => ! empty( $s['members_enabled'] ),
			'types'           => array_values( (array) $s['types'] ),
			'type_labels'     => self::type_labels(),
			'verified_at'     => (string) $s['verified_at'],
			'balance'         => $s['balance'],
		);
	}

	public function save_settings( WP_REST_Request $request ) {
		$in  = (array) $request->get_json_params();
		$s   = $this->settings();
		$key = isset( $in['key'] ) ? trim( (string) $in['key'] ) : '';

		if ( ! empty( $in['clear_key'] ) ) {
			$s['key'] = ''; $s['enabled'] = false; $s['verified_at'] = ''; $s['balance'] = null;
			delete_transient( self::CACHE );
		} elseif ( '' !== $key ) {
			if ( ! preg_match( '/^[A-Za-z0-9_-]{8,128}$/', $key ) ) {
				return new WP_Error( 'zaxms_ps_key', __( 'That does not look like a Proxy-Seller API key. Copy it again from your Proxy-Seller account → API.', 'zaxmultispace' ), array( 'status' => 400 ) );
			}
			$balance = $this->call( 'balance/get', array(), $key );
			if ( is_wp_error( $balance ) ) { return $balance; }
			$enc = $this->crypto->encrypt( $key );
			if ( is_wp_error( $enc ) ) { return $enc; }
			$s['key']         = $enc;
			$s['verified_at'] = gmdate( 'c' );
			$s['balance']     = isset( $balance['summ'] ) ? (float) $balance['summ'] : null;
			delete_transient( self::CACHE );
		}

		$types = array_values( array_intersect( self::TYPES, array_map( 'sanitize_key', (array) ( $in['types'] ?? $s['types'] ) ) ) );
		$s['types']           = $types ? $types : array( 'ipv4' );
		$s['enabled']         = ! empty( $in['enabled'] ) && ! empty( $s['key'] );
		$s['members_enabled'] = ! empty( $in['members_enabled'] );
		if ( ! empty( $in['enabled'] ) && empty( $s['key'] ) ) {
			return new WP_Error( 'zaxms_ps_nokey', __( 'Paste and verify your Proxy-Seller API key before turning on the proxy pool.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		update_option( self::OPTION, $s, false );
		delete_transient( self::CACHE );
		return $this->public_settings();
	}

	public function test_connection() {
		$balance = $this->call( 'balance/get' );
		if ( is_wp_error( $balance ) ) { return $balance; }
		$s = $this->settings();
		$s['balance'] = isset( $balance['summ'] ) ? (float) $balance['summ'] : null;
		update_option( self::OPTION, $s, false );
		$list = $this->proxies( true );
		$count = is_wp_error( $list ) ? 0 : count( array_filter( $list, function ( $p ) { return $p['active']; } ) );
		return array(
			'connected' => true,
			'balance'   => $s['balance'],
			'proxies'   => $count,
			'message'   => sprintf( __( 'Proxy-Seller connected. %d active proxies found. Nothing was purchased or changed.', 'zaxmultispace' ), $count ),
		);
	}

	public function admin_list() {
		$list = $this->proxies( true );
		if ( is_wp_error( $list ) ) { return $list; }
		$used = $this->usage();
		$out  = array();
		foreach ( $list as $p ) {
			$u = $this->used_by( $p, $used );
			$out[] = array(
				'type'     => $p['type'],
				'label'    => self::type_labels()[ $p['type'] ] ?? $p['type'],
				'ip'       => $p['ip'],
				'ports'    => trim( ( $p['port_http'] ? 'HTTP ' . $p['port_http'] : '' ) . ( $p['port_socks'] ? ' · SOCKS5 ' . $p['port_socks'] : '' ), ' ·' ),
				'country'  => $p['country'],
				'expires'  => $p['date_end'],
				'active'   => $p['active'],
				'member'   => $u ? $this->member_name( (int) $u['user_id'] ) : '',
				'device'   => $u ? (int) $u['id'] : 0,
			);
		}
		return array( 'items' => $out, 'total' => count( $out ) );
	}

	private function member_name( $user_id ) {
		$u = get_userdata( $user_id );
		return $u ? $u->display_name : '#' . $user_id;
	}

	/* ------------------------------------------------------------------ members */

	public function member_list() {
		if ( ! $this->available() ) {
			return new WP_Error( 'zaxms_pool_off', __( 'Ready-made proxies are not available on your account yet.', 'zaxmultispace' ), array( 'status' => 403 ) );
		}
		$list = $this->proxies();
		if ( is_wp_error( $list ) ) { return $this->member_error( $list ); }
		$s       = $this->settings();
		$used    = $this->usage();
		$user_id = get_current_user_id();
		$labels  = self::type_labels();
		$items   = array();
		foreach ( $list as $p ) {
			if ( ! $p['active'] || ! in_array( $p['type'], (array) $s['types'], true ) ) { continue; }
			$u    = $this->used_by( $p, $used );
			$mine = $u && (int) $u['user_id'] === $user_id ? (int) $u['id'] : 0;
			if ( $u && ! $mine ) { continue; } // Taken by another member: never revealed.
			$items[] = array(
				'id'        => $p['token'],
				'type'      => $p['type'],
				'label'     => $labels[ $p['type'] ] ?? $p['type'],
				'country'   => $p['country'],
				'code'      => $p['country_alpha3'],
				'ip'        => $p['ip'],
				'http'      => (bool) $p['port_http'],
				'socks5'    => (bool) $p['port_socks'],
				'expires'   => $p['date_end'],
				'device_id' => $mine,
			);
		}
		usort( $items, function ( $a, $b ) { return ( $b['device_id'] <=> $a['device_id'] ) ?: strcmp( $a['country'], $b['country'] ); } );
		return array( 'items' => $items );
	}

	/**
	 * Resolve a pool id into proxy fields for a device. Credentials are returned
	 * in plain text for the caller to encrypt; never send them to the browser.
	 */
	public function resolve( $token, $scheme, $workspace_id = 0 ) {
		if ( ! $this->available() ) {
			return new WP_Error( 'zaxms_pool_off', __( 'Ready-made proxies are not available on your account yet.', 'zaxmultispace' ), array( 'status' => 403 ) );
		}
		$found = null;
		foreach ( array( false, true ) as $fresh ) {
			$list = $this->proxies( $fresh );
			if ( is_wp_error( $list ) ) { return $this->member_error( $list ); }
			foreach ( $list as $p ) { if ( hash_equals( $p['token'], (string) $token ) ) { $found = $p; break 2; } }
		}
		if ( ! $found || ! $found['active'] || ! in_array( $found['type'], (array) $this->settings()['types'], true ) ) {
			return new WP_Error( 'zaxms_pool_gone', __( 'That proxy is no longer available. Pick another one from the list.', 'zaxmultispace' ), array( 'status' => 409 ) );
		}
		$u = $this->used_by( $found, $this->usage() );
		if ( $u && (int) $u['id'] !== (int) $workspace_id ) {
			return new WP_Error( 'zaxms_pool_taken', __( 'Someone just took that proxy. Pick another one from the list.', 'zaxmultispace' ), array( 'status' => 409 ) );
		}
		if ( 'socks5' === $scheme && $found['port_socks'] ) {
			$port = $found['port_socks'];
		} elseif ( $found['port_http'] ) {
			$port = $found['port_http']; $scheme = 'http';
		} else {
			$port = $found['port_socks']; $scheme = 'socks5';
		}
		return array(
			'proxy_scheme'   => $scheme,
			'proxy_host'     => strtolower( $found['ip'] ),
			'proxy_port'     => (int) $port,
			'proxy_username' => $found['login'],
			'proxy_password' => $found['password'],
		);
	}

	/** Serialize pool assignments so two members cannot grab the same proxy at once. */
	public static function lock() {
		global $wpdb;
		return (bool) $wpdb->get_var( "SELECT GET_LOCK('zaxms_proxy_pool', 8)" );
	}

	public static function unlock() {
		global $wpdb;
		$wpdb->get_var( "SELECT RELEASE_LOCK('zaxms_proxy_pool')" );
	}

	private function member_error( WP_Error $e ) {
		if ( current_user_can( 'manage_options' ) ) { return $e; }
		return new WP_Error( 'zaxms_pool_error', __( 'The proxy list could not be loaded right now. Try again in a minute or contact support.', 'zaxmultispace' ), array( 'status' => 502 ) );
	}

	/* ------------------------------------------------------------------ data */

	/** host:port → workspace row, for every device that has a proxy. */
	private function usage() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT id, user_id, proxy_host, proxy_port FROM ' . $wpdb->prefix . "swm_workspaces WHERE proxy_host <> ''", ARRAY_A );
		$map  = array();
		foreach ( (array) $rows as $r ) { $map[ strtolower( $r['proxy_host'] ) . ':' . (int) $r['proxy_port'] ] = $r; }
		return $map;
	}

	private function used_by( array $p, array $used ) {
		$ip = strtolower( $p['ip'] );
		foreach ( array( $p['port_http'], $p['port_socks'] ) as $port ) {
			if ( $port && isset( $used[ $ip . ':' . $port ] ) ) { return $used[ $ip . ':' . $port ]; }
		}
		return null;
	}

	/** Normalized list of all proxies on the account (cached 2 minutes, encrypted at rest). */
	public function proxies( $fresh = false ) {
		if ( ! $fresh ) {
			$cached = get_transient( self::CACHE );
			if ( $cached ) {
				$plain = $this->crypto->decrypt( $cached );
				$list  = is_wp_error( $plain ) ? null : json_decode( $plain, true );
				if ( is_array( $list ) ) { return $list; }
			}
		}
		$data = $this->call( 'proxy/list' );
		if ( is_wp_error( $data ) ) { return $data; }
		$list = array();
		foreach ( self::TYPES as $type ) {
			foreach ( (array) ( $data[ $type ] ?? array() ) as $item ) {
				$n = $this->normalize( $type, (array) $item );
				if ( $n ) { $list[] = $n; }
			}
		}
		$enc = $this->crypto->encrypt( wp_json_encode( $list ) );
		if ( ! is_wp_error( $enc ) && '' !== $enc ) { set_transient( self::CACHE, $enc, 2 * MINUTE_IN_SECONDS ); }
		return $list;
	}

	private function normalize( $type, array $i ) {
		$ip = trim( (string) ( $i['ip_only'] ?? $i['ip'] ?? '' ) );
		if ( false !== strpos( $ip, ':' ) && ! filter_var( $ip, FILTER_VALIDATE_IP ) ) { $ip = strtok( $ip, ':' ); }
		$http  = absint( $i['port_http'] ?? 0 );
		$socks = absint( $i['port_socks'] ?? 0 );
		if ( '' === $ip || ( ! $http && ! $socks ) ) { return null; }
		$id     = (string) ( $i['id'] ?? $ip . ':' . $http );
		$status = strtoupper( (string) ( $i['status_type'] ?? $i['status'] ?? 'ACTIVE' ) );
		$end    = (string) ( $i['date_end'] ?? '' );
		$ends   = $end ? DateTime::createFromFormat( 'd.m.Y H:i:s', $end . ' 23:59:59', new DateTimeZone( 'UTC' ) ) : false;
		return array(
			'token'          => substr( hash_hmac( 'sha256', $type . '|' . $id, wp_salt( 'auth' ) ), 0, 24 ),
			'type'           => $type,
			'ip'             => $ip,
			'port_http'      => $http,
			'port_socks'     => $socks,
			'login'          => (string) ( $i['login'] ?? '' ),
			'password'       => (string) ( $i['password'] ?? '' ),
			'country'        => sanitize_text_field( (string) ( $i['country'] ?? '' ) ),
			'country_alpha3' => strtoupper( sanitize_key( (string) ( $i['country_alpha3'] ?? '' ) ) ),
			'date_end'       => $end,
			'active'         => 'ACTIVE' === $status && ( ! $ends || $ends->getTimestamp() > time() ),
		);
	}

	private function key() {
		$enc = $this->settings()['key'];
		if ( empty( $enc ) ) { return new WP_Error( 'zaxms_ps_nokey', __( 'No Proxy-Seller API key is saved.', 'zaxmultispace' ), array( 'status' => 400 ) ); }
		$key = $this->crypto->decrypt( $enc );
		return is_wp_error( $key ) ? new WP_Error( 'zaxms_ps_decrypt', __( 'The saved Proxy-Seller key cannot be decrypted. Paste it again.', 'zaxmultispace' ), array( 'status' => 500 ) ) : $key;
	}

	/** GET a v2 endpoint and return its "data" payload. */
	private function call( $path, array $query = array(), $key = null ) {
		if ( null === $key ) {
			$key = $this->key();
			if ( is_wp_error( $key ) ) { return $key; }
		}
		$url = self::BASE . rawurlencode( $key ) . '/' . ltrim( $path, '/' );
		if ( $query ) { $url = add_query_arg( $query, $url ); }
		$res = wp_remote_get( $url, array( 'timeout' => 20, 'redirection' => 0, 'headers' => array( 'Accept' => 'application/json' ), 'user-agent' => 'ZaxMS/' . SWM_VERSION ) );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'zaxms_ps_network', __( 'Could not reach Proxy-Seller. Check your server can make outgoing HTTPS requests.', 'zaxmultispace' ), array( 'status' => 502 ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		if ( is_array( $body ) && 'success' === ( $body['status'] ?? '' ) ) {
			return (array) ( $body['data'] ?? array() );
		}
		$msg = '';
		if ( is_array( $body ) && ! empty( $body['errors'][0]['message'] ) ) { $msg = (string) $body['errors'][0]['message']; }
		$msg = str_replace( $key, '•••', $msg );
		$map = array(
			'Error api key'         => __( 'Proxy-Seller rejected the API key. Copy it again from your Proxy-Seller account → API.', 'zaxmultispace' ),
			'IP not allowed'        => __( 'Proxy-Seller blocked this server’s IP. In Proxy-Seller → API, add your website server IP to the allowed list or remove the IP restriction.', 'zaxmultispace' ),
			'Request limit reached' => __( 'Proxy-Seller rate limit reached. Wait a minute and try again.', 'zaxmultispace' ),
		);
		$text = $map[ $msg ] ?? ( $msg ? sprintf( __( 'Proxy-Seller error: %s', 'zaxmultispace' ), sanitize_text_field( $msg ) ) : sprintf( __( 'Proxy-Seller returned an unexpected response (HTTP %d).', 'zaxmultispace' ), $code ) );
		return new WP_Error( 'zaxms_ps_api', $text, array( 'status' => 502 ) );
	}
}
