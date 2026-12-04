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
final class AttachManyTest extends TestCase
{
    /**
     * @param array<mixed> $parameters
     */
    #[DataProvider('getAttachManyData')]
    public function testAttachManyReturnsCorrectResponse(int $issueId, array $parameters, string $expectedPath, string $expectedBody, int $responseCode, string $response): void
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

        // AttachMany the object under test
        $api = Issue::fromHttpClient($client);

        // Perform the tests
        $this->assertSame('', $api->attachMany($issueId, $parameters));
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getAttachManyData(): \Iterator
    {
        yield 'test without parameters' => [
            5,
            [],
            '/issues/5.json',
            <<<JSON
                {
                    "issue": {
                        "id": 5,
                        "uploads": []
                    }
                }
                JSON,
            204,
            '',
        ];
        yield 'test with many attachments' => [
            5,
            [
                [
                    'token' => '1.sample-test-token',
                    'filename' => 'test-1.txt',
                ],
                [
                    'token' => '2.sample-test-token',
                    'filename' => 'test-2.txt',
                ],
            ],
            '/issues/5.json',
            <<<JSON
                {
                    "issue": {
                        "id": 5,
                        "uploads": [
                            {
                                "filename": "test-1.txt",
                                "token": "1.sample-test-token"
                            },
                            {
                                "filename": "test-2.txt",
                                "token": "2.sample-test-token"
                            }
                        ]
                    }
                }
                JSON,
            204,
            '',
        ];
    }

    public function testAttachManyWithIncorrectStatusCodeThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                '/issues/5.json',
                'application/json',
                '{"issue":{"id":5,"uploads":[]}}',
                500,
                '',
                '',
            ],
        );

        $api = Issue::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->attachMany(5, []);
    }

    #[DataProvider('getInvalidValuesForAttachManyData')]
    public function testAttachManyWithInvalidValueThrowsException(mixed $id, mixed $attachments, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Issue::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type, argument.type (the value is invalid on purpose)
        $api->attachMany($id, $attachments);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForAttachManyData(): \Iterator
    {
        yield 'path' => ['../users/5', [['token' => 'abc']], '\'../users/5\' is not a valid ID.'];
        yield 'exponent' => ['1e2', [['token' => 'abc']], '\'1e2\' is not a valid ID.'];
        yield 'zero' => [0, [['token' => 'abc']], '0 is not a valid ID.'];
    }
}
