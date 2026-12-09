<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Serverless endpoints (RunPod v2 /serverless). RunPod does not tie endpoints
 * to customers, so ownership is recorded per user in user meta.
 */
class GPU24_Endpoints
{
    const META = 'gpu24_endpoints';
    const STATE = 'gpu24_endpoint_state';

    private static function state($uid)
    {
        $s = get_user_meta($uid, self::STATE, true);
        return is_array($s) ? $s : [];
    }

    /**
     * Charge serverless usage. RunPod reports the USD billed per endpoint; the
     * difference since the last run is converted to naira with markup and charged.
     * Endpoints of users who run out of credit are scaled to zero workers.
     */
    public static function bill()
    {
        $users = get_users(['meta_key' => self::STATE, 'fields' => 'ID']);
        if (!$users) {
            return;
        }
        $client = GPU24_Cloud::client();
        $now = time();
        foreach ($users as $uid) {
            $uid = (int) $uid;
            $state = self::state($uid);
            $changed = false;
            foreach (array_unique(array_merge(self::owned($uid), array_keys($state))) as $id) {
                $id = (string) $id;
                $st = $state[$id] ?? ['since' => $now, 'billed_usd' => 0.0];
                // RunPod publishes billing records late, so deleted endpoints stay in the loop for six hours.
                if (!empty($st['deleted_at']) && $now - (int) $st['deleted_at'] > 6 * HOUR_IN_SECONDS) {
                    unset($state[$id]);
                    $changed = true;
                    continue;
                }
                $total = $client->endpoint_billed_usd($id, (int) $st['since'], $now);
                if (is_wp_error($total)) {
                    continue; // try again on the next tick
                }
                $delta = $total - (float) $st['billed_usd'];
                if ($delta > 0.00005) {
                    $kobo = GPU24_Cloud::sell_kobo($delta);
                    $balance = GPU24_Billing::adjust($uid, -$kobo, 'usage', 'Endpoint ' . $id . ' usage');
                    $st['billed_usd'] = $total;
                    if ($balance <= 0 && empty($st['deleted_at'])) {
                        $client->update_endpoint($id, ['workers' => ['min' => 0, 'max' => 0]]);
                    }
                }
                $state[$id] = $st;
                $changed = true;
            }
            if ($changed) {
                update_user_meta($uid, self::STATE, $state);
            }
        }
    }

    private static function owned($uid)
    {
        $ids = get_user_meta($uid, self::META, true);
        return is_array($ids) ? $ids : [];
    }

    private static function name_of($uid, $id)
    {
        $e = GPU24_Cloud::client()->get_endpoint($id);
        return is_array($e) && !empty($e['name']) ? (string) $e['name'] : 'Serverless job';
    }

    private static function owns($uid, $id)
    {
        return in_array($id, self::owned($uid), true);
    }

    private static function err($code, $message, $status = 400)
    {
        return new WP_Error($code, $message, ['status' => $status]);
    }

    private static function body(WP_REST_Request $request)
    {
        $json = $request->get_json_params();
        return is_array($json) ? $json : $request->get_params();
    }

    /** GET /endpoints — the current user's endpoints with live status. */
    public static function index()
    {
        $uid = get_current_user_id();
        $client = GPU24_Cloud::client();
        $out = [];
        foreach (self::owned($uid) as $id) {
            $e = $client->get_endpoint($id);
            if (is_wp_error($e)) {
                continue;
            }
            $out[] = self::format($e, self::state($uid)[$id] ?? []);
        }
        return rest_ensure_response($out);
    }

    /* ---------- Ready-to-deploy catalogue ---------- */

    /** Provider names never reach customers. Image names are left as they are, because they must be exact. */
    private static function scrub($text)
    {
        return trim(preg_replace('/run\s?pod/i', 'GPU24', (string) $text));
    }

    private static function scrub_name($text)
    {
        $t = preg_replace('/[_\s-]*run\s?pod[_\s-]*hub/i', '', (string) $text);
        $t = preg_replace('/run\s?pod/i', 'GPU24', $t);
        return trim(str_replace('_', ' ', $t));
    }

