<?php
/**
 * Models taken off the Market because they failed GPU24's deploy test. They are removed from the
 * catalogue and from a saved market on the next update. Key: model id, value: why it was retired.
 */
if (!defined('ABSPATH')) {
    exit;
}

return [
    'chat-llama3-2-vision-11b' => 'The chat app cannot load this architecture (mllama).',
    'chat-llama3-2-vision-90b' => 'The chat app cannot load this architecture (mllama).',
    'chat-solar-pro-22b'       => 'The chat app cannot load this architecture (solar).',
    'chat-llava-phi3-3-8b'     => 'Gave empty replies in the deploy test.',
    'chat-nous-hermes2-mixtral-8x7b' => 'Old Mixtral file format the chat app can no longer load.',
    'chat-notux-8x7b'          => 'Old Mixtral file format the chat app can no longer load.',
    'chat-rnj-1-8b'            => 'Crashes the chat app on load (GGML_ASSERT is_swa_any).',
    'chat-d3-27b'              => 'A scoring model, not a chat model: the chat app cannot talk to it.',
    'chat-d1-3b'               => 'A scoring model, not a chat model: the chat app cannot talk to it.',
    'chat-d1-omni-600m'        => 'A scoring model, not a chat model: the chat app cannot talk to it.',
    'chat-molmo3-4b'           => 'Only runs on Apple MLX; it cannot run on NVIDIA GPUs.',
    'instantmesh-3d'           => 'Its app now needs Hugging Face ZeroGPU servers (nvcc path that only exists there); use Hunyuan3D instead.',
];
