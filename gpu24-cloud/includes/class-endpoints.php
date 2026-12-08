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

    private static function owned($uid)
    {
        $ids = get_user_meta($uid, self::META, true);
        return is_array($ids) ? $ids : [];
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

        // Pre-check only: one hour at a conservative $0.50/GPU/hr estimate before the endpoint is created.
        $hour = GPU24_Cloud::sell_kobo(0.5) * $count;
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
            return self::err('gpu24_upstream', 'RunPod did not return an endpoint id.', 502);
        }

        $ids = self::owned($uid);
        $ids[] = (string) $res['id'];
        update_user_meta($uid, self::META, array_values(array_unique($ids)));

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
        return rest_ensure_response($out);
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
            'created_at'  => $e['createdAt'] ?? null,
        ];
    }
}
