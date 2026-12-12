<?php
/**
 * Plugin Name:       GPU24 Cloud
 * Plugin URI:        https://gpu24.cloud
 * Description:       GPU cloud console powered by RunPod. Separate user and admin panels (outside wp-admin), NGN billing with manual bank and Flutterwave deposits, analytics, and a customer REST API.
 * Version:           2.36.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            GPU24
 * License:           Proprietary
 * Text Domain:       gpu24-cloud
 */

if (!defined('ABSPATH')) {
    exit;
}

define('GPU24_VERSION', '2.36.2');
define('GPU24_FILE', __FILE__);
define('GPU24_DIR', plugin_dir_path(__FILE__));
define('GPU24_URL', plugin_dir_url(__FILE__));

require_once GPU24_DIR . 'includes/class-runpod.php';
require_once GPU24_DIR . 'includes/class-billing.php';
require_once GPU24_DIR . 'includes/class-deposits.php';
require_once GPU24_DIR . 'includes/class-analytics.php';
require_once GPU24_DIR . 'includes/class-models.php';
require_once GPU24_DIR . 'includes/class-assistant.php';
require_once GPU24_DIR . 'includes/class-push.php';
require_once GPU24_DIR . 'includes/class-auth.php';
require_once GPU24_DIR . 'includes/class-history.php';
require_once GPU24_DIR . 'includes/class-endpoints.php';
require_once GPU24_DIR . 'includes/class-rest.php';
require_once GPU24_DIR . 'includes/class-app.php';
require_once GPU24_DIR . 'includes/class-site.php';

/**
 * Money is stored as integer kobo (1 NGN = 100 kobo) everywhere.
 * RunPod bills in USD; prices are converted with the admin-set USD→NGN rate.
 */
final class GPU24_Cloud
{
    public static function init()
    {
        register_activation_hook(GPU24_FILE, [__CLASS__, 'activate']);
        register_deactivation_hook(GPU24_FILE, [__CLASS__, 'deactivate']);
        add_action('init', [__CLASS__, 'maybe_upgrade'], 1);

        GPU24_App::init();
        GPU24_Site::init();
        GPU24_REST::init();
        GPU24_Billing::init();
        GPU24_Push::init();
        GPU24_Auth::init();
    }

    public static function activate()
    {
        self::create_tables();
        GPU24_App::add_rewrite();
        flush_rewrite_rules();
        GPU24_Billing::schedule();
        if (!get_option('gpu24_settings')) {
            update_option('gpu24_settings', self::default_settings(), false);
        }
        update_option('gpu24_db_version', GPU24_VERSION, false);
    }

    public static function deactivate()
    {
        GPU24_Billing::unschedule();
        flush_rewrite_rules();
    }

    public static function maybe_upgrade()
    {
        if (get_option('gpu24_db_version') !== GPU24_VERSION) {
            self::create_tables();
            GPU24_Models::merge_defaults();
            GPU24_Push::schedule();
            // Rewrite rules for /gpu24/ and /gpu24/admin/ must exist on the live site after upgrade.
            GPU24_App::add_rewrite();
            flush_rewrite_rules(false);
            update_option('gpu24_db_version', GPU24_VERSION, false);
        }
    }

    public static function default_settings()
    {
        return [
            'api_key'            => '',
            'markup_percent'     => 30,
            'usd_ngn_rate'       => 1600,
            'images'             => "runpod/pytorch:2.4.0-py3.11-cuda12.4.1-devel-ubuntu22.04\nrunpod/comfyui:latest\nrunpod/stable-diffusion:latest",
            'company'            => 'GPU24',
            'support_email'      => get_option('admin_email'),
            'whatsapp'           => '',
            'telegram'           => '',
            'container_disk_max' => 200,
            'volume_max'         => 500,
            'deposit_min_naira'  => 1000,
            'bank_accounts'      => '',
            'flw_public_key'     => '',
            'flw_secret_key'     => '',
            'flw_webhook_hash'   => '',
            'anthropic_key'      => '',
            'account_key'        => '',
            'volume_usd_gb_month' => 0.20,
            'volume_run_usd_gb_month' => 0.10,
        ];
    }

    public static function settings()
    {
        return wp_parse_args(get_option('gpu24_settings', []), self::default_settings());
    }

    public static function images($settings = null)
    {
        $settings = $settings ?: self::settings();
        $lines = preg_split('/\r\n|\r|\n/', (string) $settings['images']);
        return array_values(array_filter(array_map('trim', $lines)));
    }

