<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\User;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\User;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(User::class)]
final class ListLoginsTest extends TestCase
{
    /**
     * @param array<mixed> $expectedResponse
     */
    #[DataProvider('getListLoginsData')]
    public function testListLoginsReturnsCorrectResponse(string $expectedPath, int $responseCode, string $response, array $expectedResponse): void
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
        $api = User::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($expectedResponse, $api->listLogins());
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getListLoginsData(): \Iterator
    {
        yield 'test without users' => [
            '/users.json?limit=100&offset=0',
            200,
            <<<JSON
                {
                    "users": []
                }
                JSON,
            [],
        ];
        yield 'test with multiple users' => [
            '/users.json?limit=100&offset=0',
            200,
            <<<JSON
                {
                    "users": [
                        {"id": 7, "login": "username_C"},
                        {"id": 8, "login": "username_B"},
                        {"id": 9, "login": "username_A"}
                    ]
                }
                JSON,
            [
                7 => "username_C",
                8 => "username_B",
                9 => "username_A",
            ],
        ];
    }

    #[DataProvider('getMalformedListData')]
    public function testListLoginsWithMalformedListThrowsException(string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/users.json?limit=100&offset=0',
                'application/json',
                '',
                200,
                'application/json',
                $response,
            ],
        );

        // Create the object under test
        $api = User::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);

        $api->listLogins();
    }

    /**
     * @return \Iterator<string, array{string}>
     */
    public static function getMalformedListData(): \Iterator
    {
        yield 'users is no list' => ['{"users": "text"}'];
        yield 'user is no array' => ['{"users": [5]}'];
        yield 'user without id' => ['{"users": [{"login": "username"}]}'];
        yield 'user without login' => ['{"users": [{"id": 5}]}'];
        yield 'id as string' => ['{"users": [{"id": "5", "login": "username"}]}'];
        yield 'login as integer' => ['{"users": [{"id": 5, "login": 7}]}'];
    }

    public function testListLoginsWithoutUsersReturnsEmptyArray(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/users.json?limit=100&offset=0',
                'application/json',
                '',
                200,
                'application/json',
                '{"total_count": 0}',
            ],
        );

        // Create the object under test
        $api = User::fromHttpClient($client);

        $this->assertSame([], $api->listLogins());
    }

    public function testListLoginsWithALotOfUsersHandlesPagination(): void
    {
        $assertData = [];
        $usersRequest1 = [];
        $usersRequest2 = [];
        $usersRequest3 = [];

        for ($i = 1; $i <= 100; $i++) {
            $login = 'user_' . $i;

            $assertData[$i] = $login;
            $usersRequest1[] = ['id' => $i, 'login' => $login];
        }

        for ($i = 101; $i <= 200; $i++) {
            $login = 'user_' . $i;

            $assertData[$i] = $login;
            $usersRequest2[] = ['id' => $i, 'login' => $login];
        }

        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/users.json?limit=100&offset=0',
                'application/json',
                '',
                200,
                'application/json',
                json_encode(['users' => $usersRequest1], JSON_THROW_ON_ERROR),
            ],
            [
                'GET',
                '/users.json?limit=100&offset=100',
                'application/json',
                '',
                200,
                'application/json',
                json_encode(['users' => $usersRequest2], JSON_THROW_ON_ERROR),
            ],
            [
                'GET',
                '/users.json?limit=100&offset=200',
                'application/json',
                '',
                200,
                'application/json',
                json_encode(['users' => $usersRequest3], JSON_THROW_ON_ERROR),
            ],
        );

        // Create the object under test
        $api = User::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($assertData, $api->listLogins());
    }

    public function testListLoginsCallsHttpClientOnlyOnce(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/users.json?limit=100&offset=0',
                'application/json',
                '',
                200,
                'application/json',
                <<<JSON
                {
                    "users": [
                        {
                            "id": 1,
                            "login": "username"
                        }
                    ]
                }
                JSON,
            ],
        );

        // Create the object under test
        $api = User::fromHttpClient($client);

        // Perform the tests
        $firstResult = $api->listLogins();
        $secondResult = $api->listLogins();
        $thirdResult = $api->listLogins();

        $this->assertSame([1 => 'username'], $firstResult);
        $this->assertSame([1 => 'username'], $secondResult);
        $this->assertSame([1 => 'username'], $thirdResult);
    }

    public function testListLoginsAfterUnexpectedResponseOnSecondPageRequestsAllPagesAgain(): void
    {
        $assertData = [];
        $request1 = [];

        for ($i = 1; $i <= 100; $i++) {
            $assertData[$i] = 'user ' . $i;
            $request1[] = ['id' => $i, 'login' => 'user ' . $i];
        }

        $assertData[101] = 'user 101';

        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/users.json?limit=100&offset=0',
                'application/json',
                '',
                200,
                'application/json',
                json_encode(['users' => $request1], JSON_THROW_ON_ERROR),
            ],
            [
                'GET',
                '/users.json?limit=100&offset=100',
                'application/json',
                '',
                200,
                'application/json',
                '',
            ],
            [
                'GET',
                '/users.json?limit=100&offset=0',
                'application/json',
                '',
                200,
                'application/json',
                json_encode(['users' => $request1], JSON_THROW_ON_ERROR),
            ],
            [
                'GET',
                '/users.json?limit=100&offset=100',
                'application/json',
                '',
                200,
                'application/json',
                '{"users":[{"id":101,"login":"user 101"}]}',
            ],
        );

        // Create the object under test
        $api = User::fromHttpClient($client);

        // Perform the tests
        try {
            $api->listLogins();
            $this->fail('Expected UnexpectedResponseException was not thrown.');
        } catch (UnexpectedResponseException $e) {
            $errorResponse = $e->getResponse();
            $this->assertInstanceOf(\Redmine\Http\Response::class, $errorResponse);
            $this->assertSame('', $errorResponse->getContent());
        }

        $this->assertSame($assertData, $api->listLogins());
    }
}
