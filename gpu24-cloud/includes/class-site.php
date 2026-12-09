<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Public site: landing page at the site root, GPU24's own sign-in,
 * registration and password pages, and the legal pages. Visitors never
 * see the default WordPress login screen or theme.
 */
class GPU24_Site
{
    const PAGES = ['' => 'landing', 'login' => 'login', 'register' => 'register', 'forgot' => 'forgot', 'reset' => 'reset', 'privacy' => 'privacy', 'terms' => 'terms'];

    public static function init()
    {
        add_action('template_redirect', [__CLASS__, 'render'], 1);
        add_action('rest_api_init', [__CLASS__, 'routes']);
        add_filter('login_url', [__CLASS__, 'login_url'], 20, 2);
        add_filter('register_url', function () {
            return home_url('/register/');
        }, 20);
        add_filter('lostpassword_url', function () {
            return home_url('/forgot/');
        }, 20);
        add_filter('retrieve_password_message', [__CLASS__, 'reset_mail'], 20, 4);
        add_filter('retrieve_password_title', function () {
            return self::company() . ': reset your password';
        }, 20);
    }

    public static function company()
    {
        return trim((string) (GPU24_Cloud::settings()['company'] ?? '')) ?: 'GPU24';
    }

    public static function login_url($url, $redirect = '')
    {
        $out = home_url('/login/');
        return $redirect ? add_query_arg('redirect_to', rawurlencode($redirect), $out) : $out;
    }

    /** Which of our pages (if any) the current request is for. */
    private static function current_page()
    {
        if (get_query_var('gpu24_app') || is_admin()) {
            return null;
        }
        $path = (string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/', PHP_URL_PATH);
        $base = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
        if ($base !== '' && $base !== '/' && strpos($path, $base) === 0) {
            $path = substr($path, strlen($base));
        }
        $path = trim($path, '/');
        if ($path === 'index.php') {
            $path = '';
        }
        if ($path === '' && (isset($_GET['p']) || isset($_GET['page_id']) || isset($_GET['s']) || isset($_GET['preview']))) {
            return null;
        }
        return self::PAGES[$path] ?? null;
    }

    /** Only same-site addresses are accepted as a place to go after signing in. */
    private static function safe_redirect($to)
    {
        $default = home_url('/gpu24/');
        $to = (string) $to;
        if ($to === '') {
            return $default;
        }
        return wp_validate_redirect($to, $default);
    }

    public static function render()
    {
        $page = self::current_page();
        if ($page === null) {
            return;
        }
        $logged = is_user_logged_in();
        $redirect = self::safe_redirect(isset($_GET['redirect_to']) ? rawurldecode((string) wp_unslash($_GET['redirect_to'])) : '');
        if ($logged && in_array($page, ['login', 'register', 'forgot', 'reset'], true)) {
            wp_safe_redirect($redirect, 302);
            exit;
        }

        $settings = GPU24_Cloud::settings();
        $company  = self::company();
        $assets   = GPU24_URL . 'assets/';
        $urls = [
            'home' => home_url('/'), 'login' => home_url('/login/'), 'register' => home_url('/register/'), 'forgot' => home_url('/forgot/'),
            'privacy' => home_url('/privacy/'), 'terms' => home_url('/terms/'), 'app' => home_url('/gpu24/'),
        ];
        $contact = [
            'email'    => (string) ($settings['support_email'] ?? ''),
            'whatsapp' => preg_replace('/[^0-9]/', '', (string) ($settings['whatsapp'] ?? '')),
            'telegram' => ltrim(preg_replace('#^https?://t\.me/#i', '', trim((string) ($settings['telegram'] ?? ''))), '@'),
        ];
        $models = [];
        foreach (GPU24_Models::all() as $m) {
            if ($m['image'] !== '') {
                $models[$m['id']] = $m;
            }
        }
        $categories = GPU24_Models::categories();
        $config = [
            'rest' => rest_url(GPU24_REST::NS . '/auth/'), 'redirect' => $redirect, 'page' => $page,
            'login' => isset($_GET['login']) ? sanitize_user((string) wp_unslash($_GET['login'])) : '',
            'key' => isset($_GET['key']) ? preg_replace('/[^A-Za-z0-9]/', '', (string) wp_unslash($_GET['key'])) : '',
        ];

        status_header(200);
        nocache_headers();
        if ($page !== 'landing' && $page !== 'privacy' && $page !== 'terms') {
            header('X-Robots-Tag: noindex, nofollow', true);
        }
        header('Content-Type: text/html; charset=' . get_bloginfo('charset'));
        include GPU24_DIR . 'templates/site.php';
        exit;
    }

    /* ---------- Account endpoints used by the sign-in pages ---------- */

    public static function routes()
    {
        foreach (['login', 'register', 'forgot', 'reset'] as $r) {
            register_rest_route(GPU24_REST::NS, '/auth/' . $r, ['methods' => 'POST', 'callback' => [__CLASS__, 'api_' . $r], 'permission_callback' => '__return_true']);
        }
    }

    private static function fail($message, $status = 400)
    {
        return new WP_Error('gpu24_auth', $message, ['status' => $status]);
    }

    /** Simple per-address limiter. Returns false when the limit is used up. */
    private static function allow($what, $max, $window)
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0';
        $key = 'gpu24_rl_' . $what . '_' . md5($ip);
        $n = (int) get_transient($key);
        if ($n >= $max) {
            return false;
        }
        set_transient($key, $n + 1, $window);
        return true;
    }

