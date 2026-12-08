<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Thin client for the RunPod REST API (pods) and GraphQL API (GPU catalogue).
 * The API key never leaves the server.
 */
class GPU24_RunPod
{
    const REST = 'https://rest.runpod.io/v1';
    const GQL  = 'https://api.runpod.io/graphql';

    private $key;

    public function __construct($key)
    {
        $this->key = trim((string) $key);
    }

    public function has_key()
    {
        return $this->key !== '';
    }

    private function rest($method, $path, $body = null)
    {
        if (!$this->has_key()) {
            return new WP_Error('gpu24_no_key', 'The RunPod API key is not configured yet.', ['status' => 503]);
        }

        $args = [
            'method'  => $method,
            'timeout' => 30,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->key,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ],
        ];
        if ($body !== null) {
            $args['body'] = wp_json_encode($body);
        }

        $response = wp_remote_request(self::REST . $path, $args);
        if (is_wp_error($response)) {
            return new WP_Error('gpu24_upstream', 'Could not reach RunPod. Please try again.', ['status' => 502]);
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true);

        if ($code >= 400) {
            $message = is_array($data) && !empty($data['error']) ? (string) $data['error'] : 'RunPod returned HTTP ' . $code . '.';
            $status  = $code === 404 ? 404 : 502;
            return new WP_Error('gpu24_runpod', $message, ['status' => $status]);
        }

        return is_array($data) ? $data : [];
    }

    private function graphql($query)
    {
        if (!$this->has_key()) {
            return new WP_Error('gpu24_no_key', 'The RunPod API key is not configured yet.', ['status' => 503]);
        }

        $response = wp_remote_post(add_query_arg('api_key', $this->key, self::GQL), [
            'timeout' => 20,
            'headers' => ['Content-Type' => 'application/json'],
            'body'    => wp_json_encode(['query' => $query]),
        ]);
        if (is_wp_error($response)) {
            return new WP_Error('gpu24_upstream', 'Could not reach RunPod. Please try again.', ['status' => 502]);
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($data) || !empty($data['errors'])) {
            return new WP_Error('gpu24_runpod', 'RunPod rejected the catalogue request.', ['status' => 502]);
        }
        return $data['data'] ?? [];
    }

    /** @return array|WP_Error list of GPU types with per-GPU hourly USD prices */
    public function list_gpus()
    {
        $data = $this->graphql('query { gpuTypes { id displayName memoryInGb securePrice communityPrice } }');
        if (is_wp_error($data)) {
            return $data;
        }
        return $data['gpuTypes'] ?? [];
    }

    public function create_pod(array $body)
    {
        return $this->rest('POST', '/pods', $body);
    }

    public function get_pod($id)
    {
        return $this->rest('GET', '/pods/' . rawurlencode($id));
    }

    public function start_pod($id)
    {
        return $this->rest('POST', '/pods/' . rawurlencode($id) . '/start');
    }

    public function stop_pod($id)
    {
        return $this->rest('POST', '/pods/' . rawurlencode($id) . '/stop');
    }

    public function delete_pod($id)
    {
        return $this->rest('DELETE', '/pods/' . rawurlencode($id));
    }
}
