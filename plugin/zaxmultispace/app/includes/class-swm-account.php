<?php
/** Self-service account settings for signed-in ZaxMS members. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SWM_Account {
	public static function boot() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		$auth = function () { return is_user_logged_in(); };
		register_rest_route( SWM_REST::NAMESPACE, '/account/profile', array( 'methods' => 'PUT', 'callback' => array( __CLASS__, 'profile' ), 'permission_callback' => $auth ) );
		register_rest_route( SWM_REST::NAMESPACE, '/account/password', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'password' ), 'permission_callback' => $auth ) );
		register_rest_route( SWM_REST::NAMESPACE, '/account/logout-others', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'logout_others' ), 'permission_callback' => $auth ) );
	}

	public static function profile( WP_REST_Request $request ) {
		$in    = (array) $request->get_json_params();
		$first = sanitize_text_field( $in['first_name'] ?? '' );
		$last  = sanitize_text_field( $in['last_name'] ?? '' );
		$name  = sanitize_text_field( $in['display_name'] ?? '' );
		if ( '' === $name ) { $name = trim( $first . ' ' . $last ); }
		if ( '' === $name || mb_strlen( $name ) > 100 || mb_strlen( $first ) > 80 || mb_strlen( $last ) > 80 ) {
			return new WP_Error( 'zaxms_profile_invalid', __( 'Enter a display name of up to 100 characters.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		$result = wp_update_user( array( 'ID' => get_current_user_id(), 'first_name' => $first, 'last_name' => $last, 'display_name' => $name ) );
		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'zaxms_profile_failed', __( 'Your profile could not be saved.', 'zaxmultispace' ), array( 'status' => 500 ) );
		}
		return array( 'message' => __( 'Profile updated.', 'zaxmultispace' ), 'display_name' => $name );
	}

	public static function password( WP_REST_Request $request ) {
		$in      = (array) $request->get_json_params();
		$user    = wp_get_current_user();
		$key     = 'zaxms_pw_' . $user->ID;
		$tries   = (int) get_transient( $key );
		if ( $tries >= 6 ) {
			return new WP_Error( 'zaxms_password_limited', __( 'Too many attempts. Please wait 15 minutes.', 'zaxmultispace' ), array( 'status' => 429 ) );
		}
		set_transient( $key, $tries + 1, 15 * MINUTE_IN_SECONDS );
		$current = (string) ( $in['current_password'] ?? '' );
		$new     = (string) ( $in['new_password'] ?? '' );
		if ( ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
			return new WP_Error( 'zaxms_password_wrong', __( 'Your current password is not correct.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		if ( strlen( $new ) < 10 ) {
			return new WP_Error( 'zaxms_password_weak', __( 'Use a new password with at least 10 characters.', 'zaxmultispace' ), array( 'status' => 400 ) );
		}
		wp_set_password( $new, $user->ID );
		// wp_set_password() ends every session; sign this browser back in.
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true, is_ssl() );
		delete_transient( $key );
		return array( 'message' => __( 'Password changed. Other devices have been signed out.', 'zaxmultispace' ), 'reload' => true );
	}

	public static function logout_others() {
		wp_destroy_other_sessions();
		return array( 'message' => __( 'All other sessions have been signed out.', 'zaxmultispace' ) );
	}
}
