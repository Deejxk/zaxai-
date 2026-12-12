<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * REST API under /wp-json/gpu24/v1. Used by the console and by customers
 * (Authorization: Bearer g24_live_...). All money is integer kobo.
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
        $u = [__CLASS__, 'user_ok'];
        $a = [__CLASS__, 'admin_ok'];

        register_rest_route($ns, '/me', [
            ['methods' => 'GET', 'callback' => [__CLASS__, 'me'], 'permission_callback' => $u],
            ['methods' => 'POST', 'callback' => [__CLASS__, 'me_update'], 'permission_callback' => $u],
        ]);
        register_rest_route($ns, '/me/password', ['methods' => 'POST', 'callback' => [__CLASS__, 'me_password'], 'permission_callback' => $u]);
        register_rest_route($ns, '/gpus', ['methods' => 'GET', 'callback' => [__CLASS__, 'gpus'], 'permission_callback' => $u]);

        register_rest_route($ns, '/pods', [
            ['methods' => 'GET', 'callback' => [__CLASS__, 'pods_index'], 'permission_callback' => $u],
            ['methods' => 'POST', 'callback' => [__CLASS__, 'pods_store'], 'permission_callback' => $u],
        ]);
        register_rest_route($ns, '/pods/(?P<id>[A-Za-z0-9_-]+)', [
            ['methods' => 'GET', 'callback' => [__CLASS__, 'pods_show'], 'permission_callback' => $u],
            ['methods' => 'DELETE', 'callback' => [__CLASS__, 'pods_destroy'], 'permission_callback' => $u],
        ]);
        register_rest_route($ns, '/open/(?P<id>[A-Za-z0-9]+)/(?P<port>\d{2,5})', [
            'methods' => 'GET', 'callback' => [__CLASS__, 'open_check'], 'permission_callback' => '__return_true',
        ]);
        register_rest_route($ns, '/pods/(?P<id>[A-Za-z0-9_-]+)/move', ['methods' => 'POST', 'callback' => [__CLASS__, 'pods_move'], 'permission_callback' => $u]);
        register_rest_route($ns, '/pods/(?P<id>[A-Za-z0-9_-]+)/ready', ['methods' => 'GET', 'callback' => [__CLASS__, 'pods_ready'], 'permission_callback' => $u]);
        register_rest_route($ns, '/pods/(?P<id>[A-Za-z0-9]+)/proxy/(?P<port>\d{2,5})(?P<path>/.*)?', [
            'methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], 'callback' => [__CLASS__, 'pods_proxy'], 'permission_callback' => [__CLASS__, 'proxy_allowed'],
        ]);
        register_rest_route($ns, '/pods/(?P<id>[A-Za-z0-9_-]+)/live', ['methods' => 'GET', 'callback' => [__CLASS__, 'pods_live'], 'permission_callback' => $u]);
        register_rest_route($ns, '/pods/(?P<id>[A-Za-z0-9_-]+)/logs', [
            'methods' => 'GET', 'callback' => [__CLASS__, 'pods_logs'], 'permission_callback' => $u,
        ]);
        register_rest_route($ns, '/pods/(?P<id>[A-Za-z0-9_-]+)/metrics', [
            'methods' => 'GET', 'callback' => [__CLASS__, 'pods_metrics'], 'permission_callback' => $u,
        ]);
        register_rest_route($ns, '/pods/(?P<id>[A-Za-z0-9_-]+)/(?P<action>start|stop|pause|resume)', [
            'methods' => 'POST', 'callback' => [__CLASS__, 'pods_action'], 'permission_callback' => $u,
        ]);

        register_rest_route($ns, '/history', ['methods' => 'GET', 'callback' => ['GPU24_History', 'index'], 'permission_callback' => $u]);
        register_rest_route($ns, '/history/(?P<id>\\d+)', [
            ['methods' => 'GET', 'callback' => ['GPU24_History', 'show'], 'permission_callback' => $u],
            ['methods' => 'DELETE', 'callback' => ['GPU24_History', 'destroy'], 'permission_callback' => $u],
        ]);

        register_rest_route($ns, '/endpoints', [
            ['methods' => 'GET', 'callback' => ['GPU24_Endpoints', 'index'], 'permission_callback' => $u],
            ['methods' => 'POST', 'callback' => ['GPU24_Endpoints', 'store'], 'permission_callback' => $u],
        ]);
        register_rest_route($ns, '/endpoints/(?P<id>[A-Za-z0-9_-]+)', [
            ['methods' => 'GET', 'callback' => ['GPU24_Endpoints', 'show'], 'permission_callback' => $u],
            ['methods' => 'PATCH', 'callback' => ['GPU24_Endpoints', 'update'], 'permission_callback' => $u],
            ['methods' => 'DELETE', 'callback' => ['GPU24_Endpoints', 'destroy'], 'permission_callback' => $u],
        ]);
        register_rest_route($ns, '/endpoints/(?P<id>[A-Za-z0-9_-]+)/(?P<action>pause|resume)', ['methods' => 'POST', 'callback' => ['GPU24_Endpoints', 'scale'], 'permission_callback' => $u]);
        register_rest_route($ns, '/endpoints/(?P<id>[A-Za-z0-9_-]+)/(?P<op>run|runsync|purge-queue)', ['methods' => 'POST', 'callback' => ['GPU24_Endpoints', 'op'], 'permission_callback' => $u]);
        register_rest_route($ns, '/endpoints/(?P<id>[A-Za-z0-9_-]+)/(?P<op>cancel|retry)/(?P<job>[A-Za-z0-9_-]+)', ['methods' => 'POST', 'callback' => ['GPU24_Endpoints', 'op'], 'permission_callback' => $u]);
        register_rest_route($ns, '/endpoints/(?P<id>[A-Za-z0-9_-]+)/(?P<op>status|stream|jobs)/(?P<job>[A-Za-z0-9_-]+)', ['methods' => 'GET', 'callback' => ['GPU24_Endpoints', 'op'], 'permission_callback' => $u]);
        register_rest_route($ns, '/endpoints/(?P<id>[A-Za-z0-9_-]+)/(?P<op>health)', ['methods' => 'GET', 'callback' => ['GPU24_Endpoints', 'op'], 'permission_callback' => $u]);
        register_rest_route($ns, '/endpoints/(?P<id>[A-Za-z0-9_-]+)/metrics', ['methods' => 'GET', 'callback' => ['GPU24_Endpoints', 'metrics'], 'permission_callback' => $u]);
        register_rest_route($ns, '/serverless/hub', ['methods' => 'GET', 'callback' => ['GPU24_Endpoints', 'hub'], 'permission_callback' => $u]);
        register_rest_route($ns, '/serverless/hub/(?P<id>[A-Za-z0-9_-]+)', ['methods' => 'GET', 'callback' => ['GPU24_Endpoints', 'hub_show'], 'permission_callback' => $u]);
        register_rest_route($ns, '/serverless/hf', ['methods' => 'GET', 'callback' => ['GPU24_Endpoints', 'hf'], 'permission_callback' => $u]);
        register_rest_route($ns, '/serverless/options', ['methods' => 'GET', 'callback' => ['GPU24_Endpoints', 'options'], 'permission_callback' => $u]);
        register_rest_route($ns, '/models', ['methods' => 'GET', 'callback' => [__CLASS__, 'models_index'], 'permission_callback' => $u]);
        register_rest_route($ns, '/push/key', ['methods' => 'GET', 'callback' => function () {
            $out = ['key' => GPU24_Push::public_key(), 'devices' => GPU24_Push::devices(get_current_user_id())];
            if (current_user_can('manage_options')) {
                $next = wp_next_scheduled(GPU24_Push::HOOK);
                $out['check_in_s'] = $next ? $next - time() : null;
                $out['watching'] = count((array) get_option(GPU24_Push::OPT_WATCH, []));
                $seen = (int) get_option('gpu24_server_cron_at', 0);
                $out['server_cron_ago_s'] = $seen ? time() - $seen : null;
            }
            return rest_ensure_response($out);
        }, 'permission_callback' => $u]);
        register_rest_route($ns, '/push/subscribe', ['methods' => 'POST', 'callback' => function (WP_REST_Request $r) {
            $out = GPU24_Push::subscribe(get_current_user_id(), (array) (self::body($r)['subscription'] ?? []));
            return is_wp_error($out) ? $out : rest_ensure_response($out);
        }, 'permission_callback' => $u]);
        register_rest_route($ns, '/push/unsubscribe', ['methods' => 'POST', 'callback' => function (WP_REST_Request $r) {
            return rest_ensure_response(GPU24_Push::unsubscribe(get_current_user_id(), (string) (self::body($r)['endpoint'] ?? '')));
        }, 'permission_callback' => $u]);
        register_rest_route($ns, '/push/watch', ['methods' => 'POST', 'callback' => function (WP_REST_Request $r) {
            $b = self::body($r);
            $out = GPU24_Push::watch(get_current_user_id(), (string) ($b['pod_id'] ?? ''), (string) ($b['name'] ?? ''));
            return is_wp_error($out) ? $out : rest_ensure_response($out);
        }, 'permission_callback' => $u]);
        register_rest_route($ns, '/push/unwatch', ['methods' => 'POST', 'callback' => function (WP_REST_Request $r) {
            return rest_ensure_response(GPU24_Push::unwatch(get_current_user_id(), (string) (self::body($r)['pod_id'] ?? '')));
        }, 'permission_callback' => $u]);
        register_rest_route($ns, '/push/test', ['methods' => 'POST', 'callback' => function () {
            $n = GPU24_Push::notify(get_current_user_id(), 'Notifications are on', 'GPU24 will tell you here when your model is live.', home_url('/gpu24/#/assistant'), 'g24-test');
            return rest_ensure_response(['sent' => $n] + (current_user_can('manage_options') ? ['results' => GPU24_Push::$last] : []));
        }, 'permission_callback' => $u]);
        register_rest_route($ns, '/assistant', ['methods' => 'POST', 'callback' => [__CLASS__, 'assistant_chat'], 'permission_callback' => $u]);
        register_rest_route($ns, '/admin/models', [
            ['methods' => 'GET', 'callback' => [__CLASS__, 'admin_models_get'], 'permission_callback' => $a],
            ['methods' => 'POST', 'callback' => [__CLASS__, 'admin_models_save'], 'permission_callback' => $a],
        ]);
        register_rest_route($ns, '/transactions', ['methods' => 'GET', 'callback' => [__CLASS__, 'transactions'], 'permission_callback' => $u]);
        register_rest_route($ns, '/analytics', ['methods' => 'GET', 'callback' => [__CLASS__, 'analytics_me'], 'permission_callback' => $u]);

        register_rest_route($ns, '/deposits', [
            ['methods' => 'GET', 'callback' => [__CLASS__, 'deposits_index'], 'permission_callback' => $u],
        ]);
        register_rest_route($ns, '/deposits/manual', ['methods' => 'POST', 'callback' => [__CLASS__, 'deposit_manual'], 'permission_callback' => $u]);
        register_rest_route($ns, '/deposits/flutterwave', ['methods' => 'POST', 'callback' => [__CLASS__, 'deposit_flutterwave'], 'permission_callback' => $u]);
        register_rest_route($ns, '/deposits/flutterwave/verify', ['methods' => 'POST', 'callback' => [__CLASS__, 'deposit_verify'], 'permission_callback' => $u]);
        register_rest_route($ns, '/flutterwave/webhook', ['methods' => 'POST', 'callback' => ['GPU24_Deposits', 'webhook'], 'permission_callback' => '__return_true']);

        register_rest_route($ns, '/keys', [
            ['methods' => 'GET', 'callback' => [__CLASS__, 'keys_index'], 'permission_callback' => $u],
            ['methods' => 'POST', 'callback' => [__CLASS__, 'keys_store'], 'permission_callback' => $u],
        ]);
        register_rest_route($ns, '/keys/(?P<id>[a-f0-9]{16})', ['methods' => 'DELETE', 'callback' => [__CLASS__, 'keys_destroy'], 'permission_callback' => $u]);

        // Admin
        register_rest_route($ns, '/admin/overview', ['methods' => 'GET', 'callback' => [__CLASS__, 'admin_overview'], 'permission_callback' => $a]);
        register_rest_route($ns, '/admin/analytics', ['methods' => 'GET', 'callback' => [__CLASS__, 'analytics_admin'], 'permission_callback' => $a]);
        register_rest_route($ns, '/admin/users', ['methods' => 'GET', 'callback' => [__CLASS__, 'admin_users'], 'permission_callback' => $a]);
        register_rest_route($ns, '/admin/users/(?P<id>\d+)/credit', ['methods' => 'POST', 'callback' => [__CLASS__, 'admin_credit'], 'permission_callback' => $a]);
        register_rest_route($ns, '/admin/deposits', ['methods' => 'GET', 'callback' => [__CLASS__, 'deposits_admin'], 'permission_callback' => $a]);
        register_rest_route($ns, '/admin/deposits/(?P<id>\d+)/(?P<decision>approve|reject)', ['methods' => 'POST', 'callback' => [__CLASS__, 'deposit_decide'], 'permission_callback' => $a]);
        register_rest_route($ns, '/admin/pods', ['methods' => 'GET', 'callback' => [__CLASS__, 'admin_pods'], 'permission_callback' => $a]);
        register_rest_route($ns, '/admin/transactions', ['methods' => 'GET', 'callback' => [__CLASS__, 'admin_transactions'], 'permission_callback' => $a]);
        register_rest_route($ns, '/admin/settings', [
            ['methods' => 'GET', 'callback' => [__CLASS__, 'admin_settings_get'], 'permission_callback' => $a],
            ['methods' => 'POST', 'callback' => [__CLASS__, 'admin_settings_save'], 'permission_callback' => $a],
        ]);
        register_rest_route($ns, '/admin/templates', ['methods' => 'GET', 'callback' => [__CLASS__, 'admin_templates'], 'permission_callback' => $a]);
        register_rest_route($ns, '/admin/provider', ['methods' => 'GET', 'callback' => [__CLASS__, 'admin_provider'], 'permission_callback' => $a]);
        register_rest_route($ns, '/admin/settings/test', ['methods' => 'POST', 'callback' => [__CLASS__, 'admin_settings_test'], 'permission_callback' => $a]);
        register_rest_route($ns, '/admin/holdtest', ['methods' => 'GET', 'callback' => [__CLASS__, 'admin_holdtest'], 'permission_callback' => $a]);
    }

    /** Temporary: measures how long the host keeps a slow streamed response open. */
    public static function admin_holdtest(WP_REST_Request $request)
    {
        @set_time_limit(0);
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        header('Content-Type: text/plain');
        header('X-Accel-Buffering: no');
        echo ($_SERVER['SERVER_ADDR'] ?? '') . ' ' . ($_SERVER['SERVER_SOFTWARE'] ?? '') . ' ' . PHP_SAPI . "\n";
        $t0 = time();
        $max = min(900, (int) $request->get_param('s') ?: 300);
        while (time() - $t0 < $max) {
            echo (time() - $t0) . "\n";
            @flush();
            sleep(15);
        }
        echo "done\n";
        exit;
    }

    /* ---------- Account ---------- */

    public static function me()
    {
        $user = wp_get_current_user();
        $s = GPU24_Cloud::settings();
        return rest_ensure_response([
            'app_version' => GPU24_VERSION,
            'id'                 => (int) $user->ID,
            'name'               => $user->display_name,
            'first_name'         => (string) $user->first_name,
            'last_name'          => (string) $user->last_name,
            'email'              => $user->user_email,
            'member_since'       => $user->user_registered,
            'is_admin'           => current_user_can('manage_options'),
            'balance_kobo'       => GPU24_Billing::balance($user->ID),
            'currency'           => 'NGN',
            'images'             => GPU24_Cloud::images($s),
            'company'            => $s['company'],
            'support_email'      => $s['support_email'],
            'whatsapp'           => $s['whatsapp'],
            'telegram'           => (string) ($s['telegram'] ?? ''),
            'deposit_min_kobo'   => GPU24_Deposits::min_kobo(),
            'bank_accounts'      => GPU24_Cloud::bank_accounts($s),
            'flutterwave'        => GPU24_Deposits::flw_enabled(),
            'assistant'          => GPU24_Assistant::enabled(),
            'api_key_count'      => count(GPU24_Auth::get_keys($user->ID)),
            'volume_kobo_gb_hour' => GPU24_Cloud::volume_kobo_gb_hour(true),
        ]);
    }

    /** POST /me — update the profile name. */
    public static function me_update(WP_REST_Request $request)
    {
        $p = self::body($request);
        $uid = get_current_user_id();
        $first = substr(sanitize_text_field((string) ($p['first_name'] ?? '')), 0, 60);
        $last = substr(sanitize_text_field((string) ($p['last_name'] ?? '')), 0, 60);
        $display = substr(sanitize_text_field((string) ($p['name'] ?? trim($first . ' ' . $last))), 0, 120);
        if ($display === '') {
            return self::error('gpu24_invalid', 'Enter your name.');
        }
        $res = wp_update_user(['ID' => $uid, 'first_name' => $first, 'last_name' => $last, 'display_name' => $display]);
        if (is_wp_error($res)) {
            return self::error('gpu24_invalid', 'Could not save your profile. Please try again.');
        }
        return self::me();
    }

    /** POST /me/password — change the password after checking the current one. */
    public static function me_password(WP_REST_Request $request)
    {
        $p = self::body($request);
        $user = wp_get_current_user();
        $current = (string) ($p['current_password'] ?? '');
        $new = (string) ($p['new_password'] ?? '');
        if (!wp_check_password($current, $user->user_pass, $user->ID)) {
            return self::error('gpu24_invalid', 'Your current password is not correct.', 400);
        }
        if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
            return self::error('gpu24_invalid', 'Use at least 8 characters, with letters and numbers.', 400);
        }
        if ($new === $current) {
            return self::error('gpu24_invalid', 'Choose a password you have not used here before.', 400);
        }
        wp_set_password($new, $user->ID);
        // Changing the password signs out every session; keep this one signed in.
        wp_set_current_user($user->ID);
        wp_set_auth_cookie($user->ID, true, is_ssl());
        return rest_ensure_response(['changed' => true]);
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
                'id'             => $gpu['id'],
                'name'           => $gpu['name'],
                'memory_gb'      => $gpu['memory_gb'],
                'secure_kobo'    => $gpu['secure_kobo'],
                'community_kobo' => $gpu['community_kobo'],
                'availability'   => $gpu['availability'] ?? '',
                'pool'           => $gpu['pool'] ?? '',
                'serverless_kobo' => $gpu['serverless_kobo'] ?? null,
            ];
            if ($is_admin) {
                $item['raw_secure_usd'] = $gpu['raw_secure'];
                $item['raw_community_usd'] = $gpu['raw_community'];
            }
            return $item;
        }, $catalog);
        return rest_ensure_response(['gpus' => $items, 'usd_ngn_rate' => $is_admin ? (float) GPU24_Cloud::settings()['usd_ngn_rate'] : null]);
    }

    /* ---------- Pods ---------- */

    private static function find_pod($pod_id)
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}gpu24_pods WHERE pod_id = %s", $pod_id));
        if (!$row) {
            return self::error('gpu24_not_found', 'Pod not found.', 404);
        }
        if ((int) $row->user_id !== get_current_user_id() && !current_user_can('manage_options')) {
            return self::error('gpu24_not_found', 'Pod not found.', 404);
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
                // Customers open pods through a GPU24 address; the machine's own address stays on the server.
                'url'   => $proto === 'http' ? add_query_arg(['open' => $row->pod_id, 'port' => (int) $number], home_url('/gpu24/')) : null,
                // For code: every request to this address is passed straight to the app on this port.
                'api_url' => $proto === 'http' ? rest_url('gpu24/v1/pods/' . $row->pod_id . '/proxy/' . (int) $number) : null,
            ];
        }
        $model = self::pod_model($row);
        $api = $model ? GPU24_Models::api_info($model) : null;
        if ($api) {
            $api['url'] = rest_url('gpu24/v1/pods/' . $row->pod_id . '/proxy/' . $api['port']) . $api['base_path'];
        }
        return [
            'id'          => $row->pod_id,
            'name'        => $row->name,
            'user_id'     => (int) $row->user_id,
            'gpu_id'      => $row->gpu_id,
            'gpu_name'    => $row->gpu_name,
            'gpu_count'   => (int) $row->gpu_count,
            'cloud_type'  => $row->cloud_type,
            'rate_kobo'   => (int) $row->rate_cents,
            'status'      => $row->status,
            'image'       => $row->image,
            'connect'     => $connect,
            'volume_gb'   => (int) ($row->volume_gb ?? 0),
            'storage_month_kobo' => GPU24_Billing::storage_month_kobo($row),
            'storage_paid_until' => $row->storage_paid_until ?? null,
            'storage_hour_kobo' => GPU24_Billing::storage_hour_kobo($row),
            'storage_due' => in_array($row->status, ['EXITED', 'STOPPED_LOW_BALANCE'], true) && (int) $row->volume_gb > 0 && GPU24_Billing::balance($row->user_id) <= 0,
            'password'    => (string) ($row->secret ?? ''),
            'model_id'    => $model ? $model['id'] : null,
            'api'         => $api,
            'api_key'     => self::pod_key($row),
            'created_at'  => $row->created_at,
        ];
    }

    /** The Models Lab model a pod runs (by its saved id; older pods by image). */
    public static function pod_model($row)
    {
        $id = (string) ($row->model_id ?? '');
        $m = $id !== '' ? GPU24_Models::find($id) : null;
        return $m ?: ((string) $row->image !== '' ? GPU24_Models::find_by_image((string) $row->image) : null);
    }

    /** The key that opens one pod's API through GPU24: the pod's own password, or a key made for it. */
    public static function pod_key($row)
    {
        $s = (string) ($row->secret ?? '');
        return $s !== '' ? $s : 'pk_' . substr(hash_hmac('sha256', 'pod:' . $row->pod_id, wp_salt('auth')), 0, 32);
    }

    /** GET /pods/{id}/ready — can the pod's app take requests yet? */
    public static function pods_ready(WP_REST_Request $request)
    {
        $row = self::find_pod($request['id']);
        if (is_wp_error($row)) {
            return $row;
        }
        $out = ['id' => $row->pod_id, 'status' => $row->status, 'ready' => false, 'ports' => []];
        if ($row->status !== 'RUNNING') {
            $out['message'] = $row->status === 'TERMINATED' ? 'This pod was deleted.' : 'The pod is not running. Start or resume it first.';
            return rest_ensure_response($out);
        }
        $model = self::pod_model($row);
        $api = $model ? GPU24_Models::api_info($model) : null;
        $auth = (string) $row->secret !== '' ? ['Authorization' => 'Bearer ' . $row->secret] : [];
        foreach (explode(',', (string) $row->ports) as $port) {
            if (!preg_match('#^(\d+)/http$#', $port, $x)) {
                continue;
            }
            $n = (int) $x[1];
            $target = self::pod_target($row->pod_id, $n);
            $path = self::pod_path($row->pod_id, $n);
            if ($api && $api['port'] === $n && in_array($api['kind'], ['openai', 'embeddings'], true)) {
                $path = $api['engine'] === 'tei' ? '/health' : '/v1/models';
            }
            $res = wp_remote_get($target . $path, ['timeout' => 8, 'redirection' => 2, 'headers' => $auth]);
            $code = is_wp_error($res) ? 0 : (int) wp_remote_retrieve_response_code($res);
            $ok = $code >= 200 && $code < 400;
            // A chat server is only ready once its model has finished downloading.
            if ($ok && $api && $api['port'] === $n && $api['engine'] === 'ollama' && $api['model'] !== '') {
                $ok = strpos((string) wp_remote_retrieve_body($res), '"' . $api['model'] . '"') !== false
                    || strpos((string) wp_remote_retrieve_body($res), '"' . preg_replace('/:latest$/', '', $api['model']) . ':latest"') !== false;
                // ...and loaded into GPU memory, so the first question does not wait for it.
                if ($ok) {
                    $ps = wp_remote_get($target . '/api/ps', ['timeout' => 8, 'headers' => $auth]);
                    $psb = (string) wp_remote_retrieve_body($ps);
                    $loaded = strpos($psb, '"' . $api['model'] . '"') !== false || (strpos($api['model'], ':') === false && strpos($psb, '"' . $api['model'] . ':latest"') !== false);
                    $age = time() - (int) strtotime($row->created_at . ' UTC');
                    if (!$loaded) {
                        wp_remote_post($target . '/api/generate', ['timeout' => 2, 'blocking' => false, 'headers' => $auth + ['Content-Type' => 'application/json'],
                                                                    'body' => wp_json_encode(['model' => $api['model'], 'keep_alive' => -1])]);
                        $out['loading'] = true;
                    }
                    // Older pods have no warm-up step: do not hold them back for long.
                    $ok = $loaded || $age > 1800;
                }
            }
            $out['ports'][] = ['port' => $n, 'ready' => $ok];
            if ($api && $api['port'] === $n) {
                $out['ready'] = $ok;
            }
        }
        if (!$api) {
            $out['ready'] = (bool) array_filter($out['ports'], function ($p) { return $p['ready']; });
        }
        $out['message'] = $out['ready'] ? 'Ready.' : (!empty($out['loading']) ? 'The model has downloaded and is loading into GPU memory. Check again in 15 seconds.' : 'Still starting. The first start downloads the model, which can take a few minutes. Check again in 15 seconds.');
        return rest_ensure_response($out);
    }

    /** Who may use the pass-through: the pod's owner (API key), an admin, or anyone holding the pod key. */
    public static function proxy_allowed(WP_REST_Request $request)
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}gpu24_pods WHERE pod_id = %s", preg_replace('/[^A-Za-z0-9]/', '', (string) $request['id'])));
        if (!$row || $row->status === 'TERMINATED') {
            return new WP_Error('gpu24_not_found', 'Pod not found.', ['status' => 404]);
        }
        if (is_user_logged_in() && ((int) $row->user_id === get_current_user_id() || current_user_can('manage_options'))) {
            return true;
        }
        $given = (string) ($request->get_header('x_pod_key') ?: $request->get_param('pod_key') ?: '');
        if ($given === '' && preg_match('/^Bearer\s+(\S+)$/i', (string) $request->get_header('authorization'), $x)) {
            $given = $x[1];
        }
        if ($given !== '' && hash_equals(self::pod_key($row), $given)) {
            return true;
        }
        return new WP_Error('gpu24_unauthorized', 'Send your GPU24 API key, or this pod\'s api_key, as "Authorization: Bearer …".', ['status' => 401]);
    }

    /**
     * ANY /pods/{id}/proxy/{port}/{path} — passes the request straight to the app on that port and
     * streams the answer back (so OpenAI-style streaming works). The pod's own password is added for
     * apps that need one, so developers only ever hold a GPU24 key.
     */
    public static function pods_proxy(WP_REST_Request $request)
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}gpu24_pods WHERE pod_id = %s", preg_replace('/[^A-Za-z0-9]/', '', (string) $request['id'])));
        $port = (int) $request['port'];
        $target = $row ? self::pod_target($row->pod_id, $port) : '';
        if ($target === '') {
            return self::error('gpu24_not_found', 'This pod has no web port ' . $port . '.', 404);
        }
        if ($row->status !== 'RUNNING') {
            return self::error('gpu24_not_running', 'The pod is not running. Start or resume it first.', 409);
        }
        $path = '/' . ltrim((string) $request['path'], '/');
        $query = $request->get_query_params();
        unset($query['pod_key'], $query['rest_route']);
        $url = $target . $path . ($query ? '?' . http_build_query($query) : '');

        $headers = [];
        foreach (['content-type', 'accept', 'accept-encoding' => false, 'x-request-id', 'user-agent'] as $k => $h) {
            if ($h === false) {
                continue;
            }
            $v = $request->get_header(str_replace('-', '_', $h));
            if ($v !== null && $v !== '') {
                $headers[] = $h . ': ' . $v;
            }
        }
        if ((string) $row->secret !== '') {
            $headers[] = 'Authorization: Bearer ' . $row->secret;
        }
        $headers[] = 'Expect:';

        $body = $request->get_body();
        $method = $request->get_method();
        $json = $body !== '' ? json_decode($body, true) : null;
        $wants_stream = is_array($json) && !empty($json['stream']);
        // A plain (not streamed) OpenAI request is sent to the model as a stream and joined back
        // into one answer here, so long answers are not cut off by the 100-second limit in front of pods.
        $convert = $method === 'POST' && is_array($json) && !$wants_stream && preg_match('#/v1/(chat/)?completions$#', $path);
        if ($convert) {
            $json['stream'] = true;
            $json['stream_options'] = ['include_usage' => true];
            $body = wp_json_encode($json);
        }

        @set_time_limit(0);
        @ignore_user_abort(false);
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        $st = (object) [
            'status' => 502, 'hdrs' => [], 'sent' => false, 'early' => false, 'origin' => (string) $request->get_header('origin'),
            'convert' => $convert, 'mode' => '', 'buf' => '', 'agg' => ['choices' => []], 'chat' => (bool) preg_match('#/chat/completions$#', $path),
            'raw' => '', 'beat' => $wants_stream ? ": keep-alive\n\n" : ' ',
        ];
        $open = function ($code, $ctype = '') use ($st) {
            if ($st->sent) {
                return;
            }
            $st->sent = true;
            http_response_code($code);
            foreach ($st->hdrs as $h) {
                if ($ctype === '' || stripos($h, 'content-type:') !== 0) {
                    header($h, false);
                }
            }
            if ($ctype !== '') {
                header('Content-Type: ' . $ctype);
            }
            header('X-Accel-Buffering: no');
            header('Cache-Control: no-store', false);
            header('Access-Control-Allow-Origin: ' . ($st->origin !== '' ? $st->origin : '*'));
            header('Vary: Origin', false);
        };
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 1800,
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use ($st) {
                $t = trim($line);
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $t, $x)) {
                    $st->status = (int) $x[1];
                    $st->hdrs = [];
                } elseif ($t !== '' && preg_match('/^(content-type|content-disposition|x-request-id):/i', $t)) {
                    $st->hdrs[] = $t;
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION  => function ($ch, $chunk) use ($st, $open) {
                if ($st->mode === '') {
                    $sse = false;
                    foreach ($st->hdrs as $h) {
                        $sse = $sse || stripos($h, 'text/event-stream') !== false;
                    }
                    $st->mode = ($st->convert && $st->status === 200 && $sse) ? 'join' : 'pass';
                }
                if ($st->mode === 'join') {
                    $st->buf .= $chunk;
                    while (($n = strpos($st->buf, "\n")) !== false) {
                        $line = trim(substr($st->buf, 0, $n));
                        $st->buf = substr($st->buf, $n + 1);
                        if (strpos($line, 'data:') === 0) {
                            self::proxy_join($st, trim(substr($line, 5)));
                        }
                    }
                    return strlen($chunk);
                }
                $open($st->status);
                echo $chunk;
                @flush();
                return strlen($chunk);
            },
        ]);
        if ($body !== '' && !in_array($method, ['GET', 'HEAD'], true)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        // Run the transfer by hand, so that while the model is loading or thinking we can send a
        // harmless byte every 15 seconds: the CDN in front of the site drops a request after about
        // 55 silent seconds. JSON readers skip leading spaces; streams get an SSE comment.
        $mh = curl_multi_init();
        curl_multi_add_handle($mh, $ch);
        $t0 = microtime(true);
        $beat = $t0;
        do {
            $mrc = curl_multi_exec($mh, $running);
            if ($running) {
                curl_multi_select($mh, 1.0);
            }
            $now = microtime(true);
            $quiet = !$st->sent || $st->early && ($st->mode === 'join' || $st->mode === '');
            if ($running && $quiet && $now - $t0 > 20 && $now - $beat > 15) {
                if (!$st->sent) {
                    $st->early = true;
                    $open(200, $wants_stream ? 'text/event-stream; charset=utf-8' : 'application/json; charset=utf-8');
                }
                echo $st->beat;
                @flush();
                $beat = $now;
                if (connection_aborted()) {
                    break;
                }
            }
        } while ($running && $mrc === CURLM_OK);
        $done = curl_multi_info_read($mh);
        $ok = $done && $done['result'] === CURLE_OK;
        curl_multi_remove_handle($mh, $ch);
        curl_multi_close($mh);
        curl_close($ch);

        if ($st->mode === 'join') {
            if ($st->buf !== '' && strpos(trim($st->buf), 'data:') === 0) {
                self::proxy_join($st, trim(substr(trim($st->buf), 5)));
            }
            $a = $st->agg;
            if (isset($a['error'])) {
                $open(502, 'application/json; charset=utf-8');
                echo wp_json_encode(['error' => $a['error']]);
                exit;
            }
            $choices = [];
            ksort($a['choices']);
            foreach ($a['choices'] as $i => $c) {
                if ($st->chat) {
                    $msg = ['role' => $c['role'] ?? 'assistant', 'content' => ($c['content'] ?? '') === '' && !empty($c['tool_calls']) ? null : ($c['content'] ?? '')];
                    if (($c['reasoning'] ?? '') !== '') {
                        $msg[$c['reasoning_key']] = $c['reasoning'];
                    }
                    if (!empty($c['tool_calls'])) {
                        ksort($c['tool_calls']);
                        $msg['tool_calls'] = array_values($c['tool_calls']);
                    }
                    $choices[] = ['index' => $i, 'message' => $msg, 'logprobs' => null, 'finish_reason' => $c['finish_reason'] ?? ($ok ? 'stop' : 'length')];
                } else {
                    $choices[] = ['index' => $i, 'text' => $c['text'] ?? '', 'logprobs' => null, 'finish_reason' => $c['finish_reason'] ?? ($ok ? 'stop' : 'length')];
                }
            }
            $out = ['id' => $a['id'] ?? ('chatcmpl-' . wp_generate_password(24, false)), 'object' => $st->chat ? 'chat.completion' : 'text_completion',
                    'created' => $a['created'] ?? time(), 'model' => $a['model'] ?? ($json['model'] ?? '')];
            if (isset($a['system_fingerprint'])) {
                $out['system_fingerprint'] = $a['system_fingerprint'];
            }
            $out['choices'] = $choices;
            if (isset($a['usage'])) {
                $out['usage'] = $a['usage'];
            }
            $open(200, 'application/json; charset=utf-8');
            echo wp_json_encode($out);
            exit;
        }
        if (!$st->sent || ($st->early && $st->mode === '')) {
            // Nothing came back: say why in GPU24's own error format.
            $code = $ok ? $st->status : 502;
            $open($code, 'application/json; charset=utf-8');
            echo wp_json_encode($ok ? ['code' => 'gpu24_empty', 'message' => 'The app answered with an empty response.', 'data' => ['status' => $code]]
                : ['code' => 'gpu24_upstream', 'message' => 'Could not reach the app on this pod, or it took too long. It may still be starting: check GET /pods/' . $row->pod_id . '/ready.', 'data' => ['status' => 502]]);
        }
        exit;
    }

    /** Add one streamed OpenAI chunk to the answer being joined in pods_proxy. */
    private static function proxy_join($st, $data)
    {
        if ($data === '' || $data === '[DONE]') {
            return;
        }
        $c = json_decode($data, true);
        if (!is_array($c)) {
            return;
        }
        if (isset($c['error'])) {
            $st->agg['error'] = $c['error'];
            return;
        }
        foreach (['id', 'created', 'model', 'system_fingerprint'] as $k) {
            if (isset($c[$k]) && !isset($st->agg[$k])) {
                $st->agg[$k] = $c[$k];
            }
        }
        if (!empty($c['usage'])) {
            $st->agg['usage'] = $c['usage'];
        }
        foreach ((array) ($c['choices'] ?? []) as $ch) {
            $i = (int) ($ch['index'] ?? 0);
            $cur = $st->agg['choices'][$i] ?? ['content' => '', 'reasoning' => '', 'reasoning_key' => 'reasoning_content', 'text' => '', 'tool_calls' => []];
            if (isset($ch['text'])) {
                $cur['text'] .= (string) $ch['text'];
            }
            $d = (array) ($ch['delta'] ?? []);
            if (isset($d['role'])) {
                $cur['role'] = $d['role'];
            }
            if (isset($d['content'])) {
                $cur['content'] .= (string) $d['content'];
            }
            foreach (['reasoning_content', 'reasoning'] as $rk) {
                if (isset($d[$rk]) && $d[$rk] !== '') {
                    $cur['reasoning'] .= (string) $d[$rk];
                    $cur['reasoning_key'] = $rk;
                }
            }
            foreach ((array) ($d['tool_calls'] ?? []) as $tc) {
                $k = (int) ($tc['index'] ?? 0);
                $t = $cur['tool_calls'][$k] ?? ['id' => '', 'type' => 'function', 'function' => ['name' => '', 'arguments' => '']];
                if (!empty($tc['id'])) {
                    $t['id'] = $tc['id'];
                }
                if (!empty($tc['type'])) {
                    $t['type'] = $tc['type'];
                }
                $t['function']['name'] .= (string) ($tc['function']['name'] ?? '');
                $t['function']['arguments'] .= (string) ($tc['function']['arguments'] ?? '');
                $cur['tool_calls'][$k] = $t;
            }
            if (!empty($ch['finish_reason'])) {
                $cur['finish_reason'] = $ch['finish_reason'];
            }
            $st->agg['choices'][$i] = $cur;
        }
    }

    public static function pods_index(WP_REST_Request $request)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'gpu24_pods';
        if ($request->get_param('scope') === 'all' && current_user_can('manage_options')) {
            $rows = $wpdb->get_results("SELECT * FROM {$table} ORDER BY created_at DESC LIMIT 200");
        } else {
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$table} WHERE user_id = %d ORDER BY created_at DESC LIMIT 200", get_current_user_id()));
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
        $extra = [];
        if (!is_wp_error($remote)) {
            $extra = [
                'public_ip'     => $remote['publicIp'] ?? null,
                'port_mappings' => $remote['portMappings'] ?? null,
                'runtime_ports' => $remote['runtime']['ports'] ?? null,
                'ssh_direct'    => $remote['ssh']['direct'] ?? null,
                'cost_usd_hr'   => $remote['cost'] ?? null,
                'uptime_s'      => $remote['runtime']['uptimeInSeconds'] ?? null,
            ];
            $status = strtoupper((string) ($remote['status'] ?? $row->status));
            if ($status !== $row->status) {
                global $wpdb;
                $wpdb->update($wpdb->prefix . 'gpu24_pods', ['status' => $status], ['id' => $row->id]);
                $row->status = $status;
            }
        }
        global $wpdb;
        $spent = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(-amount_cents),0) FROM {$wpdb->prefix}gpu24_transactions WHERE user_id = %d AND type = 'usage' AND note = %s",
            $row->user_id, 'Pod ' . $row->pod_id . ' runtime'));
        $extra['spent_kobo'] = $spent;
        return rest_ensure_response(array_merge(self::format_pod($row), $extra));
    }

    /**
     * GET /pods/{id}/live — how a developer's own app connects to a live camera pod.
     * Returns the stream address with the pod's key, whether the model is ready, and the options it takes.
     */
    public static function pods_live(WP_REST_Request $request)
    {
        $row = self::find_pod($request['id']);
        if (is_wp_error($row)) {
            return $row;
        }
        $target = self::pod_target($row->pod_id, 8089);
        if ($target === '') {
            return self::error('gpu24_not_live', 'This pod is not a live camera pod, or it has been deleted.', 404);
        }
        $state = ['state' => 'starting', 'detail' => 'The pod is starting'];
        $res = wp_remote_get($target . '/status', ['timeout' => 8]);
        if (!is_wp_error($res) && (int) wp_remote_retrieve_response_code($res) === 200) {
            $j = json_decode((string) wp_remote_retrieve_body($res), true);
            if (is_array($j)) {
                $state = $j;
            }
        }
        $key = (string) $row->secret;
        $ws = 'wss://' . wp_parse_url($target, PHP_URL_HOST) . '/ws' . ($key !== '' ? '?key=' . rawurlencode($key) : '');
        return rest_ensure_response([
            'pod'        => $row->pod_id,
            'status'     => $row->status,
            'ready'      => ($state['state'] ?? '') === 'ready',
            'model'      => $state,
            'stream_url' => $ws,
            'key'        => $key,
            'page_url'   => add_query_arg(['open' => $row->pod_id, 'port' => 8089], home_url('/gpu24/')),
            'start'      => [
                'type'       => 'start',
                'image'      => 'base64 JPEG or PNG of the reference picture',
                'prompt'     => 'optional description of the look',
                'fit'        => 'face | person',
                'background' => 'camera | picture (with fit=person)',
                'quality'    => 'low | mid | high',
                'seed'       => 'optional number',
            ],
        ]);
    }

    /** The machine address of one web port of a pod, or '' when the pod or port is not ours. */
    /** The notebook sign-in (port 8888) or live stream key (port 8089) for the open page, given only to the pod's owner or an admin. */
    public static function pod_token($pod_id, $port)
    {
        global $wpdb;
        if (!in_array((int) $port, [8888, 8089], true) || !is_user_logged_in()) {
            return '';
        }
        $row = $wpdb->get_row($wpdb->prepare("SELECT user_id, secret FROM {$wpdb->prefix}gpu24_pods WHERE pod_id = %s", preg_replace('/[^A-Za-z0-9]/', '', (string) $pod_id)));
        if (!$row || (string) $row->secret === '' || ((int) $row->user_id !== get_current_user_id() && !current_user_can('manage_options'))) {
            return '';
        }
        return (string) $row->secret;
    }

    public static function pod_target($pod_id, $port)
    {
        global $wpdb;
        $pod_id = preg_replace('/[^A-Za-z0-9]/', '', (string) $pod_id);
        $port = (int) $port;
        if ($pod_id === '' || $port < 10) {
            return '';
        }
        $row = $wpdb->get_row($wpdb->prepare("SELECT ports, status FROM {$wpdb->prefix}gpu24_pods WHERE pod_id = %s", $pod_id));
        if (!$row || $row->status === 'TERMINATED' || !in_array($port . '/http', explode(',', (string) $row->ports), true)) {
            return '';
        }
        return 'https://' . $pod_id . '-' . $port . '.proxy.runpod.net';
    }

    /** The page a Market app opens on for this port, e.g. "/web/" for an API server whose root is empty. */
    public static function pod_path($pod_id, $port)
    {
        global $wpdb;
        $pod_id = preg_replace('/[^A-Za-z0-9]/', '', (string) $pod_id);
        $prow = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}gpu24_pods WHERE pod_id = %s", $pod_id));
        $model = $prow ? self::pod_model($prow) : null;
        $path = is_array($model['open_path'] ?? null) ? (string) ($model['open_path'][(string) (int) $port] ?? '') : '';
        return preg_match('#^/[A-Za-z0-9/_.-]*$#', $path) ? $path : '/';
    }

    /**
     * GET /open/{pod}/{port} — is this web port answering yet, and may it be shown inside a GPU24 page?
     * The GPU24 open page waits on this, so customers never see the machine's own waiting or error pages.
     */
    public static function open_check(WP_REST_Request $request)
    {
        $target = self::pod_target($request['id'], $request['port']);
        if ($target === '') {
            return self::error('gpu24_not_found', 'This pod or port does not exist.', 404);
        }
        $res = wp_remote_get($target . self::pod_path($request['id'], $request['port']), ['timeout' => 8, 'redirection' => 3, 'headers' => ['Accept' => 'text/html']]);
        if (is_wp_error($res)) {
            return rest_ensure_response(['ready' => false, 'embed' => true]);
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        $ready = $code >= 200 && $code < 400;
        $csp = strtolower((string) wp_remote_retrieve_header($res, 'content-security-policy'));
        $xfo = strtolower((string) wp_remote_retrieve_header($res, 'x-frame-options'));
        $host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
        // A tool may be shown inside the GPU24 page when it sets no framing rule, or when its rule names this site.
        $embed = $xfo === '' && (strpos($csp, 'frame-ancestors') === false || ($host !== '' && strpos($csp, $host) !== false));
        return rest_ensure_response(['ready' => $ready, 'embed' => $embed]);
    }

    /** GET /pods/{id}/logs — the latest lines the pod has printed. */
    public static function pods_logs(WP_REST_Request $request)
    {
        $row = self::find_pod($request['id']);
        if (is_wp_error($row)) {
            return $row;
        }
        $lines = GPU24_Cloud::client()->pod_logs($row->pod_id, 200);
        if (is_wp_error($lines)) {
            return $lines;
        }
        foreach ($lines as &$l) {
            $l['line'] = preg_replace('/run\s?pod/i', 'gpu24', $l['line']);
        }
        return rest_ensure_response(['lines' => $lines]);
    }

    /**
     * POST /pods. For a Models Lab model, gpu_id may be left out (or "auto"): GPU24 then tries the
     * cheapest GPUs that fit the model, in order, until one has a free machine.
     */
    public static function pods_store(WP_REST_Request $request)
    {
        $p = self::body($request);
        $gid = trim((string) ($p['gpu_id'] ?? ''));
        if (empty($p['model_id']) || ($gid !== '' && strtolower($gid) !== 'auto')) {
            return self::pods_create($request);
        }
        $model = GPU24_Models::find(sanitize_key((string) $p['model_id']));
        if (!$model || $model['image'] === '') {
            return self::error('gpu24_invalid', 'That model is not available.', 404);
        }
        $catalog = GPU24_Cloud::catalog();
        if (is_wp_error($catalog)) {
            return $catalog;
        }
        $count = max(1, min(8, (int) ($p['gpu_count'] ?? 1)));
        $need = (int) $model['min_vram_gb'];
        $clouds = !empty($p['cloud_type']) ? [strtoupper((string) $p['cloud_type'])] : ['SECURE', 'COMMUNITY'];
        $max_kobo = isset($p['max_price_kobo']) ? (int) $p['max_price_kobo'] : 0;
        $cand = [];
        foreach ($catalog as $g) {
            if ($g['memory_gb'] * $count < $need || preg_match('/AMD|MIG|Instinct/i', $g['id'] . ' ' . $g['name'])) {
                continue;
            }
            foreach ($clouds as $c) {
                $k = $c === 'COMMUNITY' ? $g['community_kobo'] : $g['secure_kobo'];
                if ($k && (!$max_kobo || $k * $count <= $max_kobo)) {
                    $cand[] = [$k, $g['id'], $c];
                }
            }
        }
        usort($cand, function ($a, $b) { return $a[0] <=> $b[0]; });
        if (!$cand) {
            return self::error('gpu24_invalid', 'No GPU fits this model' . ($max_kobo ? ' at that price' : '') . ' right now.', 404);
        }
        $last = null;
        foreach (array_slice($cand, 0, 8) as $c) {
            $p['gpu_id'] = $c[1];
            $p['cloud_type'] = $c[2];
            $r = new WP_REST_Request('POST', $request->get_route());
            $r->set_header('content-type', 'application/json');
            $r->set_body(wp_json_encode($p));
            $res = self::pods_create($r);
            if (!is_wp_error($res)) {
                return $res;
            }
            $last = $res;
            // Only "no free machine" is worth another GPU; money, consent and other errors stop here.
            if (!preg_match('/no longer any instances|not available in this cloud|no instances|not enough free|busy right now/i', $res->get_error_message())) {
                return $res;
            }
        }
        return $last ?: self::error('gpu24_unavailable', 'No GPU that fits this model has a free machine right now. Try again in a few minutes.', 503);
    }

    public static function pods_create(WP_REST_Request $request)
    {
        $p = self::body($request);
        $s = GPU24_Cloud::settings();

        $gpu_id = sanitize_text_field((string) ($p['gpu_id'] ?? ''));
        $count = max(1, min(8, (int) ($p['gpu_count'] ?? 1)));
        $cloud = strtoupper((string) ($p['cloud_type'] ?? 'SECURE'));
        if (!in_array($cloud, ['SECURE', 'COMMUNITY'], true)) {
            return self::error('gpu24_invalid', 'Choose a valid cloud type.');
        }

        $image = trim((string) ($p['image'] ?? ''));
        $from_market = false;
        if (!empty($p['model_id'])) {
            // Models Lab deploy: image, ports, disk, storage and settings come from the model.
            $model = GPU24_Models::find(sanitize_key((string) $p['model_id']));
            if (!$model || $model['image'] === '') {
                return self::error('gpu24_invalid', 'That model is not available.', 404);
            }
            $image = $model['image'];
            $from_market = true;
        } else {
            // A template from the list, or any public Docker image typed by the customer.
            if (!in_array($image, GPU24_Cloud::allowed_images($s), true)
                && (strlen($image) > 255 || !preg_match('#^[a-z0-9][\w.-]*(:\d+)?(/[\w.-]+)*(:[\w.-]+)?(@sha256:[a-f0-9]{64})?$#i', $image))) {
                return self::error('gpu24_invalid', 'That Docker image name is not valid. Use the form name/image:tag.');
            }
            $model = GPU24_Models::find_by_image($image);
        }
        if ($model && $model['consent_required'] && empty($p['consent'])) {
            return self::error('gpu24_consent', 'Confirm the acceptable-use terms before deploying this model.', 400);
        }

        $name = substr(sanitize_text_field((string) ($p['name'] ?? '')) ?: 'gpu24-pod', 0, 64);
        $disk = max(10, min((int) $s['container_disk_max'], (int) ($p['container_disk'] ?? 50)));
        $vol = max(0, min((int) $s['volume_max'], (int) ($p['volume'] ?? 20)));

        $env = [];
        $secret = '';
        if ($from_market) {
            if ($model['disk'] > 0) {
                $disk = max(10, $model['disk']);
            }
            $vol = $model['volume'];
            $p['ports'] = $model['ports'];
            foreach ($model['env'] as $k => $v) {
                if (strpos($v, '{{password}}') !== false) {
                    $secret = $secret ?: wp_generate_password(16, false);
                    $v = str_replace('{{password}}', $secret, $v);
                }
                $env[$k] = $v;
            }
        }

        $ports = [];
        if ($model && empty($p['ports'])) {
            $p['ports'] = $model['ports'];
        }
        $cmd = '';
        $vol_path = '/workspace';
        if (!$from_market) {
            // Manual set-up: the customer's own variables, ports, start command and access options.
            foreach ((array) ($p['env'] ?? []) as $k => $v) {
                $k = trim((string) $k);
                if (preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,127}$/', $k) && !is_array($v) && count($env) < 50) {
                    $env[$k] = substr((string) $v, 0, 4000);
                }
            }
            $p['ports'] = (array) ($p['ports'] ?? []);
            if (!empty($p['jupyter'])) {
                $secret = wp_generate_password(16, false);
                $env['JUPYTER_PASSWORD'] = $secret;
                $p['ports'][] = '8888/http';
            }
            $key = trim((string) ($p['ssh_key'] ?? ''));
            if ($key !== '') {
                if (strlen($key) > 4000 || !preg_match('#^(ssh-(rsa|ed25519|dss)|ecdsa-sha2-[\w-]+|sk-[\w@.-]+) [A-Za-z0-9+/=]+( [^\r\n]*)?$#', $key)) {
                    return self::error('gpu24_invalid', 'That SSH public key is not valid. Paste the single line from your .pub file.');
                }
                $env['PUBLIC_KEY'] = $key;
                $p['ports'][] = '22/tcp';
            }
            $cmd = substr(trim((string) ($p['start_command'] ?? '')), 0, 2000);
            $path = trim((string) ($p['volume_path'] ?? ''));
            if ($path !== '' && preg_match('#^/[\w./-]{1,100}$#', $path) && strpos($path, '..') === false) {
                $vol_path = $path;
            }
        }
        foreach ((array) ($p['ports'] ?? []) as $port) {
            $port = sanitize_text_field((string) $port);
            if (preg_match('#^\d{2,5}/(http|tcp)$#', $port)) {
                $ports[] = $port;
            }
        }
        $ports = array_slice(array_values(array_unique($ports)), 0, 10);

        $gpu = GPU24_Cloud::find_gpu($gpu_id, $cloud);
        if (is_wp_error($gpu)) {
            return $gpu;
        }
        if (!$gpu) {
            return self::error('gpu24_invalid', 'That GPU is not available in this cloud right now.', 404);
        }

        $rate = $gpu['sell_kobo'] * $count;
        if ($vol > 0) {
            // Volume storage while the pod runs (RunPod minimum volume is 10 GB).
            $rate += (int) ceil(max(10, $vol) * GPU24_Cloud::volume_kobo_gb_hour(true));
        }
        $uid = get_current_user_id();
        if (GPU24_Billing::balance($uid) < $rate) {
            return self::error('gpu24_insufficient_funds',
                sprintf('Insufficient balance. One hour of this setup costs ₦%s. Add funds first.', number_format($rate / 100, 2)), 402);
        }

        $create = [
            'name'  => $name,
            'image' => $image,
            'gpu'   => ['id' => $gpu_id, 'count' => $count] + ($from_market && $model['min_cuda'] !== '' ? ['minCudaVersion' => $model['min_cuda']] : []),
            'cloud' => $cloud,
            'disk'  => $disk,
            'ports' => $ports,
            'env'   => $env ?: new stdClass(),
        ];
        if ($from_market && $model['entrypoint']) {
            // The image's own ENTRYPOINT would ignore our command (e.g. ComfyUI's /start.sh), so replace it.
            $create['entrypoint'] = $model['entrypoint'];
        }
        if ($from_market && $model['args']) {
            $create['cmd'] = $model['args'];
        } elseif ($cmd !== '') {
            $create['args'] = $cmd;
        }
        // Let the notebook open inside the GPU24 workspace page, so customers stay on this site's address.
        // Only for the standard base image, whose start script is known.
        if (in_array('8888/http', $ports, true) && strpos($image, 'runpod/pytorch') === 0 && empty($create['args'])) {
            $conf = "c.ServerApp.tornado_settings = {\"headers\": {\"Content-Security-Policy\": \"frame-ancestors 'self' " . esc_url_raw(home_url()) . "\"}}\n"
                . "c.IdentityProvider.cookie_options = {\"samesite\": \"None\", \"secure\": True}\n";
            $prep = 'mkdir -p /root/.jupyter; echo ' . base64_encode($conf) . ' | base64 -d > /root/.jupyter/jupyter_server_config.py; ';
            if (empty($create['cmd'])) {
                $create['cmd'] = ['bash', '-c', $prep . 'exec /start.sh'];
            } elseif (is_array($create['cmd']) && count($create['cmd']) === 3 && $create['cmd'][0] === 'bash' && $create['cmd'][1] === '-c') {
                $create['cmd'][2] = $prep . $create['cmd'][2];
            }
        }
        if ($vol > 0) {
            // Persistent volume (RunPod minimum is 10 GB).
            $create['mounts'] = ['persistent' => ['size' => max(10, $vol), 'path' => $from_market ? $model['volume_path'] : $vol_path]];
        }
        $pod = GPU24_Cloud::client()->create_pod($create);
        if (is_wp_error($pod)) {
            return $pod;
        }
        if (empty($pod['id'])) {
            return self::error('gpu24_upstream', 'The GPU service did not return a pod id. Please try again.', 502);
        }

        // RunPod reports the real hourly cost (GPU plus storage). Never charge less than that with markup.
        if (!empty($pod['cost'])) {
            $rate = max($rate, GPU24_Cloud::sell_kobo((float) $pod['cost']));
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
            'status'         => strtoupper((string) ($pod['status'] ?? 'PROVISIONING')),
            'image'          => $image,
            'ports'          => implode(',', $ports),
            'volume_gb'      => $vol > 0 ? max(10, $vol) : 0,
            'secret'         => $secret,
            'model_id'       => $model ? (string) $model['id'] : '',
            'created_at'     => $now,
            'last_billed_at' => $now,
        ]);

        return rest_ensure_response(self::format_pod(self::find_pod((string) $pod['id'])));
    }

    /**
     * Move a Models Lab pod off a faulty machine: start the same model on a fresh pod of the same GPU
     * (the other cloud if that GPU is gone), then delete the old pod. The new pod is made while the old
     * one still holds its GPU, so it cannot land on the same broken card.
     */
    public static function pods_move(WP_REST_Request $request)
    {
        $row = self::find_pod($request['id']);
        if (is_wp_error($row)) {
            return $row;
        }
        $model = GPU24_Models::find(sanitize_key((string) $row->name));
        if (!$model || $model['image'] === '') {
            $model = GPU24_Models::find_by_image((string) $row->image);
        }
        if (!$model || empty($model['id'])) {
            return self::error('gpu24_invalid', 'Only models from the Models Lab can be moved. Delete this pod and start a new one.', 400);
        }
        $clouds = array_values(array_unique([strtoupper((string) $row->cloud_type), 'SECURE', 'COMMUNITY']));
        $made = null;
        foreach ($clouds as $cloud) {
            $sub = new WP_REST_Request('POST', '/' . self::NS . '/pods');
            $sub->set_body_params([
                'model_id' => $model['id'], 'gpu_id' => (string) $row->gpu_id, 'gpu_count' => (int) $row->gpu_count,
                'cloud_type' => $cloud, 'name' => $model['id'], 'consent' => true,
            ]);
            $made = self::pods_store($sub);
            if (!is_wp_error($made)) {
                break;
            }
            $code = $made->get_error_code();
            if ($code === 'gpu24_insufficient_funds' || $code === 'gpu24_consent') {
                return $made;
            }
        }
        if (is_wp_error($made)) {
            return self::error('gpu24_unavailable', 'No other ' . $row->gpu_name . ' is free right now. Delete this pod and start the model on another GPU.', 409);
        }
        $new = $made instanceof WP_REST_Response ? $made->get_data() : $made;
        // Remove the faulty pod (its charges are settled as with a normal delete).
        $old = GPU24_Cloud::client()->delete_pod($row->pod_id);
        if (!is_wp_error($old) || (int) ($old->get_error_data()['status'] ?? 0) === 404) {
            global $wpdb;
            GPU24_Billing::charge_storage($row);
            GPU24_Billing::settle($row);
            $wpdb->update($wpdb->prefix . 'gpu24_pods', ['status' => 'TERMINATED', 'last_billed_at' => null], ['id' => $row->id]);
        }
        GPU24_Push::unwatch((int) $row->user_id, $row->pod_id);
        $port = 0;
        foreach ((array) ($new['connect'] ?? []) as $c) {
            if (!empty($c['url']) && (int) $c['port'] !== 8888) {
                $port = (int) $c['port'];
                break;
            }
        }
        $new['moved_from'] = $row->pod_id;
        $new['open_url'] = $port ? add_query_arg(['open' => $new['id'], 'port' => $port], home_url('/gpu24/')) : home_url('/gpu24/#/pods/' . $new['id']);
        return rest_ensure_response($new);
    }

    public static function pods_action(WP_REST_Request $request)
    {
        $row = self::find_pod($request['id']);
        if (is_wp_error($row)) {
            return $row;
        }
        global $wpdb;
        $table = $wpdb->prefix . 'gpu24_pods';
        $client = GPU24_Cloud::client();

        $action = in_array($request['action'], ['start', 'resume'], true) ? 'start' : 'stop';
        if ($row->status === 'TERMINATED') {
            return self::error('gpu24_pod_deleted', 'This pod was deleted and cannot be started again.', 409);
        }
        if ($action === 'start') {
            GPU24_Billing::charge_storage($row); // storage used up to this moment
            if (GPU24_Billing::balance($row->user_id) < (int) $row->rate_cents) {
                return self::error('gpu24_insufficient_funds', 'Add funds before starting this pod.', 402);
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
            GPU24_Billing::settle($row);
            $wpdb->update($table, ['status' => 'EXITED', 'last_billed_at' => null, 'volume_billed_at' => current_time('mysql', true)], ['id' => $row->id]);
        }
        return rest_ensure_response(self::format_pod(self::find_pod($row->pod_id)));
    }

    public static function pods_metrics(WP_REST_Request $request)
    {
        $row = self::find_pod($request['id']);
        if (is_wp_error($row)) {
            return $row;
        }
        $out = ['running' => false, 'volume_gb' => (int) $row->volume_gb];
        if ($row->status !== 'RUNNING') {
            return rest_ensure_response($out);
        }
        $m = GPU24_Cloud::client()->get_pod($row->pod_id);
        if (is_wp_error($m) || !is_array($m['runtime'] ?? null)) {
            return rest_ensure_response($out);
        }
        $rt   = $m['runtime'];
        $gpus = array_values(array_filter((array) ($rt['gpus'] ?? []), 'is_array'));
        $avg  = function ($key) use ($gpus) {
            return $gpus ? max(0, min(100, (int) round(array_sum(array_map(function ($g) use ($key) { return (float) ($g[$key] ?? 0); }, $gpus)) / count($gpus)))) : null;
        };
        $pct = function ($v) { return $v === null ? null : max(0, min(100, (int) round((float) $v))); };
        return rest_ensure_response([
            'running'      => true,
            'uptime_s'     => isset($rt['uptime']) ? (int) $rt['uptime'] : null,
            'cpu_percent'  => $pct($rt['cpu']['util'] ?? null),
            'mem_percent'  => $pct($rt['memory']['util'] ?? null),
            'gpu_percent'  => $avg('util'),
            'vram_percent' => $avg('memoryUtil'),
            'vcpus'        => isset($m['gpu']['vcpuCount']) ? (int) $m['gpu']['vcpuCount'] : null,
            'memory_gb'    => isset($m['gpu']['memory']) ? (int) $m['gpu']['memory'] : null,
            'disk_gb'      => isset($m['disk']) ? (int) $m['disk'] : null,
            'volume_gb'    => isset($m['mounts']['persistent']['size']) ? (int) $m['mounts']['persistent']['size'] : (int) $row->volume_gb,
        ]);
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
        GPU24_Billing::charge_storage($row);
        GPU24_Billing::settle($row);
        $wpdb->update($wpdb->prefix . 'gpu24_pods', ['status' => 'TERMINATED', 'last_billed_at' => null], ['id' => $row->id]);
        return rest_ensure_response(['deleted' => true, 'id' => $row->pod_id]);
    }

    /* ---------- Ledger, analytics, deposits ---------- */

    private static function format_tx($r)
    {
        return [
            'id'           => (int) $r->id,
            'user_id'      => (int) $r->user_id,
            'amount_kobo'  => (int) $r->amount_cents,
            'type'         => $r->type,
            'note'         => $r->note,
            'created_at'   => $r->created_at,
        ];
    }

    public static function transactions(WP_REST_Request $request)
    {
        global $wpdb;
        // ?before=<id> pages back through older entries, 1000 at a time.
        $before = (int) $request->get_param('before');
        $rows = $before > 0
            ? $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}gpu24_transactions WHERE user_id = %d AND id < %d ORDER BY id DESC LIMIT 1000", get_current_user_id(), $before))
            : $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}gpu24_transactions WHERE user_id = %d ORDER BY created_at DESC LIMIT 1000", get_current_user_id()));
        return rest_ensure_response(['transactions' => array_map([__CLASS__, 'format_tx'], $rows)]);
    }

    public static function analytics_me(WP_REST_Request $request)
    {
        return rest_ensure_response(GPU24_Analytics::customer(get_current_user_id(), $request->get_param('range') ?: 30));
    }

    public static function analytics_admin(WP_REST_Request $request)
    {
        return rest_ensure_response(GPU24_Analytics::admin($request->get_param('range') ?: 30));
    }

    public static function deposits_index()
    {
        return rest_ensure_response(['deposits' => GPU24_Deposits::list_for(get_current_user_id(), '', 500)]);
    }

    public static function deposits_admin(WP_REST_Request $request)
    {
        $status = sanitize_key((string) $request->get_param('status'));
        return rest_ensure_response(['deposits' => GPU24_Deposits::list_for(null, $status)]);
    }

    public static function deposit_manual(WP_REST_Request $request)
    {
        $p = self::body($request);
        $naira = (float) ($p['amount_naira'] ?? 0);
        if ($naira <= 0) {
            return self::error('gpu24_invalid', 'Enter the amount you transferred.');
        }
        $sender = trim((string) ($p['sender_name'] ?? ''));
        if ($sender === '') {
            return self::error('gpu24_invalid', 'Enter the account name you transferred from.');
        }
        $row = GPU24_Deposits::create_manual(get_current_user_id(), (int) round($naira * 100),
            (string) ($p['bank'] ?? ''), $sender, (string) ($p['reference'] ?? ''));
        if (is_wp_error($row)) {
            return $row;
        }
        $settings = GPU24_Cloud::settings();
        return rest_ensure_response([
            'deposit'  => GPU24_Deposits::format($row),
            'whatsapp' => $settings['whatsapp'],
            'telegram' => (string) ($settings['telegram'] ?? ''),
        ]);
    }

    public static function deposit_flutterwave(WP_REST_Request $request)
    {
        $p = self::body($request);
        $naira = (float) ($p['amount_naira'] ?? 0);
        if ($naira <= 0) {
            return self::error('gpu24_invalid', 'Enter an amount.');
        }
        $res = GPU24_Deposits::create_flutterwave(get_current_user_id(), (int) round($naira * 100));
        return is_wp_error($res) ? $res : rest_ensure_response($res);
    }

    public static function deposit_verify(WP_REST_Request $request)
    {
        $tx_ref = sanitize_text_field((string) (self::body($request)['tx_ref'] ?? ''));
        if ($tx_ref === '') {
            return self::error('gpu24_invalid', 'Missing transaction reference.');
        }
        $row = GPU24_Deposits::verify_flutterwave($tx_ref);
        if (is_wp_error($row)) {
            return $row;
        }
        if ((int) $row['user_id'] !== get_current_user_id() && !current_user_can('manage_options')) {
            return self::error('gpu24_not_found', 'Deposit not found.', 404);
        }
        return rest_ensure_response(['deposit' => $row]);
    }

    public static function deposit_decide(WP_REST_Request $request)
    {
        $status = $request['decision'] === 'approve' ? 'paid' : 'rejected';
        $res = GPU24_Deposits::decide((int) $request['id'], $status, get_current_user_id());
        return is_wp_error($res) ? $res : rest_ensure_response(['deposit' => $res]);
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
        $label = trim((string) (self::body($request)['label'] ?? ''));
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
        $recent = $wpdb->get_results("SELECT * FROM {$t} ORDER BY created_at DESC LIMIT 10");
        return rest_ensure_response([
            'recent' => array_map([__CLASS__, 'format_tx'], $recent),
            'pending_deposits' => GPU24_Deposits::list_for(null, 'pending', 50),
        ]);
    }

    public static function admin_users()
    {
        global $wpdb;
        $users = get_users(['number' => 200, 'orderby' => 'registered', 'order' => 'DESC']);
        $counts = $wpdb->get_results("SELECT user_id, COUNT(*) AS n FROM {$wpdb->prefix}gpu24_pods WHERE status = 'RUNNING' GROUP BY user_id", OBJECT_K);
        $out = array_map(function ($u) use ($counts) {
            return [
                'id'           => (int) $u->ID,
                'name'         => $u->display_name,
                'email'        => $u->user_email,
                'balance_kobo' => GPU24_Billing::balance($u->ID),
                'running_pods' => isset($counts[$u->ID]) ? (int) $counts[$u->ID]->n : 0,
                'registered'   => $u->user_registered,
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
        $kobo = (int) round(((float) ($p['amount_naira'] ?? 0)) * 100);
        if ($kobo === 0 || abs($kobo) > 100000000) {
            return self::error('gpu24_invalid', 'Enter a non-zero amount up to ₦1,000,000.');
        }
        $balance = GPU24_Billing::adjust($user->ID, $kobo, 'credit', (string) ($p['note'] ?? 'Admin adjustment'));
        return rest_ensure_response(['balance_kobo' => $balance]);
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

    /**
     * GET /admin/provider — the RunPod account for the admin dashboard: balance, spend per hour,
     * daily spend for the last 30 days, and every pod on the account (flagging ones GPU24 does not know).
     * Cached for a minute; ?fresh=1 skips the cache.
     */
    public static function admin_provider(WP_REST_Request $request)
    {
        global $wpdb;
        if (!$request->get_param('fresh')) {
            $c = get_transient('gpu24_provider_summary');
            if (is_array($c)) {
                return rest_ensure_response($c);
            }
        }
        $s = GPU24_Cloud::settings();
        $client = GPU24_Cloud::client();
        $out = ['checked_at' => gmdate('c'), 'usd_ngn_rate' => (float) $s['usd_ngn_rate'], 'account_key_set' => ($s['account_key'] ?? '') !== ''];

        $acc = $client->account((string) ($s['account_key'] ?? ''));
        $out['account'] = is_wp_error($acc) ? null : $acc;
        $out['account_error'] = is_wp_error($acc) ? ['code' => $acc->get_error_code(), 'message' => $acc->get_error_message()] : null;

        // Pods on the provider account.
        $known = array_flip((array) $wpdb->get_col("SELECT pod_id FROM {$wpdb->prefix}gpu24_pods"));
        $names = [];
        foreach ((array) $wpdb->get_results("SELECT pod_id, user_id, name FROM {$wpdb->prefix}gpu24_pods") as $r) {
            $names[$r->pod_id] = ['user_id' => (int) $r->user_id, 'name' => (string) $r->name];
        }
        $pods = $client->list_pods();
        $list = [];
        $per_hr = 0.0;
        if (!is_wp_error($pods)) {
            foreach ((array) ($pods['pods'] ?? $pods) as $p) {
                if (!is_array($p) || empty($p['id'])) {
                    continue;
                }
                $status = strtoupper((string) ($p['desiredStatus'] ?? $p['status'] ?? ''));
                $cost = (float) ($p['costPerHr'] ?? $p['adjustedCostPerHr'] ?? 0);
                if ($status === 'RUNNING') {
                    $per_hr += $cost;
                }
                $list[] = [
                    'id'         => (string) $p['id'],
                    'name'       => (string) ($p['name'] ?? ''),
                    'status'     => $status,
                    'gpu'        => (string) ($p['machine']['gpuTypeId'] ?? $p['gpu']['displayName'] ?? $p['gpu']['id'] ?? $p['gpuTypeId'] ?? ''),
                    'gpu_count'  => (int) ($p['gpuCount'] ?? $p['gpu']['count'] ?? 1),
                    'cost_hr_usd'=> $cost,
                    'volume_gb'  => (int) ($p['volumeInGb'] ?? 0),
                    'image'      => (string) ($p['image'] ?? $p['imageName'] ?? ''),
                    'created_at' => (string) ($p['createdAt'] ?? ''),
                    'known'      => isset($known[$p['id']]),
                    'owner'      => $names[$p['id']] ?? null,
                ];
            }
            usort($list, function ($a, $b) {
                return [($a['status'] === 'RUNNING' ? 0 : 1), $b['created_at']] <=> [($b['status'] === 'RUNNING' ? 0 : 1), $a['created_at']];
            });
        }
        $out['pods'] = $list;
        $out['pods_error'] = is_wp_error($pods) ? $pods->get_error_message() : null;
        $out['running_cost_hr_usd'] = round($per_hr, 4);

        // Daily spend, last 30 days: pods, serverless and storage.
        $days = [];
        $totals = [];
        foreach (['pods', 'endpoints', 'networkvolumes'] as $kind) {
            $b = $client->billing($kind, 30);
            $totals[$kind] = 0.0;
            if (is_wp_error($b)) {
                continue;
            }
            foreach ((array) ($b['records'] ?? []) as $r) {
                $d = substr((string) ($r['time'] ?? $r['startTime'] ?? $r['date'] ?? ''), 0, 10);
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                    continue;
                }
                $amt = (float) ($r['totalAmount'] ?? $r['amount'] ?? (($r['gpuAmount'] ?? 0) + ($r['cpuAmount'] ?? 0) + ($r['diskAmount'] ?? 0)));
                $days[$d] = ($days[$d] ?? 0) + $amt;
                $totals[$kind] += $amt;
            }
        }
        ksort($days);
        $series = [];
        for ($i = 29; $i >= 0; $i--) {
            $d = gmdate('Y-m-d', time() - 86400 * $i);
            $series[] = ['date' => $d, 'value' => round($days[$d] ?? 0, 2)];
        }
        $out['spend_daily_usd'] = $series;
        $out['spend_30d_usd'] = array_map(function ($v) { return round($v, 2); }, $totals);
        $out['spend_today_usd'] = round($days[gmdate('Y-m-d')] ?? 0, 2);

        set_transient('gpu24_provider_summary', $out, MINUTE_IN_SECONDS);
        return rest_ensure_response($out);
    }

    public static function admin_settings_get()
    {
        $s = GPU24_Cloud::settings();
        $key = (string) $s['api_key'];
        $flw = (string) $s['flw_secret_key'];
        return rest_ensure_response([
            'api_key_masked'     => $key !== '' ? substr($key, 0, 4) . str_repeat('•', 12) . substr($key, -4) : '',
            'flw_secret_masked'  => $flw !== '' ? substr($flw, 0, 8) . str_repeat('•', 10) : '',
            'flw_public_key'     => (string) $s['flw_public_key'],
            'flw_webhook_set'    => $s['flw_webhook_hash'] !== '',
            'ai_key_masked'      => $s['anthropic_key'] !== '' ? substr($s['anthropic_key'], 0, 7) . str_repeat('•', 10) : '',
            'account_key_masked' => ($s['account_key'] ?? '') !== '' ? substr($s['account_key'], 0, 4) . str_repeat('•', 12) . substr($s['account_key'], -4) : '',
            'markup_percent'     => (float) $s['markup_percent'],
            'usd_ngn_rate'       => (float) $s['usd_ngn_rate'],
            'images'             => (string) $s['images'],
            'bank_accounts'      => (string) $s['bank_accounts'],
            'deposit_min_naira'  => (int) $s['deposit_min_naira'],
            'support_email'      => (string) $s['support_email'],
            'whatsapp'           => (string) $s['whatsapp'],
            'telegram'           => (string) ($s['telegram'] ?? ''),
            'company'            => (string) $s['company'],
            'container_disk_max' => (int) $s['container_disk_max'],
            'volume_max'         => (int) $s['volume_max'],
            'volume_run_usd_gb_month' => (float) $s['volume_run_usd_gb_month'],
            'volume_usd_gb_month' => (float) $s['volume_usd_gb_month'],
        ]);
    }

    public static function admin_settings_save(WP_REST_Request $request)
    {
        $p = self::body($request);
        $s = GPU24_Cloud::settings();
        $clear_catalog = false;

        $text = ['company' => 'sanitize_text_field', 'whatsapp' => 'sanitize_text_field', 'telegram' => 'sanitize_text_field', 'flw_public_key' => 'sanitize_text_field'];
        foreach ($text as $k => $fn) {
            if (isset($p[$k])) {
                $s[$k] = $fn((string) $p[$k]);
            }
        }
        if (isset($p['support_email'])) {
            $s['support_email'] = sanitize_email((string) $p['support_email']);
        }
        if (isset($p['api_key']) && trim((string) $p['api_key']) !== '') {
            $s['api_key'] = trim((string) $p['api_key']);
            $clear_catalog = true;
        }
        if (isset($p['account_key']) && trim((string) $p['account_key']) !== '') {
            $s['account_key'] = trim((string) $p['account_key']);
            delete_transient('gpu24_provider_summary');
        }
        if (isset($p['anthropic_key']) && trim((string) $p['anthropic_key']) !== '') {
            $s['anthropic_key'] = trim((string) $p['anthropic_key']);
        }
        if (isset($p['flw_secret_key']) && trim((string) $p['flw_secret_key']) !== '') {
            $s['flw_secret_key'] = trim((string) $p['flw_secret_key']);
        }
        if (isset($p['flw_webhook_hash']) && trim((string) $p['flw_webhook_hash']) !== '') {
            $s['flw_webhook_hash'] = trim((string) $p['flw_webhook_hash']);
        }
        if (isset($p['markup_percent'])) {
            $s['markup_percent'] = max(0, min(500, (float) $p['markup_percent']));
            $clear_catalog = true;
        }
        if (isset($p['usd_ngn_rate'])) {
            $s['usd_ngn_rate'] = max(1, min(100000, (float) $p['usd_ngn_rate']));
            $clear_catalog = true;
        }
        if (isset($p['images'])) {
            $s['images'] = sanitize_textarea_field((string) $p['images']);
        }
        if (isset($p['bank_accounts'])) {
            $s['bank_accounts'] = sanitize_textarea_field((string) $p['bank_accounts']);
        }
        if (isset($p['deposit_min_naira'])) {
            $s['deposit_min_naira'] = max(100, min(10000000, (int) $p['deposit_min_naira']));
        }
        if (isset($p['container_disk_max'])) {
            $s['container_disk_max'] = max(20, min(1000, (int) $p['container_disk_max']));
        }
        foreach (['volume_run_usd_gb_month', 'volume_usd_gb_month'] as $k) {
            if (isset($p[$k])) {
                $s[$k] = max(0, min(10, (float) $p[$k]));
            }
        }
        if (isset($p['volume_max'])) {
            $s['volume_max'] = max(0, min(5000, (int) $p['volume_max']));
        }

        update_option('gpu24_settings', $s, false);
        if ($clear_catalog) {
            delete_transient('gpu24_catalog');
        }
        return self::admin_settings_get();
    }

    /** Search RunPod's template catalogue so an admin can pick a Docker image for a market model. */
    public static function admin_templates(WP_REST_Request $request)
    {
        $source = in_array($request['source'], ['official', 'verified', 'community'], true) ? $request['source'] : 'official';
        $query = ['source' => $source, 'limit' => 25];
        $search = sanitize_text_field((string) $request['search']);
        if ($search !== '') {
            $query['search'] = rawurlencode($search);
        }
        $want_serverless = $request['kind'] === 'serverless';
        if ($want_serverless) {
            $query['product'] = 'SERVERLESS';
        }
        $list = GPU24_Cloud::client()->list_templates($query);
        if (is_wp_error($list)) {
            return $list;
        }
        if (!empty($request['raw'])) {
            return rest_ensure_response(['templates' => $list]);
        }
        $out = [];
        foreach ((array) $list as $t) {
            // kind=serverless lists worker images for endpoints; the default lists pod images.
            if (empty($t['image']) || (!empty($t['serverless']) !== $want_serverless)) {
                continue;
            }
            $out[] = [
                'id'          => (string) ($t['id'] ?? ''),
                'name'        => (string) ($t['name'] ?? ''),
                'image'       => (string) $t['image'],
                'ports'       => $t['ports'] ?? [],
                'disk'        => $t['disk'] ?? null,
                'category'    => $t['category'] ?? null,
                'reliability' => $t['health']['reliability'] ?? null,
                'deployers'   => $t['stats']['deployers'] ?? null,
                'min_vram_gb' => $t['gpuCompatibility']['minVramInGb'] ?? null,
            ];
        }
        return rest_ensure_response(['templates' => $out]);
    }

    public static function admin_settings_test()
    {
        $catalog = GPU24_Cloud::catalog(true);
        if (is_wp_error($catalog)) {
            return $catalog;
        }
        return rest_ensure_response(['ok' => true, 'gpu_types' => count($catalog)]);
    }

    /* ---------- Models Lab ---------- */

    public static function models_index()
    {
        $models = GPU24_Models::all();
        if (!current_user_can('manage_options')) {
            // Customers only see models that can actually be deployed.
            $models = array_values(array_filter($models, function ($m) {
                return $m['image'] !== '';
            }));
        }
        return rest_ensure_response([
            'models'     => array_map(['GPU24_Models', 'public_view'], $models),
            'volume_kobo_gb_hour' => GPU24_Cloud::volume_kobo_gb_hour(true),
            'categories' => GPU24_Models::categories(),
        ]);
    }

    public static function admin_models_get()
    {
        return rest_ensure_response([
            'models'     => GPU24_Models::all(),
            'categories' => GPU24_Models::categories(),
            'json'       => wp_json_encode(GPU24_Models::all(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);
    }

    public static function admin_models_save(WP_REST_Request $request)
    {
        $items = self::body($request)['models'] ?? null;
        if (!is_array($items)) {
            return self::error('gpu24_invalid', 'Send a "models" array.');
        }
        $res = GPU24_Models::save($items);
        return is_wp_error($res) ? $res : self::admin_models_get();
    }

    public static function assistant_chat(WP_REST_Request $request)
    {
        $messages = self::body($request)['messages'] ?? [];
        if (!is_array($messages)) {
            return self::error('gpu24_invalid', 'Send a list of messages.');
        }
        $body = self::body($request);
        $page = is_array($body['page'] ?? null) ? $body['page'] : [];
        $res = GPU24_Assistant::chat($messages, $page);
        return is_wp_error($res) ? $res : rest_ensure_response($res);
    }
}
