<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Prepaid credit ledger. Balances are integer cents stored in user meta.
 * A cron tick every 5 minutes bills running pods pro-rata and stops pods
 * whose owner has run out of credit.
 */
class GPU24_Billing
{
    const HOOK = 'gpu24_billing_tick';

    public static function init()
    {
        add_filter('cron_schedules', [__CLASS__, 'schedules']);
        add_action(self::HOOK, [__CLASS__, 'tick']);
    }

    public static function schedules($schedules)
    {
        $schedules['gpu24_five'] = ['interval' => 300, 'display' => 'Every 5 minutes (GPU24)'];
        return $schedules;
    }

    public static function schedule()
    {
        if (!wp_next_scheduled(self::HOOK)) {
            wp_schedule_event(time() + 60, 'gpu24_five', self::HOOK);
        }
    }

    public static function unschedule()
    {
        wp_clear_scheduled_hook(self::HOOK);
    }

    public static function balance($user_id)
    {
        return (int) get_user_meta($user_id, 'gpu24_balance_cents', true);
    }

    public static function adjust($user_id, $amount_cents, $type, $note = '')
    {
        global $wpdb;
        $new = self::balance($user_id) + (int) $amount_cents;
        update_user_meta($user_id, 'gpu24_balance_cents', $new);
        $wpdb->insert($wpdb->prefix . 'gpu24_transactions', [
            'user_id'      => (int) $user_id,
            'amount_cents' => (int) $amount_cents,
            'type'         => sanitize_key($type),
            'note'         => substr(sanitize_text_field($note), 0, 250),
            'created_at'   => current_time('mysql', true),
        ]);
        return $new;
    }

    /** Charge the runtime since the last billing point. Called when a running pod is stopped or terminated. */
    public static function settle($row)
    {
        if (!$row || $row->status !== 'RUNNING' || empty($row->last_billed_at)) {
            return;
        }
        $elapsed = max(0, time() - strtotime($row->last_billed_at . ' UTC'));
        $charge  = (int) ceil($row->rate_cents * $elapsed / 3600);
        if ($charge > 0) {
            self::adjust($row->user_id, -$charge, 'usage', 'Pod ' . $row->pod_id . ' runtime');
        }
    }

    /** Stopped pods keep their volume on RunPod, which still costs storage. Charge it per GB. */
    public static function bill_volumes()
    {
        global $wpdb;
        $table = $wpdb->prefix . 'gpu24_pods';
        $rows = $wpdb->get_results("SELECT * FROM {$table} WHERE volume_gb > 0 AND status IN ('EXITED','STOPPED_LOW_BALANCE')");
        $usd_gb_month = (float) GPU24_Cloud::settings()['volume_usd_gb_month'];
        $now = time();
        foreach ((array) $rows as $row) {
            if (empty($row->volume_billed_at)) {
                $wpdb->update($table, ['volume_billed_at' => gmdate('Y-m-d H:i:s', $now)], ['id' => $row->id]);
                continue;
            }
            $elapsed = max(0, $now - strtotime($row->volume_billed_at . ' UTC'));
            $kobo = (int) floor(GPU24_Cloud::sell_kobo($row->volume_gb * $usd_gb_month / 730) * $elapsed / 3600);
            if ($kobo >= 100) { // charge in steps of at least one naira
                self::adjust($row->user_id, -$kobo, 'usage', 'Pod ' . $row->pod_id . ' stored volume');
                $wpdb->update($table, ['volume_billed_at' => gmdate('Y-m-d H:i:s', $now)], ['id' => $row->id]);
            }
        }
    }

    public static function tick()
    {
        global $wpdb;
        GPU24_Endpoints::bill();
        self::bill_volumes();

        $table = $wpdb->prefix . 'gpu24_pods';
        $rows  = $wpdb->get_results("SELECT * FROM {$table} WHERE status IN ('RUNNING','PROVISIONING','STARTING')");
        if (!$rows) {
            return;
        }

        $client = GPU24_Cloud::client();
        $now    = time();

        foreach ($rows as $row) {
            $remote = $client->get_pod($row->pod_id);

            if (is_wp_error($remote)) {
                if ($remote->get_error_code() === 'gpu24_runpod' && $remote->get_error_data()['status'] === 404) {
                    $wpdb->update($table, ['status' => 'TERMINATED', 'last_billed_at' => null], ['id' => $row->id]);
                }
                continue; // transient error: try again on the next tick
            }

            $status = strtoupper((string) ($remote['status'] ?? $row->status));
            if ($status !== 'RUNNING') {
                $wpdb->update($table, ['status' => $status, 'last_billed_at' => null], ['id' => $row->id]);
                continue;
            }

            $last    = $row->last_billed_at ? strtotime($row->last_billed_at . ' UTC') : $now;
            $elapsed = max(0, $now - $last);
            $charge  = (int) ceil($row->rate_cents * $elapsed / 3600);

            if ($charge > 0) {
                $balance = self::adjust($row->user_id, -$charge, 'usage', 'Pod ' . $row->pod_id . ' runtime');
                $wpdb->update($table, ['status' => 'RUNNING', 'last_billed_at' => gmdate('Y-m-d H:i:s', $now)], ['id' => $row->id]);

                if ($balance <= 0) {
                    $client->stop_pod($row->pod_id);
                    $wpdb->update($table, ['status' => 'STOPPED_LOW_BALANCE', 'last_billed_at' => null, 'volume_billed_at' => gmdate('Y-m-d H:i:s', $now)], ['id' => $row->id]);
                }
            }
        }
    }
}
