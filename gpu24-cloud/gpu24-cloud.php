<?php
/**
 * Plugin Name:       GPU24 Cloud
 * Plugin URI:        https://gpu24.cloud
 * Description:       GPU cloud console powered by the RunPod API. Separate user and admin panels (outside wp-admin), billing, and a customer REST API.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            GPU24
 * License:           Proprietary
 * Text Domain:       gpu24-cloud
 */

if (!defined('ABSPATH')) {
    exit;
}

define('GPU24_VERSION', '1.0.0');
define('GPU24_FILE', __FILE__);
define('GPU24_DIR', plugin_dir_path(__FILE__));
define('GPU24_URL', plugin_dir_url(__FILE__));

require_once GPU24_DIR . 'includes/class-runpod.php';
require_once GPU24_DIR . 'includes/class-billing.php';
require_once GPU24_DIR . 'includes/class-auth.php';
require_once GPU24_DIR . 'includes/class-rest.php';
require_once GPU24_DIR . 'includes/class-app.php';

final class GPU24_Cloud
{
    public static function init()
    {
        register_activation_hook(GPU24_FILE, [__CLASS__, 'activate']);
        register_deactivation_hook(GPU24_FILE, [__CLASS__, 'deactivate']);
        add_action('init', [__CLASS__, 'maybe_upgrade'], 1);

        GPU24_App::init();
        GPU24_REST::init();
        GPU24_Billing::init();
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
            update_option('gpu24_db_version', GPU24_VERSION, false);
        }
    }

    public static function default_settings()
    {
        return [
            'api_key'             => '',
            'markup_percent'      => 30,
            'images'              => "runpod/pytorch:2.4.0-py3.11-cuda12.4.1-devel-ubuntu22.04\nrunpod/comfyui:latest\nrunpod/stable-diffusion:latest",
            'support_email'       => get_option('admin_email'),
            'company'             => 'GPU24',
            'container_disk_max'  => 200,
            'volume_max'          => 500,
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

    public static function client()
    {
        return new GPU24_RunPod((string) self::settings()['api_key']);
    }

    /** Converts a RunPod USD/hour price into the customer price in cents, including markup. */
    public static function sell_cents($usd_per_hour)
    {
        $markup = (float) self::settings()['markup_percent'];
        return (int) ceil((float) $usd_per_hour * 100 * (1 + $markup / 100));
    }

    /**
     * GPU catalogue from RunPod, cached for 10 minutes.
     * Each item carries the sell price; raw RunPod cost is included only for admins.
     */
    public static function catalog($force = false)
    {
        $cache = get_transient('gpu24_catalog');
        if (!$force && is_array($cache)) {
            $items = $cache;
        } else {
            $raw = self::client()->list_gpus();
            if (is_wp_error($raw)) {
                return $raw;
            }
            $items = [];
            foreach ($raw as $gpu) {
                $secure = (float) ($gpu['securePrice'] ?? 0);
                $community = (float) ($gpu['communityPrice'] ?? 0);
                if ($secure <= 0 && $community <= 0) {
                    continue;
                }
                $items[] = [
                    'id'                => (string) $gpu['id'],
                    'name'              => (string) ($gpu['displayName'] ?? $gpu['id']),
                    'memory_gb'         => (int) ($gpu['memoryInGb'] ?? 0),
                    'raw_secure'        => $secure,
                    'raw_community'     => $community,
                    'secure_cents'      => $secure > 0 ? self::sell_cents($secure) : null,
                    'community_cents'   => $community > 0 ? self::sell_cents($community) : null,
                ];
            }
            set_transient('gpu24_catalog', $items, 10 * MINUTE_IN_SECONDS);
        }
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
                $cents = $cloud === 'COMMUNITY' ? $gpu['community_cents'] : $gpu['secure_cents'];
                return $cents ? array_merge($gpu, ['sell_cents' => $cents]) : null;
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
            KEY user_id (user_id)
        ) {$charset};");
    }
}

GPU24_Cloud::init();
