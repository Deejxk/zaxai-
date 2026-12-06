<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SWM_REST {
	const NAMESPACE = 'zaxms/v1';

	private $db;
	private $provider;
	private $crypto;

	private $platforms = array( 'facebook', 'instagram', 'tiktok', 'x', 'linkedin', 'youtube', 'pinterest', 'reddit', 'other' );

	public function __construct( SWM_DB $db, SWM_Provider $provider, SWM_Crypto $crypto ) {
		$this->db       = $db;
		$this->provider = $provider;
		$this->crypto   = $crypto;
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/workspaces',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_workspaces' ),
					'permission_callback' => array( $this, 'logged_in' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_workspace' ),
					'permission_callback' => array( $this, 'logged_in' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/workspaces/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_workspace' ),
					'permission_callback' => array( $this, 'logged_in' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_workspace' ),
					'permission_callback' => array( $this, 'logged_in' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/workspaces/(?P<id>\d+)/launch',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'launch_workspace' ),
				'permission_callback' => array( $this, 'logged_in' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/sessions',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_sessions' ),
				'permission_callback' => array( $this, 'logged_in' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/sessions/(?P<id>\d+)/stop',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'stop_session' ),
				'permission_callback' => array( $this, 'logged_in' ),
			)
		);
	}

	public function list_sessions() {
		$sessions = array_map(
			function ( $session ) {
				// Keep a phone's Stop action visible until shutdown is confirmed, even after its target expiry.
				$is_expired = 'android' !== $session['device_type'] && ! empty( $session['expires_at'] ) && strtotime( $session['expires_at'] . ' UTC' ) < time();
				return array(
					'id'             => (int) $session['id'],
					'workspace_id'   => (int) $session['workspace_id'],
					'workspace_name' => $session['workspace_name'],
					'platform'       => $session['platform'],
					'device_type'    => $session['device_type'],
					'status'         => $is_expired ? 'expired' : $session['status'],
					'created_at'     => mysql_to_rfc3339( $session['created_at'] ),
					'expires_at'     => $session['expires_at'] ? mysql_to_rfc3339( $session['expires_at'] ) : '',
				);
			},
			$this->db->get_user_sessions( get_current_user_id() )
		);

		return rest_ensure_response( array( 'items' => $sessions ) );
	}

	public function logged_in() {
		return is_user_logged_in();
	}

	public function list_workspaces() {
		$items = array_map( array( $this, 'public_workspace' ), $this->db->get_workspaces( get_current_user_id() ) );
		return rest_ensure_response( array( 'items' => $items ) );
	}

	public function create_workspace( WP_REST_Request $request ) {
		$user_id  = get_current_user_id();
		$settings = $this->provider->settings();
		if ( $this->db->count_workspaces( $user_id ) >= (int) $settings['max_workspaces'] ) {
			return new WP_Error( 'swm_limit_reached', __( 'You have reached the workspace limit for this site.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}

		$input  = (array) $request->get_json_params();
		$locked = ! empty( $input['pool_proxy'] ) && SWM_ProxySeller::lock();
		$data   = $this->prepare_workspace_data( $input );
		if ( is_wp_error( $data ) ) {
			if ( $locked ) { SWM_ProxySeller::unlock(); }
			return $data;
		}
		$data['user_id'] = $user_id;

		$id = $this->db->insert_workspace( $data );
		if ( $locked ) { SWM_ProxySeller::unlock(); }
		if ( is_wp_error( $id ) ) {
			return $id;
		}

		return new WP_REST_Response( $this->public_workspace( $this->db->get_workspace( $id, $user_id ) ), 201 );
	}

	public function update_workspace( WP_REST_Request $request ) {
		$user_id   = get_current_user_id();
		$id        = (int) $request['id'];
		$workspace = $this->db->get_workspace( $id, $user_id );
		if ( ! $workspace ) {
			return new WP_Error( 'swm_not_found', __( 'Workspace not found.', 'zaxmultispace' ), array( 'status' => 404 ) );
		}

		$input  = (array) $request->get_json_params();
		$locked = ! empty( $input['pool_proxy'] ) && SWM_ProxySeller::lock();
		$data   = $this->prepare_workspace_data( $input, $workspace );
		if ( is_wp_error( $data ) ) {
			if ( $locked ) { SWM_ProxySeller::unlock(); }
			return $data;
		}

		$result = $this->db->update_workspace( $id, $user_id, $data );
		if ( $locked ) { SWM_ProxySeller::unlock(); }
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $this->public_workspace( $this->db->get_workspace( $id, $user_id ) ) );
	}

	public function delete_workspace( WP_REST_Request $request ) {
		$user_id   = get_current_user_id();
		$id        = (int) $request['id'];
		$workspace = $this->db->get_workspace( $id, $user_id );
		if ( ! $workspace ) {
			return new WP_Error( 'swm_not_found', __( 'Workspace not found.', 'zaxmultispace' ), array( 'status' => 404 ) );
		}

		$warning = '';
		if ( ! empty( $workspace['provider_profile_id'] ) ) {
			$cleanup = $this->provider->delete_profile( $workspace['provider_profile_id'] );
			if ( is_wp_error( $cleanup ) ) {
				if ( 'android' === $workspace['device_type'] ) { return $cleanup; }
				$warning = __( 'The local workspace was deleted, but the browser provider could not confirm remote-profile deletion.', 'zaxmultispace' );
			}
		}

		if ( ! $this->db->delete_workspace( $id, $user_id ) ) {
			return new WP_Error( 'swm_delete_failed', __( 'The workspace could not be deleted.', 'zaxmultispace' ), array( 'status' => 500 ) );
		}

		return rest_ensure_response( array( 'deleted' => true, 'warning' => $warning ) );
	}

	public function launch_workspace( WP_REST_Request $request ) {
		$user_id = get_current_user_id();
		$lock    = 'swm_launch_' . $user_id;
		if ( get_transient( $lock ) ) {
			return new WP_Error( 'swm_launch_rate_limited', __( 'Please wait a few seconds before launching another workspace.', 'zaxmultispace' ), array( 'status' => 429 ) );
		}
		set_transient( $lock, 1, 4 );

		$id        = (int) $request['id'];
		$workspace = $this->db->get_workspace( $id, $user_id );
		if ( ! $workspace ) {
			return new WP_Error( 'swm_not_found', __( 'Workspace not found.', 'zaxmultispace' ), array( 'status' => 404 ) );
		}

		if ( 'android' === $workspace['device_type'] && true !== $request->get_param( 'confirm_charges' ) ) {
			return new WP_Error( 'zaxms_phone_confirmation', 'Confirm the cloud phone usage charges before opening this Android phone.', array( 'status' => 400 ) );
		}
		$viewport = $request->get_param( 'viewport' );
		$session = $this->provider->launch( $workspace, is_array( $viewport ) ? $viewport : array() );
		if ( is_wp_error( $session ) ) {
			return $session;
		}

		if ( ! empty( $session['profile_id'] ) && $session['profile_id'] !== $workspace['provider_profile_id'] ) {
			$this->db->update_workspace( $id, $user_id, array( 'provider_profile_id' => $session['profile_id'] ) );
		}

		$expires_at = null;
		if ( ! empty( $session['expires_at'] ) ) {
			$timestamp = strtotime( $session['expires_at'] );
			if ( false !== $timestamp ) {
				$expires_at = gmdate( 'Y-m-d H:i:s', $timestamp );
			}
		}

		$local_id = $this->db->insert_session(
			array(
				'workspace_id'        => $id,
				'user_id'             => $user_id,
				'provider_session_id' => $session['session_id'],
				'status'              => 'active',
				'expires_at'          => $expires_at,
			)
		);
		if ( is_wp_error( $local_id ) ) {
			$this->provider->stop( $session['session_id'] );
			return $local_id;
		}
		$record = $this->db->get_session( $local_id, $user_id );

		return rest_ensure_response(
			array(
					'local_session_id' => $local_id,
					'created_at'       => $record ? mysql_to_rfc3339( $record['created_at'] ) : '',
				'session_url'      => $session['session_url'],
				'expires_at'       => $session['expires_at'],
			)
		);
	}

	public function stop_session( WP_REST_Request $request ) {
		$user_id = get_current_user_id();
		$id      = (int) $request['id'];
		$session = $this->db->get_session( $id, $user_id );
		if ( ! $session ) {
			return new WP_Error( 'swm_session_not_found', __( 'Session not found.', 'zaxmultispace' ), array( 'status' => 404 ) );
		}

		if ( 'stopped' !== $session['status'] ) {
			$result = $this->provider->stop( $session['provider_session_id'] );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			if ( ! $this->db->stop_session( $id, $user_id ) ) { return new WP_Error( 'zaxms_stop_record_failed', 'The device stopped but its usage record could not be saved. Please retry Stop.', array( 'status' => 500 ) ); }
		}

		return rest_ensure_response( array( 'stopped' => true ) );
	}

	private function prepare_workspace_data( array $input, $existing = null ) {
		$name          = sanitize_text_field( isset( $input['workspace_name'] ) ? $input['workspace_name'] : ( $existing ? $existing['workspace_name'] : '' ) );
		$platform      = sanitize_key( isset( $input['platform'] ) ? $input['platform'] : ( $existing ? $existing['platform'] : '' ) );
		$account_label = sanitize_text_field( isset( $input['account_label'] ) ? $input['account_label'] : ( $existing ? $existing['account_label'] : '' ) );
		$device_type   = sanitize_key( isset( $input['device_type'] ) ? $input['device_type'] : ( $existing ? $existing['device_type'] : 'desktop' ) );

		if ( '' === $name || strlen( $name ) > 120 ) {
			return new WP_Error( 'swm_invalid_name', __( 'Enter a workspace name of 120 characters or fewer.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		if ( ! in_array( $platform, $this->platforms, true ) ) {
			return new WP_Error( 'swm_invalid_platform', __( 'Choose a supported platform.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		if ( ! in_array( $device_type, array( 'desktop', 'mobile', 'tablet', 'android' ), true ) ) {
			return new WP_Error( 'swm_invalid_device', __( 'Choose a valid device view.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		if ( $existing && ( 'android' === $existing['device_type'] ) !== ( 'android' === $device_type ) ) {
			return new WP_Error( 'zaxms_device_immutable', 'Create a new device to switch between a browser and an Android phone. Existing device data will not be converted.', array( 'status' => 400 ) );
		}
		if ( 'android' === $device_type && ! ( new SWM_GeeLark() )->available() ) {
			return new WP_Error( 'zaxms_phone_unavailable', 'Android phones are not enabled for your account yet. Ask the administrator to turn on phone access.', array( 'status' => 403 ) );
		}

		if ( ! empty( $input['pool_proxy'] ) ) {
			$pool = ( new SWM_ProxySeller() )->resolve( sanitize_key( (string) $input['pool_proxy'] ), sanitize_key( (string) ( $input['proxy_scheme'] ?? 'http' ) ), $existing ? (int) $existing['id'] : 0 );
			if ( is_wp_error( $pool ) ) {
				return $pool;
			}
			$input = array_merge( $input, $pool, array( 'clear_proxy_credentials' => '' === $pool['proxy_username'] ) );
		}

		$scheme = sanitize_key( isset( $input['proxy_scheme'] ) ? $input['proxy_scheme'] : ( $existing ? $existing['proxy_scheme'] : '' ) );
		$host   = strtolower( trim( isset( $input['proxy_host'] ) ? (string) $input['proxy_host'] : ( $existing ? $existing['proxy_host'] : '' ) ) );
		$port   = isset( $input['proxy_port'] ) ? absint( $input['proxy_port'] ) : ( $existing ? (int) $existing['proxy_port'] : 0 );

		$data = array(
			'workspace_name' => $name,
			'platform'       => $platform,
			'account_label'  => substr( $account_label, 0, 190 ),
			'device_type'    => $device_type,
		);

		if ( '' === $host ) {
			if ( 'android' === $device_type ) { return new WP_Error( 'zaxms_phone_proxy_required', 'An Android phone needs its own proxy. Enable the proxy fields and enter your provider details.', array( 'status' => 400 ) ); }
			$data['proxy_scheme']   = '';
			$data['proxy_host']     = '';
			$data['proxy_port']     = 0;
			$data['proxy_username'] = '';
			$data['proxy_password'] = '';
			return $data;
		}

		if ( ! in_array( $scheme, array( 'http', 'https', 'socks5' ), true ) ) {
			return new WP_Error( 'swm_invalid_proxy_scheme', __( 'Choose HTTP, HTTPS, or SOCKS5 for the proxy type.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		if ( ! $this->valid_proxy_host( $host ) ) {
			return new WP_Error( 'swm_invalid_proxy_host', __( 'Enter a proxy hostname or IP address without a URL path.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		if ( $port < 1 || $port > 65535 ) {
			return new WP_Error( 'swm_invalid_proxy_port', __( 'Enter a proxy port from 1 to 65535.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}

		$data['proxy_scheme'] = $scheme;
		$data['proxy_host']   = $host;
		$data['proxy_port']   = $port;

		$endpoint_changed = $existing && (
			$existing['proxy_scheme'] !== $scheme ||
			$existing['proxy_host'] !== $host ||
			(int) $existing['proxy_port'] !== $port
		);
		$clear_credentials = ! empty( $input['clear_proxy_credentials'] );

		foreach ( array( 'username', 'password' ) as $credential ) {
			$input_key = 'proxy_' . $credential;
			if ( isset( $input[ $input_key ] ) && '' !== (string) $input[ $input_key ] ) {
				$encrypted = $this->crypto->encrypt( (string) $input[ $input_key ] );
				if ( is_wp_error( $encrypted ) ) {
					return $encrypted;
				}
				$data[ $input_key ] = $encrypted;
			} elseif ( $clear_credentials || $endpoint_changed || ! $existing ) {
				$data[ $input_key ] = '';
			} else {
				$data[ $input_key ] = $existing[ $input_key ];
			}
		}

		return $data;
	}

	private function valid_proxy_host( $host ) {
		$unwrapped = trim( $host, '[]' );
		if ( filter_var( $unwrapped, FILTER_VALIDATE_IP ) ) {
			return true;
		}

		return (bool) preg_match( '/^(?=.{1,253}$)(?!-)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/i', $host );
	}

	private function public_workspace( array $workspace ) {
		return array(
			'id'                 => (int) $workspace['id'],
			'workspace_name'     => $workspace['workspace_name'],
			'platform'           => $workspace['platform'],
			'account_label'      => $workspace['account_label'],
			'device_type'        => $workspace['device_type'],
			'proxy_scheme'       => $workspace['proxy_scheme'],
			'proxy_host'         => $workspace['proxy_host'],
			'proxy_port'         => (int) $workspace['proxy_port'],
			'proxy_username_set' => ! empty( $workspace['proxy_username'] ),
			'proxy_password_set' => ! empty( $workspace['proxy_password'] ),
			'profile_ready'      => ! empty( $workspace['provider_profile_id'] ),
			'created_at'         => mysql_to_rfc3339( $workspace['created_at'] ),
			'updated_at'         => mysql_to_rfc3339( $workspace['updated_at'] ),
		);
	}
}