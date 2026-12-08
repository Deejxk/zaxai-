<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Aggregates for the dashboards. All money is returned in kobo.
 */
class GPU24_Analytics
{
    private static function range($range)
    {
        return max(7, min(90, (int) $range));
    }

    /** Builds a continuous daily series so charts never have gaps. */
    private static function series($rows, $days, $range)
    {
        $map = [];
        foreach ($rows as $r) {
            $map[$r->d] = (int) $r->v;
        }
        $out = [];
        for ($i = $range - 1; $i >= 0; $i--) {
            $d = gmdate('Y-m-d', strtotime("-{$i} day"));
            $out[] = ['date' => $d, 'value' => $map[$d] ?? 0];
        }
        return $out;
    }

    public static function customer($user_id, $range)
    {
        global $wpdb;
        $range = self::range($range);
        $t = $wpdb->prefix . 'gpu24_transactions';
        $p = $wpdb->prefix . 'gpu24_pods';
        $since = gmdate('Y-m-d H:i:s', strtotime("-{$range} days"));

        $spend = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(created_at) d, SUM(-amount_cents) v FROM {$t} WHERE user_id = %d AND type = 'usage' AND created_at >= %s GROUP BY d",
            $user_id, $since));
        $deposits = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(created_at) d, SUM(amount_cents) v FROM {$t} WHERE user_id = %d AND type = 'deposit' AND created_at >= %s GROUP BY d",
            $user_id, $since));
        $by_gpu = $wpdb->get_results($wpdb->prepare(
            "SELECT gpu_name AS name, COUNT(*) AS pods, SUM(gpu_count) AS gpus FROM {$p} WHERE user_id = %d GROUP BY gpu_name ORDER BY pods DESC LIMIT 6",
            $user_id));
        $totals = $wpdb->get_row($wpdb->prepare(
            "SELECT COALESCE(SUM(CASE WHEN type='usage' THEN -amount_cents END),0) AS spent,
                    COALESCE(SUM(CASE WHEN type='deposit' THEN amount_cents END),0) AS deposited
             FROM {$t} WHERE user_id = %d", $user_id));
        $running = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$p} WHERE user_id = %d AND status = 'RUNNING'", $user_id));

        return [
            'range'     => $range,
            'spend'     => self::series($spend, null, $range),
            'deposits'  => self::series($deposits, null, $range),
            'by_gpu'    => array_map(function ($r) {
                return ['name' => $r->name, 'pods' => (int) $r->pods, 'gpus' => (int) $r->gpus];
            }, $by_gpu),
            'totals'    => [
                'spent_kobo'     => (int) $totals->spent,
                'deposited_kobo' => (int) $totals->deposited,
                'running_pods'   => $running,
            ],
        ];
    }

    public static function admin($range)
    {
        global $wpdb;
        $range = self::range($range);
        $t = $wpdb->prefix . 'gpu24_transactions';
        $p = $wpdb->prefix . 'gpu24_pods';
        $d = $wpdb->prefix . 'gpu24_deposits';
        $since = gmdate('Y-m-d H:i:s', strtotime("-{$range} days"));

        $revenue = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(created_at) d, SUM(-amount_cents) v FROM {$t} WHERE type = 'usage' AND created_at >= %s GROUP BY d", $since));
        $deposits = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(updated_at) d, SUM(amount_kobo) v FROM {$d} WHERE status = 'paid' AND updated_at >= %s GROUP BY d", $since));
        $signups = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(user_registered) d, COUNT(*) v FROM {$wpdb->users} WHERE user_registered >= %s GROUP BY d", $since));
        $by_gpu = $wpdb->get_results(
            "SELECT gpu_name AS name, COUNT(*) AS pods FROM {$p} WHERE status = 'RUNNING' GROUP BY gpu_name ORDER BY pods DESC LIMIT 6");
        $pending = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$d} WHERE status = 'pending'");
        $liability = (int) $wpdb->get_var("SELECT COALESCE(SUM(CAST(meta_value AS SIGNED)),0) FROM {$wpdb->usermeta} WHERE meta_key = 'gpu24_balance_cents'");
        $totals = $wpdb->get_row($wpdb->prepare(
            "SELECT COALESCE(SUM(CASE WHEN type='usage' THEN -amount_cents END),0) AS revenue,
                    COALESCE(SUM(CASE WHEN type='deposit' THEN amount_cents END),0) AS deposits
             FROM {$t} WHERE created_at >= %s", $since));

        return [
            'range'     => $range,
            'revenue'   => self::series($revenue, null, $range),
            'deposits'  => self::series($deposits, null, $range),
            'signups'   => self::series($signups, null, $range),
            'by_gpu'    => array_map(function ($r) {
                return ['name' => $r->name, 'pods' => (int) $r->pods];
            }, $by_gpu),
            'totals'    => [
                'users'            => (int) (count_users()['total_users'] ?? 0),
                'running_pods'     => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$p} WHERE status = 'RUNNING'"),
                'liability_kobo'   => $liability,
                'revenue_kobo'     => (int) $totals->revenue,
                'deposits_kobo'    => (int) $totals->deposits,
                'pending_deposits' => $pending,
            ],
        ];
    }
}