    /** Bank accounts entered as "Bank | Account name | Account number", one per line. */
    public static function bank_accounts($settings = null)
    {
        $settings = $settings ?: self::settings();
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) $settings['bank_accounts']) as $line) {
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) >= 3 && $parts[0] !== '' && $parts[2] !== '') {
                $out[] = ['bank' => $parts[0], 'name' => $parts[1], 'number' => $parts[2]];
            }
        }
        return $out;
    }

    /** Template allow-list plus every Models Lab image. */
    public static function allowed_images($settings = null)
    {
        return array_values(array_unique(array_merge(self::images($settings), GPU24_Models::market_images())));
    }

    public static function client()
    {
        return new GPU24_RunPod((string) self::settings()['api_key']);
    }

    /** RunPod USD/hour → customer price in kobo per hour, with markup and FX. */
    public static function sell_kobo($usd_per_hour)
    {
        $s = self::settings();
        $markup = (float) $s['markup_percent'];
        $rate = (float) $s['usd_ngn_rate'];
        return (int) ceil((float) $usd_per_hour * $rate * 100 * (1 + $markup / 100));
    }

    /** Customer price in kobo per GB per hour for a pod volume, while running or while stopped. */
    public static function volume_kobo_gb_hour($running = true)
    {
        $s = self::settings();
        $usd = (float) $s[$running ? 'volume_run_usd_gb_month' : 'volume_usd_gb_month'];
        return $usd / 730 * (float) $s['usd_ngn_rate'] * 100 * (1 + (float) $s['markup_percent'] / 100);
    }

    /** Customer price in kobo per GB for 30 days of saved storage while a pod is paused. */
    public static function volume_kobo_gb_month()
    {
        $s = self::settings();
        return (float) $s['volume_usd_gb_month'] * (float) $s['usd_ngn_rate'] * 100 * (1 + (float) $s['markup_percent'] / 100);
    }

    /** GPU catalogue from RunPod, cached 10 minutes. */
    public static function catalog($force = false)
    {
        $cache = get_transient('gpu24_catalog');
        if (!$force && is_array($cache)) {
            return $cache;
        }
        $raw = self::client()->list_gpus();
        if (is_wp_error($raw)) {
            return $raw;
        }
        $items = [];
        foreach ((array) $raw as $gpu) {
            $secure    = !empty($gpu['secure']) ? (float) ($gpu['price']['secure'] ?? 0) : 0;
            $community = !empty($gpu['community']) ? (float) ($gpu['price']['community'] ?? 0) : 0;
            if ($secure <= 0 && $community <= 0) {
                continue;
            }
            $items[] = [
                'id'              => (string) $gpu['id'],
                'name'            => (string) ($gpu['name'] ?? $gpu['id']),
                'memory_gb'       => (int) ($gpu['memory'] ?? 0),
                'max_secure'      => (int) ($gpu['maxCount']['secure'] ?? 0),
                'max_community'   => (int) ($gpu['maxCount']['community'] ?? 0),
                'availability'    => (string) ($gpu['availability'] ?? ''),
                'pool'            => (string) ($gpu['pool'] ?? ''),
                'serverless_kobo' => !empty($gpu['price']['serverless']) ? self::sell_kobo((float) $gpu['price']['serverless']) : null,
                'raw_secure'      => $secure,
                'raw_community'   => $community,
                'secure_kobo'     => $secure > 0 ? self::sell_kobo($secure) : null,
                'community_kobo'  => $community > 0 ? self::sell_kobo($community) : null,
            ];
        }
        set_transient('gpu24_catalog', $items, 10 * MINUTE_IN_SECONDS);
        return $items;
    }

    public static function find_gpu($id, $cloud)
    {
        $catalog = self::catalog();
        if (is_wp_error($catalog)) {
            return $catalog;
        }
        foreach ($catalog as $gpu) {
            if ($gpu['id'] === $id) {
                $kobo = $cloud === 'COMMUNITY' ? $gpu['community_kobo'] : $gpu['secure_kobo'];
                return $kobo ? array_merge($gpu, ['sell_kobo' => $kobo]) : null;
            }
        }
        return null;
    }

    private static function create_tables()
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $p = $wpdb->prefix;

        dbDelta("CREATE TABLE {$p}gpu24_pods (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            pod_id varchar(64) NOT NULL,
            name varchar(190) NOT NULL DEFAULT '',
            gpu_id varchar(120) NOT NULL DEFAULT '',
            gpu_name varchar(190) NOT NULL DEFAULT '',
            gpu_count tinyint(3) unsigned NOT NULL DEFAULT 1,
            cloud_type varchar(20) NOT NULL DEFAULT 'SECURE',
            rate_cents int(10) unsigned NOT NULL DEFAULT 0,
            status varchar(40) NOT NULL DEFAULT 'PENDING',
            image varchar(255) NOT NULL DEFAULT '',
            ports varchar(255) NOT NULL DEFAULT '',
            volume_gb int(10) unsigned NOT NULL DEFAULT 0,
            volume_billed_at datetime NULL,
            storage_paid_until datetime NULL,
            secret varchar(64) NOT NULL DEFAULT '',
            model_id varchar(64) NOT NULL DEFAULT '',
            created_at datetime NOT NULL,
            last_billed_at datetime NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY pod_id (pod_id)
        ) {$charset};");

        dbDelta("CREATE TABLE {$p}gpu24_transactions (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            amount_cents bigint(20) NOT NULL,
            type varchar(30) NOT NULL,
            note varchar(255) NOT NULL DEFAULT '',
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY created_at (created_at)
        ) {$charset};");

        dbDelta("CREATE TABLE {$p}gpu24_history (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            endpoint_id varchar(64) NOT NULL DEFAULT '',
            title varchar(190) NOT NULL DEFAULT '',
            job_id varchar(120) NOT NULL DEFAULT '',
            status varchar(30) NOT NULL DEFAULT 'IN_QUEUE',
            input mediumtext NULL,
            output mediumtext NULL,
            media_url varchar(500) NOT NULL DEFAULT '',
            media_type varchar(20) NOT NULL DEFAULT '',
            created_at datetime NOT NULL,
            finished_at datetime NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY job_id (job_id)
        ) {$charset};");

        dbDelta("CREATE TABLE {$p}gpu24_deposits (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            method varchar(20) NOT NULL,
            tx_ref varchar(64) NOT NULL,
            amount_kobo bigint(20) unsigned NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'pending',
            bank varchar(120) NOT NULL DEFAULT '',
            sender_name varchar(120) NOT NULL DEFAULT '',
            reference varchar(120) NOT NULL DEFAULT '',
            flw_id varchar(64) NOT NULL DEFAULT '',
            decided_by bigint(20) unsigned NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY tx_ref (tx_ref),
            KEY user_id (user_id),
            KEY status (status)
        ) {$charset};");
    }
}

GPU24_Cloud::init();
