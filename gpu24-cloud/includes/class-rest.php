<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * REST API under /wp-json/gpu24/v1. Used by the console and by customers
 * (Authorization: Bearer g24_live_...).
 */
class GPU24_REST
{
    const NS = 'gpu24/v1';

    public static function init()
    {
        add_action('rest_api_init', [__CLASS__, 'routes']);
    }

    public static function user_ok()
    {
        return is_user_logged_in();
    }

    public static function admin_ok()
    {
        return current_user_can('manage_options');
    }

    private static function error($code, $message, $status = 400)
    {
        return new WP_Error($code, $message, ['status' => $status]);
    }

    private static function body(WP_REST_Request $request)
    {
        $json = $request->get_json_params();
        return is_array($json) ? $json : $request->get_params();
    }

    public static function routes()
    {
        $ns = self::NS;

        register_rest_route($ns, '/me', [
            'methods' => 'GET', 'callback' => [__CLASS__, 'me'], 'permission_callback' => [__CLASS__, 'user_ok'],
        ]);
        register_rest_route($ns, '/gpus', [
            'methods' => 'GET', 'callback' => [__CLASS__, 'gpus'], 'permission_callback' => '__return_true',
        ]);
        register_rest_route($ns, '/pods', [
            ['methods' => 'GET', 'callback' => [__CLASS__, 'pods_index'], 'permission_callback' => [__CLASS__, 'user_ok']],
            ['methods' => 'POST', 'callback' => [__CLASS__, 'pods_store'], 'permission_callback' => [__CLASS__, 'user_ok']],
        ]);
        register_rest_route($ns, '/pods/(?P<id>[A-Za-z0-9_-]+)', [
            ['methods' => 'GET', 'callback' => [__CLASS__, 'pods_show'], 'permission_callback' => [__CLASS__, 'user_ok']],
            ['methods' => 'DELETE', 'callback' => [__CLASS__, 'pods_destroy'], 'permission_callback' => [__CLASS__, 'user_ok']],
        ]);
        register_rest_route($ns, '/pods/(?P<id>[A-Za-z0-9_-]+)/(?P<action>start|stop)', [
            'methods' => 'POST', 'callback' => [__CLASS__, 'pods_action'], 'permission_callback' => [__CLASS__, 'user_ok'],
        ]);
        register_rest_route($ns, '/transactions', [
            'methods' => 'GET', 'callback' => [__CLASS__, 'transactions'], 'permission_callback' => [__CLASS__, 'user_ok'],
        ]);
        register_rest_route($ns, '/keys', [
            ['methods' => 'GET', 'callback' => [__CLASS__, 'keys_index'], 'permission_callback' => [__CLASS__, 'user_ok']],
            ['methods' => 'POST', 'callback' => [__CLASS__, 'keys_store'], 'permission_callback' => [__CLASS__, 'user_ok']],
        ]);
        register_rest_route($ns, '/keys/(?P<id>[a-f0-9]{16})', [
            'methods' => 'DELETE', 'callback' => [__CLASS__, 'keys_destroy'], 'permission_callback' => [__CLASS__, 'user_ok'],
        ]);

        // Admin
        register_rest_route($ns, '/admin/overview', [
            'methods' => 'GET', 'callback' => [__CLASS__, 'admin_overview'], 'permission_callback' => [__CLASS__, 'admin_ok'],
        ]);
        register_rest_route($ns, '/admin/users', [
            'methods' => 'GET', 'callback' => [__CLASS__, 'admin_users'], 'permission_callback' => [__CLASS__, 'admin_ok'],
        ]);
        register_rest_route($ns, '/admin/users/(?P<id>\d+)/credit', [
            'methods' => 'POST', 'callback' => [__CLASS__, 'admin_credit'], 'permission_callback' => [__CLASS__, 'admin_ok'],
        ]);
        register_rest_route($ns, '/admin/pods', [
            'methods' => 'GET', 'callback' => [__CLASS__, 'admin_pods'], 'permission_callback' => [__CLASS__, 'admin_ok'],
        ]);
        register_rest_route($ns, '/admin/transactions', [
            'methods' => 'GET', 'callback' => [__CLASS__, 'admin_transactions'], 'permission_callback' => [__CLASS__, 'admin_ok'],
        ]);
        register_rest_route($ns, '/admin/settings', [
            ['methods' => 'GET', 'callback' => [__CLASS__, 'admin_settings_get'], 'permission_callback' => [__CLASS__, 'admin_ok']],
            ['methods' => 'POST', 'callback' => [__CLASS__, 'admin_settings_save'], 'permission_callback' => [__CLASS__, 'admin_ok']],
        ]);
        register_rest_route($ns, '/admin/settings/test', [
            'methods' => 'POST', 'callback' => [__CLASS__, 'admin_settings_test'], 'permission_callback' => [__CLASS__, 'admin_ok'],
        ]);
    }

