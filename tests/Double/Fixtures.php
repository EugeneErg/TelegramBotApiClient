<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

/**
 * Raw Bot API objects as Telegram sends them.
 */
final class Fixtures
{
    public const TOKEN = '123456:AAHdqTcvCH1vGWJxfSeofSAs0K5PALDsaw';

    /**
     * @return array<string, mixed>
     */
    public static function user(int $id = 42): array
    {
        return ['id' => $id, 'is_bot' => false, 'first_name' => 'Ivan', 'username' => 'ivan', 'language_code' => 'ru'];
    }

    /**
     * Result of getMe.
     *
     * @return array<string, mixed>
     */
    public static function botInfo(int $id = 123456): array
    {
        return [
            'id' => $id, 'is_bot' => true, 'first_name' => 'Test Bot', 'username' => 'test_bot',
            'can_join_groups' => true, 'can_read_all_group_messages' => false, 'supports_guest_queries' => false,
            'supports_inline_queries' => false, 'needs_inline_query_location' => false, 'can_connect_to_business' => false,
            'has_main_web_app' => false, 'has_topics_enabled' => false, 'allows_users_to_create_topics' => false,
            'has_topic_sidebar' => false, 'can_manage_bots' => false, 'supports_join_request_queries' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function chat(int $id = 42): array
    {
        return ['id' => $id, 'type' => 'private', 'first_name' => 'Ivan'];
    }

    /**
     * @return array<string, mixed>
     */
    public static function supergroup(int $id = -1001234567890): array
    {
        return ['id' => $id, 'type' => 'supergroup', 'title' => 'Team', 'username' => 'team_chat', 'is_forum' => true];
    }

    /**
     * @return array<string, mixed>
     */
    public static function photoSize(string $id, int $width): array
    {
        return ['file_id' => $id, 'file_unique_id' => 'u' . $id, 'width' => $width, 'height' => $width, 'file_size' => $width * 10];
    }

    /**
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    public static function message(int $id = 1, array $extra = []): array
    {
        return $extra + ['message_id' => $id, 'date' => 1_700_000_000, 'chat' => self::chat(), 'from' => self::user()];
    }

    /**
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    public static function update(int $id, array $extra = []): array
    {
        return ['update_id' => $id] + ($extra === [] ? ['message' => self::message($id, ['text' => 'hi'])] : $extra);
    }
}
