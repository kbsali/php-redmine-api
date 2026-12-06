<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\ProjectFile;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Param;
use Redmine\Api\ProjectFile;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\MissingParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;
use Redmine\Tests\Fixtures\TestDataProvider;

#[CoversClass(ProjectFile::class)]
final class CreateTest extends TestCase
{
    /**
     * @param array<mixed> $params
     */
    #[DataProvider('getCreateData')]
    public function testCreateReturnsTrue(int|string $project, array $params, string $expectedPath, string $expectedBody): void
    {
        $client = AssertingHttpClient::create(
            $this,
            ['POST', $expectedPath, 'application/json', $expectedBody, 204, '', ''],
        );

        $api = ProjectFile::fromHttpClient($client);

        $this->assertTrue($api->create($project, $params));
    }

    /**
     * @return \Iterator<string, array{int|string, array<mixed>, string, string}>
     */
    public static function getCreateData(): \Iterator
    {
        yield 'token only' => [5, ['token' => '1.abc'], '/projects/5/files.json', '{"file":{"token":"1.abc"}}'];
        yield 'project identifier' => ['project-slug', ['token' => '1.abc'], '/projects/project-slug/files.json', '{"file":{"token":"1.abc"}}'];
        yield 'all params' => [
            5,
            ['token' => '1.abc', 'version_id' => 3, 'filename' => 'a.txt', 'description' => 'The file'],
            '/projects/5/files.json',
            '{"file":{"token":"1.abc","version_id":"3","filename":"a.txt","description":"The file"}}',
        ];
        yield 'version ID as string' => [5, ['token' => '1.abc', 'version_id' => '3'], '/projects/5/files.json', '{"file":{"token":"1.abc","version_id":"3"}}'];
        yield 'version ID as Stringable' => [
            5,
            ['token' => '1.abc', 'version_id' => new class implements \Stringable {
                public function __toString(): string
                {
                    return '3';
                }
            }],
            '/projects/5/files.json',
            '{"file":{"token":"1.abc","version_id":"3"}}',
        ];
        yield 'version ID as SimpleXMLElement' => [5, ['token' => '1.abc', 'version_id' => new \SimpleXMLElement('<id>3</id>')], '/projects/5/files.json', '{"file":{"token":"1.abc","version_id":"3"}}'];
        yield 'null is skipped' => [5, ['token' => '1.abc', 'description' => null], '/projects/5/files.json', '{"file":{"token":"1.abc"}}'];
        yield 'description is cleared' => [5, ['token' => '1.abc', 'description' => Param::Clear], '/projects/5/files.json', '{"file":{"token":"1.abc","description":""}}'];
    }

    /**
     * @param array<mixed> $params
     */
    #[DataProvider('getMissingTokenData')]
    public function testCreateWithoutTokenThrowsException(array $params): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = ProjectFile::fromHttpClient($client);

        $this->expectException(MissingParameterException::class);
        $this->expectExceptionMessage('Theses parameters are mandatory: `token`');

        $api->create(5, $params);
    }

    /**
     * @return \Iterator<string, array{array<mixed>}>
     */
    public static function getMissingTokenData(): \Iterator
    {
        yield 'no params' => [[]];
        yield 'other params' => [['filename' => 'a.txt']];
        yield 'token is null' => [['token' => null]];
    }

    /**
     * @param array<mixed> $params
     */
    #[DataProvider('getInvalidParamsData')]
    public function testCreateWithInvalidParamsThrowsException(array $params, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = ProjectFile::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        $api->create(5, $params);
    }

    /**
     * @return \Iterator<string, array{array<mixed>, string}>
     */
    public static function getInvalidParamsData(): \Iterator
    {
        yield 'token is an integer' => [['token' => 5], 'The parameter "token" must be a non-empty string, int given.'];
        yield 'token is an array' => [['token' => ['1.abc']], 'The parameter "token" must be a non-empty string, array given.'];
        yield 'token is cleared' => [['token' => Param::Clear], 'The parameter "token" must be a non-empty string, an empty string given.'];
        yield 'version ID is zero' => [['token' => '1.abc', 'version_id' => 0], '0 is not a valid ID.'];
        yield 'version ID is text' => [['token' => '1.abc', 'version_id' => '3-foo'], '\'3-foo\' is not a valid ID.'];
        yield 'version ID is a float' => [['token' => '1.abc', 'version_id' => 1.5], '1.5 is not a valid ID.'];
        yield 'version ID is cleared' => [['token' => '1.abc', 'version_id' => Param::Clear], '\'\' is not a valid ID.'];
    }

    public function testCreateWithEmptyParamThrowsException(): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = ProjectFile::fromHttpClient($client);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The parameter "description" must not be an empty string.');

        $api->create(5, ['token' => '1.abc', 'description' => '']);
    }

    /**
     * @param mixed $project
     */
    #[DataProviderExternal(TestDataProvider::class, 'getInvalidProjectIdentifiers')]
    public function testCreateWithWrongProjectIdentifierThrowsException($project): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = ProjectFile::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('is not a valid project ID or identifier.');

        // @phpstan-ignore argument.type (the value is invalid on purpose)
        $api->create($project, ['token' => '1.abc']);
    }

    #[DataProvider('getInvalidValuesData')]
    public function testCreateWithInvalidProjectThrowsException(string $project, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = ProjectFile::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        $api->create($project, ['token' => '1.abc']);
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

    public function testCreateChecksTheProjectBeforeTheParams(): void
    {
        $api = ProjectFile::fromHttpClient($this->createStub(HttpClient::class));

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('is not a valid project ID or identifier.');

        $api->create('x?y', []);
    }

    #[DataProvider('getUnexpectedStatusCodeData')]
    public function testCreateWithUnexpectedStatusCodeThrowsException(int $statusCode): void
    {
        $client = AssertingHttpClient::create(
            $this,
            ['POST', '/projects/5/files.json', 'application/json', '{"file":{"token":"1.abc"}}', $statusCode, 'application/json', ''],
        );

        $api = ProjectFile::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('The Redmine server replied with an unexpected response.');

        $api->create(5, ['token' => '1.abc']);
    }

    /**
     * @return \Iterator<string, array{int}>
     */
    public static function getUnexpectedStatusCodeData(): \Iterator
    {
        // Redmine answers with 404 if the token is invalid, see https://www.redmine.org/projects/redmine/wiki/Rest_Files
        yield 'not found' => [404];
        yield 'forbidden' => [403];
        yield 'validation error' => [422];
        yield 'created' => [201];
        yield 'ok' => [200];
    }
}
