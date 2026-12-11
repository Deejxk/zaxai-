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
];
