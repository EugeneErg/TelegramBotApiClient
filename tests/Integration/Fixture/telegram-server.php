<?php

declare(strict_types=1);

/*
 * Minimal fake Bot API server for integration tests: php -S 127.0.0.1:<port> telegram-server.php
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? $path : '/';

$respond = static function (array $envelope, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($envelope, JSON_THROW_ON_ERROR);
};

$message = static fn(array $extra): array => $extra + [
    'message_id' => 1,
    'date' => 1_700_000_000,
    'chat' => ['id' => 42, 'type' => 'private'],
];

if (preg_match('~^/file/bot[^/]+/(.+)$~', $path, $matches) === 1) {
    if ($matches[1] === 'docs/a.txt') {
        echo 'file contents';
    } else {
        http_response_code(404);
    }

    return;
}

if (preg_match('~^/bot[^/]+/(?:test/)?(\w+)$~', $path, $matches) !== 1) {
    $respond(['ok' => false, 'error_code' => 404, 'description' => 'Not Found'], 404);

    return;
}

$body = file_get_contents('php://input');
$json = str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') && is_string($body)
    ? json_decode($body, true, 512, JSON_THROW_ON_ERROR)
    : [];

switch ($matches[1]) {
    case 'sendMessage':
        $respond(['ok' => true, 'result' => $message(['text' => $json['text'] ?? null, 'chat' => ['id' => $json['chat_id'] ?? 0, 'type' => 'private']])]);
        break;

    case 'sendPhoto':
        $file = $_FILES['photo'] ?? null;
        $respond(['ok' => true, 'result' => $message([
            'photo' => [['file_id' => 'p', 'file_unique_id' => 'up', 'width' => 10, 'height' => 10]],
            'caption' => sprintf('%s:%d:%s:%s', $file['name'] ?? '-', $file['size'] ?? 0, $_POST['caption'] ?? '', $_POST['has_spoiler'] ?? ''),
        ])]);
        break;

    case 'sendMediaGroup':
        $media = json_decode($_POST['media'] ?? '[]', true, 512, JSON_THROW_ON_ERROR);
        $result = [];

        foreach ($media as $index => $item) {
            $name = str_starts_with($item['media'], 'attach://') ? substr($item['media'], 9) : null;
            $result[] = $message(['message_id' => $index + 1, 'photo' => [['file_id' => 'p', 'file_unique_id' => 'up', 'width' => 10, 'height' => 10]], 'caption' => $name === null ? $item['media'] : ($_FILES[$name]['name'] ?? 'missing')]);
        }

        $respond(['ok' => true, 'result' => $result]);
        break;

    case 'getFile':
        $respond(['ok' => true, 'result' => ['file_id' => $json['file_id'] ?? '', 'file_unique_id' => 'u', 'file_path' => 'docs/a.txt']]);
        break;

    case 'getUpdates':
        usleep(200_000);
        $respond(['ok' => true, 'result' => [['update_id' => 7, 'message' => $message(['text' => 'polled'])]]]);
        break;

    case 'getMe':
        $respond(['ok' => true, 'result' => [
            'id' => 123456, 'is_bot' => true, 'first_name' => 'Test Bot', 'username' => 'test_bot',
            'can_join_groups' => true, 'can_read_all_group_messages' => false, 'supports_guest_queries' => false,
            'supports_inline_queries' => false, 'needs_inline_query_location' => false, 'can_connect_to_business' => false,
            'has_main_web_app' => false, 'has_topics_enabled' => false, 'allows_users_to_create_topics' => false,
            'has_topic_sidebar' => false, 'can_manage_bots' => false, 'supports_join_request_queries' => false,
        ]]);
        break;

    case 'getChat':
    case 'sendDice':
        $respond(['ok' => false, 'error_code' => 429, 'description' => 'Too Many Requests: retry after 3', 'parameters' => ['retry_after' => 3]], 429);
        break;

    case 'close':
        sleep(3);
        $respond(['ok' => true, 'result' => true]);
        break;

    default:
        $respond(['ok' => false, 'error_code' => 404, 'description' => 'Not Found: method not found'], 404);
}
