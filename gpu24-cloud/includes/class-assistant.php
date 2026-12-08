<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * AI assistant: the customer describes what they need (typed or by voice),
 * the assistant recommends models and a GPU. It never launches anything by
 * itself: it returns a proposal and the console asks the customer to confirm
 * before any money is spent.
 */
class GPU24_Assistant
{
    const API = 'https://api.anthropic.com/v1/messages';
    const MODEL = 'claude-sonnet-5-5';
    const HOURLY_LIMIT = 40;

    public static function enabled()
    {
        return GPU24_Cloud::settings()['anthropic_key'] !== '';
    }

    private static function system_prompt()
    {
        $models = [];
        foreach (GPU24_Models::all() as $m) {
            $models[] = [
                'id' => $m['id'], 'name' => $m['name'], 'category' => $m['category'], 'summary' => $m['summary'],
                'min_vram_gb' => $m['min_vram_gb'], 'consent_required' => $m['consent_required'], 'ready' => $m['image'] !== '',
            ];
        }
        return "You are the GPU24 Cloud assistant. Help customers pick free open-source AI models from the Model Market and the right GPU for them.\n"
            . "Be brief, friendly and practical. Plain language, no jargon. Use naira for any money.\n"
            . "Installing a model is free. Customers only pay for GPU rental time.\n"
            . "Never claim that you have launched or installed anything. You only propose. The customer confirms in the app.\n"
            . "If a model needs consent (face, voice, likeness), remind the customer to get consent and label synthetic media.\n"
            . "When the customer clearly asks to set something up, end your reply with exactly one JSON block in a fenced code block tagged json, shaped as:\n"
            . '{"action":"deploy","model_id":"<id>","gpu_id":"<gpu id or empty>","gpu_count":1,"cloud_type":"SECURE"}' . "\n"
            . "Only use model ids from this list. If the request is unclear, ask one short question and do not propose an action.\n"
            . "Models:\n" . wp_json_encode($models);
    }

    public static function chat(array $messages)
    {
        $key = GPU24_Cloud::settings()['anthropic_key'];
        if ($key === '') {
            return new WP_Error('gpu24_no_ai', 'The assistant is not connected yet. An administrator needs to add the AI key in Settings.', ['status' => 503]);
        }

        $uid = get_current_user_id();
        $bucket = 'gpu24_ai_' . $uid . '_' . gmdate('YmdH');
        $count = (int) get_transient($bucket);
        if ($count >= self::HOURLY_LIMIT) {
            return new WP_Error('gpu24_limit', 'You have reached the hourly assistant limit. Please try again later.', ['status' => 429]);
        }
        set_transient($bucket, $count + 1, HOUR_IN_SECONDS);

        $clean = [];
        foreach (array_slice($messages, -20) as $m) {
            $role = ($m['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $text = substr(sanitize_textarea_field((string) ($m['content'] ?? '')), 0, 2000);
            if ($text !== '') {
                $clean[] = ['role' => $role, 'content' => $text];
            }
        }
        if (!$clean || end($clean)['role'] !== 'user') {
            return new WP_Error('gpu24_invalid', 'Send a message to the assistant.', ['status' => 400]);
        }

        $res = wp_remote_post(self::API, [
            'timeout' => 45,
            'headers' => ['x-api-key' => $key, 'anthropic-version' => '2023-06-01', 'content-type' => 'application/json'],
            'body'    => wp_json_encode([
                'model' => self::MODEL, 'max_tokens' => 700, 'system' => self::system_prompt(), 'messages' => $clean,
            ]),
        ]);
        if (is_wp_error($res)) {
            return new WP_Error('gpu24_upstream', 'The assistant is unavailable right now. Please try again.', ['status' => 502]);
        }
        $data = json_decode(wp_remote_retrieve_body($res), true);
        if (wp_remote_retrieve_response_code($res) >= 400 || empty($data['content'])) {
            return new WP_Error('gpu24_upstream', 'The assistant is unavailable right now. Please try again.', ['status' => 502]);
        }

        $text = '';
        foreach ($data['content'] as $block) {
            if (($block['type'] ?? '') === 'text') {
                $text .= $block['text'];
            }
        }

        $action = null;
        if (preg_match('/```json\s*(\{.*?\})\s*```/s', $text, $m)) {
            $parsed = json_decode($m[1], true);
            $text = trim(str_replace($m[0], '', $text));
            if (is_array($parsed) && ($parsed['action'] ?? '') === 'deploy') {
                $model = GPU24_Models::find(sanitize_key((string) ($parsed['model_id'] ?? '')));
                if ($model && $model['image'] !== '') {
                    $action = [
                        'action'     => 'deploy',
                        'model_id'   => $model['id'],
                        'gpu_id'     => sanitize_text_field((string) ($parsed['gpu_id'] ?? '')),
                        'gpu_count'  => max(1, min(8, (int) ($parsed['gpu_count'] ?? 1))),
                        'cloud_type' => in_array(($parsed['cloud_type'] ?? ''), ['SECURE', 'COMMUNITY'], true) ? $parsed['cloud_type'] : 'SECURE',
                    ];
                }
            }
        }
        return ['reply' => $text, 'action' => $action];
    }
}
