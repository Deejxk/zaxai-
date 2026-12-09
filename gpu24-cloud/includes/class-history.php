<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * History: every job a customer runs through GPU24 is saved with its result,
 * next to the models and GPUs they have deployed.
 */
class GPU24_History
{
    const MAX_OUTPUT = 200000;

    private static function table()
    {
        global $wpdb;
        return $wpdb->prefix . 'gpu24_history';
    }

    /** Record a job when it is queued. */
    public static function start($uid, $endpoint_id, $endpoint_name, $job_id, $input, $status)
    {
        global $wpdb;
        if (!$job_id) {
            return;
        }
        $wpdb->insert(self::table(), [
            'user_id'       => (int) $uid,
            'endpoint_id'   => (string) $endpoint_id,
            'title'         => mb_substr((string) $endpoint_name, 0, 190),
            'job_id'        => (string) $job_id,
            'status'        => strtoupper((string) ($status ?: 'IN_QUEUE')),
            'input'         => mb_substr((string) wp_json_encode($input), 0, 20000),
            'output'        => '',
            'media_url'     => '',
            'media_type'    => '',
            'created_at'    => current_time('mysql', true),
        ]);
    }

    /** Save the latest status of a job, and its result once it is finished. */
    public static function update($uid, $endpoint_id, $job_id, $result)
    {
        global $wpdb;
        if (!is_array($result) || !$job_id) {
            return;
        }
        $row = $wpdb->get_row($wpdb->prepare('SELECT id, status FROM ' . self::table() . ' WHERE user_id = %d AND job_id = %s', $uid, $job_id));
        if (!$row || in_array($row->status, ['COMPLETED', 'FAILED', 'CANCELLED', 'TIMED_OUT'], true)) {
            return;
        }
        $status = strtoupper((string) ($result['status'] ?? ''));
        if ($status === '' || $status === $row->status && !in_array($status, ['COMPLETED', 'FAILED'], true)) {
            return;
        }
        $data = ['status' => $status];
        if (in_array($status, ['COMPLETED', 'FAILED', 'CANCELLED', 'TIMED_OUT'], true)) {
            $out = $result['output'] ?? ($result['error'] ?? null);
            [$url, $type] = self::find_media($out, (int) $uid);
            $text = is_string($out) ? $out : (string) wp_json_encode(self::strip_blobs($out), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $data += [
                'output'      => mb_substr($text, 0, self::MAX_OUTPUT),
                'media_url'   => $url,
                'media_type'  => $type,
                'finished_at' => current_time('mysql', true),
            ];
        }
        $wpdb->update(self::table(), $data, ['id' => $row->id]);
    }

    /** Long base64 strings are replaced so stored results stay small and readable. */
    private static function strip_blobs($v)
    {
        if (is_array($v)) {
            return array_map([__CLASS__, 'strip_blobs'], $v);
        }
        if (is_string($v) && strlen($v) > 4000 && preg_match('/^(data:[a-z0-9.+\/-]+;base64,)?[A-Za-z0-9+\/=\s]+$/i', substr($v, 0, 4000))) {
            return '[file saved to history]';
        }
        return $v;
    }

    /** First picture, video or audio in a result: a link, or an embedded file that is saved to uploads. */
    private static function find_media($v, $uid, $depth = 0)
    {
        if ($depth > 6) {
            return ['', ''];
        }
        if (is_array($v)) {
            foreach ($v as $item) {
                $hit = self::find_media($item, $uid, $depth + 1);
                if ($hit[0] !== '') {
                    return $hit;
                }
            }
            return ['', ''];
        }
        if (!is_string($v) || $v === '') {
            return ['', ''];
        }
        if (preg_match('#^https://[^\s"\'<>]+$#', $v)) {
            $path = strtolower((string) wp_parse_url($v, PHP_URL_PATH));
            if (preg_match('/\.(png|jpe?g|webp|gif)$/', $path)) {
                return [esc_url_raw($v), 'image'];
            }
            if (preg_match('/\.(mp4|webm|mov)$/', $path)) {
                return [esc_url_raw($v), 'video'];
            }
            if (preg_match('/\.(mp3|wav|ogg|flac|m4a)$/', $path)) {
                return [esc_url_raw($v), 'audio'];
            }
            return ['', ''];
        }
        if (strlen($v) < 200 || strlen($v) > 40000000) {
            return ['', ''];
        }
        $b64 = preg_replace('/^data:[a-z0-9.+\/-]+;base64,/i', '', $v);
        $head = base64_decode(substr($b64, 0, 64), true);
        if ($head === false) {
            return ['', ''];
        }
        $kinds = [
            "\x89PNG" => ['png', 'image'], "\xFF\xD8\xFF" => ['jpg', 'image'], 'GIF8' => ['gif', 'image'],
            'RIFF' => [strpos($head, 'WEBP') === 8 ? 'webp' : 'wav', strpos($head, 'WEBP') === 8 ? 'image' : 'audio'],
            'ID3' => ['mp3', 'audio'], "\xFF\xFB" => ['mp3', 'audio'], 'OggS' => ['ogg', 'audio'], 'fLaC' => ['flac', 'audio'],
        ];
        $found = null;
        foreach ($kinds as $magic => $kind) {
            if (strpos($head, (string) $magic) === 0) {
                $found = $kind;
                break;
            }
        }
        if (!$found && strpos($head, 'ftyp') === 4) {
            $found = ['mp4', 'video'];
        }
        if (!$found) {
            return ['', ''];
        }
        $bin = base64_decode($b64, true);
        if ($bin === false) {
            return ['', ''];
        }
        $up  = wp_upload_dir();
        $dir = trailingslashit($up['basedir']) . 'gpu24-history/' . (int) $uid;
        if (!wp_mkdir_p($dir)) {
            return ['', ''];
        }
        if (!file_exists($dir . '/index.html')) {
            @file_put_contents($dir . '/index.html', '');
        }
        $name = wp_generate_password(24, false) . '.' . $found[0];
        if (@file_put_contents($dir . '/' . $name, $bin) === false) {
            return ['', ''];
        }
        return [trailingslashit($up['baseurl']) . 'gpu24-history/' . (int) $uid . '/' . $name, $found[1]];
    }

    private static function format($r, $full = false)
    {
        $out = (string) $r->output;
        $item = [
            'id'          => 'job-' . (int) $r->id,
            'kind'        => 'job',
            'title'       => $r->title ?: 'Serverless job',
            'status'      => $r->status,
            'media_url'   => $r->media_url,
            'media_type'  => $r->media_type,
            'preview'     => mb_substr(trim(preg_replace('/\s+/', ' ', $out)), 0, 160),
            'created_at'  => $r->created_at,
            'finished_at' => $r->finished_at,
        ];
        if ($full) {
            $item['input']  = (string) $r->input;
            $item['output'] = $out;
            $item['job_id'] = $r->job_id;
        }
        return $item;
    }

    /** GET /history — generations and deployments, newest first. */
    public static function index(WP_REST_Request $request)
    {
        global $wpdb;
        $uid = get_current_user_id();
        $items = [];
        foreach ((array) $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE user_id = %d ORDER BY id DESC LIMIT 200', $uid)) as $r) {
            $items[] = self::format($r);
        }
        $pods = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}gpu24_pods WHERE user_id = %d ORDER BY id DESC LIMIT 200", $uid));
        foreach ((array) $pods as $p) {
            $model = GPU24_Models::find(sanitize_key((string) $p->name));
            $items[] = [
                'id'         => 'pod-' . $p->pod_id,
                'kind'       => 'pod',
                'pod_id'     => $p->pod_id,
                'title'      => $model ? $model['name'] : $p->name,
                'category'   => $model ? $model['category'] : 'dev',
                'status'     => $p->status,
                'gpu'        => (int) $p->gpu_count . '× ' . ($p->gpu_name ?: $p->gpu_id),
                'created_at' => $p->created_at,
            ];
        }
        usort($items, function ($a, $b) {
            return strcmp((string) $b['created_at'], (string) $a['created_at']);
        });
        return rest_ensure_response(['items' => array_slice($items, 0, 300)]);
    }

    private static function find(WP_REST_Request $request)
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE id = %d AND user_id = %d', (int) $request['id'], get_current_user_id()));
        return $row ?: new WP_Error('gpu24_not_found', 'History item not found.', ['status' => 404]);
    }

    public static function show(WP_REST_Request $request)
    {
        $row = self::find($request);
        return is_wp_error($row) ? $row : rest_ensure_response(self::format($row, true));
    }

    public static function destroy(WP_REST_Request $request)
    {
        global $wpdb;
        $row = self::find($request);
        if (is_wp_error($row)) {
            return $row;
        }
        $up = wp_upload_dir();
        $base = trailingslashit($up['baseurl']) . 'gpu24-history/' . (int) $row->user_id . '/';
        if ($row->media_url && strpos($row->media_url, $base) === 0) {
            $file = trailingslashit($up['basedir']) . 'gpu24-history/' . (int) $row->user_id . '/' . basename($row->media_url);
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $wpdb->delete(self::table(), ['id' => $row->id]);
        return rest_ensure_response(['deleted' => true]);
    }
}