    /* ---------- Account ---------- */

    public static function me()
    {
        $user = wp_get_current_user();
        $s    = GPU24_Cloud::settings();
        return rest_ensure_response([
            'id'            => (int) $user->ID,
            'name'          => $user->display_name,
            'email'         => $user->user_email,
            'is_admin'      => current_user_can('manage_options'),
            'balance_cents' => GPU24_Billing::balance($user->ID),
            'images'        => GPU24_Cloud::images($s),
            'company'       => $s['company'],
            'support_email' => $s['support_email'],
            'api_key_count' => count(GPU24_Auth::get_keys($user->ID)),
        ]);
    }

    public static function gpus()
    {
        $catalog = GPU24_Cloud::catalog();
        if (is_wp_error($catalog)) {
            return $catalog;
        }
        $is_admin = current_user_can('manage_options');
        $items = array_map(function ($gpu) use ($is_admin) {
            $item = [
                'id'              => $gpu['id'],
                'name'            => $gpu['name'],
                'memory_gb'       => $gpu['memory_gb'],
                'secure_cents'    => $gpu['secure_cents'],
                'community_cents' => $gpu['community_cents'],
            ];
            if ($is_admin) {
                $item['raw_secure'] = $gpu['raw_secure'];
                $item['raw_community'] = $gpu['raw_community'];
            }
            return $item;
        }, $catalog);
        return rest_ensure_response(['gpus' => $items]);
    }

    /* ---------- Pods ---------- */

