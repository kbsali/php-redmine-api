<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\ProjectFile;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Redmine\Api\ProjectFile;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;
use Redmine\Tests\Fixtures\TestDataProvider;

#[CoversClass(ProjectFile::class)]
final class ListByProjectTest extends TestCase
{
    #[DataProvider('getListData')]
    public function testListByProjectReturnsResponse(int|string $project, string $expectedPath): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                $expectedPath,
                'application/json',
                '',
                200,
                'application/json',
                '{"files":[{"id":1,"filename":"a.txt"}]}',
            ],
        );

        $api = ProjectFile::fromHttpClient($client);

        $this->assertSame(['files' => [['id' => 1, 'filename' => 'a.txt']]], $api->listByProject($project));
    }

    /**
     * @return \Iterator<string, array{int|string, string}>
     */
    public static function getListData(): \Iterator
    {
        yield 'project ID' => [5, '/projects/5/files.json'];
        yield 'project ID as string' => ['5', '/projects/5/files.json'];
        yield 'project identifier' => ['project-slug', '/projects/project-slug/files.json'];
    }

    public function testListByProjectWithoutFilesReturnsEmptyList(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            ['GET', '/projects/5/files.json', 'application/json', '', 200, 'application/json', '{"files":[]}'],
        );

        $api = ProjectFile::fromHttpClient($client);

        $this->assertSame(['files' => []], $api->listByProject(5));
    }

    #[DataProvider('getUnexpectedResponseData')]
    public function testListByProjectWithUnexpectedResponseThrowsException(int $statusCode, string $contentType, string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            ['GET', '/projects/5/files.json', 'application/json', '', $statusCode, $contentType, $response],
        );

        $api = ProjectFile::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('The Redmine server replied with an unexpected response.');

        $api->listByProject(5);
    }

    /**
     * @return \Iterator<string, array{int, string, string}>
     */
    public static function getUnexpectedResponseData(): \Iterator
    {
        yield 'project not found' => [404, 'application/json', ''];
        yield 'forbidden' => [403, 'application/json', ''];
        yield 'empty body' => [200, 'application/json', ''];
        yield 'no JSON' => [200, 'text/html', '<html></html>'];
        yield 'JSON string' => [200, 'application/json', '"files"'];
    }

    /**
     * @param mixed $projectIdentifier
     */
    #[DataProviderExternal(TestDataProvider::class, 'getInvalidProjectIdentifiers')]
    public function testListByProjectWithWrongProjectIdentifierThrowsException($projectIdentifier): void
    {
        $api = ProjectFile::fromHttpClient($this->createStub(HttpClient::class));

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('is not a valid project ID or identifier.');

        // @phpstan-ignore argument.type (the value is invalid on purpose)
        $api->listByProject($projectIdentifier);
    }

    #[DataProvider('getInvalidValuesData')]
    public function testListByProjectWithInvalidValueThrowsException(string $projectIdentifier, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = ProjectFile::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        $api->listByProject($projectIdentifier);
    }

    /**
     * @return \Iterator<string, array{string, string}>
     */
    public static function getInvalidValuesData(): \Iterator
    {
        yield 'path' => ['../users/5', '\'../users/5\' is not a valid project ID or identifier.'];
        yield 'query' => ['x?y', '\'x?y\' is not a valid project ID or identifier.'];
        yield 'empty' => ['', '\'\' is not a valid project ID or identifier.'];
    }
}
