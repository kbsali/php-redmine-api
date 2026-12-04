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
final class AttachTest extends TestCase
{
    /**
     * @param array<mixed> $parameters
     */
    #[DataProvider('getAttachData')]
    public function testAttachReturnsCorrectResponse(int $issueId, array $parameters, string $expectedPath, string $expectedBody, int $responseCode, string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                $expectedPath,
                'application/json',
                $expectedBody,
                $responseCode,
                '',
                $response,
            ],
        );

        // Attach the object under test
        $api = Issue::fromHttpClient($client);

        // Perform the tests
        $this->assertSame('', $api->attach($issueId, $parameters));
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getAttachData(): \Iterator
    {
        yield 'test without parameters' => [
            5,
            [],
            '/issues/5.json',
            <<<JSON
                {
                    "issue": {
                        "id": 5,
                        "uploads": [
                            []
                        ]
                    }
                }
                JSON,
            204,
            '',
        ];
        yield 'test with attachment' => [
            5,
            [
                'token' => 'sample-test-token',
                'filename' => 'test.txt',
            ],
            '/issues/5.json',
            <<<JSON
                {
                    "issue": {
                        "id": 5,
                        "uploads": [
                            {
                                "filename": "test.txt",
                                "token": "sample-test-token"
                            }
                        ]
                    }
                }
                JSON,
            204,
            '',
        ];
    }

    #[DataProvider('getInvalidValuesForAttachData')]
    public function testAttachWithInvalidValueThrowsException(mixed $id, mixed $attachment, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Issue::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type, argument.type (the value is invalid on purpose)
        $api->attach($id, $attachment);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForAttachData(): \Iterator
    {
        yield 'path' => ['../users/5', ['token' => 'abc'], '\'../users/5\' is not a valid ID.'];
        yield 'exponent' => ['1e2', ['token' => 'abc'], '\'1e2\' is not a valid ID.'];
        yield 'zero' => [0, ['token' => 'abc'], '0 is not a valid ID.'];
    }
}
