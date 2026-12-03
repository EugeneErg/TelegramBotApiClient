<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequestDecision;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\JoinRequestQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Update\JoinRequestReceived;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class JoinRequestQueriesTest extends TestCase
{
    public function testAssignedRequestIsDecidedOrShownAMiniApp(): void
    {
        $event = $this->request(['query_id' => 'jq1']);
        self::assertSame('jq1', $event->request->query?->value);

        $client = new FakeRawClient(static fn(): bool => true);
        $bot = Gateways::bot($client);
        $bot->showJoinRequestWebApp($event->request, 'https://example.com/check');
        $bot->decideJoinRequest($event->request, JoinRequestDecision::Approve);
        $bot->decideJoinRequest(new JoinRequestQueryId('jq2'), JoinRequestDecision::Queue);

        self::assertEquals([
            new M\SendChatJoinRequestWebApp('jq1', 'https://example.com/check'),
            new M\AnswerChatJoinRequestQuery('jq1', 'approve'),
            new M\AnswerChatJoinRequestQuery('jq2', 'queue'),
        ], $client->calls);
    }

    public function testMistakesAreRejected(): void
    {
        $bot = Gateways::bot(new FakeRawClient(static fn(): bool => true));

        try {
            $bot->decideJoinRequest($this->request()->request, JoinRequestDecision::Decline);
            self::fail('A request not assigned to the bot was accepted.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('approveJoinRequest', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $bot->showJoinRequestWebApp(new JoinRequestQueryId('jq'), 'http://example.com');
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function request(array $extra = []): JoinRequestReceived
    {
        $event = Mappers::updates()->update(Wire::hydrate(Fixtures::update(1, ['chat_join_request' => [
            'chat' => Fixtures::supergroup(),
            'from' => Fixtures::user(7),
            'user_chat_id' => 7,
            'date' => 1_700_000_000,
        ] + $extra]), W\Update::class))->event;
        self::assertInstanceOf(JoinRequestReceived::class, $event);

        return $event;
    }
}
