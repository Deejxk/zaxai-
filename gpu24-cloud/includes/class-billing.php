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

    /** Hourly fee in kobo for keeping a paused pod's files. */
    public static function storage_hour_kobo($row)
    {
        $gb = (int) ($row->volume_gb ?? 0);
        return $gb > 0 ? (int) ceil($gb * GPU24_Cloud::volume_kobo_gb_hour(false)) : 0;
    }

    /** Kept for the app: what a full month (730 hours) of paused storage comes to. */
    public static function storage_month_kobo($row)
    {
        $gb = (int) ($row->volume_gb ?? 0);
        return $gb > 0 ? (int) ceil($gb * GPU24_Cloud::volume_kobo_gb_month()) : 0;
    }

    /**
     * Saved storage is billed by the hour while a pod is paused, the same way the
     * GPU is billed while it runs. Charges the time since the last storage charge.
     * A period already paid in advance (older monthly billing) is honoured first.
     */
    public static function charge_storage($row)
    {
        global $wpdb;
        $gb = (int) ($row->volume_gb ?? 0);
        if ($gb <= 0 || !in_array($row->status, ['EXITED', 'STOPPED_LOW_BALANCE'], true)) {
            return;
        }
        $now  = time();
        $last = !empty($row->volume_billed_at) ? strtotime($row->volume_billed_at . ' UTC') : $now;
        if (!empty($row->storage_paid_until)) {
            $last = max($last, strtotime($row->storage_paid_until . ' UTC'));
        }
        $elapsed = $now - $last;
        if ($elapsed <= 0) {
            if (empty($row->volume_billed_at)) {
                $wpdb->update($wpdb->prefix . 'gpu24_pods', ['volume_billed_at' => gmdate('Y-m-d H:i:s', $now)], ['id' => $row->id]);
            }
            return;
        }
        $charge = (int) floor($gb * GPU24_Cloud::volume_kobo_gb_hour(false) * $elapsed / 3600);
        if ($charge < 1) {
            return; // too small to charge yet; the time carries over to the next run
        }
        self::adjust($row->user_id, -$charge, 'usage', 'Pod ' . $row->pod_id . ' saved storage, ' . $gb . ' GB');
        $stamp = gmdate('Y-m-d H:i:s', $now);
        $wpdb->update($wpdb->prefix . 'gpu24_pods', ['volume_billed_at' => $stamp], ['id' => $row->id]);
        $row->volume_billed_at = $stamp;
    }

    /** Paused pods keep their files and pay for storage by the hour. Files are never removed for non-payment. */
    public static function bill_volumes()
    {
        global $wpdb;
        $table = $wpdb->prefix . 'gpu24_pods';
        $rows = $wpdb->get_results("SELECT * FROM {$table} WHERE volume_gb > 0 AND status IN ('EXITED','STOPPED_LOW_BALANCE')");
        foreach ((array) $rows as $row) {
            self::charge_storage($row);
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
                if ($remote->get_error_code() === 'gpu24_service' && $remote->get_error_data()['status'] === 404) {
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
