<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Models Lab: curated, free, open-source models that deploy onto a GPU pod
 * in one click. Catalogue lives in the 'gpu24_models' option and is editable
 * by admins. Entries without a Docker image are shown as "Setup needed" and
 * cannot be deployed until an image is added.
 */
class GPU24_Models
{
    const OPTION = 'gpu24_models';

    public static function categories()
    {
        return [
            'voice'    => 'Voice',
            'image'    => 'Image',
            'video'    => 'Video',
            'live'     => 'Face & lip sync',
            'speech'   => 'Speech',
            'llm'      => 'Language',
            'train'    => 'Training',
            'threed'   => '3D',
            'dev'      => 'Dev tools',
        ];
    }

    public static function defaults()
    {
        $retired = self::retired();
        return array_values(array_filter(require GPU24_DIR . 'includes/models-catalog.php', function ($m) use ($retired) {
            return !isset($retired[$m['id'] ?? '']);
        }));
    }

    /** Models taken off the Market after failing the deploy test: id => reason. */
    public static function retired()
    {
        static $r = null;
        if ($r === null) {
            $r = (array) require GPU24_DIR . 'includes/models-retired.php';
        }
        return $r;
    }

    /**
     * After a plugin update: add catalogue models that a saved market does not
     * have yet, and give saved models the deploy settings they are missing.
     */
    public static function merge_defaults()
    {
        $stored = get_option(self::OPTION);
        if (!is_array($stored) || !$stored) {
            return;
        }
        $defaults = [];
        foreach (self::defaults() as $d) {
            $defaults[$d['id']] = $d;
        }
        $seen = [];
        $retired = self::retired();
        foreach ($stored as $i => $m) {
            $id = (string) ($m['id'] ?? '');
            if (isset($retired[$id])) {
                unset($stored[$i]);
                continue;
            }
            $seen[$id] = true;
            if (!isset($defaults[$id])) {
                continue;
            }
            $d = $defaults[$id];
            if (trim((string) ($m['image'] ?? '')) === '' || $m['image'] === $d['image']) {
                foreach (['image', 'ports', 'disk', 'volume', 'volume_path', 'env', 'args', 'about', 'uses', 'steps', 'tips', 'open_path', 'min_cuda', 'entrypoint'] as $k) {
                    if (empty($m[$k])) {
                        $stored[$i][$k] = $d[$k];
                    }
                }
                if (is_array($m['env'] ?? null) && is_array($d['env'] ?? null)) {
                    $stored[$i]['env'] = $m['env'] + $d['env'];
                }
            }
        }
        foreach ($defaults as $id => $d) {
            if (!isset($seen[$id])) {
                $stored[] = $d;
            }
        }
        update_option(self::OPTION, array_values(array_map([__CLASS__, 'normalise'], $stored)), false);
    }

    public static function all()
    {
        $stored = get_option(self::OPTION);
        $items = is_array($stored) && $stored ? $stored : self::defaults();
        $retired = self::retired();
        $items = array_filter($items, function ($m) use ($retired) {
            return !isset($retired[(string) ($m['id'] ?? '')]);
        });
        return array_values(array_map([__CLASS__, 'normalise'], $items));
    }

