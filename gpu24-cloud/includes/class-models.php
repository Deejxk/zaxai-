<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Model Market: curated, free, open-source models that deploy onto a GPU pod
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
            'live'     => 'Live & video',
            'image'    => 'Image',
            'speech'   => 'Speech',
            'llm'      => 'Language',
            'dev'      => 'Dev tools',
        ];
    }

    public static function defaults()
    {
        return [
            [
                'id' => 'rvc-voice-changer', 'name' => 'RVC Voice Changer', 'category' => 'voice',
                'summary' => 'Real-time voice conversion with trained voice models. Change your voice while you talk or record.',
                'license' => 'MIT', 'source' => 'https://github.com/RVC-Project/Retrieval-based-Voice-Conversion-WebUI',
                'image' => 'pinkfloyd1213/rvc-aio:latest', 'ports' => ['7865/http'], 'min_vram_gb' => 8, 'consent_required' => true,
                'tags' => ['voice', 'real-time', 'web UI'], 'featured' => true,
            ],
            [
                'id' => 'facefusion', 'name' => 'FaceFusion Face Swap', 'category' => 'live',
                'summary' => 'Face swap and face enhancement for photos and videos in a browser workspace.',
                'license' => 'See repository', 'source' => 'https://github.com/facefusion/facefusion',
                'image' => 'ghcr.io/ashleykleynhans/facefusion:3.9.2', 'ports' => ['3000/http'], 'min_vram_gb' => 12, 'consent_required' => true,
                'tags' => ['face swap', 'video', 'enhance'], 'featured' => true,
            ],
            [
                'id' => 'infinitetalk', 'name' => 'InfiniteTalk Lip Sync', 'category' => 'live',
                'summary' => 'Make a photo or video speak: audio-driven lip sync and talking video in a ComfyUI workspace.',
                'license' => 'See repository', 'source' => 'https://github.com/MeiGen-AI/InfiniteTalk',
                'image' => 'promptalchemist/comfyui-docker-new:latest', 'ports' => ['8188/http'], 'min_vram_gb' => 24, 'consent_required' => true,
                'tags' => ['lip sync', 'talking video', 'avatar'],
            ],
            [
                'id' => 'liveportrait', 'name' => 'LivePortrait', 'category' => 'live',
                'summary' => 'Animate a portrait photo with the expressions and head movement from a driving video.',
                'license' => 'See repository', 'source' => 'https://github.com/KwaiVGI/LivePortrait',
                'image' => 'camenduru/live-portrait-temp2:latest', 'ports' => ['7860/http'], 'min_vram_gb' => 12, 'consent_required' => true,
                'tags' => ['portrait', 'animation', 'face'],
            ],
            [
                'id' => 'deep-live-cam', 'name' => 'Deep-Live-Cam', 'category' => 'live',
                'summary' => 'Real-time face swap for live streams and video calls, using a single reference photo.',
                'license' => 'See repository', 'source' => 'https://github.com/hacksider/Deep-Live-Cam',
                'image' => '', 'ports' => ['7860/http'], 'min_vram_gb' => 12, 'consent_required' => true,
                'tags' => ['face swap', 'live stream', 'real-time'], 'featured' => true,
            ],
            [
                'id' => 'wav2lip', 'name' => 'Wav2Lip', 'category' => 'live',
                'summary' => 'Lip-sync any video to a new audio track. Useful for dubbing and localisation.',
                'license' => 'Non-commercial (see repository)', 'source' => 'https://github.com/Rudrabha/Wav2Lip',
                'image' => '', 'ports' => ['7860/http'], 'min_vram_gb' => 8, 'consent_required' => true,
                'tags' => ['lip sync', 'video', 'dubbing'], 'featured' => false,
            ],
            [
                'id' => 'comfyui', 'name' => 'ComfyUI', 'category' => 'image',
                'summary' => 'Node-based image and video generation. Build pipelines with Stable Diffusion, Flux and more.',
                'license' => 'GPL-3.0', 'source' => 'https://github.com/comfyanonymous/ComfyUI',
                'image' => 'runpod/comfyui:1.3.3-comfyuiv0.30.0-cuda12.8', 'ports' => ['8188/http'], 'min_vram_gb' => 8, 'consent_required' => false,
                'tags' => ['image', 'workflows', 'video'], 'featured' => true,
            ],
            [
                'id' => 'sd-webui', 'name' => 'Stable Diffusion WebUI', 'category' => 'image',
                'summary' => 'The classic browser interface for Stable Diffusion: text-to-image, img2img, upscaling and extensions.',
                'license' => 'AGPL-3.0', 'source' => 'https://github.com/AUTOMATIC1111/stable-diffusion-webui',
                'image' => 'runpod/stable-diffusion:web-ui-10.2.1', 'ports' => ['3001/http'], 'min_vram_gb' => 8, 'consent_required' => false,
                'tags' => ['text-to-image', 'extensions'], 'featured' => false,
            ],
            [
                'id' => 'whisper', 'name' => 'Whisper Speech-to-Text', 'category' => 'speech',
                'summary' => 'Accurate multilingual transcription and translation of audio and video files.',
                'license' => 'MIT', 'source' => 'https://github.com/openai/whisper',
                'image' => 'fedirz/faster-whisper-server:latest-cuda', 'ports' => ['8000/http'], 'min_vram_gb' => 6, 'consent_required' => false,
                'tags' => ['transcription', 'multilingual'], 'featured' => false,
            ],
            [
                'id' => 'xtts', 'name' => 'Coqui XTTS Voice Cloning', 'category' => 'voice',
                'summary' => 'Text-to-speech with voice cloning from a short sample. Supports multiple languages.',
                'license' => 'MPL-2.0', 'source' => 'https://github.com/coqui-ai/TTS',
                'image' => 'artfromthemachine/xtts_api_server:latest', 'ports' => ['8020/http'], 'min_vram_gb' => 8, 'consent_required' => true,
                'tags' => ['text-to-speech', 'voice clone'], 'featured' => false,
            ],
            [
                'id' => 'ollama', 'name' => 'Ollama LLM Server', 'category' => 'llm',
                'summary' => 'Run open-weight language models like Llama, Qwen and Mistral behind a simple local API.',
                'license' => 'MIT', 'source' => 'https://github.com/ollama/ollama',
                'image' => 'ollama/ollama:latest', 'ports' => ['11434/http'], 'min_vram_gb' => 8, 'consent_required' => false,
                'tags' => ['chat', 'API'], 'featured' => true,
            ],
            [
                'id' => 'jupyter-pytorch', 'name' => 'PyTorch + Jupyter', 'category' => 'dev',
                'summary' => 'A ready development environment with CUDA, PyTorch and JupyterLab for training and experiments.',
                'license' => 'BSD-3-Clause', 'source' => 'https://pytorch.org',
                'image' => 'runpod/pytorch:2.4.0-py3.11-cuda12.4.1-devel-ubuntu22.04', 'ports' => ['8888/http', '22/tcp'], 'min_vram_gb' => 8, 'consent_required' => false,
                'tags' => ['notebooks', 'training'], 'featured' => false,
            ],
        ];
    }

    public static function all()
    {
        $stored = get_option(self::OPTION);
        $items = is_array($stored) && $stored ? $stored : self::defaults();
        return array_map([__CLASS__, 'normalise'], $items);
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
        ];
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
