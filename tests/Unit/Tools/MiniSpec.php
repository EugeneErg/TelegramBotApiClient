<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Tools;

final class MiniSpec
{
    public static function json(): string
    {
        $field = static fn(string $name, array $types, bool $required, string $description = ''): array => [
            'name' => $name, 'types' => $types, 'required' => $required, 'description' => $description,
        ];

        return json_encode([
            'version' => 'Bot API 1.0',
            'release_date' => 'January 1, 2030',
            'changelog' => '',
            'types' => [
                'Update' => ['name' => 'Update', 'href' => 'https://core.telegram.org/bots/api#update', 'description' => ['An update.'], 'fields' => [
                    $field('update_id', ['Integer'], true),
                    $field('message', ['Message'], false, 'Optional. New message'),
                ]],
                'Message' => ['name' => 'Message', 'href' => 'h', 'description' => ['A message.'], 'fields' => [
                    $field('message_id', ['Integer'], true, 'Identifier'),
                    $field('origin', ['Origin'], false, 'Optional. Origin'),
                    $field('text', ['Text'], false, 'Optional. */ Text @username'),
                    $field('photo', ['Array of Array of PhotoSize'], false),
                ]],
                'PhotoSize' => ['name' => 'PhotoSize', 'href' => 'h', 'description' => [], 'fields' => [
                    $field('file_id', ['String'], true),
                    $field('width', ['Float'], true),
                ]],
                'Origin' => ['name' => 'Origin', 'href' => 'h', 'description' => ['Origin.'], 'subtypes' => ['OriginUser', 'OriginChat']],
                'OriginUser' => ['name' => 'OriginUser', 'href' => 'h', 'description' => [], 'fields' => [
                    $field('type', ['String'], true, 'Type of the origin, always “user”'),
                    $field('date', ['Integer'], true),
                ]],
                'OriginChat' => ['name' => 'OriginChat', 'href' => 'h', 'description' => [], 'fields' => [
                    $field('type', ['String'], true, 'Type of the origin, must be chat'),
                    $field('is_public', ['True'], false),
                ]],
                'Text' => ['name' => 'Text', 'href' => 'h', 'description' => [], 'subtypes' => ['String', 'Array of Text', 'TextBold']],
                'TextBold' => ['name' => 'TextBold', 'href' => 'h', 'description' => [], 'fields' => [
                    $field('type', ['String'], true, 'Type, always “bold”'),
                    $field('text', ['Text'], true),
                ]],
                'InputMediaPhoto' => ['name' => 'InputMediaPhoto', 'href' => 'h', 'description' => [], 'fields' => [
                    $field('media', ['String'], true, 'File to send or "attach://<file_attach_name>"'),
                ]],
                'InputFile' => ['name' => 'InputFile', 'href' => 'h', 'description' => []],
            ],
            'methods' => [
                'sendMessage' => ['name' => 'sendMessage', 'href' => 'h', 'description' => ['Sends.'], 'returns' => ['Message', 'Boolean'], 'fields' => [
                    $field('chat_id', ['Integer', 'String'], false, 'Chat'),
                    $field('text', ['String'], true, 'Text'),
                ]],
                'getMe' => ['name' => 'getMe', 'href' => 'h', 'description' => [], 'returns' => ['Array of Update']],
            ],
        ], JSON_THROW_ON_ERROR);
    }
}
