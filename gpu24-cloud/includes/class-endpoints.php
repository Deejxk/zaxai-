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
            $out[] = self::format($e);
        }
        return rest_ensure_response($out);
    }

    /**
     * POST /endpoints — name, image, pool (e.g. ADA_24), count, max workers,
     * idle timeout. Requires at least one hour of balance at the sell rate.
     */
    public static function store(WP_REST_Request $request)
    {
        $p = self::body($request);
        $uid = get_current_user_id();

        $name  = substr(sanitize_text_field((string) ($p['name'] ?? '')), 0, 64);
        $image = trim((string) ($p['image'] ?? ''));
        $pool  = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', (string) ($p['pool'] ?? '')));
        $count = max(1, min(4, (int) ($p['gpu_count'] ?? 1)));
        $max   = max(1, min(10, (int) ($p['max_workers'] ?? 1)));
        $idle  = max(1, min(3600, (int) ($p['idle_timeout'] ?? 5)));

        if ($name === '' || $pool === '' || $image === '') {
            return self::err('gpu24_invalid', 'Name, image and GPU pool are required.', 400);
        }
        if (!preg_match('#^[a-z0-9][\w.-]*(/[\w.-]+)*(:[\w.-]+)?$#i', $image)) {
            return self::err('gpu24_image', 'That image is not allowed.', 400);
        }

        $catalog = GPU24_Cloud::catalog();
        if (is_wp_error($catalog)) {
            return $catalog;
        }
        $unit = null;
        foreach ($catalog as $g) {
            if ($g['pool'] === $pool && $g['serverless_kobo']) {
                $unit = $unit === null ? $g['serverless_kobo'] : max($unit, $g['serverless_kobo']);
            }
        }
        if ($unit === null) {
            return self::err('gpu24_invalid', 'Choose a GPU pool from the list.', 400);
        }
        // Require one hour of active time at this pool's price before the endpoint is created.
        $hour = $unit * $count;
        if (GPU24_Billing::balance($uid) < $hour) {
            return self::err('gpu24_insufficient_funds',
                sprintf('Insufficient balance. Add at least ₦%s to create an endpoint.', number_format($hour / 100, 2)), 402);
        }

        $res = GPU24_Cloud::client()->create_endpoint([
            'name'    => $name,
            'image'   => $image,
            'type'    => 'QUEUE',
            'gpu'     => ['pools' => [$pool], 'count' => $count],
            'workers' => ['min' => 0, 'max' => $max, 'idleTimeout' => $idle],
            'scaling' => ['type' => 'QUEUE_DELAY', 'queueDelay' => 4],
            'timeout' => 300000,
        ]);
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
        $state[(string) $res['id']] = ['since' => time(), 'billed_usd' => 0.0, 'max' => $max];
        update_user_meta($uid, self::STATE, $state);

        return rest_ensure_response(self::format($res));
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
        $out = self::format($e);
        $out['workers'] = is_wp_error($workers) ? [] : $workers;
        // Usage RunPod has billed for this endpoint so far, at the customer price.
        $st = self::state(get_current_user_id())[$id] ?? null;
        $usd = $client->endpoint_billed_usd($id, $st ? (int) $st['since'] : time() - DAY_IN_SECONDS, time());
        $out['usage_kobo'] = is_wp_error($usd) ? null : ($usd > 0 ? GPU24_Cloud::sell_kobo($usd) : 0);
        if (current_user_can('manage_options')) {
            $out['usage_usd'] = is_wp_error($usd) ? null : $usd;
            $out['usage_error'] = is_wp_error($usd) ? $usd->get_error_message() : null;
            $out['charged_usd'] = $st ? (float) $st['billed_usd'] : null;
            if (!empty($request['debug'])) {
                $out['debug_all'] = $client->serverless_billing(['bucketSize' => 'hour', 'lastN' => 6]);
                $out['debug_one'] = $client->serverless_billing(['bucketSize' => 'hour', 'lastN' => 6, 'serverlessId' => rawurlencode($id)]);
            }
        }
        return rest_ensure_response($out);
    }

    /** POST /endpoints/{id}/run — queues a job with the customer's JSON input; poll /jobs/{job} for the result. */
    public static function run(WP_REST_Request $request)
    {
        $uid = get_current_user_id();
        $id = (string) $request['id'];
        if (!self::owns($uid, $id)) {
            return self::err('gpu24_not_found', 'Endpoint not found.', 404);
        }
        if (GPU24_Billing::balance($uid) <= 0) {
            return self::err('gpu24_insufficient_funds', 'Add funds before running this endpoint.', 402);
        }
        $p = self::body($request);
        $input = isset($p['input']) && is_array($p['input']) ? $p['input'] : new stdClass();
        $res = GPU24_Cloud::client()->endpoint_run($id, $input);
        if (is_array($res) && !empty($res['id'])) {
            GPU24_History::start($uid, $id, self::name_of($uid, $id), (string) $res['id'], $input, $res['status'] ?? 'IN_QUEUE');
        }
        return rest_ensure_response($res);
    }

    /** GET /endpoints/{id}/jobs/{job} — status and output of a job. */
    public static function job(WP_REST_Request $request)
    {
        $id = (string) $request['id'];
        if (!self::owns(get_current_user_id(), $id)) {
            return self::err('gpu24_not_found', 'Endpoint not found.', 404);
        }
        $res = GPU24_Cloud::client()->endpoint_job($id, (string) $request['job']);
        if (is_array($res)) {
            GPU24_History::update(get_current_user_id(), $id, (string) $request['job'], $res);
        }
        return rest_ensure_response($res);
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
        $res = GPU24_Cloud::client()->update_endpoint($id, ['workers' => ['min' => 0, 'max' => $max]]);
        if (is_wp_error($res)) {
            return $res;
        }
        return rest_ensure_response(self::format($res));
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

    private static function format($e)
    {
        return [
            'id'          => (string) ($e['id'] ?? ''),
            'name'        => (string) ($e['name'] ?? ''),
            'image'       => (string) ($e['image'] ?? ''),
            'type'        => (string) ($e['type'] ?? ''),
            'status'      => (string) ($e['status'] ?? ''),
            'workers'     => $e['workers'] ?? null,
            'gpu'         => $e['gpu'] ?? null,
            'run_path'    => '/endpoints/' . (string) ($e['id'] ?? '') . '/run',
            'created_at'  => $e['createdAt'] ?? null,
        ];
    }
}