    /** README text with the provider's API address and key name swapped for GPU24's, which take the same calls. */
    private static function scrub_readme($md)
    {
        $md = substr((string) $md, 0, 40000);
        $md = preg_replace('#https://api\.runpod\.ai/v2/#i', rest_url('gpu24/v1/endpoints/'), $md);
        $md = preg_replace('/RUNPOD_API_KEY/', 'GPU24_API_KEY', $md);
        $md = preg_replace('/!\[[^\]]*\]\([^)]*\)/', '', $md);
        $md = preg_replace('/<[^>]+>/', '', $md);
        // Code samples written for the provider's own SDK do not apply here.
        $md = preg_replace_callback('/```.*?```/s', function ($m) {
            return preg_match('/run\s?pod/i', $m[0]) ? '' : $m[0];
        }, $md);
        $md = preg_replace('/^.*(runpod\.io|runpod\.net|docs\.runpod|console\.runpod|github\.com\/runpod).*$/mi', '', $md);
        return preg_replace('/run\s?pod/i', 'GPU24', $md);
    }

    /** GPU type id => serverless pool id, with the dearest price per pool. */
    private static function pools()
    {
        $catalog = GPU24_Cloud::catalog();
        $pools = [];
        if (is_wp_error($catalog)) {
            return $pools;
        }
        foreach ($catalog as $g) {
            if (empty($g['pool']) || empty($g['serverless_kobo'])) {
                continue;
            }
            $id = $g['pool'];
            if (!isset($pools[$id])) {
                $pools[$id] = ['id' => $id, 'kobo' => 0, 'memory_gb' => (int) $g['memory_gb'], 'gpus' => [], 'types' => []];
            }
            $pools[$id]['kobo'] = max($pools[$id]['kobo'], (int) $g['serverless_kobo']);
            $pools[$id]['gpus'][] = $g['name'];
            $pools[$id]['types'][] = $g['id'];
        }
        return $pools;
    }

    private static function hub_item($r)
    {
        return [
            'id'          => (string) ($r['id'] ?? ''),
            'name'        => self::scrub_name($r['name'] ?? ''),
            'description' => self::scrub($r['description'] ?? ''),
            'category'    => (string) ($r['category'] ?? ''),
            'tags'        => array_slice(array_values(array_filter(array_map('strval', (array) ($r['tags'] ?? [])), function ($t) {
                return !preg_match('/runpod|^(docker|pod|worker|serverless|ai)$/i', $t);
            })), 0, 5),
            'official'    => !empty($r['official']),
            'deploys'     => (int) ($r['stats']['deploys'] ?? 0),
            'stars'       => (int) ($r['stats']['stars'] ?? 0),
            'reliability' => $r['health']['reliability'] ?? null,
            'image'       => (string) ($r['latestRelease']['image'] ?? ''),
            'version'     => preg_match('/run\s?pod/i', (string) ($r['latestRelease']['tag'] ?? '')) ? '' : (string) ($r['latestRelease']['tag'] ?? ''),
            'updated_at'  => $r['updatedAt'] ?? null,
        ];
    }

    /** GET /serverless/hub — ready-to-deploy workers, most deployed first. */
    public static function hub(WP_REST_Request $request)
    {
        $search = substr(sanitize_text_field((string) $request['search']), 0, 80);
        $key = 'gpu24_hub4_' . md5($search);
        $out = get_transient($key);
        if (!is_array($out)) {
            $query = ['product' => 'SERVERLESS', 'limit' => 200];
            if ($search !== '') {
                $query['search'] = rawurlencode($search);
            }
            $data = GPU24_Cloud::client()->list_repos($query);
            if (is_wp_error($data)) {
                return $data;
            }
            $out = [];
            foreach ((array) ($data['repos'] ?? []) as $r) {
                if (empty($r['latestRelease']['deployable']) || empty($r['latestRelease']['image'])) {
                    continue;
                }
                $out[] = self::hub_item($r);
            }
            set_transient($key, $out, 30 * MINUTE_IN_SECONDS);
        }
        foreach ($out as &$o) {
            unset($o['image']);
        }
        return rest_ensure_response(['items' => $out]);
    }

