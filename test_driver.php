<?php
require __DIR__.'/vendor/autoload.php';

$messageHistory = [
    ["role" => "assistant", "content" => "berikut contohnya kak khoirulfasya73", "image_url" => "https://example.com/1.png"],
    ["role" => "user", "content" => "Contoh"],
    ["role" => "assistant", "content" => "berikut contohnya kak khoirulfasya73", "image_url" => "https://example.com/2.png"],
    ["role" => "assistant", "content" => "surattagihan hutang"],
    ["role" => "assistant", "content" => "hutang khoirulfasya73"],
    ["role" => "assistant", "content" => "hutang", "image_url" => "https://example.com/3.png"],
    ["role" => "assistant", "content" => "doc"],
    ["role" => "assistant", "content" => "pdf"]
];

$messages = [];
foreach ($messageHistory as $msg) {
    $role = $msg['role'] === 'assistant' ? 'assistant' : 'user';
    if (!empty($msg['image_url'])) {
        $imgUrl = $msg['image_url']; // Fixed variable name
        if ($role === 'assistant' || str_starts_with($imgUrl, 'data:')) {
            $messages[] = [
                'role'    => $role,
                'content' => !empty($msg['content']) ? $msg['content'] : '[Image]',
            ];
        } else {
            $content = [];
            $content[] = [
                'type' => 'text',
                'text' => !empty($msg['content']) ? $msg['content'] : 'Identify the content of this image',
            ];
            $content[] = [
                'type'      => 'image_url',
                'image_url' => ['url' => $imgUrl],
            ];
            $messages[] = ['role' => $role, 'content' => $content];
        }
    } else {
        $messages[] = [
            'role'    => $role,
            'content' => $msg['content'],
        ];
    }
}

// simulate merge
$messages = \App\Services\AI\PromptBuilder::mergeConsecutiveRoles($messages);

echo json_encode($messages, JSON_PRETTY_PRINT);
