<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Wallet top-ups in NGN, two ways:
 *  - manual: customer pays a bank account shown in the console, submits the
 *    transfer details, an admin approves it;
 *  - Flutterwave: hosted checkout, confirmed by server-side verification and
 *    the Flutterwave webhook. Both paths credit the ledger exactly once.
 */
class GPU24_Deposits
{
    const API = 'https://api.flutterwave.com/v3';

    public static function table()
    {
        global $wpdb;
        return $wpdb->prefix . 'gpu24_deposits';
    }

    public static function flw_enabled()
    {
        return GPU24_Cloud::settings()['flw_secret_key'] !== '';
    }

    public static function min_kobo()
    {
        return (int) GPU24_Cloud::settings()['deposit_min_naira'] * 100;
    }

    public static function format($r)
    {
        return [
            'id'          => (int) $r->id,
            'user_id'     => (int) $r->user_id,
            'user_name'   => isset($r->display_name) ? $r->display_name : null,
            'user_email'  => isset($r->user_email) ? $r->user_email : null,
            'method'      => $r->method,
            'tx_ref'      => $r->tx_ref,
            'amount_kobo' => (int) $r->amount_kobo,
            'status'      => $r->status,
            'bank'        => $r->bank,
            'sender_name' => $r->sender_name,
            'reference'   => $r->reference,
            'created_at'  => $r->created_at,
            'updated_at'  => $r->updated_at,
        ];
    }

    public static function get_row($id)
    {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM " . self::table() . " WHERE id = %d", $id));
    }

    public static function list_for($user_id = null, $status = '', $limit = 100)
    {
        global $wpdb;
        $t = self::table();
        $where = ['1=1'];
        $args = [];
        if ($user_id !== null) {
            $where[] = 'd.user_id = %d';
            $args[] = (int) $user_id;
        }
        if ($status !== '') {
            $where[] = 'd.status = %s';
            $args[] = $status;
        }
        $sql = "SELECT d.*, u.display_name, u.user_email FROM {$t} d LEFT JOIN {$wpdb->users} u ON u.ID = d.user_id
                WHERE " . implode(' AND ', $where) . " ORDER BY d.created_at DESC LIMIT " . (int) $limit;
        $rows = $args ? $wpdb->get_results($wpdb->prepare($sql, $args)) : $wpdb->get_results($sql);
        return array_map([__CLASS__, 'format'], $rows);
    }

    /* ---------- Manual bank transfer ---------- */

    public static function create_manual($user_id, $amount_kobo, $bank, $sender, $reference)
    {
        global $wpdb;
        if ($amount_kobo < self::min_kobo()) {
            return new WP_Error('gpu24_invalid', 'The minimum deposit is ₦' . number_format(self::min_kobo() / 100) . '.', ['status' => 400]);
        }
        if (self::pending_manual_count($user_id) >= 5) {
            return new WP_Error('gpu24_limit', 'You have several deposits awaiting confirmation. Please wait for them to be confirmed.', ['status' => 429]);
        }
        $now = current_time('mysql', true);
        $wpdb->insert(self::table(), [
            'user_id'     => (int) $user_id,
            'method'      => 'manual',
            'tx_ref'      => 'MAN-' . strtoupper(bin2hex(random_bytes(6))),
            'amount_kobo' => (int) $amount_kobo,
            'status'      => 'pending',
            'bank'        => substr(sanitize_text_field($bank), 0, 120),
            'sender_name' => substr(sanitize_text_field($sender), 0, 120),
            'reference'   => substr(sanitize_text_field($reference), 0, 120),
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
        return self::get_row($wpdb->insert_id);
    }

    private static function pending_manual_count($user_id)
    {
        global $wpdb;
        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM " . self::table() . " WHERE user_id = %d AND method = 'manual' AND status = 'pending'", $user_id
        ));
    }

    /* ---------- Flutterwave ---------- */

