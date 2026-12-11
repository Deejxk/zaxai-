<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Device notifications (Web Push) for Android, Windows, macOS and iPhone (installed app).
 *
 * When a customer starts a model from the assistant, the pod is "watched". A cron task checks every
 * minute whether the model's web app answers; when it does (or the pod stops), every device the
 * customer turned notifications on for gets a notification that opens the assistant chat with the link.
 * Messages are encrypted for each device (RFC 8291, aes128gcm) and signed with this site's VAPID key (RFC 8292).
 */
class GPU24_Push
{
    const HOOK = 'gpu24_push_tick';
    const OPT_VAPID = 'gpu24_vapid';
    const OPT_WATCH = 'gpu24_push_watch';
    const OPT_SUBS = 'gpu24_push_subs';
    const MAX_WAIT = 7200; // stop watching a launch after two hours
    public static $last = []; // push service answers from the last notify(), for the admin test

    /** Push services the site may send to. Anything else is refused, so the endpoint cannot be used to reach other hosts. */
    const HOSTS = ['fcm.googleapis.com', 'android.googleapis.com', 'updates.push.services.mozilla.com', 'push.services.mozilla.com', 'web.push.apple.com', 'notify.windows.com'];

    public static function init()
    {
        // Remember when the server's own cron job (wp-cron.php run by PHP on the command line) last ran.
        if (PHP_SAPI === 'cli' && defined('DOING_CRON')) {
            add_action('init', function () { update_option('gpu24_server_cron_at', time(), false); });
        }
        add_filter('cron_schedules', [__CLASS__, 'schedules']);
        add_action(self::HOOK, [__CLASS__, 'tick']);
    }

    public static function schedules($schedules)
    {
        $schedules['gpu24_minute'] = ['interval' => 60, 'display' => 'Every minute (GPU24)'];
        return $schedules;
    }

    public static function schedule()
    {
        if (!wp_next_scheduled(self::HOOK)) {
            wp_schedule_event(time() + 30, 'gpu24_minute', self::HOOK);
        }
    }

    /* ---------- Keys ---------- */

    private static function b64u($bin)
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    private static function unb64u($s)
    {
        $s = strtr((string) $s, '-_', '+/');
        return (string) base64_decode($s . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
    }

    private static function ec_new()
    {
        return openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    }

    /** The 65-byte uncompressed public point of an EC key. */
    private static function ec_point($key)
    {
        $d = openssl_pkey_get_details($key);
        return "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
    }

    /** An OpenSSL public key from a raw P-256 point. */
    private static function ec_public($point)
    {
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $point;
        return openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n");
    }

    private static function vapid()
    {
        $v = get_option(self::OPT_VAPID);
        if (is_array($v) && !empty($v['pem']) && !empty($v['pub'])) {
            return $v;
        }
        $key = self::ec_new();
        if (!$key || !openssl_pkey_export($key, $pem)) {
            return null;
        }
        $v = ['pem' => $pem, 'pub' => self::b64u(self::ec_point($key))];
        update_option(self::OPT_VAPID, $v, false);
        return $v;
    }

    public static function public_key()
    {
        $v = self::vapid();
        return $v ? $v['pub'] : '';
    }

    /** ES256 JWT for the push service's origin. */
    private static function jwt($aud, $pem)
    {
        $s = GPU24_Cloud::settings();
        $mail = sanitize_email((string) ($s['support_email'] ?? '')) ?: get_option('admin_email');
        $head = self::b64u(wp_json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $body = self::b64u(wp_json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => 'mailto:' . $mail]));
        if (!openssl_sign($head . '.' . $body, $der, $pem, OPENSSL_ALGO_SHA256)) {
            return '';
        }
        return $head . '.' . $body . '.' . self::b64u(self::der_to_raw($der));
    }

    /** DER ECDSA signature to the 64-byte r||s form JWS uses. */
    private static function der_to_raw($der)
    {
        $pos = 3;
        $rlen = ord($der[$pos]);
        $r = substr($der, $pos + 1, $rlen);
        $pos += 1 + $rlen + 1;
        $slen = ord($der[$pos]);
        $s = substr($der, $pos + 1, $slen);
        $fix = function ($n) {
            return str_pad(substr(ltrim($n, "\0"), -32), 32, "\0", STR_PAD_LEFT);
        };
        return $fix($r) . $fix($s);
    }

