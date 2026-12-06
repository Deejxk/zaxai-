<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Front-end ZaxMS account actions backed by WordPress users and cookies. */
class SWM_Auth {
	const NONCE_ACTION = 'zaxms_auth';

	private $provider;

	public function __construct( SWM_Provider $provider ) {
		$this->provider = $provider;
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_filter( 'retrieve_password_title', array( $this, 'password_email_title' ), 10, 3 );
		add_filter( 'retrieve_password_message', array( $this, 'password_email_message' ), 10, 4 );
	}

	public function register_routes() {
		$routes = array(
			'login'    => 'login',
			'register' => 'register',
			'forgot'   => 'forgot',
			'reset'    => 'reset',
		);
		foreach ( $routes as $route => $callback ) {
			register_rest_route(
				SWM_REST::NAMESPACE,
				'/auth/' . $route,
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, $callback ),
					'permission_callback' => '__return_true',
				)
			);
		}
	}

	private function authorize( WP_REST_Request $request, $action, $limit = 12, $window = 900 ) {
		$nonce = $request->get_header( 'X-ZaxMS-Nonce' );
		if ( ! $nonce || ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return new WP_Error( 'zaxms_auth_expired', __( 'This page has expired. Refresh it and try again.', 'zaxmultispace' ), array( 'status' => 403 ) );
		}

		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key    = 'zaxms_rate_' . substr( hash_hmac( 'sha256', $action . '|' . $remote, wp_salt( 'nonce' ) ), 0, 36 );
		$count  = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return new WP_Error( 'zaxms_rate_limited', __( 'Too many attempts. Please wait a few minutes and try again.', 'zaxmultispace' ), array( 'status' => 429 ) );
		}
		set_transient( $key, $count + 1, $window );
		return true;
	}

	private function input( WP_REST_Request $request ) {
		$value = $request->get_json_params();
		return is_array( $value ) ? $value : array();
	}

	private function app_url() {
		$page_id = absint( get_option( 'zaxms_user_page_id' ) );
		return $page_id ? get_permalink( $page_id ) : home_url( '/zaxms/' );
	}

	private function auth_url( $mode ) {
		$options = array(
			'login'    => 'zaxms_login_page_id',
			'register' => 'zaxms_register_page_id',
			'forgot'   => 'zaxms_forgot_page_id',
			'reset'    => 'zaxms_reset_page_id',
		);
		$slugs = array(
			'login'    => 'zaxms-sign-in',
			'register' => 'zaxms-register',
			'forgot'   => 'zaxms-forgot-password',
			'reset'    => 'zaxms-reset-password',
		);
		$page_id = isset( $options[ $mode ] ) ? absint( get_option( $options[ $mode ] ) ) : 0;
		return $page_id ? get_permalink( $page_id ) : home_url( '/' . $slugs[ $mode ] . '/' );
	}

	public function login( WP_REST_Request $request ) {
		$authorized = $this->authorize( $request, 'login', 15, 900 );
		if ( is_wp_error( $authorized ) ) {
			return $authorized;
		}
		$input      = $this->input( $request );
		$identifier = isset( $input['identifier'] ) ? trim( sanitize_text_field( $input['identifier'] ) ) : '';
		$password   = isset( $input['password'] ) ? (string) $input['password'] : '';
		if ( '' === $identifier || '' === $password ) {
			return new WP_Error( 'zaxms_missing_login', __( 'Enter your email or username and password.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		if ( is_email( $identifier ) ) {
			$user = get_user_by( 'email', $identifier );
			if ( $user ) {
				$identifier = $user->user_login;
			}
		}
		$user = wp_signon(
			array(
				'user_login'    => $identifier,
				'user_password' => $password,
				'remember'      => ! empty( $input['remember'] ),
			),
			is_ssl()
		);
		if ( is_wp_error( $user ) ) {
			return new WP_Error( 'zaxms_invalid_login', __( 'The email/username or password is not correct.', 'zaxmultispace' ), array( 'status' => 401 ) );
		}
		return rest_ensure_response( array( 'message' => __( 'Welcome back. Opening your workspace…', 'zaxmultispace' ), 'redirect' => $this->app_url() ) );
	}

	public function register( WP_REST_Request $request ) {
		$authorized = $this->authorize( $request, 'register', 8, 3600 );
		if ( is_wp_error( $authorized ) ) {
			return $authorized;
		}
		if ( ! $this->provider->registration_is_enabled() ) {
			return new WP_Error( 'zaxms_registration_closed', __( 'New account registration is currently closed.', 'zaxmultispace' ), array( 'status' => 403 ) );
		}

		$input      = $this->input( $request );
		$username   = isset( $input['username'] ) ? sanitize_user( $input['username'], true ) : '';
		$email      = isset( $input['email'] ) ? sanitize_email( $input['email'] ) : '';
		$password   = isset( $input['password'] ) ? (string) $input['password'] : '';
		$first_name = isset( $input['first_name'] ) ? sanitize_text_field( $input['first_name'] ) : '';
		$last_name  = isset( $input['last_name'] ) ? sanitize_text_field( $input['last_name'] ) : '';
		if ( '' === $username || '' === $email || '' === $password ) {
			return new WP_Error( 'zaxms_missing_registration', __( 'Username, email, and password are required.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'zaxms_invalid_email', __( 'Enter a valid email address.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		if ( strlen( $password ) < 10 ) {
			return new WP_Error( 'zaxms_weak_password', __( 'Use a password with at least 10 characters.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		if ( username_exists( $username ) ) {
			return new WP_Error( 'zaxms_username_exists', __( 'That username is already in use.', 'zaxmultispace' ), array( 'status' => 409 ) );
		}
		if ( email_exists( $email ) ) {
			return new WP_Error( 'zaxms_email_exists', __( 'An account already uses that email address.', 'zaxmultispace' ), array( 'status' => 409 ) );
		}

		$user_id = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_email'   => $email,
				'user_pass'    => $password,
				'first_name'   => $first_name,
				'last_name'    => $last_name,
				'display_name' => trim( $first_name . ' ' . $last_name ) ?: $username,
			)
		);
		if ( is_wp_error( $user_id ) ) {
			return new WP_Error( 'zaxms_registration_failed', __( 'The account could not be created. Please review your details.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		wp_send_new_user_notifications( $user_id, 'both' );
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true, is_ssl() );
		do_action( 'wp_login', $username, get_user_by( 'id', $user_id ) );
		return new WP_REST_Response( array( 'message' => __( 'Your ZaxMS account is ready.', 'zaxmultispace' ), 'redirect' => $this->app_url() ), 201 );
	}

	public function forgot( WP_REST_Request $request ) {
		$authorized = $this->authorize( $request, 'forgot', 6, 3600 );
		if ( is_wp_error( $authorized ) ) {
			return $authorized;
		}
		$input      = $this->input( $request );
		$identifier = isset( $input['identifier'] ) ? trim( sanitize_text_field( $input['identifier'] ) ) : '';
		if ( '' !== $identifier ) {
			retrieve_password( $identifier );
		}
		return rest_ensure_response( array( 'message' => __( 'If that account exists, a secure reset link is on its way.', 'zaxmultispace' ) ) );
	}

	public function reset( WP_REST_Request $request ) {
		$authorized = $this->authorize( $request, 'reset', 8, 3600 );
		if ( is_wp_error( $authorized ) ) {
			return $authorized;
		}
		$input    = $this->input( $request );
		$login    = isset( $input['login'] ) ? sanitize_text_field( $input['login'] ) : '';
		$key      = isset( $input['key'] ) ? sanitize_text_field( $input['key'] ) : '';
		$password = isset( $input['password'] ) ? (string) $input['password'] : '';
		if ( strlen( $password ) < 10 ) {
			return new WP_Error( 'zaxms_weak_password', __( 'Use a password with at least 10 characters.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		$user = check_password_reset_key( $key, $login );
		if ( is_wp_error( $user ) ) {
			return new WP_Error( 'zaxms_invalid_reset', __( 'This reset link is invalid or has expired. Request a new one.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		reset_password( $user, $password );
		return rest_ensure_response( array( 'message' => __( 'Password updated. You can now sign in.', 'zaxmultispace' ), 'redirect' => add_query_arg( 'reset', 'success', $this->auth_url( 'login' ) ) ) );
	}

	public function password_email_title() {
		return __( 'Reset your ZaxMS password', 'zaxmultispace' );
	}

	public function password_email_message( $message, $key, $user_login ) {
		$url = add_query_arg(
			array( 'key' => $key, 'login' => $user_login ),
			$this->auth_url( 'reset' )
		);
		return sprintf(
			/* translators: %1$s: username, %2$s: password reset URL. */
			__( "Hello %1$s,\n\nWe received a request to reset your ZaxMS password. Open this secure link to choose a new one:\n\n%2$s\n\nIf you did not request this, you can ignore this email.", 'zaxmultispace' ),
			$user_login,
			$url
		);
	}
}