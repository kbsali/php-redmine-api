<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Project;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Project;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;
use SimpleXMLElement;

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

    #[DataProvider('getInvalidValuesForCloseData')]
    public function testCloseWithInvalidValueThrowsException(mixed $id, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Project::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type (the value is invalid on purpose)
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
        yield 'null' => [null, 'null is not a valid project ID or identifier.'];
        yield 'true' => [true, 'bool is not a valid project ID or identifier.'];
        yield 'false' => [false, 'bool is not a valid project ID or identifier.'];
        yield 'array' => [[], 'array is not a valid project ID or identifier.'];
    }

    #[DataProvider('getValuesWithStringFormForCloseData')]
    public function testCloseAcceptsValuesByTheirStringForm(mixed $projectIdentifier): void
    {
        $client = AssertingHttpClient::create(
            $this,
            ['PUT', '/projects/5/close.xml', 'application/xml', '', 204],
        );

        $api = Project::fromHttpClient($client);

        // @phpstan-ignore argument.type (the value is accepted by its string form on purpose)
        $this->assertTrue($api->close($projectIdentifier));
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getValuesWithStringFormForCloseData(): \Iterator
    {
        yield 'integral float' => [5.0];
        yield 'element of a response' => [new SimpleXMLElement('<id>5</id>')];
    }
}
