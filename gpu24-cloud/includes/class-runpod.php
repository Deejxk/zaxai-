<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Thin client for the RunPod v2 REST API: GPU Pods, Serverless endpoints,
 * templates and the GPU catalogue. The API key never leaves the server.
 */
class GPU24_RunPod
{
    const BASE = 'https://api.runpod.io/v2';
    const RUN  = 'https://api.runpod.ai/v2';

    private $key;

    public function __construct($key)
    {
        $this->key = trim((string) $key);
    }

    public function has_key()
    {
        return $this->key !== '';
    }

    private function request($method, $path, $query = null, $body = null, $timeout = 30)
    {
        if (!$this->has_key()) {
            return new WP_Error('gpu24_no_key', 'GPU service is not configured yet. Please contact support.', ['status' => 503]);
        }

        $url = strpos($path, 'https://') === 0 ? $path : self::BASE . $path;
        if (!empty($query)) {
            $url = add_query_arg($query, $url);
        }

        $args = [
            'method'  => $method,
            'timeout' => $timeout,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->key,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ],
        ];
        if ($body !== null) {
            $args['body'] = wp_json_encode($body);
        }

        $response = wp_remote_request($url, $args);
        if (is_wp_error($response)) {
            return new WP_Error('gpu24_upstream', 'Could not reach the GPU service. Please try again.', ['status' => 502]);
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $raw  = wp_remote_retrieve_body($response);
        $data = json_decode($raw, true);

        if ($code >= 400) {
            $message = 'The GPU service returned an error (HTTP ' . $code . ').';
            if (is_array($data)) {
                if (!empty($data['detail'])) {
                    $message = (string) $data['detail'];
                } elseif (!empty($data['error']) && is_string($data['error'])) {
                    $message = $data['error'];
                } elseif (!empty($data['title'])) {
                    $message = (string) $data['title'];
                }
                if (!empty($data['errors']) && is_array($data['errors'])) {
                    $message .= ' (' . implode('; ', array_map('strval', array_slice($data['errors'], 0, 3))) . ')';
                }
            }
            $status  = $code === 404 ? 404 : 502;
            // Problems with GPU24's own provider account are not the customer's fault: say so plainly,
            // and email the site admin (at most once an hour per kind of problem).
            if (preg_match('/balance is too low|add funds to your account|insufficient (funds|balance)|concurrent GPUs/i', $message)) {
                $kind = stripos($message, 'concurrent') !== false ? 'limit' : 'balance';
                if (!get_transient('gpu24_provider_alert_' . $kind)) {
                    set_transient('gpu24_provider_alert_' . $kind, 1, HOUR_IN_SECONDS);
                    wp_mail(get_option('admin_email'), 'GPU24: customers cannot start GPUs',
                        "The GPU provider refused a new pod: " . $message . "\n\n"
                        . ($kind === 'balance' ? 'Top up the provider account balance now. Running pods are stopped when it reaches zero.'
                                               : 'The provider account has reached its limit of GPUs running at once. Ask the provider to raise it.'));
                }
                $message = $kind === 'balance'
                    ? 'GPU24 cannot start new GPUs right now because of a temporary problem on our side. Your wallet was not charged. Please try again in a little while.'
                    : 'All GPU24 servers are busy right now. Your wallet was not charged. Please try again in a few minutes.';
                return new WP_Error('gpu24_unavailable', $message, ['status' => 503]);
            }
            // Customers see GPU24 only: provider names never appear in messages.
            $message = preg_replace('/\brunpod\b/i', 'GPU24', $message);
            return new WP_Error('gpu24_service', $message, ['status' => $status]);
        }

        if ($data === null && trim($raw) !== '') {
            return new WP_Error('gpu24_service', 'The GPU service returned an unreadable response.', ['status' => 502]);
        }
        return is_array($data) ? $data : [];
    }

    /* ---------- GPU catalogue and templates ---------- */

    /** @return array|WP_Error list of GPU types with per-GPU hourly USD prices */
    public function list_gpus()
    {
        // Ask for stock levels too; fall back to the plain catalogue if that option is refused.
        $data = $this->request('GET', '/catalog/gpus', ['include' => 'AVAILABILITY', 'product' => 'POD']);
        if (is_wp_error($data)) {
            $data = $this->request('GET', '/catalog/gpus');
        }
        if (is_wp_error($data)) {
            return $data;
        }
        return $data['gpus'] ?? [];
    }

    /** @return array|WP_Error template list (id, name, image, category, …) */
    public function list_templates($query = [])
    {
        $data = $this->request('GET', '/catalog/templates', $query);
        if (is_wp_error($data)) {
            return $data;
        }
        return $data['templates'] ?? [];
    }

