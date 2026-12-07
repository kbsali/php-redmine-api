<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Journal;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Journal;
use Redmine\Api\Param;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\MissingParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Journal::class)]
final class UpdateTest extends TestCase
{
    /**
     * @param int|decimal-int-string $id
     * @param array<mixed>           $params
     */
    #[DataProvider('getUpdateData')]
    public function testUpdateReturnsTrue(int|string $id, array $params, string $expectedPath, string $expectedBody): void
    {
        $client = AssertingHttpClient::create(
            $this,
            ['PUT', $expectedPath, 'application/json', $expectedBody, 204, '', ''],
        );

        $api = Journal::fromHttpClient($client);

        $this->assertTrue($api->update($id, $params));
    }

    /**
     * @return \Iterator<string, array{int|decimal-int-string, array<mixed>, string, string}>
     */
    public static function getUpdateData(): \Iterator
    {
        yield 'notes' => [5, ['notes' => 'New notes'], '/journals/5.json', '{"journal":{"notes":"New notes"}}'];
        yield 'ID as string' => ['5', ['notes' => 'New notes'], '/journals/5.json', '{"journal":{"notes":"New notes"}}'];
        yield 'private notes' => [5, ['private_notes' => true], '/journals/5.json', '{"journal":{"private_notes":true}}'];
        yield 'public notes' => [5, ['private_notes' => false], '/journals/5.json', '{"journal":{"private_notes":false}}'];
        yield 'notes and private notes' => [5, ['notes' => 'New notes', 'private_notes' => true], '/journals/5.json', '{"journal":{"notes":"New notes","private_notes":true}}'];
        yield 'notes are cleared' => [5, ['notes' => Param::Clear], '/journals/5.json', '{"journal":{"notes":""}}'];
        yield 'null is skipped' => [5, ['notes' => 'New notes', 'private_notes' => null], '/journals/5.json', '{"journal":{"notes":"New notes"}}'];
    }

    /**
     * @param array<mixed> $params
     */
    #[DataProvider('getMissingParamsData')]
    public function testUpdateWithoutNotesAndPrivateNotesThrowsException(array $params): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Journal::fromHttpClient($client);

        $this->expectException(MissingParameterException::class);
        $this->expectExceptionMessage('At least one of these parameters is mandatory: `notes`, `private_notes`');

        $api->update(5, $params);
    }

    /**
     * @return \Iterator<string, array{array<mixed>}>
     */
    public static function getMissingParamsData(): \Iterator
    {
        yield 'no params' => [[]];
        yield 'null' => [['notes' => null, 'private_notes' => null]];
    }

    /**
     * @param array<mixed> $params
     */
    #[DataProvider('getInvalidParamsData')]
    public function testUpdateWithInvalidParamsThrowsException(array $params, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Journal::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        $api->update(5, $params);
    }

    /**
     * @return \Iterator<string, array{array<mixed>, string}>
     */
    public static function getInvalidParamsData(): \Iterator
    {
        yield 'notes is an integer' => [['notes' => 5], 'The parameter "notes" must be a string, int given.'];
        yield 'notes is a boolean' => [['notes' => true], 'The parameter "notes" must be a string, bool given.'];
        yield 'notes is an array' => [['notes' => ['a']], 'The parameter "notes" must be a string, array given.'];
        yield 'private notes is a string' => [['private_notes' => 'true'], 'The parameter "private_notes" must be a boolean, string given.'];
        yield 'private notes is an integer' => [['private_notes' => 1], 'The parameter "private_notes" must be a boolean, int given.'];
        yield 'private notes is cleared' => [['private_notes' => Param::Clear], 'The parameter "private_notes" must be a boolean, Redmine\Api\Param given.'];
        yield 'notes are valid, private notes is not' => [['notes' => 'ok', 'private_notes' => 'yes'], 'The parameter "private_notes" must be a boolean, string given.'];
    }

    public function testUpdateWithEmptyNotesThrowsException(): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Journal::fromHttpClient($client);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The parameter "notes" must not be an empty string.');

        $api->update(5, ['notes' => '']);
    }

    #[DataProvider('getInvalidIdData')]
    public function testUpdateWithInvalidIdThrowsException(mixed $id, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Journal::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type (the value is invalid on purpose)
        $api->update($id, ['notes' => 'New notes']);
    }

    /**
     * @return \Iterator<string, array{mixed, string}>
     */
    public static function getInvalidIdData(): \Iterator
    {
        yield 'zero' => [0, '0 is not a valid ID.'];
        yield 'null' => [null, 'null is not a valid ID.'];
        yield 'text' => ['5-foo', '\'5-foo\' is not a valid ID.'];
        yield 'path' => ['../5', '\'../5\' is not a valid ID.'];
    }

    public function testUpdateChecksTheIdBeforeTheParams(): void
    {
        $api = Journal::fromHttpClient($this->createStub(HttpClient::class));

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('is not a valid ID.');

        $api->update(0, []);
    }

    #[DataProvider('getUnexpectedStatusCodeData')]
    public function testUpdateWithUnexpectedStatusCodeThrowsException(int $statusCode): void
    {
        $client = AssertingHttpClient::create(
            $this,
            ['PUT', '/journals/5.json', 'application/json', '{"journal":{"notes":"New notes"}}', $statusCode, 'application/json', ''],
        );

        $api = Journal::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('The Redmine server replied with an unexpected response.');

        $api->update(5, ['notes' => 'New notes']);
    }

    /**
     * @return \Iterator<string, array{int}>
     */
    public static function getUnexpectedStatusCodeData(): \Iterator
    {
        yield 'not found' => [404];
        yield 'forbidden' => [403];
        yield 'validation error' => [422];
        yield 'ok' => [200];
    }
}
