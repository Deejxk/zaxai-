<?php
/** Public ZaxMS website: landing, help center, contact, and legal pages, plus shared chrome and assets. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SWM_Site {
	const OPTION       = 'zaxms_site_settings';
	const NONCE_ACTION = 'zaxms_site';

	public static function boot() {
		add_shortcode( 'zaxms_page', array( __CLASS__, 'render' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'trim_theme_assets' ), 9999 );
		// ZaxMS screens are full-screen apps: never load the WordPress toolbar on them.
		add_action( 'wp', function () { if ( SWM_Site::is_zaxms_request() ) { show_admin_bar( false ); } } );
		add_action( 'wp_enqueue_scripts', function () { if ( SWM_Site::is_zaxms_request() ) { SWM_Site::enqueue_core(); } }, 5 );
	}

	/* ------------------------------------------------------------------ settings & pages */

	public static function settings() {
		return wp_parse_args( get_option( self::OPTION, array() ), array(
			'support_email'      => '',
			'logo'               => '05',
			'landing_home'       => false,
			'landing_decided'    => false,
			'prev_show_on_front' => '',
			'prev_page_on_front' => 0,
		) );
	}

	public static function pages() {
		return array(
			'home'    => array( 'zaxms_home_page_id', 'ZaxMS — Private browsers & Android cloud phones', 'zaxms-home' ),
			'guide'   => array( 'zaxms_guide_page_id', 'Getting Started Guide', 'guide' ),
			'help'    => array( 'zaxms_help_page_id', 'Help Center', 'help' ),
			'contact' => array( 'zaxms_contact_page_id', 'Contact', 'contact' ),
			'privacy' => array( 'zaxms_privacy_page_id', 'Privacy Policy', 'privacy-policy' ),
			'refund'  => array( 'zaxms_refund_page_id', 'Refund Policy', 'refund-policy' ),
			'terms'   => array( 'zaxms_terms_page_id', 'Terms of Service', 'terms-of-service' ),
		);
	}

	public static function page_option_names() {
		return wp_list_pluck( self::pages(), 0 );
	}

	/** Create or adopt every public page. Never overwrites a published page that the site owner built. */
	public static function ensure_pages() {
		foreach ( self::pages() as $key => $page ) {
			list( $option, $title, $slug ) = $page;
			$content = '[zaxms_page name="' . $key . '"]';
			$id      = absint( get_option( $option ) );
			$post    = $id ? get_post( $id ) : null;
			if ( $post instanceof WP_Post && 'trash' !== $post->post_status && has_shortcode( $post->post_content, 'zaxms_page' ) ) {
				continue;
			}
			$existing = get_page_by_path( $slug, OBJECT, 'page' );
			if ( $existing instanceof WP_Post && 'trash' !== $existing->post_status ) {
				if ( has_shortcode( $existing->post_content, 'zaxms_page' ) ) {
					update_option( $option, (int) $existing->ID, false );
					continue;
				}
				if ( 'publish' !== $existing->post_status ) {
					// Typically the unpublished default Privacy Policy draft that WordPress creates.
					wp_update_post( array( 'ID' => $existing->ID, 'post_title' => $title, 'post_content' => $content, 'post_status' => 'publish', 'comment_status' => 'closed' ) );
					update_option( $option, (int) $existing->ID, false );
					continue;
				}
				$slug = 'zaxms-' . $slug;
				$alt  = get_page_by_path( $slug, OBJECT, 'page' );
				if ( $alt instanceof WP_Post && 'trash' !== $alt->post_status ) {
					update_option( $option, (int) $alt->ID, false );
					continue;
				}
			}
			$new_id = wp_insert_post( array( 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content, 'post_status' => 'publish', 'post_type' => 'page', 'comment_status' => 'closed' ), true );
			if ( ! is_wp_error( $new_id ) ) {
				update_option( $option, (int) $new_id, false );
			}
		}

		$privacy = absint( get_option( 'zaxms_privacy_page_id' ) );
		if ( $privacy ) {
			update_option( 'wp_page_for_privacy_policy', $privacy );
		}

		// First run only: use the landing page as the homepage when the site has no static homepage yet.
		$s = self::settings();
		if ( empty( $s['landing_decided'] ) ) {
			$s['landing_decided'] = true;
			if ( 'page' !== get_option( 'show_on_front' ) || ! absint( get_option( 'page_on_front' ) ) ) {
				update_option( self::OPTION, $s, false );
				self::set_landing_home( true );
				return;
			}
			update_option( self::OPTION, $s, false );
		}
	}

	public static function set_landing_home( $enabled ) {
		$s    = self::settings();
		$home = absint( get_option( 'zaxms_home_page_id' ) );
		if ( $enabled && $home ) {
			if ( ! $s['landing_home'] ) {
				$s['prev_show_on_front'] = (string) get_option( 'show_on_front' );
				$s['prev_page_on_front'] = absint( get_option( 'page_on_front' ) );
			}
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $home );
			$s['landing_home'] = true;
		} elseif ( ! $enabled ) {
			if ( $s['landing_home'] && absint( get_option( 'page_on_front' ) ) === $home ) {
				$prev = absint( $s['prev_page_on_front'] );
				if ( 'page' === $s['prev_show_on_front'] && $prev && get_post( $prev ) && $prev !== $home ) {
					update_option( 'page_on_front', $prev );
				} else {
					update_option( 'show_on_front', 'posts' );
				}
			}
			$s['landing_home'] = false;
		}
		update_option( self::OPTION, $s, false );
	}

	public static function url( $key ) {
		$map = array(
			'app' => array( 'zaxms_user_page_id', 'zaxms' ), 'login' => array( 'zaxms_login_page_id', 'zaxms-sign-in' ),
			'register' => array( 'zaxms_register_page_id', 'zaxms-register' ), 'forgot' => array( 'zaxms_forgot_page_id', 'zaxms-forgot-password' ),
		);
		foreach ( self::pages() as $k => $p ) { $map[ $k ] = array( $p[0], $p[2] ); }
		if ( 'home' === $key && 'page' === get_option( 'show_on_front' ) && absint( get_option( 'page_on_front' ) ) === absint( get_option( 'zaxms_home_page_id' ) ) ) {
			return home_url( '/' );
		}
		if ( ! isset( $map[ $key ] ) ) { return home_url( '/' ); }
		$id = absint( get_option( $map[ $key ][0] ) );
		return $id ? get_permalink( $id ) : home_url( '/' . $map[ $key ][1] . '/' );
	}

	/* ------------------------------------------------------------------ assets */

	public static function enqueue_core() {
		wp_enqueue_style( 'zx', SWM_URL . 'assets/css/zx.css', array(), SWM_VERSION );
		if ( ! wp_script_is( 'zx-core', 'registered' ) ) {
			wp_register_script( 'zx-core', SWM_URL . 'assets/js/zx-core.js', array(), SWM_VERSION, true );
			wp_localize_script( 'zx-core', 'ZX_CORE', array( 'icons' => SWM_Icons::map(), 'colors' => SWM_Icons::platform_colors(), 'short' => SWM_Icons::platform_short() ) );
		}
		wp_enqueue_script( 'zx-core' );
	}

	public static function is_zaxms_request() {
		if ( ! is_page() ) { return false; }
		$post = get_queried_object();
		return $post instanceof WP_Post && ( has_shortcode( $post->post_content, 'zaxms' ) || has_shortcode( $post->post_content, 'zaxms_page' ) || has_shortcode( $post->post_content, 'zaxms_admin' ) );
	}

	/** ZaxMS screens are standalone: drop theme/block styles that would fight the design system. */
	public static function trim_theme_assets() {
		if ( ! self::is_zaxms_request() ) { return; }
		foreach ( array( 'global-styles', 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'core-block-supports', 'twentytwentyfive-style', 'twentytwentyfour-style', 'twentytwentythree-style' ) as $handle ) {
			wp_dequeue_style( $handle );
		}
	}

	/* ------------------------------------------------------------------ shared chrome */

	public static function theme_toggle( $extra = '' ) {
		return '<button type="button" class="zx-theme ' . esc_attr( $extra ) . '" data-theme-toggle aria-label="' . esc_attr__( 'Toggle dark mode', 'zaxmultispace' ) . '" title="' . esc_attr__( 'Toggle light / dark', 'zaxmultispace' ) . '"><span class="zx-theme-track"><span class="zx-theme-knob">' . SWM_Icons::svg( 'sun', 'zx-theme-sun' ) . SWM_Icons::svg( 'moon', 'zx-theme-moon' ) . '</span></span></button>';
	}

	public static function brand( $href ) {
		return '<a class="zx-brand" href="' . esc_url( $href ) . '">' . SWM_Icons::logo() . '<span class="zx-brand-word">Zax<b>MultiSpace</b></span></a>';
	}

	private static function nav_links() {
		$home = self::url( 'home' );
		return array(
			array( __( 'Features', 'zaxmultispace' ), $home . '#features', 'sparkle' ),
			array( __( 'Guide', 'zaxmultispace' ), self::url( 'guide' ), 'rocket' ),
			array( __( 'Help center', 'zaxmultispace' ), self::url( 'help' ), 'help' ),
			array( __( 'Contact', 'zaxmultispace' ), self::url( 'contact' ), 'mail' ),
		);
	}

	public static function header( $active = '' ) {
		$logged   = is_user_logged_in();
		$register = SWM_Plugin::instance()->registration_is_enabled();
		ob_start();
		?>
		<header class="zx-site-header" data-sticky-header>
			<div class="zx-site-header-inner">
				<?php echo self::brand( self::url( 'home' ) ); // phpcs:ignore ?>
				<nav class="zx-site-nav" aria-label="<?php esc_attr_e( 'Primary', 'zaxmultispace' ); ?>">
					<?php foreach ( self::nav_links() as $link ) : ?>
						<a href="<?php echo esc_url( $link[1] ); ?>"><?php echo esc_html( $link[0] ); ?></a>
					<?php endforeach; ?>
				</nav>
				<div class="zx-site-actions">
					<?php echo SWM_PWA::install_button( 'zx-hide-sm' ); // phpcs:ignore ?>
					<?php echo self::theme_toggle(); // phpcs:ignore ?>
					<?php if ( $logged ) : ?>
						<a class="zx-btn zx-btn-primary zx-hide-sm" href="<?php echo esc_url( self::url( 'app' ) ); ?>"><?php echo SWM_Icons::svg( 'devices' ); // phpcs:ignore ?><span><?php esc_html_e( 'Open dashboard', 'zaxmultispace' ); ?></span></a>
					<?php else : ?>
						<a class="zx-btn zx-btn-ghost zx-hide-sm" href="<?php echo esc_url( self::url( 'login' ) ); ?>"><?php esc_html_e( 'Sign in', 'zaxmultispace' ); ?></a>
						<a class="zx-btn zx-btn-primary zx-hide-sm" href="<?php echo esc_url( self::url( $register ? 'register' : 'login' ) ); ?>"><span><?php esc_html_e( 'Get started', 'zaxmultispace' ); ?></span><?php echo SWM_Icons::svg( 'arrow' ); // phpcs:ignore ?></a>
					<?php endif; ?>
					<button type="button" class="zx-icon-btn zx-show-sm" data-sheet-open="site-menu" aria-label="<?php esc_attr_e( 'Open menu', 'zaxmultispace' ); ?>"><?php echo SWM_Icons::svg( 'menu' ); // phpcs:ignore ?></button>
				</div>
			</div>
		</header>
		<?php
		return ob_get_clean();
	}

	public static function footer() {
		$logged   = is_user_logged_in();
		$register = SWM_Plugin::instance()->registration_is_enabled();
		ob_start();
		?>
		<footer class="zx-site-footer">
			<div class="zx-site-footer-inner">
				<div class="zx-footer-brand">
					<?php echo self::brand( self::url( 'home' ) ); // phpcs:ignore ?>
					<p><?php esc_html_e( 'Private browsers and Android cloud phones — one isolated space for every account you manage.', 'zaxmultispace' ); ?></p>
				</div>
				<div class="zx-footer-cols">
					<div><h4><?php esc_html_e( 'Product', 'zaxmultispace' ); ?></h4><a href="<?php echo esc_url( self::url( 'home' ) . '#features' ); ?>"><?php esc_html_e( 'Features', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( self::url( 'home' ) . '#how' ); ?>"><?php esc_html_e( 'How it works', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( self::url( $logged ? 'app' : 'login' ) ); ?>"><?php echo $logged ? esc_html__( 'Dashboard', 'zaxmultispace' ) : esc_html__( 'Sign in', 'zaxmultispace' ); ?></a></div>
					<div><h4><?php esc_html_e( 'Support', 'zaxmultispace' ); ?></h4><a href="<?php echo esc_url( self::url( 'guide' ) ); ?>"><?php esc_html_e( 'Getting started guide', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( self::url( 'help' ) ); ?>"><?php esc_html_e( 'Help center', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( self::url( 'contact' ) ); ?>"><?php esc_html_e( 'Contact us', 'zaxmultispace' ); ?></a><?php if ( ! $logged && $register ) : ?><a href="<?php echo esc_url( self::url( 'register' ) ); ?>"><?php esc_html_e( 'Create account', 'zaxmultispace' ); ?></a><?php endif; ?></div>
					<div><h4><?php esc_html_e( 'Legal', 'zaxmultispace' ); ?></h4><a href="<?php echo esc_url( self::url( 'privacy' ) ); ?>"><?php esc_html_e( 'Privacy Policy', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( self::url( 'refund' ) ); ?>"><?php esc_html_e( 'Refund Policy', 'zaxmultispace' ); ?></a><a href="<?php echo esc_url( self::url( 'terms' ) ); ?>"><?php esc_html_e( 'Terms of Service', 'zaxmultispace' ); ?></a></div>
				</div>
			</div>
			<div class="zx-site-footer-base"><span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> ZaxMS · zaxmultispace.cloud</span><span><?php esc_html_e( 'Built for responsible account operations.', 'zaxmultispace' ); ?></span></div>
		</footer>
		<?php
		return ob_get_clean();
	}

	/** Sticky mobile footer menu and slide-up sheet for public pages. */
	public static function mobile_nav( $active ) {
		$logged   = is_user_logged_in();
		$register = SWM_Plugin::instance()->registration_is_enabled();
		$cta_url  = $logged ? self::url( 'app' ) : self::url( $register ? 'register' : 'login' );
		$items    = array(
			'home' => array( __( 'Home', 'zaxmultispace' ), self::url( 'home' ), 'home' ),
			'guide' => array( __( 'Guide', 'zaxmultispace' ), self::url( 'guide' ), 'rocket' ),
		);
		$after = array(
			'help'    => array( __( 'Help', 'zaxmultispace' ), self::url( 'help' ), 'help' ),
		);
		ob_start();
		?>
		<nav class="zx-tabbar" aria-label="<?php esc_attr_e( 'Mobile navigation', 'zaxmultispace' ); ?>">
			<?php foreach ( $items as $key => $item ) : ?>
				<a class="zx-tab<?php echo $active === $key ? ' is-active' : ''; ?>" href="<?php echo esc_url( $item[1] ); ?>"<?php echo $active === $key ? ' aria-current="page"' : ''; ?>><?php echo SWM_Icons::svg( $item[2] ); // phpcs:ignore ?><span><?php echo esc_html( $item[0] ); ?></span></a>
			<?php endforeach; ?>
			<a class="zx-tab zx-tab-fab" href="<?php echo esc_url( $cta_url ); ?>"><span class="zx-fab"><?php echo SWM_Icons::svg( $logged ? 'devices' : 'rocket' ); // phpcs:ignore ?></span><span><?php echo $logged ? esc_html__( 'Dashboard', 'zaxmultispace' ) : esc_html__( 'Start', 'zaxmultispace' ); ?></span></a>
			<?php foreach ( $after as $key => $item ) : ?>
				<a class="zx-tab<?php echo $active === $key ? ' is-active' : ''; ?>" href="<?php echo esc_url( $item[1] ); ?>"<?php echo $active === $key ? ' aria-current="page"' : ''; ?>><?php echo SWM_Icons::svg( $item[2] ); // phpcs:ignore ?><span><?php echo esc_html( $item[0] ); ?></span></a>
			<?php endforeach; ?>
			<button type="button" class="zx-tab<?php echo in_array( $active, array( 'contact', 'privacy', 'refund', 'terms' ), true ) ? ' is-active' : ''; ?>" data-sheet-open="site-menu"><?php echo SWM_Icons::svg( 'menu' ); // phpcs:ignore ?><span><?php esc_html_e( 'More', 'zaxmultispace' ); ?></span></button>
		</nav>
		<div class="zx-sheet" data-sheet="site-menu" hidden>
			<div class="zx-sheet-backdrop" data-sheet-close></div>
			<div class="zx-sheet-panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Menu', 'zaxmultispace' ); ?>">
				<div class="zx-sheet-grip" aria-hidden="true"></div>
				<div class="zx-sheet-head"><?php echo self::brand( self::url( 'home' ) ); // phpcs:ignore ?><button type="button" class="zx-icon-btn" data-sheet-close aria-label="<?php esc_attr_e( 'Close menu', 'zaxmultispace' ); ?>"><?php echo SWM_Icons::svg( 'x' ); // phpcs:ignore ?></button></div>
				<div class="zx-sheet-links">
					<?php foreach ( self::nav_links() as $link ) : ?>
						<a href="<?php echo esc_url( $link[1] ); ?>" data-sheet-close><?php echo SWM_Icons::svg( $link[2] ); // phpcs:ignore ?><span><?php echo esc_html( $link[0] ); ?></span><?php echo SWM_Icons::svg( 'chevron', 'zx-sheet-chev' ); // phpcs:ignore ?></a>
					<?php endforeach; ?>
					<p class="zx-sheet-label"><?php esc_html_e( 'Legal', 'zaxmultispace' ); ?></p>
					<a href="<?php echo esc_url( self::url( 'privacy' ) ); ?>"><?php echo SWM_Icons::svg( 'lock' ); // phpcs:ignore ?><span><?php esc_html_e( 'Privacy Policy', 'zaxmultispace' ); ?></span><?php echo SWM_Icons::svg( 'chevron', 'zx-sheet-chev' ); // phpcs:ignore ?></a>
					<a href="<?php echo esc_url( self::url( 'refund' ) ); ?>"><?php echo SWM_Icons::svg( 'receipt' ); // phpcs:ignore ?><span><?php esc_html_e( 'Refund Policy', 'zaxmultispace' ); ?></span><?php echo SWM_Icons::svg( 'chevron', 'zx-sheet-chev' ); // phpcs:ignore ?></a>
					<a href="<?php echo esc_url( self::url( 'terms' ) ); ?>"><?php echo SWM_Icons::svg( 'doc' ); // phpcs:ignore ?><span><?php esc_html_e( 'Terms of Service', 'zaxmultispace' ); ?></span><?php echo SWM_Icons::svg( 'chevron', 'zx-sheet-chev' ); // phpcs:ignore ?></a>
				</div>
				<div class="zx-sheet-actions">
					<?php echo SWM_PWA::install_button( 'zx-btn zx-btn-soft zx-btn-block' ); // phpcs:ignore ?>
					<?php if ( $logged ) : ?>
						<a class="zx-btn zx-btn-primary zx-btn-block" href="<?php echo esc_url( self::url( 'app' ) ); ?>"><?php esc_html_e( 'Open dashboard', 'zaxmultispace' ); ?></a>
					<?php else : ?>
						<a class="zx-btn zx-btn-ghost zx-btn-block" href="<?php echo esc_url( self::url( 'login' ) ); ?>"><?php esc_html_e( 'Sign in', 'zaxmultispace' ); ?></a>
						<?php if ( $register ) : ?><a class="zx-btn zx-btn-primary zx-btn-block" href="<?php echo esc_url( self::url( 'register' ) ); ?>"><?php esc_html_e( 'Create account', 'zaxmultispace' ); ?></a><?php endif; ?>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/* ------------------------------------------------------------------ rendering */

	public static function render( $atts = array() ) {
		$atts = shortcode_atts( array( 'name' => 'home' ), $atts, 'zaxms_page' );
		$name = sanitize_key( $atts['name'] );
		if ( ! isset( self::pages()[ $name ] ) ) { $name = 'home'; }
		self::enqueue_core();
		wp_enqueue_script( 'zx-site', SWM_URL . 'assets/js/site.js', array( 'zx-core' ), SWM_VERSION, true );
		wp_localize_script( 'zx-site', 'ZX_SITE', array( 'apiBase' => esc_url_raw( rest_url( SWM_REST::NAMESPACE . '/site' ) ), 'nonce' => wp_create_nonce( self::NONCE_ACTION ) ) );

		ob_start();
		echo '<div class="zx-site" data-zx-site data-page="' . esc_attr( $name ) . '">';
		echo self::header( $name ); // phpcs:ignore
		echo '<main class="zx-site-main" id="zx-main">';
		$s = self::settings();
		switch ( $name ) {
			case 'home':
				include SWM_DIR . 'templates/site-home.php';
				break;
			case 'guide':
				include SWM_DIR . 'templates/site-guide.php';
				break;
			case 'help':
				include SWM_DIR . 'templates/site-help.php';
				break;
			case 'contact':
				include SWM_DIR . 'templates/site-contact.php';
				break;
			default:
				$doc = $name;
				include SWM_DIR . 'templates/site-legal.php';
		}
		echo '</main>';
		echo self::footer(); // phpcs:ignore
		echo self::mobile_nav( $name ); // phpcs:ignore
		echo '</div>';
		return ob_get_clean();
	}

	/* ------------------------------------------------------------------ contact form */

	public static function routes() {
		register_rest_route( SWM_REST::NAMESPACE, '/site/contact', array(
			'methods' => 'POST', 'callback' => array( __CLASS__, 'contact' ), 'permission_callback' => '__return_true',
		) );
	}

	public static function contact( WP_REST_Request $request ) {
		$nonce = $request->get_header( 'X-ZaxMS-Nonce' );
		if ( ! $nonce || ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return new WP_Error( 'zaxms_contact_expired', __( 'This page has expired. Refresh it and try again.', 'zaxmultispace' ), array( 'status' => 403 ) );
		}
		$in = (array) $request->get_json_params();
		if ( ! empty( $in['website'] ) ) { // Honeypot: pretend success for bots.
			return array( 'message' => __( 'Thanks! Your message is on its way.', 'zaxmultispace' ) );
		}
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key    = 'zaxms_contact_' . substr( hash_hmac( 'sha256', $remote, wp_salt( 'nonce' ) ), 0, 32 );
		$count  = (int) get_transient( $key );
		if ( $count >= 5 ) {
			return new WP_Error( 'zaxms_contact_limited', __( 'You have sent several messages recently. Please try again in an hour.', 'zaxmultispace' ), array( 'status' => 429 ) );
		}
		$name    = sanitize_text_field( $in['name'] ?? '' );
		$email   = sanitize_email( $in['email'] ?? '' );
		$topics  = array( 'general' => 'General question', 'account' => 'Account & sign-in', 'devices' => 'Devices & proxies', 'phones' => 'Android phones', 'billing' => 'Billing & refunds', 'privacy' => 'Privacy request' );
		$topic   = isset( $topics[ $in['topic'] ?? '' ] ) ? $topics[ $in['topic'] ] : $topics['general'];
		$message = sanitize_textarea_field( $in['message'] ?? '' );
		if ( '' === $name || mb_strlen( $name ) > 120 ) { return new WP_Error( 'zaxms_contact_name', __( 'Please tell us your name.', 'zaxmultispace' ), array( 'status' => 400 ) ); }
		if ( ! is_email( $email ) ) { return new WP_Error( 'zaxms_contact_email', __( 'Enter a valid email address so we can reply.', 'zaxmultispace' ), array( 'status' => 400 ) ); }
		if ( mb_strlen( $message ) < 10 || mb_strlen( $message ) > 5000 ) { return new WP_Error( 'zaxms_contact_message', __( 'Write a message between 10 and 5,000 characters.', 'zaxmultispace' ), array( 'status' => 400 ) ); }
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		$s  = self::settings();
		$to = is_email( $s['support_email'] ) ? $s['support_email'] : get_option( 'admin_email' );
		$sent = wp_mail(
			$to,
			sprintf( '[ZaxMS] %s — %s', $topic, $name ),
			sprintf( "Name: %s\nEmail: %s\nTopic: %s\nSigned-in user ID: %d\n\n%s", $name, $email, $topic, get_current_user_id(), $message ),
			array( 'Reply-To: ' . str_replace( array( "\r", "\n" ), '', $name ) . ' <' . $email . '>' )
		);
		if ( ! $sent ) {
			return new WP_Error( 'zaxms_contact_failed', __( 'Your message could not be sent right now. Please try again later.', 'zaxmultispace' ), array( 'status' => 502 ) );
		}
		return array( 'message' => __( 'Thanks! Your message is on its way. We will reply by email.', 'zaxmultispace' ) );
	}
}