    public static function normalise($m)
    {
        return [
            'id'               => sanitize_key((string) ($m['id'] ?? '')),
            'name'             => sanitize_text_field((string) ($m['name'] ?? '')),
            'category'         => array_key_exists($m['category'] ?? '', self::categories()) ? $m['category'] : 'dev',
            'summary'          => sanitize_text_field((string) ($m['summary'] ?? '')),
            'license'          => sanitize_text_field((string) ($m['license'] ?? '')),
            'source'           => esc_url_raw((string) ($m['source'] ?? '')),
            'image'            => trim((string) ($m['image'] ?? '')),
            'ports'            => array_values(array_filter((array) ($m['ports'] ?? []), function ($p) {
                return (bool) preg_match('#^\d{2,5}/(http|tcp)$#', (string) $p);
            })),
            'min_vram_gb'      => max(0, (int) ($m['min_vram_gb'] ?? 0)),
            'consent_required' => !empty($m['consent_required']),
            'tags'             => array_slice(array_map('sanitize_text_field', (array) ($m['tags'] ?? [])), 0, 6),
            'featured'         => !empty($m['featured']),
            'steps'            => array_slice(array_map('sanitize_text_field', (array) ($m['steps'] ?? [])), 0, 8),
            'gpu_note'         => sanitize_text_field((string) ($m['gpu_note'] ?? '')),
            'about'            => substr(sanitize_textarea_field((string) ($m['about'] ?? '')), 0, 1500),
            'uses'             => array_slice(array_map('sanitize_text_field', (array) ($m['uses'] ?? [])), 0, 8),
            'tips'             => array_slice(array_map('sanitize_text_field', (array) ($m['tips'] ?? [])), 0, 6),
            'disk'             => max(0, min(1000, (int) ($m['disk'] ?? 0))),
            'volume'           => max(0, min(2000, (int) ($m['volume'] ?? 0))),
            'volume_path'      => preg_match('#^/[\w./-]{1,120}$#', (string) ($m['volume_path'] ?? '')) ? (string) $m['volume_path'] : '/workspace',
            'env'              => self::clean_env($m['env'] ?? []),
            'photo'            => sanitize_key((string) ($m['photo'] ?? '')),
            'args'             => array_slice(array_values(array_map('strval', array_filter((array) ($m['args'] ?? []), 'is_scalar'))), 0, 40),
            'open_path'        => self::clean_paths($m['open_path'] ?? []),
            'entrypoint'       => array_slice(array_values(array_map('strval', array_filter((array) ($m['entrypoint'] ?? []), 'is_scalar'))), 0, 4),
            'min_cuda'         => preg_match('/^\d{1,2}\.\d{1,2}$/', (string) ($m['min_cuda'] ?? '')) ? (string) $m['min_cuda'] : '',
        ];
    }

    /** Port => page to open on it, for apps whose root page is empty (API servers with a /docs or /web page). */
    private static function clean_paths($paths)
    {
        $out = [];
        foreach ((array) $paths as $port => $path) {
            if (preg_match('#^\d{2,5}$#', (string) $port) && preg_match('#^/[A-Za-z0-9/_.-]{0,120}$#', (string) $path)) {
                $out[(string) $port] = (string) $path;
            }
        }
        return $out;
    }

