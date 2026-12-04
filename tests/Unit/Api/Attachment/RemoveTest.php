<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Attachment;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Attachment;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Attachment::class)]
final class RemoveTest extends TestCase
{
    public function testRemoveReturnsString(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'DELETE',
                '/attachments/5.xml',
                'application/xml',
                '',
                204,
                '',
                '',
            ],
        );

        $api = Attachment::fromHttpClient($client);

        $this->assertSame('', $api->remove(5));
    }

    public function testRemoveWithIncorrectStatusCodeThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'DELETE',
                '/attachments/5.xml',
                'application/xml',
                '',
                500,
                '',
                '',
            ],
        );

        $api = Attachment::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->remove(5);
    }

    #[DataProvider('getInvalidValuesForRemoveData')]
    public function testRemoveWithInvalidValueThrowsException(mixed $id, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Attachment::fromHttpClient($client);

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
        yield 'path' => ['../users/5', '\'../users/5\' is not a valid ID.'];
        yield 'exponent' => ['1e2', '\'1e2\' is not a valid ID.'];
        yield 'zero' => [0, '0 is not a valid ID.'];
    }
}
