<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Role;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Role;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Role::class)]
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
        $api = Role::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($expectedResponse, $api->listNames());
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getListNamesData(): \Iterator
    {
        yield 'test without roles' => [
            '/roles.json',
            200,
            <<<JSON
                {
                    "roles": []
                }
                JSON,
            [],
        ];
        yield 'test with multiple roles' => [
            '/roles.json',
            200,
            <<<JSON
                {
                    "roles": [
                        {"id": 7, "name": "Role 3"},
                        {"id": 8, "name": "Role 2"},
                        {"id": 9, "name": "Role 1"}
                    ]
                }
                JSON,
            [
                7 => "Role 3",
                8 => "Role 2",
                9 => "Role 1",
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
                '/roles.json',
                'application/json',
                '',
                200,
                'application/json',
                $response,
            ],
        );

        $api = Role::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('The Redmine server replied with an unexpected response.');

        $api->listNames();
    }

    /**
     * @return \Iterator<string, array{string}>
     */
    public static function getMalformedListNamesData(): \Iterator
    {
        yield 'list is no array' => ['{"roles": "Role 1"}'];
        yield 'entry is no object' => ['{"roles": [7]}'];
        yield 'entry without id' => ['{"roles": [{"name": "Role 1"}]}'];
        yield 'id is no integer' => ['{"roles": [{"id": "7", "name": "Role 1"}]}'];
        yield 'entry without name' => ['{"roles": [{"id": 7}]}'];
        yield 'name is no string' => ['{"roles": [{"id": 7, "name": 1}]}'];
    }

    public function testListNamesCallsHttpClientOnlyOnce(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/roles.json',
                'application/json',
                '',
                200,
                'application/json',
                <<<JSON
                {
                    "roles": [
                        {
                            "id": 1,
                            "name": "Role 1"
                        }
                    ]
                }
                JSON,
            ],
        );

        // Create the object under test
        $api = Role::fromHttpClient($client);

        // Perform the tests
        $firstResult = $api->listNames();
        $secondResult = $api->listNames();
        $thirdResult = $api->listNames();

        $this->assertSame([1 => 'Role 1'], $firstResult);
        $this->assertSame([1 => 'Role 1'], $secondResult);
        $this->assertSame([1 => 'Role 1'], $thirdResult);
    }

    public function testListNamesAfterUnexpectedResponseRequestsDataAgain(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/roles.json',
                'application/json',
                '',
                200,
                'application/json',
                '',
            ],
            [
                'GET',
                '/roles.json',
                'application/json',
                '',
                200,
                'application/json',
                '{"roles":[{"id":1,"name":"Role 1"}]}',
            ],
        );

        // Create the object under test
        $api = Role::fromHttpClient($client);

        // Perform the tests
        try {
            $api->listNames();
            $this->fail('Expected UnexpectedResponseException was not thrown.');
        } catch (UnexpectedResponseException $e) {
            $errorResponse = $e->getResponse();
            $this->assertInstanceOf(\Redmine\Http\Response::class, $errorResponse);
            $this->assertSame('', $errorResponse->getContent());
        }

        $this->assertSame([1 => 'Role 1'], $api->listNames());
    }
}