    private static function hub_detail($id)
    {
        $key = 'gpu24_hubd4_' . md5($id);
        $out = get_transient($key);
        if (is_array($out)) {
            return $out;
        }
        $r = GPU24_Cloud::client()->get_repo($id);
        if (is_wp_error($r)) {
            return $r;
        }
        $rel = $r['latestRelease'] ?? null;
        if (!is_array($rel) || empty($rel['image'])) {
            return self::err('gpu24_not_ready', 'This worker has no image to deploy yet.', 409);
        }
        $d = (array) ($rel['deploy'] ?? []);
        $pools = self::pools();
        $want = [];
        foreach ((array) ($d['gpuTypeIds'] ?? []) as $type) {
            foreach ($pools as $pid => $pl) {
                if (in_array($type, $pl['types'], true) && !in_array($pid, $want, true)) {
                    $want[] = $pid;
                }
            }
        }
        $env = [];
        foreach ((array) ($d['env'] ?? []) as $e) {
            if (empty($e['key'])) {
                continue;
            }
            $env[] = [
                'key'         => (string) $e['key'],
                'value'       => (string) ($e['default'] ?? ''),
                'description' => self::scrub($e['description'] ?? ''),
                'required'    => !empty($e['required']),
            ];
        }
        $out = self::hub_item($r) + [
            'license'       => (string) ($r['license'] ?? ''),
            'readme'        => self::scrub_readme(GPU24_Cloud::client()->repo_readme($id)),
            'compute'       => (string) ($d['computeType'] ?? 'GPU'),
            'endpoint_type' => (string) ($d['endpointType'] ?? 'QUEUE'),
            'pools'         => $want,
            'gpu_count'     => max(1, (int) ($d['gpuCount'] ?? 1)),
            'disk'          => $d['containerDiskInGb'] ?? null,
            'min_vram_gb'   => $d['gpuCompatibility']['minVramInGb'] ?? null,
            'min_cuda'      => $d['gpuCompatibility']['minCudaVersion'] ?? null,
            'cuda'          => array_values((array) ($d['gpuCompatibility']['allowedCudaVersions'] ?? [])),
            'volume'        => !empty($d['volume']['required']),
            'env'           => $env,
        ];
        set_transient($key, $out, HOUR_IN_SECONDS);
        return $out;
    }

    /** GET /serverless/hub/{id} — one worker with its image, GPUs and settings. */
    public static function hub_show(WP_REST_Request $request)
    {
        $d = self::hub_detail((string) $request['id']);
        if (is_wp_error($d)) {
            return $d;
        }
        // The image and the provider's own settings stay on the server; their defaults are applied on deploy.
        unset($d['image']);
        $d['env'] = array_values(array_filter($d['env'], function ($e) {
            return !preg_match('/run\s?pod/i', $e['key'] . ' ' . $e['value']);
        }));
        return rest_ensure_response($d);
    }

    /** GET /serverless/options — GPU pools with prices, and the limits of the form. */
    public static function options()
    {
        $pools = array_values(self::pools());
        usort($pools, function ($a, $b) {
            return $a['kobo'] <=> $b['kobo'];
        });
        foreach ($pools as &$p) {
            unset($p['types']);
            $p['gpus'] = array_values(array_unique($p['gpus']));
        }
        return rest_ensure_response(['pools' => $pools, 'max_workers' => self::MAX_WORKERS, 'max_active' => self::MAX_ACTIVE, 'runners' => self::runners()]);
    }

    /** The official workers that serve a Hugging Face model by name: text (chat) and embed. */
    private static function runners()
    {
        $out = get_transient('gpu24_hf_runners');
        if (is_array($out) && $out) {
            return $out;
        }
        $data = GPU24_Cloud::client()->list_repos(['product' => 'SERVERLESS', 'limit' => 200]);
        $out = [];
        if (!is_wp_error($data)) {
            foreach ((array) ($data['repos'] ?? []) as $r) {
                if (empty($r['official']) || empty($r['latestRelease']['image'])) {
                    continue;
                }
                $n = strtolower((string) ($r['name'] ?? ''));
                if ($n === 'vllm' && empty($out['text'])) {
                    $out['text'] = (string) $r['id'];
                } elseif (strpos($n, 'infinity') !== false && empty($out['embed'])) {
                    $out['embed'] = (string) $r['id'];
                }
            }
            if ($out) {
                set_transient('gpu24_hf_runners', $out, 6 * HOUR_IN_SECONDS);
            }
        }
        return $out;
    }