    private static function find_pod($pod_id)
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}gpu24_pods WHERE pod_id = %s", $pod_id
        ));
        if (!$row) {
            return self::error('gpu24_not_found', 'Pod not found.', 404);
        }
        if ((int) $row->user_id !== get_current_user_id() && !current_user_can('manage_options')) {
            return self::error('gpu24_forbidden', 'Pod not found.', 404);
        }
        return $row;
    }

    public static function format_pod($row)
    {
        $ports = $row->ports ? array_values(array_filter(explode(',', $row->ports))) : [];
        $connect = [];
        foreach ($ports as $port) {
            [$number, $proto] = array_pad(explode('/', $port), 2, 'tcp');
            $connect[] = [
                'port'  => (int) $number,
                'proto' => $proto,
                'url'   => $proto === 'http' ? 'https://' . $row->pod_id . '-' . $number . '.proxy.runpod.net' : null,
            ];
        }
        return [
            'id'            => $row->pod_id,
            'name'          => $row->name,
            'user_id'       => (int) $row->user_id,
            'gpu_id'        => $row->gpu_id,
            'gpu_name'      => $row->gpu_name,
            'gpu_count'     => (int) $row->gpu_count,
            'cloud_type'    => $row->cloud_type,
            'rate_cents'    => (int) $row->rate_cents,
            'status'        => $row->status,
            'image'         => $row->image,
            'connect'       => $connect,
            'created_at'    => $row->created_at,
        ];
    }

    public static function pods_index(WP_REST_Request $request)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'gpu24_pods';
        if ($request->get_param('scope') === 'all' && current_user_can('manage_options')) {
            $rows = $wpdb->get_results("SELECT * FROM {$table} ORDER BY created_at DESC LIMIT 200");
        } else {
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$table} WHERE user_id = %d ORDER BY created_at DESC LIMIT 200", get_current_user_id()
            ));
        }
        return rest_ensure_response(['pods' => array_map([__CLASS__, 'format_pod'], $rows)]);
    }

    public static function pods_show(WP_REST_Request $request)
    {
        $row = self::find_pod($request['id']);
        if (is_wp_error($row)) {
            return $row;
        }
        $remote = GPU24_Cloud::client()->get_pod($row->pod_id);
        $extra  = [];
        if (!is_wp_error($remote)) {
            $extra = [
                'public_ip'    => $remote['publicIp'] ?? null,
                'port_mappings'=> $remote['portMappings'] ?? null,
                'cost_per_hr'  => $remote['costPerHr'] ?? null,
                'uptime_s'     => $remote['uptimeSeconds'] ?? null,
            ];
            $status = strtoupper((string) ($remote['desiredStatus'] ?? $row->status));
            if ($status !== $row->status) {
                global $wpdb;
                $wpdb->update($wpdb->prefix . 'gpu24_pods', ['status' => $status], ['id' => $row->id]);
                $row->status = $status;
            }
        }
        return rest_ensure_response(array_merge(self::format_pod($row), $extra));
    }

    public static function pods_store(WP_REST_Request $request)
    {
        $p = self::body($request);
        $s = GPU24_Cloud::settings();

        $gpu_id = sanitize_text_field((string) ($p['gpu_id'] ?? ''));
        $count  = max(1, min(8, (int) ($p['gpu_count'] ?? 1)));
        $cloud  = strtoupper((string) ($p['cloud_type'] ?? 'SECURE'));
        if (!in_array($cloud, ['SECURE', 'COMMUNITY'], true)) {
            return self::error('gpu24_invalid', 'Choose a valid cloud type.');
        }

        $image = trim((string) ($p['image'] ?? ''));
        if (!in_array($image, GPU24_Cloud::images($s), true)) {
            return self::error('gpu24_invalid', 'Choose an image from the list.');
        }

        $name = substr(sanitize_text_field((string) ($p['name'] ?? '')) ?: 'gpu24-pod', 0, 64);
        $disk = max(20, min((int) $s['container_disk_max'], (int) ($p['container_disk'] ?? 50)));
        $vol  = max(0, min((int) $s['volume_max'], (int) ($p['volume'] ?? 20)));

        $ports = [];
        foreach ((array) ($p['ports'] ?? []) as $port) {
            $port = sanitize_text_field((string) $port);
            if (preg_match('#^\d{2,5}/(http|tcp)$#', $port)) {
                $ports[] = $port;
            }
        }
        $ports = array_slice(array_values(array_unique($ports)), 0, 5);

        $gpu = GPU24_Cloud::find_gpu($gpu_id, $cloud);
        if (is_wp_error($gpu)) {
            return $gpu;
        }
        if (!$gpu) {
            return self::error('gpu24_invalid', 'That GPU is not available in this cloud right now.', 404);
        }

        $rate = $gpu['sell_cents'] * $count;
        $uid  = get_current_user_id();
        if (GPU24_Billing::balance($uid) < $rate) {
            return self::error(
                'gpu24_insufficient_funds',
                sprintf('Insufficient balance. One hour of this configuration costs $%0.2f. Add credit first.', $rate / 100),
                402
            );
        }

        $client = GPU24_Cloud::client();
        $pod = $client->create_pod([
            'name'              => $name,
            'imageName'         => $image,
            'gpuTypeIds'        => [$gpu_id],
            'gpuCount'          => $count,
            'cloudType'         => $cloud,
            'containerDiskInGb' => $disk,
            'volumeInGb'        => $vol,
            'volumeMountPath'   => '/workspace',
            'ports'             => $ports,
            'env'               => new stdClass(),
        ]);
        if (is_wp_error($pod)) {
            return $pod;
        }
        if (empty($pod['id'])) {
            return self::error('gpu24_upstream', 'RunPod did not return a pod id.', 502);
        }

        global $wpdb;
        $now = current_time('mysql', true);
        $wpdb->insert($wpdb->prefix . 'gpu24_pods', [
            'user_id'        => $uid,
            'pod_id'         => (string) $pod['id'],
            'name'           => $name,
            'gpu_id'         => $gpu_id,
            'gpu_name'       => $gpu['name'],
            'gpu_count'      => $count,
            'cloud_type'     => $cloud,
            'rate_cents'     => $rate,
            'status'         => strtoupper((string) ($pod['desiredStatus'] ?? 'RUNNING')),
            'image'          => $image,
            'ports'          => implode(',', $ports),
            'created_at'     => $now,
            'last_billed_at' => $now,
        ]);

        $row = self::find_pod((string) $pod['id']);
        return rest_ensure_response(self::format_pod($row));
    }

    public static function pods_action(WP_REST_Request $request)
    {
        $row = self::find_pod($request['id']);
        if (is_wp_error($row)) {
            return $row;
        }
        global $wpdb;
        $table  = $wpdb->prefix . 'gpu24_pods';
        $client = GPU24_Cloud::client();

        if ($request['action'] === 'start') {
            if (GPU24_Billing::balance($row->user_id) < (int) $row->rate_cents) {
                return self::error('gpu24_insufficient_funds', 'Add credit before starting this pod.', 402);
            }
            $res = $client->start_pod($row->pod_id);
            if (is_wp_error($res)) {
                return $res;
            }
            $wpdb->update($table, ['status' => 'RUNNING', 'last_billed_at' => current_time('mysql', true)], ['id' => $row->id]);
        } else {
            $res = $client->stop_pod($row->pod_id);
            if (is_wp_error($res)) {
                return $res;
            }
            $wpdb->update($table, ['status' => 'EXITED', 'last_billed_at' => null], ['id' => $row->id]);
        }

        return rest_ensure_response(self::format_pod(self::find_pod($row->pod_id)));
    }

    public static function pods_destroy(WP_REST_Request $request)
    {
        $row = self::find_pod($request['id']);
        if (is_wp_error($row)) {
            return $row;
        }
        $res = GPU24_Cloud::client()->delete_pod($row->pod_id);
        if (is_wp_error($res) && $res->get_error_data()['status'] !== 404) {
            return $res;
        }
        global $wpdb;
        $wpdb->update($wpdb->prefix . 'gpu24_pods', ['status' => 'TERMINATED', 'last_billed_at' => null], ['id' => $row->id]);
        return rest_ensure_response(['deleted' => true, 'id' => $row->pod_id]);
    }

    /* ---------- Billing ---------- */

    private static function format_tx($r)
    {
        return [
            'id'           => (int) $r->id,
            'user_id'      => (int) $r->user_id,
            'amount_cents' => (int) $r->amount_cents,
            'type'         => $r->type,
            'note'         => $r->note,
            'created_at'   => $r->created_at,
        ];
    }

    public static function transactions()
    {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}gpu24_transactions WHERE user_id = %d ORDER BY created_at DESC LIMIT 100",
            get_current_user_id()
        ));
        return rest_ensure_response(['transactions' => array_map([__CLASS__, 'format_tx'], $rows)]);
    }

    /* ---------- API keys ---------- */

    public static function keys_index()
    {
        $keys = array_map(function ($k) {
            return ['id' => $k['id'], 'label' => $k['label'], 'prefix' => $k['prefix'], 'created' => $k['created'], 'last_used' => $k['last_used']];
        }, GPU24_Auth::get_keys(get_current_user_id()));
        return rest_ensure_response(['keys' => array_values($keys)]);
    }

    public static function keys_store(WP_REST_Request $request)
    {
        $p = self::body($request);
        $label = trim((string) ($p['label'] ?? ''));
        if ($label === '') {
            return self::error('gpu24_invalid', 'Give the key a label.');
        }
        if (count(GPU24_Auth::get_keys(get_current_user_id())) >= 10) {
            return self::error('gpu24_limit', 'You can have up to 10 API keys.');
        }
        return rest_ensure_response(GPU24_Auth::create_key(get_current_user_id(), $label));
    }

    public static function keys_destroy(WP_REST_Request $request)
    {
        if (!GPU24_Auth::delete_key(get_current_user_id(), $request['id'])) {
            return self::error('gpu24_not_found', 'API key not found.', 404);
        }
        return rest_ensure_response(['deleted' => true]);
    }

    /* ---------- Admin ---------- */

    public static function admin_overview()
    {
        global $wpdb;
        $t = $wpdb->prefix . 'gpu24_transactions';
        $counts = count_users();
        $running = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}gpu24_pods WHERE status = 'RUNNING'");
        $liabilities = (int) $wpdb->get_var("SELECT COALESCE(SUM(CAST(meta_value AS SIGNED)),0) FROM {$wpdb->usermeta} WHERE meta_key = 'gpu24_balance_cents'");
        $revenue = (int) $wpdb->get_var("SELECT COALESCE(-SUM(amount_cents),0) FROM {$t} WHERE type = 'usage' AND created_at >= (UTC_TIMESTAMP() - INTERVAL 30 DAY)");
        $recent = $wpdb->get_results("SELECT * FROM {$t} ORDER BY created_at DESC LIMIT 10");

        return rest_ensure_response([
            'users'             => (int) ($counts['total_users'] ?? 0),
            'running_pods'      => $running,
            'liability_cents'   => $liabilities,
            'revenue_30d_cents' => $revenue,
            'recent'            => array_map([__CLASS__, 'format_tx'], $recent),
        ]);
    }

    public static function admin_users()
    {
        global $wpdb;
        $users = get_users(['number' => 200, 'orderby' => 'registered', 'order' => 'DESC']);
        $counts = $wpdb->get_results("SELECT user_id, COUNT(*) AS n FROM {$wpdb->prefix}gpu24_pods WHERE status = 'RUNNING' GROUP BY user_id", OBJECT_K);
        $out = array_map(function ($u) use ($counts) {
            return [
                'id'            => (int) $u->ID,
                'name'          => $u->display_name,
                'email'         => $u->user_email,
                'balance_cents' => GPU24_Billing::balance($u->ID),
                'running_pods'  => isset($counts[$u->ID]) ? (int) $counts[$u->ID]->n : 0,
                'registered'    => $u->user_registered,
            ];
        }, $users);
        return rest_ensure_response(['users' => $out]);
    }

    public static function admin_credit(WP_REST_Request $request)
    {
        $p = self::body($request);
        $user = get_userdata((int) $request['id']);
        if (!$user) {
            return self::error('gpu24_not_found', 'User not found.', 404);
        }
        $amount = (int) ($p['amount_cents'] ?? 0);
        if ($amount === 0 || abs($amount) > 1000000) {
            return self::error('gpu24_invalid', 'Enter a non-zero amount up to $10,000.');
        }
        $balance = GPU24_Billing::adjust($user->ID, $amount, 'credit', (string) ($p['note'] ?? 'Admin adjustment'));
        return rest_ensure_response(['balance_cents' => $balance]);
    }

    public static function admin_pods()
    {
        return self::pods_index(new WP_REST_Request('GET', '', ['scope' => 'all']));
    }

    public static function admin_transactions()
    {
        global $wpdb;
        $rows = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}gpu24_transactions ORDER BY created_at DESC LIMIT 200");
        return rest_ensure_response(['transactions' => array_map([__CLASS__, 'format_tx'], $rows)]);
    }

    public static function admin_settings_get()
    {
        $s = GPU24_Cloud::settings();
        $key = (string) $s['api_key'];
        return rest_ensure_response([
            'api_key_masked'     => $key !== '' ? substr($key, 0, 4) . str_repeat('•', 12) . substr($key, -4) : '',
            'markup_percent'     => (float) $s['markup_percent'],
            'images'             => (string) $s['images'],
            'support_email'      => (string) $s['support_email'],
            'company'            => (string) $s['company'],
            'container_disk_max' => (int) $s['container_disk_max'],
            'volume_max'         => (int) $s['volume_max'],
        ]);
    }

    public static function admin_settings_save(WP_REST_Request $request)
    {
        $p = self::body($request);
        $s = GPU24_Cloud::settings();

        if (isset($p['api_key']) && trim((string) $p['api_key']) !== '') {
            $s['api_key'] = trim((string) $p['api_key']);
            delete_transient('gpu24_catalog');
        }
        if (isset($p['markup_percent'])) {
            $s['markup_percent'] = max(0, min(500, (float) $p['markup_percent']));
            delete_transient('gpu24_catalog');
        }
        if (isset($p['images'])) {
            $s['images'] = sanitize_textarea_field((string) $p['images']);
        }
        if (isset($p['support_email'])) {
            $s['support_email'] = sanitize_email((string) $p['support_email']);
        }
        if (isset($p['company'])) {
            $s['company'] = sanitize_text_field((string) $p['company']);
        }
        if (isset($p['container_disk_max'])) {
            $s['container_disk_max'] = max(20, min(1000, (int) $p['container_disk_max']));
        }
        if (isset($p['volume_max'])) {
            $s['volume_max'] = max(0, min(5000, (int) $p['volume_max']));
        }

        update_option('gpu24_settings', $s, false);
        return self::admin_settings_get();
    }

    public static function admin_settings_test()
    {
        delete_transient('gpu24_catalog');
        $catalog = GPU24_Cloud::catalog(true);
        if (is_wp_error($catalog)) {
            return $catalog;
        }
        return rest_ensure_response(['ok' => true, 'gpu_types' => count($catalog)]);
    }
}
