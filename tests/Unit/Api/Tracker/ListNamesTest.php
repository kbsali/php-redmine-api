<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Tracker;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Tracker;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Tracker::class)]
final class ListNamesTest extends TestCase
{
    /**
     * @param array<mixed> $expectedResponse
     */
    #[DataProvider('getListNamesData')]
    public function testListNamesReturnsCorrectResponse(string $expectedPath, int $responseCode, string $response, array $expectedResponse): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                $expectedPath,
                'application/json',
                '',
                $responseCode,
                'application/json',
                $response,
            ],
        );

        // Create the object under test
        $api = Tracker::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($expectedResponse, $api->listNames());
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getListNamesData(): \Iterator
    {
        yield 'test without trackers' => [
            '/trackers.json',
            200,
            <<<JSON
                {
                    "trackers": []
                }
                JSON,
            [],
        ];
        yield 'test with multiple trackers' => [
            '/trackers.json',
            200,
            <<<JSON
                {
                    "trackers": [
                        {"id": 7, "name": "Tracker 3"},
                        {"id": 8, "name": "Tracker 2"},
                        {"id": 9, "name": "Tracker 1"}
                    ]
                }
                JSON,
            [
                7 => "Tracker 3",
                8 => "Tracker 2",
                9 => "Tracker 1",
            ],
        ];
    }

    #[DataProvider('getMalformedListNamesData')]
    public function testListNamesWithMalformedResponseThrowsException(string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/trackers.json',
                'application/json',
                '',
                200,
                'application/json',
                $response,
            ],
        );

        $api = Tracker::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('The Redmine server replied with an unexpected response.');

        $api->listNames();
    }

    /**
     * @return \Iterator<string, array{string}>
     */
    public static function getMalformedListNamesData(): \Iterator
    {
        yield 'list is no array' => ['{"trackers": "Tracker 1"}'];
        yield 'entry is no object' => ['{"trackers": [7]}'];
        yield 'entry without id' => ['{"trackers": [{"name": "Tracker 1"}]}'];
        yield 'id is no integer' => ['{"trackers": [{"id": "7", "name": "Tracker 1"}]}'];
        yield 'entry without name' => ['{"trackers": [{"id": 7}]}'];
        yield 'name is no string' => ['{"trackers": [{"id": 7, "name": 1}]}'];
    }

    public function testListNamesCallsHttpClientOnlyOnce(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/trackers.json',
                'application/json',
                '',
                200,
                'application/json',
                <<<JSON
                {
                    "trackers": [
                        {
                            "id": 1,
                            "name": "Tracker 1"
                        }
                    ]
                }
                JSON,
            ],
        );

        // Create the object under test
        $api = Tracker::fromHttpClient($client);

        // Perform the tests
        $firstResult = $api->listNames();
        $secondResult = $api->listNames();
        $thirdResult = $api->listNames();

        $this->assertSame([1 => 'Tracker 1'], $firstResult);
        $this->assertSame([1 => 'Tracker 1'], $secondResult);
        $this->assertSame([1 => 'Tracker 1'], $thirdResult);
    }

    public function testListNamesAfterUnexpectedResponseRequestsDataAgain(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/trackers.json',
                'application/json',
                '',
                200,
                'application/json',
                '',
            ],
            [
                'GET',
                '/trackers.json',
                'application/json',
                '',
                200,
                'application/json',
                '{"trackers":[{"id":1,"name":"Tracker 1"}]}',
            ],
        );

        // Create the object under test
        $api = Tracker::fromHttpClient($client);

        // Perform the tests
        try {
            $api->listNames();
            $this->fail('Expected UnexpectedResponseException was not thrown.');
        } catch (UnexpectedResponseException $e) {
            $errorResponse = $e->getResponse();
            $this->assertInstanceOf(\Redmine\Http\Response::class, $errorResponse);
            $this->assertSame('', $errorResponse->getContent());
        }

        $this->assertSame([1 => 'Tracker 1'], $api->listNames());
    }
}
