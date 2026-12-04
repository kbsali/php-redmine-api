<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Membership;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Membership;
use Redmine\Exception\InvalidParameterException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Membership::class)]
final class RemoveMemberTest extends TestCase
{
    /**
     * @param array<mixed> $parameters
     */
    #[DataProvider('getRemoveMemberData')]
    public function testRemoveMemberReturnsCorrectResponse(int $projectIdentifier, int $userId, array $parameters, string $expectedPath, int $responseCode, string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/projects/' . $projectIdentifier . '/memberships.json' . (($parameters !== []) ? '?' . http_build_query($parameters) : ''),
                'application/json',
                '',
                200,
                'application/json',
                '{"memberships":[{"id":2,"user":{"id":' . $userId . '}}]}',
            ],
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
        $api = Membership::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($response, $api->removeMember($projectIdentifier, $userId, $parameters));
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getRemoveMemberData(): \Iterator
    {
        yield 'test without params' => [
            1,
            5,
            [],
            '/memberships/2.xml',
            204,
            '',
        ];
        yield 'test with params' => [
            1,
            5,
            ['limit' => 100, 'offset' => 0],
            '/memberships/2.xml',
            204,
            '',
        ];
    }

    public function testRemoveMemberReturnsFalseIfUserIsNotMemberOfProject(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/projects/1/memberships.json',
                'application/json',
                '',
                200,
                'application/json',
                '{"memberships":[{"id":5,"user":{"id":404}}]}',
            ],
        );

        // Create the object under test
        $api = Membership::fromHttpClient($client);

        // Perform the tests
        $this->assertFalse($api->removeMember(1, 2));
    }

    #[DataProvider('getMalformedMemberships')]
    public function testRemoveMemberSkipsMalformedMemberships(string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/projects/1/memberships.json',
                'application/json',
                '',
                200,
                'application/json',
                $response,
            ],
        );

        $api = Membership::fromHttpClient($client);

        $this->assertFalse($api->removeMember(1, 2));
    }

    /**
     * @return \Iterator<string, array{string}>
     */
    public static function getMalformedMemberships(): \Iterator
    {
        yield 'membership is no object' => ['{"memberships":[5]}'];
        yield 'id is no integer' => ['{"memberships":[{"id":"5","user":{"id":2}}]}'];
        yield 'user is no object' => ['{"memberships":[{"id":5,"user":2}]}'];
    }

    public function testRemoveMemberReturnsFalseIfMemberlistIsMissing(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/projects/1/memberships.json',
                'application/json',
                '',
                200,
                'application/json',
                '{"error":"this response is invalid"}',
            ],
        );

        // Create the object under test
        $api = Membership::fromHttpClient($client);

        // Perform the tests
        $this->assertFalse($api->removeMember(1, 2));
    }

    #[DataProvider('getInvalidValuesForRemoveMemberData')]
    public function testRemoveMemberWithInvalidValueThrowsException(mixed $projectId, mixed $userId, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Membership::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type, argument.type (the value is invalid on purpose)
        $api->removeMember($projectId, $userId);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForRemoveMemberData(): \Iterator
    {
        yield 'path' => ['../users/5', 5, '\'../users/5\' is not a valid project ID or identifier.'];
        yield 'query' => ['x?y', 5, '\'x?y\' is not a valid project ID or identifier.'];
        yield 'dots' => ['..', 5, '\'..\' is not a valid project ID or identifier.'];
    }
}
