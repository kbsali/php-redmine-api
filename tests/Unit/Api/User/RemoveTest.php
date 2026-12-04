<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\User;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\User;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(User::class)]
final class RemoveTest extends TestCase
{
    /**
     * @param int|decimal-int-string $id
     */
    #[DataProvider('getRemoveData')]
    public function testRemoveReturnsCorrectResponse(int|string $id, string $expectedPath, int $responseCode, string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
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
        $api = User::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($response, $api->remove($id));
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getRemoveData(): \Iterator
    {
        yield 'test with integer' => [
            5,
            '/users/5.xml',
            204,
            '',
        ];
        // Redmine accepts the keyword, although the documented type does not name it
        yield 'test with keyword current' => [
            'current',
            '/users/current.xml',
            204,
            '',
        ];
    }

    public function testRemoveWithIncorrectStatusCodeThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'DELETE',
                '/users/5.xml',
                'application/xml',
                '',
                500,
                '',
                '',
            ],
        );

        $api = User::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->remove(5);
    }

    #[DataProvider('getInvalidValuesForRemoveData')]
    public function testRemoveWithInvalidValueThrowsException(mixed $id, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = User::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type (the value is invalid on purpose)
        $api->remove($id);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForRemoveData(): \Iterator
    {
        yield 'path' => ['../projects/x', '\'../projects/x\' is not a valid user ID.'];
        yield 'exponent' => ['1e2', '\'1e2\' is not a valid user ID.'];
        yield 'keyword me' => ['me', '\'me\' is not a valid user ID.'];
    }
}