    /** Encrypts a payload for one subscription (RFC 8291, aes128gcm). */
    public static function encrypt($payload, $ua_point_b64, $auth_b64)
    {
        $ua_point = self::unb64u($ua_point_b64);
        $auth = self::unb64u($auth_b64);
        if (strlen($ua_point) !== 65 || strlen($auth) < 16) {
            return null;
        }
        $as = self::ec_new();
        $as_point = self::ec_point($as);
        $shared = openssl_pkey_derive(self::ec_public($ua_point), $as, 32);
        if ($shared === false) {
            return null;
        }
        $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $ua_point . $as_point, $auth);
        $salt = random_bytes(16);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
        $tag = '';
        $ct = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($ct === false) {
            return null;
        }
        return $salt . pack('N', 4096) . chr(65) . $as_point . $ct . $tag;
    }

    /* ---------- Subscriptions ---------- */

    private static function host_ok($endpoint)
    {
        $p = wp_parse_url($endpoint);
        if (($p['scheme'] ?? '') !== 'https' || empty($p['host'])) {
            return false;
        }
        $host = strtolower($p['host']);
        foreach (self::HOSTS as $ok) {
            if ($host === $ok || substr($host, -strlen('.' . $ok)) === '.' . $ok) {
                return true;
            }
        }
        return false;
    }

    public static function subscribe($user_id, $sub)
    {
        $endpoint = (string) ($sub['endpoint'] ?? '');
        $keys = (array) ($sub['keys'] ?? []);
        if (strlen($endpoint) > 1000 || !self::host_ok($endpoint) || empty($keys['p256dh']) || empty($keys['auth'])) {
            return new WP_Error('gpu24_invalid', 'This device cannot receive notifications.', ['status' => 400]);
        }
        $subs = get_option(self::OPT_SUBS, []);
        $subs = is_array($subs) ? $subs : [];
        $subs[md5($endpoint)] = ['user' => (int) $user_id, 'endpoint' => $endpoint, 'p256dh' => substr((string) $keys['p256dh'], 0, 200),
            'auth' => substr((string) $keys['auth'], 0, 100), 't' => time()];
        // keep at most 8 devices per customer, newest first
        $mine = array_filter($subs, function ($s) use ($user_id) { return $s['user'] === (int) $user_id; });
        uasort($mine, function ($a, $b) { return $b['t'] - $a['t']; });
        foreach (array_slice(array_keys($mine), 8) as $old) {
            unset($subs[$old]);
        }
        update_option(self::OPT_SUBS, $subs, false);
        return ['ok' => true, 'devices' => min(8, count($mine))];
    }

    public static function unsubscribe($user_id, $endpoint)
    {
        $subs = get_option(self::OPT_SUBS, []);
        $k = md5((string) $endpoint);
        if (isset($subs[$k]) && $subs[$k]['user'] === (int) $user_id) {
            unset($subs[$k]);
            update_option(self::OPT_SUBS, $subs, false);
        }
        return ['ok' => true];
    }

    public static function devices($user_id)
    {
        $subs = get_option(self::OPT_SUBS, []);
        return count(array_filter((array) $subs, function ($s) use ($user_id) { return $s['user'] === (int) $user_id; }));
    }

    /* ---------- Sending ---------- */

    private static function send_one(array $s, array $msg, array $v)
    {
        $body = self::encrypt(wp_json_encode($msg), $s['p256dh'], $s['auth']);
        if ($body === null) {
            return 'bad';
        }
        $p = wp_parse_url($s['endpoint']);
        $jwt = self::jwt('https://' . $p['host'], $v['pem']);
        $res = wp_remote_post($s['endpoint'], [
            'timeout' => 10,
            'headers' => [
                'Authorization'    => 'vapid t=' . $jwt . ', k=' . $v['pub'],
                'Content-Encoding' => 'aes128gcm',
                'Content-Type'     => 'application/octet-stream',
                'TTL'              => '86400',
                'Urgency'          => 'high',
                'Topic'            => substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($msg['tag'] ?? 'gpu24')), 0, 32),
            ],
            'body'    => $body,
        ]);
        if (is_wp_error($res)) {
            return 'error: ' . $res->get_error_message();
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        if ($code === 400 && strpos((string) wp_remote_retrieve_body($res), 'BadWebPushToken') !== false) {
            return 'gone'; // Apple: this device's subscription no longer exists
        }
        if ($code >= 300 && !in_array($code, [404, 410], true)) {
            return 'error:' . $code . ' ' . substr(wp_remote_retrieve_body($res), 0, 160);
        }
        return in_array($code, [404, 410], true) ? 'gone' : ($code < 300 ? 'ok' : 'error:' . $code);
    }

    /** Sends a notification to every device of a customer. Returns how many accepted it. */
    public static function notify($user_id, $title, $body, $url, $tag = 'gpu24')
    {
        $v = self::vapid();
        if (!$v) {
            return 0;
        }
        $msg = ['title' => $title, 'body' => $body, 'url' => $url, 'tag' => $tag, 't' => time()];
        $subs = get_option(self::OPT_SUBS, []);
        $sent = 0;
        $changed = false;
        foreach ((array) $subs as $k => $s) {
            if ($s['user'] !== (int) $user_id) {
                continue;
            }
            $r = self::send_one($s, $msg, $v);
            self::$last[] = wp_parse_url($s['endpoint'], PHP_URL_HOST) . ': ' . $r;
            if ($r === 'ok') {
                $sent++;
            } elseif ($r === 'gone' || $r === 'bad') {
                unset($subs[$k]);
                $changed = true;
            }
        }
        if ($changed) {
            update_option(self::OPT_SUBS, $subs, false);
        }
        return $sent;
    }

    /* ---------- Watching launches ---------- */

    public static function watch($user_id, $pod_id, $name)
    {
        $pod_id = preg_replace('/[^A-Za-z0-9]/', '', (string) $pod_id);
        global $wpdb;
        $owner = (int) $wpdb->get_var($wpdb->prepare("SELECT user_id FROM {$wpdb->prefix}gpu24_pods WHERE pod_id = %s", $pod_id));
        if ($pod_id === '' || $owner !== (int) $user_id) {
            return new WP_Error('gpu24_not_found', 'That server was not found.', ['status' => 404]);
        }
        $w = get_option(self::OPT_WATCH, []);
        $w = is_array($w) ? $w : [];
        $w[$pod_id] = ['user' => (int) $user_id, 'name' => substr(sanitize_text_field((string) $name), 0, 80) ?: 'Your model', 't' => time()];
        update_option(self::OPT_WATCH, $w, false);
        self::schedule();
        return ['ok' => true, 'devices' => self::devices($user_id)];
    }

    public static function unwatch($user_id, $pod_id)
    {
        $w = get_option(self::OPT_WATCH, []);
        $pod_id = preg_replace('/[^A-Za-z0-9]/', '', (string) $pod_id);
        if (isset($w[$pod_id]) && $w[$pod_id]['user'] === (int) $user_id) {
            unset($w[$pod_id]);
            update_option(self::OPT_WATCH, $w, false);
        }
        return ['ok' => true];
    }

    /** Cron: checks each watched launch and notifies when the model answers or the server stops. */
    public static function tick()
    {
        $w = get_option(self::OPT_WATCH, []);
        if (!is_array($w) || !$w) {
            return;
        }
        global $wpdb;
        $chat = home_url('/gpu24/#/assistant');
        $start = microtime(true);
        foreach ($w as $pod_id => $item) {
            if (microtime(true) - $start > 40) {
                break;
            }
            $done = false;
            if (time() - $item['t'] > self::MAX_WAIT) {
                $done = true;
            } else {
                $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}gpu24_pods WHERE pod_id = %s", $pod_id));
                $remote = $row ? GPU24_Cloud::client()->get_pod($pod_id) : null;
                $status = $row ? strtoupper((string) (is_array($remote) ? ($remote['status'] ?? $row->status) : $row->status)) : 'TERMINATED';
                if (in_array($status, ['TERMINATED', 'EXITED'], true) || (is_wp_error($remote) && $remote->get_error_code() === 'gpu24_not_found')) {
                    self::notify($item['user'], $item['name'] . ' did not start', 'The server stopped before the model was ready. Open the chat to see what to do.', $chat, 'g24-launch-' . $pod_id);
                    $done = true;
                } elseif ($status === 'RUNNING') {
                    $port = 0;
                    foreach (explode(',', (string) $row->ports) as $p) {
                        if (preg_match('#^(\d+)/http$#', trim($p), $m) && (int) $m[1] !== 8888) {
                            $port = (int) $m[1];
                            break;
                        }
                    }
                    $ready = false;
                    if (!$port) {
                        $ready = true;
                    } else {
                        $target = GPU24_REST::pod_target($pod_id, $port);
                        $res = $target ? wp_remote_get($target . '/', ['timeout' => 8, 'redirection' => 3]) : null;
                        $code = $res && !is_wp_error($res) ? (int) wp_remote_retrieve_response_code($res) : 0;
                        $ready = $code >= 200 && $code < 400;
                    }
                    if ($ready) {
                        self::notify($item['user'], $item['name'] . ' is live', 'Your model is ready. Tap to open the chat and get the link.', $chat, 'g24-launch-' . $pod_id);
                        $done = true;
                    }
                }
            }
            if ($done) {
                $cur = get_option(self::OPT_WATCH, []);
                unset($cur[$pod_id]);
                update_option(self::OPT_WATCH, $cur, false);
            }
        }
    }
}
