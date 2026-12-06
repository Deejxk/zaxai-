<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SWM_Provider {
	const OPTION = 'swm_settings';

	private $crypto;

	public function __construct( SWM_Crypto $crypto ) {
		$this->crypto = $crypto;
	}

	public function settings() {
		$defaults = array(
			'backend_url'       => '',
			'api_token'         => '',
			'request_timeout'   => 20,
			'max_workspaces'    => 10,
			'session_ttl'       => 3600,
			'allow_registration' => 1,
		);

		return wp_parse_args( get_option( self::OPTION, array() ), $defaults );
	}

	public function registration_is_enabled() {
		$settings = $this->settings();
		return ! empty( $settings['allow_registration'] );
	}

	public function is_configured() {
		$settings = $this->settings();
		return '' !== $settings['backend_url'] && '' !== $settings['api_token'];
	}

	public function launch( array $workspace, array $viewport = array() ) {
		if ( 'android' === $workspace['device_type'] ) {
			return ( new SWM_GeeLark() )->launch( $workspace, $viewport );
		}
		$settings = $this->settings();
		if ( ! $this->is_configured() ) {
			return new WP_Error( 'swm_not_configured', __( 'The remote-browser backend has not been configured by the site administrator.', 'zaxmultispace' ), array( 'status' => 503 ) );
		}

		$token = $this->crypto->decrypt( $settings['api_token'] );
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$proxy = null;
		if ( ! empty( $workspace['proxy_host'] ) ) {
			$username = $this->crypto->decrypt( $workspace['proxy_username'] );
			$password = $this->crypto->decrypt( $workspace['proxy_password'] );
			if ( is_wp_error( $username ) || is_wp_error( $password ) ) {
				return new WP_Error( 'swm_proxy_decrypt_failed', __( 'The proxy credentials could not be decrypted.', 'zaxmultispace' ) );
			}

			$proxy = array(
				'scheme'  => $workspace['proxy_scheme'],
				'host'    => $workspace['proxy_host'],
				'port'    => (int) $workspace['proxy_port'],
				'username' => $username,
				'password' => $password,
			);
		}

		$payload = array(
			'external_id'    => hash( 'sha256', home_url( '/' ) . '|' . $workspace['user_id'] . '|' . $workspace['id'] ),
			'workspace_name' => $workspace['workspace_name'],
			'platform'       => $workspace['platform'],
			'account_label'  => $workspace['account_label'],
			'device_type'    => $workspace['device_type'],
			'profile_id'     => $workspace['provider_profile_id'] ?: null,
			'proxy'          => $proxy,
			'ttl_seconds'    => (int) $settings['session_ttl'],
		);

		$response = $this->request( 'POST', '/v1/sessions', $payload, $token );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( empty( $response['session_id'] ) || empty( $response['session_url'] ) ) {
			return new WP_Error( 'swm_provider_invalid_response', __( 'The browser backend returned an incomplete response.', 'zaxmultispace' ), array( 'status' => 502 ) );
		}

		$session_url = esc_url_raw( $response['session_url'], array( 'http', 'https' ) );
		if ( '' === $session_url ) {
			return new WP_Error( 'swm_provider_invalid_url', __( 'The browser backend returned an invalid session URL.', 'zaxmultispace' ), array( 'status' => 502 ) );
		}

		return array(
			'session_id'  => sanitize_text_field( $response['session_id'] ),
			'session_url' => $session_url,
			'profile_id'  => isset( $response['profile_id'] ) ? sanitize_text_field( $response['profile_id'] ) : '',
			'expires_at'  => isset( $response['expires_at'] ) ? sanitize_text_field( $response['expires_at'] ) : '',
		);
	}

	public function stop( $provider_session_id ) {
		if ( 0 === strpos( $provider_session_id, 'gls_' ) ) {
			return ( new SWM_GeeLark() )->stop( $provider_session_id );
		}
		$settings = $this->settings();
		$token    = $this->crypto->decrypt( $settings['api_token'] );
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		return $this->request( 'POST', '/v1/sessions/' . rawurlencode( $provider_session_id ) . '/stop', array(), $token );
	}

	public function delete_profile( $profile_id ) {
		if ( 0 === strpos( $profile_id, 'glp_' ) ) {
			return ( new SWM_GeeLark() )->delete_profile( $profile_id );
		}
		if ( ! $this->is_configured() || '' === $profile_id ) {
			return true;
		}

		$settings = $this->settings();
		$token    = $this->crypto->decrypt( $settings['api_token'] );
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		return $this->request( 'DELETE', '/v1/profiles/' . rawurlencode( $profile_id ), null, $token );
	}

	private function request( $method, $path, $body, $token ) {
		$settings = $this->settings();
		$url      = untrailingslashit( $settings['backend_url'] ) . $path;
		$args     = array(
			'method'      => $method,
			'timeout'     => min( 60, max( 5, (int) $settings['request_timeout'] ) ),
			'redirection' => 0,
			'headers'     => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
			),
		);

		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_safe_remote_request( $url, $args );
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'swm_provider_unreachable', __( 'The remote-browser backend could not be reached.', 'zaxmultispace' ), array( 'status' => 502 ) );
		}

		$status = wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $status < 200 || $status >= 300 ) {
			$message = is_array( $data ) && ! empty( $data['message'] )
				? sanitize_text_field( $data['message'] )
				: __( 'The remote-browser backend rejected the request.', 'zaxmultispace' );
			return new WP_Error( 'swm_provider_error', $message, array( 'status' => 502, 'provider_status' => $status ) );
		}

		return is_array( $data ) ? $data : array();
	}
}