    /** GET /serverless/hf?task=text|embed&search= — Hugging Face models that can run as an endpoint, most downloaded first. */
    public static function hf(WP_REST_Request $request)
    {
        $task = $request['task'] === 'embed' ? 'embed' : 'text';
        $search = substr(sanitize_text_field((string) $request['search']), 0, 80);
        $key = 'gpu24_hf1_' . md5($task . '|' . $search);
        $out = get_transient($key);
        if (!is_array($out)) {
            $out = [];
            $seen = [];
            foreach ($task === 'embed' ? ['feature-extraction', 'sentence-similarity'] : ['text-generation'] as $tag) {
                $args = ['pipeline_tag' => $tag, 'sort' => 'downloads', 'direction' => '-1', 'limit' => 100];
                if ($task === 'text') {
                    $args['library'] = 'transformers';
                }
                if ($search !== '') {
                    $args['search'] = $search;
                }
                $res = wp_remote_get(add_query_arg(array_map('rawurlencode', $args), 'https://huggingface.co/api/models'), ['timeout' => 15, 'headers' => ['Accept' => 'application/json']]);
                if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) {
                    continue;
                }
                foreach ((array) json_decode(wp_remote_retrieve_body($res), true) as $m) {
                    $id = (string) ($m['id'] ?? '');
                    if ($id === '' || isset($seen[$id]) || !empty($m['private']) || preg_match('/gguf|ggml|onnx|mlx|exl2|awq-?gguf/i', $id)) {
                        continue;
                    }
                    $seen[$id] = 1;
                    $out[] = ['id' => $id, 'downloads' => (int) ($m['downloads'] ?? 0), 'likes' => (int) ($m['likes'] ?? 0), 'gated' => !empty($m['gated'])];
                }
            }
            if (!$out && $search === '') {
                return self::err('gpu24_upstream', 'Hugging Face could not be reached. Please try again in a moment.', 502);
            }
            usort($out, function ($a, $b) {
                return $b['downloads'] <=> $a['downloads'];
            });
            $out = array_slice($out, 0, 120);
            set_transient($key, $out, 30 * MINUTE_IN_SECONDS);
        }
        return rest_ensure_response(['task' => $task, 'items' => $out]);
    }

    /* ---------- Create and update ---------- */

    const MAX_WORKERS = 10;
    const MAX_ACTIVE = 3;

    private static function clean_env($env)
    {
        $out = [];
        if (!is_array($env)) {
            return $out;
        }
        foreach ($env as $k => $v) {
            if (is_array($v) && isset($v['key'])) {
                $k = $v['key'];
                $v = $v['value'] ?? '';
            }
            $k = trim((string) $k);
            if ($k === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,127}$/', $k) || is_array($v)) {
                continue;
            }
            $out[$k] = substr((string) $v, 0, 4000);
            if (count($out) >= 50) {
                break;
            }
        }
        return $out;
    }

    /** Turns the form fields into the provider's request body. $base holds defaults for fields that are not sent. */
    private static function settings(array $p, $creating)
    {
        $body = [];
        if ($creating || isset($p['name'])) {
            $name = substr(sanitize_text_field((string) ($p['name'] ?? '')), 0, 64);
            if ($name === '') {
                return self::err('gpu24_invalid', 'Give the endpoint a name.', 400);
            }
            $body['name'] = $name;
        }
        if (isset($p['image']) && trim((string) $p['image']) !== '') {
            $image = trim((string) $p['image']);
            if (strlen($image) > 255 || !preg_match('#^[a-z0-9][\w.-]*(:\d+)?(/[\w.-]+)*(:[\w.-]+)?(@sha256:[a-f0-9]{64})?$#i', $image)) {
                return self::err('gpu24_image', 'That Docker image name is not valid. Use the form name/image:tag.', 400);
            }
            $body['image'] = $image;
        }
        $pools = $p['pools'] ?? (isset($p['pool']) ? [$p['pool']] : null);
        if ($creating || $pools !== null) {
            $known = self::pools();
            $pick = [];
            foreach ((array) $pools as $id) {
                $id = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', (string) $id));
                if (isset($known[$id]) && !in_array($id, $pick, true)) {
                    $pick[] = $id;
                }
            }
            if (!$pick) {
                return self::err('gpu24_invalid', 'Choose at least one GPU from the list.', 400);
            }
            $body['gpu'] = ['pools' => array_slice($pick, 0, 6)];
        }
        if ($creating || isset($p['gpu_count'])) {
            $body['gpu']['count'] = max(1, min(4, (int) ($p['gpu_count'] ?? 1)));
        }
        if ($creating || isset($p['max_workers']) || isset($p['min_workers']) || isset($p['idle_timeout'])) {
            $max = max(1, min(self::MAX_WORKERS, (int) ($p['max_workers'] ?? 3)));
            $min = max(0, min(self::MAX_ACTIVE, $max, (int) ($p['min_workers'] ?? 0)));
            $body['workers'] = ['min' => $min, 'max' => $max, 'idleTimeout' => max(1, min(3600, (int) ($p['idle_timeout'] ?? 5)))];
        }
        if ($creating || isset($p['scaling_type'])) {
            $lb = strtoupper((string) ($p['type'] ?? 'QUEUE')) === 'LOAD_BALANCER';
            if ($lb || strtoupper((string) ($p['scaling_type'] ?? '')) === 'REQUEST_COUNT') {
                $body['scaling'] = ['type' => 'REQUEST_COUNT', 'requestCount' => max(1, min(1000, (int) ($p['scaling_value'] ?? 4)))];
                unset($body['workers']['idleTimeout']);
                if ($lb) {
                    $body['workers']['idleTimeout'] = max(1, min(3600, (int) ($p['idle_timeout'] ?? 5)));
                }
            } else {
                $body['scaling'] = ['type' => 'QUEUE_DELAY', 'queueDelay' => max(0.5, min(600, (float) ($p['scaling_value'] ?? 4)))];
            }
        }
        if ($creating || isset($p['exec_timeout'])) {
            $body['timeout'] = max(5, min(86400, (int) ($p['exec_timeout'] ?? 600))) * 1000;
        }
        if ($creating || isset($p['flashboot'])) {
            $body['flashboot'] = !empty($p['flashboot']) ? 'FLASHBOOT' : 'OFF';
        }
        if (isset($p['disk']) && (int) $p['disk'] > 0) {
            $body['disk'] = max(5, min(200, (int) $p['disk']));
        }
        if (isset($p['env'])) {
            $body['env'] = (object) self::clean_env($p['env']);
        }
        if (isset($p['args'])) {
            $body['args'] = substr(trim((string) $p['args']), 0, 2000);
        }
        return $body;
    }

    /** One hour with every always-on worker running (at least one), at the dearest chosen GPU. */
    private static function hour_kobo(array $body)
    {
        $known = self::pools();
        $unit = 0;
        foreach ((array) ($body['gpu']['pools'] ?? []) as $id) {
            $unit = max($unit, (int) ($known[$id]['kobo'] ?? 0));
        }
        return $unit * max(1, (int) ($body['gpu']['count'] ?? 1)) * max(1, (int) ($body['workers']['min'] ?? 0));
    }

    /**
     * POST /endpoints — create an endpoint from a ready-to-deploy worker (hub_id) or a Docker image.
     * Requires one hour of balance at the price of the chosen GPU.
     */
    public static function store(WP_REST_Request $request)
    {
        $p = self::body($request);
        $uid = get_current_user_id();
        $type = strtoupper((string) ($p['type'] ?? 'QUEUE')) === 'LOAD_BALANCER' ? 'LOAD_BALANCER' : 'QUEUE';

        if (!empty($p['hub_id'])) {
            $hub = self::hub_detail((string) $p['hub_id']);
            if (is_wp_error($hub)) {
                return $hub;
            }
            // The image always comes from the catalogue, never from the browser.
            $p['image'] = $hub['image'];
            $type = $hub['endpoint_type'] === 'LOAD_BALANCER' ? 'LOAD_BALANCER' : 'QUEUE';
            $defaults = [];
            foreach ($hub['env'] as $e) {
                if ($e['value'] !== '') {
                    $defaults[$e['key']] = $e['value'];
                }
            }
            $p['env'] = self::clean_env($p['env'] ?? []) + $defaults;
            foreach ($hub['env'] as $e) {
                if ($e['required'] && (!isset($p['env'][$e['key']]) || $p['env'][$e['key']] === '')) {
                    return self::err('gpu24_invalid', sprintf('This worker needs a value for %s.', $e['key']), 400);
                }
            }
            if (empty($p['disk']) && !empty($hub['disk'])) {
                $p['disk'] = (int) $hub['disk'];
            }
        }
        if (empty($p['image'])) {
            return self::err('gpu24_invalid', 'Choose a ready worker or enter a Docker image.', 400);
        }
        $p['type'] = $type;

        $body = self::settings($p, true);
        if (is_wp_error($body)) {
            return $body;
        }
        $body['type'] = $type;
        // No GPU driver filter is sent: with one, the scheduler found no machine and workers never started.

        $hour = self::hour_kobo($body);
        if (GPU24_Billing::balance($uid) < $hour) {
            return self::err('gpu24_insufficient_funds',
                sprintf('Insufficient balance. Add at least ₦%s to create this endpoint.', number_format($hour / 100, 2)), 402);
        }

        $res = GPU24_Cloud::client()->create_endpoint($body);
        if (is_wp_error($res)) {
            return $res;
        }
        if (empty($res['id'])) {
            return self::err('gpu24_upstream', 'The GPU service did not return an endpoint id. Please try again.', 502);
        }

        $ids = self::owned($uid);
        $ids[] = (string) $res['id'];
        update_user_meta($uid, self::META, array_values(array_unique($ids)));
        $state = self::state($uid);
        $state[(string) $res['id']] = ['since' => time(), 'billed_usd' => 0.0, 'max' => (int) $body['workers']['max'], 'min' => (int) $body['workers']['min'],
            'hub' => !empty($hub) ? $hub['name'] : '', 'hub_id' => !empty($hub) ? $hub['id'] : ''];
        update_user_meta($uid, self::STATE, $state);

        return rest_ensure_response(self::format($res, $state[(string) $res['id']]));
    }

    /** PATCH /endpoints/{id} — change the settings of an endpoint. New workers start with the new settings. */
    public static function update(WP_REST_Request $request)
    {
        $uid = get_current_user_id();
        $id = (string) $request['id'];
        if (!self::owns($uid, $id)) {
            return self::err('gpu24_not_found', 'Endpoint not found.', 404);
        }
        $p = self::body($request);
        unset($p['type'], $p['hub_id']);
        $body = self::settings($p, false);
        if (is_wp_error($body)) {
            return $body;
        }
        if (!$body) {
            return self::err('gpu24_invalid', 'Nothing to change.', 400);
        }
        if (!empty($body['workers']['min']) && GPU24_Billing::balance($uid) < self::hour_kobo($body + ['gpu' => ['pools' => array_keys(self::pools())]])) {
            return self::err('gpu24_insufficient_funds', 'Add funds before keeping workers always on.', 402);
        }
        $res = GPU24_Cloud::client()->update_endpoint($id, $body);
        if (is_wp_error($res)) {
            return $res;
        }
        $state = self::state($uid);
        if (isset($body['workers'])) {
            $state[$id]['max'] = (int) $body['workers']['max'];
            $state[$id]['min'] = (int) $body['workers']['min'];
            update_user_meta($uid, self::STATE, $state);
        }
        return rest_ensure_response(self::format($res, $state[$id] ?? []));
    }

    /** GET /endpoints/{id} — details plus live workers. */
    public static function show(WP_REST_Request $request)
    {
        $id = (string) $request['id'];
        if (!self::owns(get_current_user_id(), $id)) {
            return self::err('gpu24_not_found', 'Endpoint not found.', 404);
        }
        $client = GPU24_Cloud::client();
        $e = $client->get_endpoint($id);
        if (is_wp_error($e)) {
            return $e;
        }
        $workers = $client->endpoint_workers($id);
        $out = self::format($e, self::state(get_current_user_id())[$id] ?? []);
        $out['worker_list'] = [];
        if (!is_wp_error($workers)) {
            foreach ((array) ($workers['workers'] ?? []) as $w) {
                $out['worker_list'][] = [
                    'id'       => (string) ($w['id'] ?? ''),
                    'status'   => (string) ($w['status'] ?? ''),
                    'gpu'      => (string) ($w['gpuTypeId'] ?? ''),
                    'uptime'   => $w['uptimeSeconds'] ?? null,
                    'stale'    => !empty($w['isStale']),
                    'started'  => $w['startedAt'] ?? null,
                ];
            }
            $out['worker_summary'] = $workers['summary'] ?? null;
        }
        $health = $client->endpoint_op($id, 'health', '', 'GET');
        $out['health'] = is_wp_error($health) ? null : $health;
        // Usage RunPod has billed for this endpoint so far, at the customer price.
        $st = self::state(get_current_user_id())[$id] ?? null;
        $usd = $client->endpoint_billed_usd($id, $st ? (int) $st['since'] : time() - DAY_IN_SECONDS, time());
        $out['usage_kobo'] = is_wp_error($usd) ? null : ($usd > 0 ? GPU24_Cloud::sell_kobo($usd) : 0);
        if (current_user_can('manage_options')) {
            $out['usage_usd'] = is_wp_error($usd) ? null : $usd;
            $out['usage_error'] = is_wp_error($usd) ? $usd->get_error_message() : null;
            $out['charged_usd'] = $st ? (float) $st['billed_usd'] : null;
            if (!empty($request['debug'])) {
                $out['debug_raw'] = $e;
                $out['debug_workers'] = $workers;
                $out['debug_releases'] = $client->endpoint_raw($id, 'releases');
                $out['debug_builds'] = $client->endpoint_raw($id, 'builds');
                $out['debug_all'] = $client->serverless_billing(['bucketSize' => 'hour', 'lastN' => 6]);
                $out['debug_one'] = $client->serverless_billing(['bucketSize' => 'hour', 'lastN' => 6, 'serverlessId' => rawurlencode($id)]);
            }
        }
        return rest_ensure_response($out);
    }

    /**
     * Job API, shaped like the provider's own:
     * POST run, POST runsync, GET status/{job}, GET stream/{job}, POST cancel/{job}, POST retry/{job},
     * POST purge-queue, GET health. The older GET jobs/{job} is the same as status/{job}.
     */
    public static function op(WP_REST_Request $request)
    {
        $uid = get_current_user_id();
        $id = (string) $request['id'];
        if (!self::owns($uid, $id)) {
            return self::err('gpu24_not_found', 'Endpoint not found.', 404);
        }
        $op = (string) $request['op'];
        $job = (string) ($request['job'] ?? '');
        $client = GPU24_Cloud::client();

        if ($op === 'run' || $op === 'runsync') {
            if (GPU24_Billing::balance($uid) <= 0) {
                return self::err('gpu24_insufficient_funds', 'Add funds before running this endpoint.', 402);
            }
            $p = self::body($request);
            $input = isset($p['input']) && is_array($p['input']) && $p['input'] ? $p['input'] : new stdClass();
            $res = $op === 'run' ? $client->endpoint_run($id, $input) : $client->endpoint_runsync($id, $input, (int) ($request['wait'] ?? 50000) / 1000);
            if (is_array($res) && !empty($res['id'])) {
                GPU24_History::start($uid, $id, self::name_of($uid, $id), (string) $res['id'], $input, $res['status'] ?? 'IN_QUEUE');
                if ($op === 'runsync') {
                    GPU24_History::update($uid, $id, (string) $res['id'], $res);
                }
            }
            return rest_ensure_response($res);
        }
        if ($op === 'status' || $op === 'jobs') {
            $res = $client->endpoint_job($id, $job);
            if (is_array($res)) {
                GPU24_History::update($uid, $id, $job, $res);
            }
            return rest_ensure_response($res);
        }
        if ($op === 'stream') {
            return rest_ensure_response($client->endpoint_op($id, 'stream', $job, 'GET'));
        }
        if ($op === 'cancel' || $op === 'retry') {
            return rest_ensure_response($client->endpoint_op($id, $op, $job, 'POST'));
        }
        if ($op === 'purge-queue') {
            return rest_ensure_response($client->endpoint_op($id, 'purge-queue', '', 'POST'));
        }
        return rest_ensure_response($client->endpoint_op($id, 'health', '', 'GET'));
    }

    /** GET /endpoints/{id}/metrics?hours=24 — requests, failures and timings per hour. */
    public static function metrics(WP_REST_Request $request)
    {
        $id = (string) $request['id'];
        if (!self::owns(get_current_user_id(), $id)) {
            return self::err('gpu24_not_found', 'Endpoint not found.', 404);
        }
        $hours = max(1, min(168, (int) ($request['hours'] ?: 24)));
        $interval = $hours <= 6 ? '5m' : ($hours <= 24 ? '1h' : '6h');
        $query = ['startTime' => rawurlencode(gmdate('Y-m-d\TH:i:s\Z', time() - $hours * 3600)), 'interval' => $interval];
        $data = GPU24_Cloud::client()->endpoint_metrics($id, 'requests', $query);
        if (is_wp_error($data)) {
            return $data;
        }
        $out = [];
        foreach ((array) ($data['records'] ?? []) as $r) {
            $n = max(1, (int) ($r['requests'] ?? 0));
            $out[] = [
                'time'      => $r['time'] ?? null,
                'requests'  => (int) ($r['requests'] ?? 0),
                'completed' => (int) ($r['completed'] ?? 0),
                'failed'    => (int) ($r['failed'] ?? 0),
                'exec_ms'   => (int) round(((float) ($r['executionTimeMs']['total'] ?? 0)) / $n),
                'delay_ms'  => (int) round(((float) ($r['delayTimeMs']['total'] ?? 0)) / $n),
            ];
        }
        return rest_ensure_response(['interval' => $interval, 'hours' => $hours, 'records' => $out]);
    }

    /** POST /endpoints/{id}/pause|resume — pause scales to zero workers; resume restores the worker limit. */
    public static function scale(WP_REST_Request $request)
    {
        $uid = get_current_user_id();
        $id = (string) $request['id'];
        if (!self::owns($uid, $id)) {
            return self::err('gpu24_not_found', 'Endpoint not found.', 404);
        }
        $pause = $request['action'] === 'pause';
        if (!$pause && GPU24_Billing::balance($uid) <= 0) {
            return self::err('gpu24_insufficient_funds', 'Add funds before resuming this endpoint.', 402);
        }
        $state = self::state($uid);
        $max = $pause ? 0 : max(1, (int) ($state[$id]['max'] ?? 1));
        $min = $pause ? 0 : min($max, (int) ($state[$id]['min'] ?? 0));
        $res = GPU24_Cloud::client()->update_endpoint($id, ['workers' => ['min' => $min, 'max' => $max]]);
        if (is_wp_error($res)) {
            return $res;
        }
        return rest_ensure_response(self::format($res, $state[$id] ?? []));
    }

    /** DELETE /endpoints/{id} */
    public static function destroy(WP_REST_Request $request)
    {
        $uid = get_current_user_id();
        $id = (string) $request['id'];
        if (!self::owns($uid, $id)) {
            return self::err('gpu24_not_found', 'Endpoint not found.', 404);
        }
        $res = GPU24_Cloud::client()->delete_endpoint($id);
        if (is_wp_error($res)) {
            return $res;
        }
        update_user_meta($uid, self::META, array_values(array_diff(self::owned($uid), [$id])));
        $state = self::state($uid);
        if (isset($state[$id])) {
            $state[$id]['deleted_at'] = time();
            update_user_meta($uid, self::STATE, $state);
        }
        return rest_ensure_response(['deleted' => true]);
    }

    private static function format($e, $st = [])
    {
        $id = (string) ($e['id'] ?? '');
        $base = rest_url('gpu24/v1/endpoints/' . $id);
        $lb = ($e['type'] ?? '') === 'LOAD_BALANCER';
        $known = self::pools();
        $kobo = 0;
        foreach ((array) ($e['gpu']['pools'] ?? []) as $pid) {
            $kobo = max($kobo, (int) ($known[$pid]['kobo'] ?? 0));
        }
        return [
            'id'          => $id,
            'name'        => (string) ($e['name'] ?? ''),
            'image'       => preg_match('/run\s?pod/i', (string) ($e['image'] ?? '')) ? 'GPU24 ready image' : (string) ($e['image'] ?? ''),
            'type'        => (string) ($e['type'] ?? ''),
            'status'      => (string) ($e['status'] ?? ''),
            'workers'     => $e['workers'] ?? null,
            'gpu'         => $e['gpu'] ?? null,
            'scaling'     => $e['scaling'] ?? null,
            'timeout_s'   => isset($e['timeout']) ? (int) round($e['timeout'] / 1000) : null,
            'flashboot'   => ($e['flashboot'] ?? 'OFF') !== 'OFF',
            'disk'        => $e['disk'] ?? null,
            'env'         => isset($e['env']) && is_array($e['env']) ? $e['env'] : new stdClass(),
            'args'        => (string) ($e['args'] ?? ''),
            'hub'         => (string) ($st['hub'] ?? ''),
            'hub_id'      => (string) ($st['hub_id'] ?? ''),
            'saved_max'   => isset($st['max']) ? (int) $st['max'] : null,
            'hour_kobo'   => $kobo * max(1, (int) ($e['gpu']['count'] ?? 1)),
            'urls'        => $lb ? ['health' => $base . '/health'] : [
                'run'     => $base . '/run',
                'runsync' => $base . '/runsync',
                'status'  => $base . '/status/{job_id}',
                'cancel'  => $base . '/cancel/{job_id}',
                'health'  => $base . '/health',
            ],
            'run_path'    => '/endpoints/' . $id . '/run',
            'created_at'  => $e['createdAt'] ?? null,
        ];
    }
}
