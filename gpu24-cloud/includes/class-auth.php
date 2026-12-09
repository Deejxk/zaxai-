<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Customer API keys. Keys look like g24_live_<hex>, are shown once,
 * and only their SHA-256 hash is stored.
 */
class GPU24_Auth
{
    const INDEX_OPTION = 'gpu24_key_index'; // hash => user_id

    public static function init()
    {
        add_filter('determine_current_user', [__CLASS__, 'determine_user'], 20);
    }

    public static function get_keys($user_id)
    {
        $keys = get_user_meta($user_id, 'gpu24_api_keys', true);
        return is_array($keys) ? $keys : [];
    }

    public static function create_key($user_id, $label)
    {
        $raw  = 'g24_live_' . bin2hex(random_bytes(24));
        $hash = hash('sha256', $raw);
        $id   = bin2hex(random_bytes(8));

        $keys   = self::get_keys($user_id);
        $keys[] = [
            'id'        => $id,
            'label'     => substr(sanitize_text_field($label), 0, 60),
            'hash'      => $hash,
            'prefix'    => substr($raw, 0, 14),
            'created'   => time(),
            'last_used' => null,
        ];
        update_user_meta($user_id, 'gpu24_api_keys', $keys);

        $index = get_option(self::INDEX_OPTION, []);
        $index[$hash] = (int) $user_id;
        update_option(self::INDEX_OPTION, $index, false);

        return ['id' => $id, 'key' => $raw];
    }

    public static function delete_key($user_id, $id)
    {
        $keys = self::get_keys($user_id);
        $index = get_option(self::INDEX_OPTION, []);
        $kept = [];
        foreach ($keys as $key) {
            if ($key['id'] === $id) {
                unset($index[$key['hash']]);
            } else {
                $kept[] = $key;
            }
        }
        update_user_meta($user_id, 'gpu24_api_keys', $kept);
        update_option(self::INDEX_OPTION, $index, false);
        return count($kept) !== count($keys);
    }

    /** Record when a key was last used, at most once every five minutes. */
    private static function touch($uid, $hash)
    {
        $keys = self::get_keys($uid);
        foreach ($keys as $i => $key) {
            if ($key['hash'] === $hash && time() - (int) $key['last_used'] > 300) {
                $keys[$i]['last_used'] = time();
                update_user_meta($uid, 'gpu24_api_keys', $keys);
                break;
            }
        }
    }

    public static function determine_user($user_id)
    {
        if ($user_id) {
            return $user_id;
        }

        // "Authorization: Bearer <key>" is the standard; "X-API-Key: <key>" also works,
        // for hosts and tools that drop the Authorization header.
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if (!preg_match('/^Bearer\s+(g24_live_[a-f0-9]{48})$/i', trim((string) $header), $m)
            && !preg_match('/^(g24_live_[a-f0-9]{48})$/i', trim((string) ($_SERVER['HTTP_X_API_KEY'] ?? '')), $m)) {
            return $user_id;
        }
        $m[1] = strtolower($m[1]);

        $hash  = hash('sha256', $m[1]);
        $index = get_option(self::INDEX_OPTION, []);
        if (empty($index[$hash])) {
            return $user_id;
        }

        $uid = (int) $index[$hash];
        if (!get_userdata($uid)) {
            return $user_id;
        }
        self::touch($uid, $hash);
        return $uid;
    }
}
