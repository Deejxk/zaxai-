<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SWM_Plugin {
	private static $instance;

	private $db;
	private $provider;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	public static function activate() {
		$result = SWM_DB::install();
		if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ) ); }
		self::create_frontend_pages();
		update_option( 'swm_plugin_version', SWM_VERSION, false );
	}

	private static function create_frontend_pages() {
		SWM_Site::ensure_pages();
		$pages = array(
			'zaxms_user_page_id' => array(
				'title'   => 'ZaxMS User Panel',
				'slug'    => 'zaxms',
				'content' => '[zaxms]',
			),
			'zaxms_login_page_id' => array(
				'title'   => 'ZaxMS Sign In',
				'slug'    => 'zaxms-sign-in',
				'content' => '[zaxms auth="login"]',
			),
			'zaxms_register_page_id' => array(
				'title'   => 'ZaxMS Registration',
				'slug'    => 'zaxms-register',
				'content' => '[zaxms auth="register"]',
			),
			'zaxms_forgot_page_id' => array(
				'title'   => 'ZaxMS Password Recovery',
				'slug'    => 'zaxms-forgot-password',
				'content' => '[zaxms auth="forgot"]',
			),
			'zaxms_reset_page_id' => array(
				'title'   => 'ZaxMS Reset Password',
				'slug'    => 'zaxms-reset-password',
				'content' => '[zaxms auth="reset"]',
			),
		);

		foreach ( $pages as $option_name => $page ) {
			$canonical = get_page_by_path( $page['slug'], OBJECT, 'page' );
			if ( $canonical instanceof WP_Post && 'trash' !== $canonical->post_status ) {
				update_option( $option_name, (int) $canonical->ID, false );
				continue;
			}

			$existing_id = absint( get_option( $option_name ) );
			$existing    = $existing_id ? get_post( $existing_id ) : null;
			if ( $existing instanceof WP_Post && 'trash' !== $existing->post_status ) {
				continue;
			}

			$page_id = wp_insert_post(
				array(
					'post_title'   => $page['title'],
					'post_name'    => $page['slug'],
					'post_content' => $page['content'],
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'comment_status' => 'closed',
				),
				true
			);

			if ( ! is_wp_error( $page_id ) ) {
				update_option( $option_name, (int) $page_id, false );
			}
		}
	}

	public function provider_is_configured() {
		return $this->provider->is_configured();
	}

	public function registration_is_enabled() {
		return $this->provider->registration_is_enabled();
	}

	private function __construct() {
		$crypto         = new SWM_Crypto();
		$this->db       = new SWM_DB();
		$this->provider = new SWM_Provider( $crypto );

		add_action( 'init', array( $this, 'maybe_upgrade' ), 20 );
		new SWM_Auth( $this->provider );
		new SWM_REST( $this->db, $this->provider, $crypto );
		new SWM_Admin( $this->provider, $crypto, $this->db );
		new SWM_Shortcode();
		add_filter( 'template_include', array( $this, 'standalone_template' ), 99 );
		add_filter( 'pre_get_document_title', array( $this, 'document_title' ), 20 );
		add_action( 'template_redirect', array( $this, 'redirect_authenticated_auth_pages' ) );
	}

	public function maybe_upgrade() {
		if ( SWM_VERSION === get_option( 'swm_plugin_version' ) ) {
			return;
		}

		$lock_name = 'swm_plugin_upgrade_lock';
		if ( ! add_option( $lock_name, time(), '', false ) ) {
			$lock_time = absint( get_option( $lock_name ) );
			if ( $lock_time && ( time() - $lock_time ) < 120 ) {
				return;
			}
			update_option( $lock_name, time(), false );
		}

		try {
			$result = SWM_DB::install();
			if ( is_wp_error( $result ) ) { return; }
			self::create_frontend_pages();
			update_option( 'swm_plugin_version', SWM_VERSION, false );
		} finally {
			delete_option( $lock_name );
		}
	}

	public function redirect_authenticated_auth_pages() {
		if ( ! is_user_logged_in() || ! is_page() ) {
			return;
		}
		$auth_pages = array_filter(
			array_map(
				'absint',
				array(
					get_option( 'zaxms_login_page_id' ),
					get_option( 'zaxms_register_page_id' ),
					get_option( 'zaxms_forgot_page_id' ),
					get_option( 'zaxms_reset_page_id' ),
				)
			)
		);
		if ( in_array( get_queried_object_id(), $auth_pages, true ) ) {
			$app_id = absint( get_option( 'zaxms_user_page_id' ) );
			wp_safe_redirect( $app_id ? get_permalink( $app_id ) : home_url( '/zaxms/' ) );
			exit;
		}
	}

	public function standalone_template( $template ) {
		if ( ! is_page() ) {
			return $template;
		}

		$current_id = get_queried_object_id();
		$page_options = array_merge( array( 'zaxms_user_page_id', 'zaxms_admin_page_id', 'zaxms_login_page_id', 'zaxms_register_page_id', 'zaxms_forgot_page_id', 'zaxms_reset_page_id' ), array_values( SWM_Site::page_option_names() ) );
		$zaxms_pages  = array_map( 'absint', array_map( 'get_option', $page_options ) );
		if ( ( $current_id && in_array( $current_id, $zaxms_pages, true ) ) || SWM_Site::is_zaxms_request() ) {
			return SWM_DIR . 'templates/app-shell.php';
		}

		return $template;
	}

	public function document_title( $title ) {
		if ( '' === $this->standalone_template( '' ) ) { return $title; }
		$post = get_queried_object();
		if ( $post instanceof WP_Post && has_shortcode( $post->post_content, 'zaxms_page' ) ) {
			return absint( get_option( 'zaxms_home_page_id' ) ) === (int) $post->ID ? 'ZaxMS — Private browsers & Android cloud phones' : $post->post_title . ' — ZaxMS';
		}
		if ( ! is_user_logged_in() ) {
			$titles = array( 'zaxms_register_page_id' => 'Create your account', 'zaxms_forgot_page_id' => 'Recover your access', 'zaxms_reset_page_id' => 'Choose a new password' );
			foreach ( $titles as $option => $label ) { if ( absint( get_option( $option ) ) === get_queried_object_id() ) { return $label . ' — ZaxMS'; } }
			return 'Sign in — ZaxMS';
		}
		$admin = isset( $_GET['zaxms_panel'] ) && 'admin' === sanitize_key( wp_unslash( $_GET['zaxms_panel'] ) ) && current_user_can( 'manage_options' );
		return $admin ? 'ZaxMS — Control center' : 'ZaxMS — My devices';
	}
}