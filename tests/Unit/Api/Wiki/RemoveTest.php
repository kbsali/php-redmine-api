<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Wiki;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Wiki;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Wiki::class)]
final class RemoveTest extends TestCase
{
    #[DataProvider('getRemoveData')]
    public function testRemoveReturnsCorrectResponse(int $id, string $page, string $expectedPath, int $responseCode, string $response): void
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
        $api = Wiki::fromHttpClient($client);

        // Perform the tests
        $this->assertSame('', $api->remove($id, $page));
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getRemoveData(): \Iterator
    {
        yield 'test with integer' => [
            5,
            'test',
            '/projects/5/wiki/test.xml',
            204,
            '',
        ];
        yield 'test with special chars in page name' => [
            5,
            'test page',
            '/projects/5/wiki/test%20page.xml',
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
                '/projects/5/wiki/test.xml',
                'application/xml',
                '',
                500,
                '',
                '',
            ],
        );

        $api = Wiki::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->remove(5, 'test');
    }

    #[DataProvider('getInvalidValuesForRemoveData')]
    public function testRemoveWithInvalidValueThrowsException(mixed $project, mixed $page, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Wiki::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type, argument.type (the value is invalid on purpose)
        $api->remove($project, $page);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForRemoveData(): \Iterator
    {
        yield 'path as project' => ['../users/5', 'Page', '\'../users/5\' is not a valid project ID or identifier.'];
        yield 'query as project' => ['x?y', 'Page', '\'x?y\' is not a valid project ID or identifier.'];
        yield 'dots as project' => ['..', 'Page', '\'..\' is not a valid project ID or identifier.'];
        yield 'slash as page' => ['test', 'a/b', '\'a/b\' is not a valid wiki page title.'];
        yield 'dots as page' => ['test', '..', '\'..\' is not a valid wiki page title.'];
        yield 'empty string as page' => ['test', '', '\'\' is not a valid wiki page title.'];
    }
}