    private static function flw($method, $path, $body = null)
    {
        $key = GPU24_Cloud::settings()['flw_secret_key'];
        if ($key === '') {
            return new WP_Error('gpu24_no_flw', 'Card and transfer checkout is not configured yet.', ['status' => 503]);
        }
        $args = [
            'method'  => $method,
            'timeout' => 30,
            'headers' => ['Authorization' => 'Bearer ' . $key, 'Content-Type' => 'application/json'],
        ];
        if ($body !== null) {
            $args['body'] = wp_json_encode($body);
        }
        $res = wp_remote_request(self::API . $path, $args);
        if (is_wp_error($res)) {
            return new WP_Error('gpu24_upstream', 'Could not reach the payment provider. Please try again.', ['status' => 502]);
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        $data = json_decode(wp_remote_retrieve_body($res), true);
        if ($code >= 400 || !is_array($data) || ($data['status'] ?? '') === 'error') {
            $msg = is_array($data) && !empty($data['message']) ? $data['message'] : 'Payment provider error (HTTP ' . $code . ').';
            return new WP_Error('gpu24_flw', $msg, ['status' => 502]);
        }
        return $data;
    }

    public static function create_flutterwave($user_id, $amount_kobo)
    {
        global $wpdb;
        if (!self::flw_enabled()) {
            return new WP_Error('gpu24_no_flw', 'Card and transfer checkout is not configured yet.', ['status' => 503]);
        }
        if ($amount_kobo < self::min_kobo()) {
            return new WP_Error('gpu24_invalid', 'The minimum deposit is ₦' . number_format(self::min_kobo() / 100) . '.', ['status' => 400]);
        }
        $user = get_userdata($user_id);
        $tx_ref = 'G24-' . strtoupper(bin2hex(random_bytes(8)));
        $now = current_time('mysql', true);

        $wpdb->insert(self::table(), [
            'user_id'     => (int) $user_id,
            'method'      => 'flutterwave',
            'tx_ref'      => $tx_ref,
            'amount_kobo' => (int) $amount_kobo,
            'status'      => 'pending',
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
        $row_id = $wpdb->insert_id;

        $data = self::flw('POST', '/payments', [
            'tx_ref'          => $tx_ref,
            'amount'          => round($amount_kobo / 100, 2),
            'currency'        => 'NGN',
            'redirect_url'    => home_url('/gpu24/?flw=1'),
            'payment_options' => 'card,banktransfer,ussd',
            'customer'        => ['email' => $user->user_email, 'name' => $user->display_name],
            'customizations'  => [
                'title'       => GPU24_Cloud::settings()['company'] . ' wallet top-up',
                'description' => 'Add funds to your GPU wallet',
            ],
        ]);
        if (is_wp_error($data)) {
            $wpdb->update(self::table(), ['status' => 'failed', 'updated_at' => $now], ['id' => $row_id]);
            return $data;
        }
        return ['deposit' => self::format(self::get_row($row_id)), 'link' => $data['data']['link'] ?? ''];
    }

    /**
     * Confirms a Flutterwave transaction with the provider and credits the wallet once.
     */
    public static function verify_flutterwave($tx_ref)
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM " . self::table() . " WHERE tx_ref = %s AND method = 'flutterwave'", $tx_ref));
        if (!$row) {
            return new WP_Error('gpu24_not_found', 'Deposit not found.', ['status' => 404]);
        }
        if ($row->status === 'paid') {
            return self::format($row);
        }

        $res = self::flw('GET', '/transactions/verify_by_reference?tx_ref=' . rawurlencode($tx_ref));
        if (is_wp_error($res)) {
            return $res;
        }
        $data = $res['data'] ?? [];
        $ok = ($data['status'] ?? '') === 'successful'
            && ($data['currency'] ?? '') === 'NGN'
            && ($data['tx_ref'] ?? '') === $tx_ref
            && (int) round(((float) ($data['amount'] ?? 0)) * 100) >= (int) $row->amount_kobo;

        if (!$ok) {
            if (($data['status'] ?? '') === 'failed') {
                $wpdb->update(self::table(), ['status' => 'failed', 'updated_at' => current_time('mysql', true)], ['id' => $row->id]);
            }
            return new WP_Error('gpu24_unpaid', 'Payment is not confirmed yet. If you have been debited, it will be credited shortly.', ['status' => 402]);
        }

        // Atomic transition: only one request can move pending → paid and credit.
        $changed = $wpdb->query($wpdb->prepare(
            "UPDATE " . self::table() . " SET status = 'paid', flw_id = %s, updated_at = %s WHERE id = %d AND status = 'pending'",
            (string) ($data['id'] ?? ''), current_time('mysql', true), $row->id
        ));
        if ($changed === 1) {
            GPU24_Billing::adjust($row->user_id, (int) $row->amount_kobo, 'deposit', 'Flutterwave ' . $tx_ref);
        }
        return self::format(self::get_row($row->id));
    }

    public static function webhook(WP_REST_Request $request)
    {
        $hash = GPU24_Cloud::settings()['flw_webhook_hash'];
        $sent = (string) $request->get_header('verif-hash');
        if ($hash === '' || !hash_equals($hash, $sent)) {
            return new WP_Error('gpu24_forbidden', 'Invalid signature.', ['status' => 401]);
        }
        $body = $request->get_json_params();
        $tx_ref = is_array($body) ? ($body['data']['tx_ref'] ?? '') : '';
        if ($tx_ref !== '') {
            self::verify_flutterwave($tx_ref); // re-verified server-side, never trust the payload alone
        }
        return rest_ensure_response(['received' => true]);
    }

    /* ---------- Admin decisions ---------- */

    public static function decide($id, $status, $admin_id)
    {
        global $wpdb;
        $row = self::get_row($id);
        if (!$row) {
            return new WP_Error('gpu24_not_found', 'Deposit not found.', ['status' => 404]);
        }
        $changed = $wpdb->query($wpdb->prepare(
            "UPDATE " . self::table() . " SET status = %s, decided_by = %d, updated_at = %s WHERE id = %d AND status = 'pending'",
            $status, $admin_id, current_time('mysql', true), $id
        ));
        if ($changed !== 1) {
            return new WP_Error('gpu24_conflict', 'This deposit has already been decided.', ['status' => 409]);
        }
        if ($status === 'paid') {
            GPU24_Billing::adjust($row->user_id, (int) $row->amount_kobo, 'deposit', 'Bank transfer ' . $row->tx_ref);
        }
        return self::format(self::get_row($id));
    }
}
