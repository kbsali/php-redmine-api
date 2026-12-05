<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\IssueStatus;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\IssueStatus;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(IssueStatus::class)]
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
        $api = IssueStatus::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($expectedResponse, $api->listNames());
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getListNamesData(): \Iterator
    {
        yield 'test without issue statuses' => [
            '/issue_statuses.json',
            200,
            <<<JSON
                {
                    "issue_statuses": []
                }
                JSON,
            [],
        ];
        yield 'test with multiple issue statuses' => [
            '/issue_statuses.json',
            200,
            <<<JSON
                {
                    "issue_statuses": [
                        {"id": 7, "name": "IssueStatus C"},
                        {"id": 8, "name": "IssueStatus B"},
                        {"id": 9, "name": "IssueStatus A"}
                    ]
                }
                JSON,
            [
                7 => "IssueStatus C",
                8 => "IssueStatus B",
                9 => "IssueStatus A",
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
                '/issue_statuses.json',
                'application/json',
                '',
                200,
                'application/json',
                $response,
            ],
        );

        $api = IssueStatus::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('The Redmine server replied with an unexpected response.');

        $api->listNames();
    }

    /**
     * @return \Iterator<string, array{string}>
     */
    public static function getMalformedListNamesData(): \Iterator
    {
        yield 'list is no array' => ['{"issue_statuses": "Status 1"}'];
        yield 'entry is no object' => ['{"issue_statuses": [7]}'];
        yield 'entry without id' => ['{"issue_statuses": [{"name": "Status 1"}]}'];
        yield 'id is no integer' => ['{"issue_statuses": [{"id": "7", "name": "Status 1"}]}'];
        yield 'entry without name' => ['{"issue_statuses": [{"id": 7}]}'];
        yield 'name is no string' => ['{"issue_statuses": [{"id": 7, "name": 1}]}'];
    }

    public function testListNamesCallsHttpClientOnlyOnce(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/issue_statuses.json',
                'application/json',
                '',
                200,
                'application/json',
                <<<JSON
                {
                    "issue_statuses": [
                        {
                            "id": 1,
                            "name": "IssueStatus 1"
                        }
                    ]
                }
                JSON,
            ],
        );

        // Create the object under test
        $api = IssueStatus::fromHttpClient($client);

        // Perform the tests
        $firstResult = $api->listNames();
        $secondResult = $api->listNames();
        $thirdResult = $api->listNames();

        $this->assertSame([1 => 'IssueStatus 1'], $firstResult);
        $this->assertSame([1 => 'IssueStatus 1'], $secondResult);
        $this->assertSame([1 => 'IssueStatus 1'], $thirdResult);
    }

    public function testListNamesAfterUnexpectedResponseRequestsDataAgain(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/issue_statuses.json',
                'application/json',
                '',
                200,
                'application/json',
                '',
            ],
            [
                'GET',
                '/issue_statuses.json',
                'application/json',
                '',
                200,
                'application/json',
                '{"issue_statuses":[{"id":1,"name":"Status 1"}]}',
            ],
        );

        // Create the object under test
        $api = IssueStatus::fromHttpClient($client);

        // Perform the tests
        try {
            $api->listNames();
            $this->fail('Expected UnexpectedResponseException was not thrown.');
        } catch (UnexpectedResponseException $e) {
            $errorResponse = $e->getResponse();
            $this->assertInstanceOf(\Redmine\Http\Response::class, $errorResponse);
            $this->assertSame('', $errorResponse->getContent());
        }

        $this->assertSame([1 => 'Status 1'], $api->listNames());
    }
}