    private static function body(WP_REST_Request $request)
    {
        $p = $request->get_json_params();
        return is_array($p) ? $p : [];
    }

    public static function api_login(WP_REST_Request $request)
    {
        $p = self::body($request);
        if (!self::allow('login', 12, 15 * MINUTE_IN_SECONDS)) {
            return self::fail('Too many attempts. Please wait a few minutes and try again.', 429);
        }
        $login = trim((string) ($p['login'] ?? ''));
        $pass = (string) ($p['password'] ?? '');
        if ($login === '' || $pass === '') {
            return self::fail('Enter your email and password.');
        }
        $user = wp_signon(['user_login' => $login, 'user_password' => $pass, 'remember' => !empty($p['remember'])], is_ssl());
        if (is_wp_error($user)) {
            return self::fail('That email or password is not correct.', 401);
        }
        return rest_ensure_response(['ok' => true, 'redirect' => self::safe_redirect((string) ($p['redirect'] ?? ''))]);
    }

    public static function api_register(WP_REST_Request $request)
    {
        $p = self::body($request);
        if (!empty($p['website'])) { // honeypot: people never fill this hidden field
            return rest_ensure_response(['ok' => true, 'redirect' => home_url('/login/')]);
        }
        if (!self::allow('register', 6, HOUR_IN_SECONDS)) {
            return self::fail('Too many attempts. Please try again later.', 429);
        }
        $name = sanitize_text_field((string) ($p['name'] ?? ''));
        $email = sanitize_email((string) ($p['email'] ?? ''));
        $pass = (string) ($p['password'] ?? '');
        if (strlen($name) < 2) {
            return self::fail('Enter your full name.');
        }
        if (!is_email($email)) {
            return self::fail('Enter a valid email address.');
        }
        if (strlen($pass) < 8) {
            return self::fail('Choose a password with at least 8 characters.');
        }
        if (empty($p['agree'])) {
            return self::fail('Please accept the Terms and the Privacy Policy to continue.');
        }
        if (email_exists($email)) {
            return self::fail('An account with this email already exists. Sign in instead.', 409);
        }
        $base = sanitize_user(strtolower(strstr($email, '@', true)), true) ?: 'user';
        $login = $base;
        for ($i = 0; username_exists($login) && $i < 50; $i++) {
            $login = $base . wp_rand(100, 99999);
        }
        $parts = preg_split('/\s+/', $name, 2);
        $id = wp_insert_user([
            'user_login' => $login, 'user_email' => $email, 'user_pass' => $pass, 'display_name' => $name,
            'first_name' => $parts[0], 'last_name' => $parts[1] ?? '', 'role' => get_option('default_role', 'subscriber') ?: 'subscriber',
        ]);
        if (is_wp_error($id)) {
            return self::fail('We could not create your account. Please try again.');
        }
        wp_set_current_user($id);
        wp_set_auth_cookie($id, true, is_ssl());
        return rest_ensure_response(['ok' => true, 'redirect' => self::safe_redirect((string) ($p['redirect'] ?? ''))]);
    }

    public static function api_forgot(WP_REST_Request $request)
    {
        $p = self::body($request);
        if (!self::allow('forgot', 5, HOUR_IN_SECONDS)) {
            return self::fail('Too many attempts. Please try again later.', 429);
        }
        $email = sanitize_email((string) ($p['email'] ?? ''));
        if (!is_email($email)) {
            return self::fail('Enter the email address you signed up with.');
        }
        $user = get_user_by('email', $email);
        if ($user) {
            retrieve_password($user->user_login);
        }
        // Same answer either way, so nobody can test which emails have accounts.
        return rest_ensure_response(['ok' => true, 'message' => 'If that email has an account, a link to set a new password is on its way. Check your inbox and spam folder.']);
    }

    public static function api_reset(WP_REST_Request $request)
    {
        $p = self::body($request);
        if (!self::allow('reset', 10, HOUR_IN_SECONDS)) {
            return self::fail('Too many attempts. Please try again later.', 429);
        }
        $pass = (string) ($p['password'] ?? '');
        if (strlen($pass) < 8) {
            return self::fail('Choose a password with at least 8 characters.');
        }
        $user = check_password_reset_key((string) ($p['key'] ?? ''), (string) ($p['login'] ?? ''));
        if (is_wp_error($user)) {
            return self::fail('This link has expired or was already used. Ask for a new one.', 400);
        }
        reset_password($user, $pass);
        wp_set_current_user($user->ID);
        wp_set_auth_cookie($user->ID, true, is_ssl());
        return rest_ensure_response(['ok' => true, 'redirect' => home_url('/gpu24/')]);
    }

    public static function reset_mail($message, $key, $user_login, $user_data)
    {
        $link = add_query_arg(['key' => $key, 'login' => rawurlencode($user_login)], home_url('/reset/'));
        $name = $user_data->display_name ?: $user_login;
        return "Hi {$name},\r\n\r\nSomeone asked to reset the password for your " . self::company() . " account.\r\n\r\n"
            . "To choose a new password, open this link:\r\n{$link}\r\n\r\n"
            . "If this was not you, ignore this email and your password stays the same.\r\n\r\n" . self::company() . "\r\n" . home_url('/') . "\r\n";
    }
}
