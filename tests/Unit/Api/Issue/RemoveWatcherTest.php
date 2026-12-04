<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Issue;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Issue;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Issue::class)]
final class RemoveWatcherTest extends TestCase
{
    #[DataProvider('getRemoveWatcherData')]
    public function testRemoveWatcherReturnsCorrectResponse(int $issueId, int $watcherUserId, string $expectedPath, int $responseCode, string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'DELETE',
                $expectedPath,
                'application/xml',
                '',
                $responseCode,
                '',
                $response,
            ],
        );

        // Create the object under test
        $api = Issue::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($response, $api->removeWatcher($issueId, $watcherUserId));
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getRemoveWatcherData(): \Iterator
    {
        yield 'test with integers' => [
            25,
            5,
            '/issues/25/watchers/5.xml',
            204,
            '',
        ];
    }

    public function testRemoveWatcherWithIncorrectStatusCodeThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'DELETE',
                '/issues/25/watchers/5.xml',
                'application/xml',
                '',
                500,
                '',
                '',
            ],
        );

        $api = Issue::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->removeWatcher(25, 5);
    }

    #[DataProvider('getInvalidValuesForRemoveWatcherData')]
    public function testRemoveWatcherWithInvalidValueThrowsException(mixed $id, mixed $watcherUserId, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Issue::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type, argument.type (the value is invalid on purpose)
        $api->removeWatcher($id, $watcherUserId);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForRemoveWatcherData(): \Iterator
    {
        yield 'path as id' => ['../users/5', 5, '\'../users/5\' is not a valid ID.'];
        yield 'exponent as id' => ['1e2', 5, '\'1e2\' is not a valid ID.'];
        yield 'zero as id' => [0, 5, '0 is not a valid ID.'];
        yield 'path as watcherUserId' => [5, '../users/5', '\'../users/5\' is not a valid ID.'];
        yield 'exponent as watcherUserId' => [5, '1e2', '\'1e2\' is not a valid ID.'];
        yield 'zero as watcherUserId' => [5, 0, '0 is not a valid ID.'];
    }
}