    private static function clean_env($env)
    {
        $out = [];
        foreach ((array) $env as $k => $v) {
            if (is_string($k) && preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $k) && is_scalar($v)) {
                $out[$k] = substr((string) $v, 0, 2000);
            }
        }
        return array_slice($out, 0, 40, true);
    }

    /** Model as shown to customers: deploy internals stay on the server. */
    /**
     * How a developer talks to this model once it runs: the kind of API, its port, the base path
     * and the model name to send. null when the model is a web app only.
     */
    public static function api_info($m)
    {
        $img = (string) ($m['image'] ?? '');
        $ports = array_map('intval', (array) ($m['ports'] ?? []));
        $has = function ($p) use ($ports) { return in_array($p, $ports, true); };
        if (strpos((string) $m['id'], 'chat-') === 0 && $has(11434)) {
            $tag = '';
            if (preg_match('/ollama pull (\S+?)\)?(\s|$)/', implode(' ', (array) $m['args']), $x)) {
                $tag = $x[1];
            }
            return ['kind' => 'openai', 'engine' => 'ollama', 'port' => 11434, 'base_path' => '/v1', 'model' => $tag,
                    'docs' => 'OpenAI-compatible chat: POST /v1/chat/completions. Ollama\'s own API (/api/chat, /api/generate) also works.'];
        }
        if (preg_match('#vllm|sglang|llama\.cpp#', $img)) {
            $port = $has(8000) ? 8000 : ($has(8080) ? 8080 : ($ports[0] ?? 8000));
            $name = '';
            $args = array_values((array) $m['args']);
            $i = array_search('--served-model-name', $args, true);
            if ($i !== false && isset($args[$i + 1])) {
                $name = (string) $args[$i + 1];
            } elseif (($i = array_search('--model-path', $args, true)) !== false && isset($args[$i + 1])) {
                $name = (string) $args[$i + 1];
            } elseif (($i = array_search('--model', $args, true)) !== false && isset($args[$i + 1])) {
                $name = (string) $args[$i + 1];
            } elseif (strpos($img, 'vllm') !== false && isset($args[0]) && strpos((string) $args[0], '/') !== false && strpos((string) $args[0], ' ') === false) {
                $name = (string) $args[0];
            }
            $env = (array) ($m['env'] ?? []);
            if ($name === '' && !empty($env['LLAMA_ARG_ALIAS'])) {
                $name = (string) $env['LLAMA_ARG_ALIAS'];
            }
            return ['kind' => 'openai', 'engine' => strpos($img, 'llama.cpp') !== false ? 'llama.cpp' : (strpos($img, 'sglang') !== false ? 'sglang' : 'vllm'),
                    'port' => $port, 'base_path' => '/v1', 'model' => $name,
                    'docs' => 'OpenAI-compatible: POST /v1/chat/completions and /v1/completions. GET /v1/models lists the model name.'];
        }
        if (strpos($img, 'text-embeddings-inference') !== false) {
            return ['kind' => 'embeddings', 'engine' => 'tei', 'port' => $has(8080) ? 8080 : ($ports[0] ?? 8080), 'base_path' => '/v1', 'model' => '',
                    'docs' => 'OpenAI-compatible embeddings: POST /v1/embeddings with {"input": ["text"]}. Also POST /embed.'];
        }
        if ($has(8188) && stripos($img, 'comfy') !== false) {
            return ['kind' => 'comfyui', 'engine' => 'comfyui', 'port' => 8188, 'base_path' => '', 'model' => '',
                    'docs' => 'ComfyUI API: POST /prompt with a workflow in API format, then GET /history/{prompt_id} and /view?filename=… for the output.'];
        }
        if (strpos($img, 'registry.hf.space/') === 0 && $has(7860)) {
            return ['kind' => 'gradio', 'engine' => 'gradio', 'port' => 7860, 'base_path' => '', 'model' => '',
                    'docs' => 'Gradio API: GET /gradio_api/info lists the functions; POST /gradio_api/call/{name} with {"data": [...]}, then GET /gradio_api/call/{name}/{event_id} for the result. Apps on older Gradio use /info and /call/{name} instead. The gradio_client library (Python or JavaScript) handles both: Client(api.url, headers={"Authorization": "Bearer YOUR_KEY"}).'];
        }
        return null;
    }

    public static function public_view($m)
    {
        $m['api'] = self::api_info($m);
        $m['has_password'] = strpos(wp_json_encode($m['env']), '{{password}}') !== false;
        unset($m['env'], $m['args']);
        return $m;
    }

    public static function find($id)
    {
        foreach (self::all() as $m) {
            if ($m['id'] === $id) {
                return $m;
            }
        }
        return null;
    }

    public static function find_by_image($image)
    {
        foreach (self::all() as $m) {
            if ($m['image'] !== '' && $m['image'] === $image) {
                return $m;
            }
        }
        return null;
    }

    /** Images any customer may deploy: the template allow-list plus market images. */
    public static function market_images()
    {
        return array_values(array_filter(array_column(self::all(), 'image')));
    }

    /** Admin save. Accepts the decoded JSON array; returns WP_Error on invalid input. */
    public static function save(array $items)
    {
        $clean = [];
        $ids = [];
        foreach ($items as $raw) {
            if (!is_array($raw)) {
                return new WP_Error('gpu24_invalid', 'Each model must be an object.', ['status' => 400]);
            }
            $m = self::normalise($raw);
            if ($m['id'] === '' || $m['name'] === '') {
                return new WP_Error('gpu24_invalid', 'Every model needs an id and a name.', ['status' => 400]);
            }
            if (isset($ids[$m['id']])) {
                return new WP_Error('gpu24_invalid', 'Duplicate model id: ' . $m['id'], ['status' => 400]);
            }
            $ids[$m['id']] = true;
            $clean[] = $m;
        }
        update_option(self::OPTION, $clean, false);
        return $clean;
    }
}
