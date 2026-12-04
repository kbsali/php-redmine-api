<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Group;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Group;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Group::class)]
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
        $api = Group::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($expectedResponse, $api->listNames());
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getListNamesData(): \Iterator
    {
        yield 'test without groups' => [
            '/groups.json',
            200,
            <<<JSON
                {
                    "groups": []
                }
                JSON,
            [],
        ];
        yield 'test without a list of groups' => [
            '/groups.json',
            200,
            <<<JSON
                {
                    "total_count": 0
                }
                JSON,
            [],
        ];
        yield 'test with multiple groups' => [
            '/groups.json',
            200,
            <<<JSON
                {
                    "groups": [
                        {"id": 7, "name": "Group 3"},
                        {"id": 8, "name": "Group 2"},
                        {"id": 9, "name": "Group 1"}
                    ]
                }
                JSON,
            [
                7 => "Group 3",
                8 => "Group 2",
                9 => "Group 1",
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
                '/groups.json',
                'application/json',
                '',
                200,
                'application/json',
                $response,
            ],
        );

        $api = Group::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('The Redmine server replied with an unexpected response.');

        $api->listNames();
    }

    /**
     * @return \Iterator<string, array{string}>
     */
    public static function getMalformedListNamesData(): \Iterator
    {
        yield 'list is no array' => ['{"groups": "Group 1"}'];
        yield 'entry is no object' => ['{"groups": [7]}'];
        yield 'entry without id' => ['{"groups": [{"name": "Group 1"}]}'];
        yield 'id is no integer' => ['{"groups": [{"id": "7", "name": "Group 1"}]}'];
        yield 'entry without name' => ['{"groups": [{"id": 7}]}'];
        yield 'name is no string' => ['{"groups": [{"id": 7, "name": 1}]}'];
    }

    public function testListNamesCallsHttpClientOnlyOnce(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/groups.json',
                'application/json',
                '',
                200,
                'application/json',
                <<<JSON
                {
                    "groups": [
                        {
                            "id": 1,
                            "name": "Group 1"
                        }
                    ]
                }
                JSON,
            ],
        );

        // Create the object under test
        $api = Group::fromHttpClient($client);

        // Perform the tests
        $firstResult = $api->listNames();
        $secondResult = $api->listNames();
        $thirdResult = $api->listNames();

        $this->assertSame([1 => 'Group 1'], $firstResult);
        $this->assertSame([1 => 'Group 1'], $secondResult);
        $this->assertSame([1 => 'Group 1'], $thirdResult);
    }

    public function testListNamesAfterUnexpectedResponseRequestsDataAgain(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/groups.json',
                'application/json',
                '',
                200,
                'application/json',
                '',
            ],
            [
                'GET',
                '/groups.json',
                'application/json',
                '',
                200,
                'application/json',
                '{"groups":[{"id":1,"name":"Group 1"}]}',
            ],
        );

        // Create the object under test
        $api = Group::fromHttpClient($client);

        // Perform the tests
        try {
            $api->listNames();
            $this->fail('Expected UnexpectedResponseException was not thrown.');
        } catch (UnexpectedResponseException $e) {
            $errorResponse = $e->getResponse();
            $this->assertInstanceOf(\Redmine\Http\Response::class, $errorResponse);
            $this->assertSame('', $errorResponse->getContent());
        }

        $this->assertSame([1 => 'Group 1'], $api->listNames());
    }
}
