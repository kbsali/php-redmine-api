<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Project;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Project;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Project::class)]
final class CloseTest extends TestCase
{
    public function testCloseReturnsTrue(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                '/projects/5/close.xml',
                'application/xml',
                '',
                204,
            ],
        );

        $api = Project::fromHttpClient($client);

        $this->assertTrue($api->close(5));
    }

    public function testCloseThrowsUnexpectedResponseException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                '/projects/5/close.xml',
                'application/xml',
                '',
                403,
            ],
        );

        $api = Project::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('The Redmine server replied with an unexpected response.');

        $api->close(5);
    }

    public function testCloseWithoutIntOrStringThrowsInvalidArgumentException(): void
    {
        $client = $this->createStub(HttpClient::class);

        $api = Project::fromHttpClient($client);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Redmine\Api\Project::close(): Argument #1 ($projectIdentifier) must be of type int or string');

        /** @phpstan-ignore-next-line We are providing an invalid parameter to test the exception */
        $api->close(true);
    }

    #[DataProvider('getInvalidValuesForCloseData')]
    public function testCloseWithInvalidValueThrowsException(mixed $id, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Project::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        $api->close($id);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForCloseData(): \Iterator
    {
        yield 'path' => ['../users/5', '\'../users/5\' is not a valid project ID or identifier.'];
        yield 'query' => ['x?y', '\'x?y\' is not a valid project ID or identifier.'];
        yield 'dots' => ['..', '\'..\' is not a valid project ID or identifier.'];
    }
}
