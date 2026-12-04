<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Group;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Group;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Group::class)]
final class RemoveUserTest extends TestCase
{
    public function testRemoveUserReturnsString(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'DELETE',
                '/groups/5/users/10.xml',
                'application/xml',
                '',
                204,
                '',
                '',
            ],
        );

        $api = Group::fromHttpClient($client);

        $this->assertSame('', $api->removeUser(5, 10));
    }

    public function testRemoveUserWithIncorrectStatusCodeThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'DELETE',
                '/groups/5/users/10.xml',
                'application/xml',
                '',
                500,
                '',
                '',
            ],
        );

        $api = Group::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->removeUser(5, 10);
    }

    #[DataProvider('getInvalidValuesForRemoveUserData')]
    public function testRemoveUserWithInvalidValueThrowsException(mixed $id, mixed $userId, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Group::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type, argument.type (the value is invalid on purpose)
        $api->removeUser($id, $userId);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForRemoveUserData(): \Iterator
    {
        yield 'path as id' => ['../users/5', 5, '\'../users/5\' is not a valid ID.'];
        yield 'exponent as id' => ['1e2', 5, '\'1e2\' is not a valid ID.'];
        yield 'zero as id' => [0, 5, '0 is not a valid ID.'];
        yield 'path as userId' => [5, '../users/5', '\'../users/5\' is not a valid ID.'];
        yield 'exponent as userId' => [5, '1e2', '\'1e2\' is not a valid ID.'];
        yield 'zero as userId' => [5, 0, '0 is not a valid ID.'];
    }
}
