<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Issue;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Issue;
use Redmine\Exception\InvalidParameterException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Issue::class)]
final class AddNoteToIssueTest extends TestCase
{
    #[DataProvider('getAddNoteToIssueData')]
    public function testAddNoteToIssueReturnsCorrectResponse(int $id, string $note, bool $isPrivate, string $expectedPath, string $expectedBody, int $responseCode, string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                $expectedPath,
                'application/xml',
                $expectedBody,
                $responseCode,
                '',
                $response,
            ],
        );

        // Create the object under test
        $api = Issue::fromHttpClient($client);

        // Perform the tests
        $this->assertSame('', $api->addNoteToIssue($id, $note, $isPrivate));
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getAddNoteToIssueData(): \Iterator
    {
        yield 'test with public note' => [
            1,
            'public note',
            false,
            '/issues/1.xml',
            '<?xml version="1.0"?><issue><id>1</id><notes>public note</notes></issue>',
            204,
            '',
        ];
        yield 'test with private note' => [
            1,
            'some private comment',
            true,
            '/issues/1.xml',
            '<?xml version="1.0"?><issue><id>1</id><notes>some private comment</notes><private_notes>1</private_notes></issue>',
            204,
            '',
        ];
    }

    #[DataProvider('getInvalidValuesForAddNoteToIssueData')]
    public function testAddNoteToIssueWithInvalidValueThrowsException(mixed $id, mixed $note, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Issue::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type, argument.type (the value is invalid on purpose)
        $api->addNoteToIssue($id, $note);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForAddNoteToIssueData(): \Iterator
    {
        yield 'path' => ['../users/5', 'note', '\'../users/5\' is not a valid ID.'];
        yield 'exponent' => ['1e2', 'note', '\'1e2\' is not a valid ID.'];
        yield 'zero' => [0, 'note', '0 is not a valid ID.'];
    }
}