    /* ---------- GPU Pods ---------- */

    /** POST /v2/pods — body follows the v2 CreatePodRequest schema. */
    /**
     * The provider account: prepaid balance and current spend per hour, in US dollars.
     * The account API needs a key with account read access; a restricted pod key gets 401,
     * so an optional read-only key can be passed in.
     */
    public function account($read_key = '')
    {
        $use = trim((string) $read_key) !== '' ? trim((string) $read_key) : $this->key;
        if ($use === '') {
            return new WP_Error('gpu24_no_key', 'GPU service is not configured yet.', ['status' => 503]);
        }
        $res = wp_remote_post('https://api.runpod.io/graphql?api_key=' . rawurlencode($use), [
            'timeout' => 20,
            'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
            'body'    => wp_json_encode(['query' => '{ myself { clientBalance currentSpendPerHr spendLimit } }']),
        ]);
        if (is_wp_error($res)) {
            return new WP_Error('gpu24_upstream', 'Could not reach the GPU account service.', ['status' => 502]);
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        $j    = json_decode((string) wp_remote_retrieve_body($res), true);
        $me   = $j['data']['myself'] ?? null;
        if (!is_array($me)) {
            if ($code === 401 || $code === 403) {
                return new WP_Error('gpu24_key_scope', 'This key cannot read the account balance. Add a read-only key in Settings.', ['status' => 403]);
            }
            return new WP_Error('gpu24_upstream', 'Could not read the GPU account.', ['status' => 502]);
        }
        return [
            'balance_usd'      => (float) ($me['clientBalance'] ?? 0),
            'spend_per_hr_usd' => (float) ($me['currentSpendPerHr'] ?? 0),
            'spend_limit'      => $me['spendLimit'] ?? null,
        ];
    }

    /** Every pod on the provider account, including ones GPU24 does not know about. */
    public function list_pods()
    {
        return $this->request('GET', '/pods');
    }

    /** Daily spend history: $kind is pods, endpoints or networkvolumes. */
    public function billing($kind, $days = 30)
    {
        if (!in_array($kind, ['pods', 'endpoints', 'networkvolumes'], true)) {
            return new WP_Error('gpu24_invalid', 'Unknown billing kind.', ['status' => 400]);
        }
        $end = gmdate('Y-m-d\T00:00:00\Z', time() + 86400);
        $start = gmdate('Y-m-d\T00:00:00\Z', time() - 86400 * max(1, min(90, (int) $days)));
        return $this->request('GET', '/billing/' . $kind, ['bucketSize' => 'day', 'startTime' => $start, 'endTime' => $end]);
    }

    public function create_pod(array $body)
    {
        return $this->request('POST', '/pods', null, $body);
    }

    /**
     * The latest log lines of a pod. The provider sends them as an event stream that stays open,
     * so the read is cut after a few seconds and whatever arrived is returned.
     */
    public function pod_logs($id, $tail = 200)
    {
        if (!$this->has_key()) {
            return new WP_Error('gpu24_no_key', 'GPU service is not configured yet. Please contact support.', ['status' => 503]);
        }
        if (!function_exists('curl_init')) {
            return new WP_Error('gpu24_logs', 'Logs are not available on this server.', ['status' => 501]);
        }
        $buf = '';
        $ch = curl_init(self::BASE . '/pods/' . rawurlencode($id) . '/logs?tail=' . (int) $tail);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $this->key, 'Accept: text/event-stream'],
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_WRITEFUNCTION  => function ($c, $chunk) use (&$buf) {
                $buf .= $chunk;
                return strlen($buf) > 400000 ? 0 : strlen($chunk);
            },
        ]);
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code >= 400) {
            return new WP_Error('gpu24_logs', 'Logs are not available for this pod right now.', ['status' => 502]);
        }
        $out = [];
        foreach (preg_split('/\r?\n/', $buf) as $line) {
            if (strpos($line, 'data:') !== 0) {
                continue;
            }
            $j = json_decode(trim(substr($line, 5)), true);
            if (is_array($j) && isset($j['line'])) {
                $out[] = ['ts' => (string) ($j['ts'] ?? ''), 'source' => (string) ($j['source'] ?? ''), 'line' => (string) $j['line']];
            }
        }
        return array_slice($out, -300);
    }

    public function get_pod($id)
    {
        return $this->request('GET', '/pods/' . rawurlencode($id));
    }

    /** action: start | stop | restart | terminate */
    public function pod_action($id, $action)
    {
        return $this->request('POST', '/pods/' . rawurlencode($id) . '/action', null, ['action' => $action]);
    }

    public function start_pod($id)
    {
        return $this->pod_action($id, 'start');
    }

    public function stop_pod($id)
    {
        return $this->pod_action($id, 'stop');
    }

    public function delete_pod($id)
    {
        return $this->request('DELETE', '/pods/' . rawurlencode($id));
    }

    /* ---------- Serverless endpoints ---------- */

    public function list_endpoints()
    {
        return $this->request('GET', '/serverless');
    }

    /** POST /v2/serverless — body follows CreateEndpointRequest. */
    public function create_endpoint(array $body)
    {
        return $this->request('POST', '/serverless', null, $body);
    }

    /** Raw read of any endpoint sub-resource, for admin troubleshooting only. */
    public function endpoint_raw($id, $sub = '')
    {
        return $this->request('GET', '/serverless/' . rawurlencode($id) . ($sub !== '' ? '/' . $sub : ''));
    }

    public function get_endpoint($id)
    {
        return $this->request('GET', '/serverless/' . rawurlencode($id));
    }

    public function update_endpoint($id, array $body)
    {
        return $this->request('PATCH', '/serverless/' . rawurlencode($id), null, $body);
    }

    public function delete_endpoint($id)
    {
        return $this->request('DELETE', '/serverless/' . rawurlencode($id));
    }

    /** Total USD billed for one serverless endpoint between two UTC timestamps. */
    public function endpoint_billed_usd($id, $from_ts, $to_ts)
    {
        $data = $this->request('GET', '/billing/serverless', [
            'serverlessId' => rawurlencode($id),
            'bucketSize'   => 'hour',
            'startTime'    => rawurlencode(gmdate('Y-m-d\TH:i:s\Z', $from_ts - ($from_ts % 3600))),
            'endTime'      => rawurlencode(gmdate('Y-m-d\TH:i:s\Z', $to_ts - ($to_ts % 3600) + 3600)),
        ]);
        if (is_wp_error($data)) {
            return $data;
        }
        $sum = 0.0;
        foreach ((array) ($data['records'] ?? []) as $r) {
            $sum += (float) ($r['totalAmount'] ?? 0);
        }
        return $sum;
    }

    /** Queue a job on a serverless endpoint. Returns the job id; poll endpoint_job() for the result. */
    public function endpoint_run($id, $input)
    {
        return $this->request('POST', self::RUN . '/' . rawurlencode($id) . '/run', null, ['input' => $input]);
    }

    public function endpoint_job($id, $job)
    {
        return $this->request('GET', self::RUN . '/' . rawurlencode($id) . '/status/' . rawurlencode($job));
    }

    /** Raw serverless billing records, for admin diagnostics. */
    public function serverless_billing($query)
    {
        return $this->request('GET', '/billing/serverless', $query);
    }

    /** Queue a job and wait up to $wait seconds for its result (RunPod /runsync). */
    public function endpoint_runsync($id, $input, $wait = 50)
    {
        return $this->request('POST', self::RUN . '/' . rawurlencode($id) . '/runsync', ['wait' => max(1, min(55, (int) $wait)) * 1000], ['input' => $input], 65);
    }

    /** cancel/{job}, retry/{job}, purge-queue (POST) and health, stream/{job} (GET) on the job API. */
    public function endpoint_op($id, $op, $job = '', $method = 'POST')
    {
        $path = self::RUN . '/' . rawurlencode($id) . '/' . $op . ($job !== '' ? '/' . rawurlencode($job) : '');
        return $this->request($method, $path);
    }

    public function endpoint_metrics($id, $kind, $query)
    {
        return $this->request('GET', '/serverless/' . rawurlencode($id) . '/metrics/' . $kind, $query);
    }

    /* ---------- Hub: ready-to-deploy serverless repos ---------- */

    public function list_repos($query = [])
    {
        return $this->request('GET', '/catalog/repos', $query);
    }

    public function get_repo($id)
    {
        return $this->request('GET', '/catalog/repos/' . rawurlencode($id));
    }

    /** The worker's README as Markdown text, or '' when it has none. */
    public function repo_readme($id)
    {
        if (!$this->has_key()) {
            return '';
        }
        $response = wp_remote_get(self::BASE . '/catalog/repos/' . rawurlencode($id) . '/readme', [
            'timeout' => 20,
            'headers' => ['Authorization' => 'Bearer ' . $this->key, 'Accept' => 'text/markdown'],
        ]);
        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
            return '';
        }
        return (string) wp_remote_retrieve_body($response);
    }

    public function endpoint_workers($id)
    {
        return $this->request('GET', '/serverless/' . rawurlencode($id) . '/workers');
    }
}
