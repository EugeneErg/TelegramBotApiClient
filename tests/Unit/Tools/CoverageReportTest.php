<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Tools;

use EugeneErg\TelegramBotApiClient\Tools\Generator\Coverage\CoverageReport;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\ApiSpec;
use PHPUnit\Framework\TestCase;

final class CoverageReportTest extends TestCase
{
    public function testMatchingRegistryIsComplete(): void
    {
        $report = CoverageReport::compare(ApiSpec::fromJson(MiniSpec::json()), [
            'PhotoSize' => ['file_id' => 'mapped', 'width' => 'mapped'],
        ], [
            'sendMessage' => ['chat_id' => 'mapped', 'text' => 'mapped'],
            'getMe' => [],
        ]);

        self::assertTrue($report->isComplete());
        self::assertSame("The coverage registry matches Bot API 1.0.\n", $report->toMarkdown());
    }

    public function testFindsWhatChanged(): void
    {
        $report = CoverageReport::compare(ApiSpec::fromJson(MiniSpec::json()), [
            'PhotoSize' => ['file_id' => 'mapped', 'height' => 'mapped'],
            'Sticker' => ['file_id' => 'mapped'],
        ], [
            'sendMessage' => ['chat_id' => 'mapped'],
            'sendDice' => [],
        ]);

        self::assertFalse($report->isComplete());
        self::assertSame(['getMe'], $report->newMethods);
        self::assertSame(['sendDice'], $report->removedMethods);
        self::assertSame(['Sticker'], $report->removedTypes);
        self::assertSame(['PhotoSize' => ['width'], 'sendMessage' => ['text']], $report->newFields);
        self::assertSame(['PhotoSize' => ['height']], $report->removedFields);

        $markdown = $report->toMarkdown();
        self::assertStringContainsString("### New methods\n\n- `getMe`", $markdown);
        self::assertStringContainsString('- `sendMessage`: `text`', $markdown);
        self::assertStringContainsString("### Removed types\n\n- `Sticker`", $markdown);
    }
}
