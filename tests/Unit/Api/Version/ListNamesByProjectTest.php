<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Version;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Version;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;
use Redmine\Tests\Fixtures\TestDataProvider;
use SimpleXMLElement;

#[CoversClass(Version::class)]
final class ListNamesByProjectTest extends TestCase
{
    /**
     * @param array<mixed> $expectedResponse
     */
    #[DataProvider('getListNamesByProjectData')]
    public function testListNamesByProjectReturnsCorrectResponse(int|string $projectIdentifier, string $expectedPath, int $responseCode, string $response, array $expectedResponse): void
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
        $api = Version::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($expectedResponse, $api->listNamesByProject($projectIdentifier));
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getListNamesByProjectData(): \Iterator
    {
        yield 'test without versions' => [
            5,
            '/projects/5/versions.json',
            200,
            <<<JSON
                {
                    "versions": []
                }
                JSON,
            [],
        ];
        yield 'test with multiple categories' => [
            'test-project',
            '/projects/test-project/versions.json',
            200,
            <<<JSON
                {
                    "versions": [
                        {"id": 7, "name": "Version 3"},
                        {"id": 8, "name": "Version 2"},
                        {"id": 9, "name": "Version 1"}
                    ]
                }
                JSON,
            [
                7 => "Version 3",
                8 => "Version 2",
                9 => "Version 1",
            ],
        ];
    }

    #[DataProvider('getMalformedListNamesByProjectData')]
    public function testListNamesByProjectWithMalformedResponseThrowsException(string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            ['GET', '/projects/5/versions.json', 'application/json', '', 200, 'application/json', $response],
        );

        $api = Version::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('The Redmine server replied with an unexpected response.');

        $api->listNamesByProject(5);
    }

    /**
     * @return \Iterator<string, array{string}>
     */
    public static function getMalformedListNamesByProjectData(): \Iterator
    {
        yield 'list is no array' => ['{"versions": "Version 1"}'];
        yield 'entry is no object' => ['{"versions": [7]}'];
        yield 'entry without id' => ['{"versions": [{"name": "Version 1"}]}'];
        yield 'id is no integer' => ['{"versions": [{"id": "7", "name": "Version 1"}]}'];
        yield 'entry without name' => ['{"versions": [{"id": 7}]}'];
        yield 'name is no string' => ['{"versions": [{"id": 7, "name": 1}]}'];
    }

    public function testListNamesByProjectCallsHttpClientOnlyOnce(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/projects/5/versions.json',
                'application/json',
                '',
                200,
                'application/json',
                <<<JSON
                {
                    "versions": [
                        {
                            "id": 1,
                            "name": "Version 1"
                        }
                    ]
                }
                JSON,
            ],
        );

        // Create the object under test
        $api = Version::fromHttpClient($client);

        // Perform the tests
        $firstResult = $api->listNamesByProject(5);
        $secondResult = $api->listNamesByProject(5);
        $thirdResult = $api->listNamesByProject(5);

        $this->assertSame([1 => 'Version 1'], $firstResult);
        $this->assertSame([1 => 'Version 1'], $secondResult);
        $this->assertSame([1 => 'Version 1'], $thirdResult);
    }

    /**
     * @param mixed $projectIdentifier
     */
    #[DataProviderExternal(TestDataProvider::class, 'getInvalidProjectIdentifiers')]
    public function testListNamesByProjectWithWrongProjectIdentifierThrowsException($projectIdentifier): void
    {
        $api = Version::fromHttpClient($this->createStub(HttpClient::class));

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('is not a valid project ID or identifier.');

        // @phpstan-ignore argument.type (the value is invalid on purpose)
        $api->listNamesByProject($projectIdentifier);
    }

    public function testListNamesByProjectAfterUnexpectedResponseRequestsDataAgain(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/projects/5/versions.json',
                'application/json',
                '',
                200,
                'application/json',
                '',
            ],
            [
                'GET',
                '/projects/5/versions.json',
                'application/json',
                '',
                200,
                'application/json',
                '{"versions":[{"id":1,"name":"Version 1"}]}',
            ],
        );

        // Create the object under test
        $api = Version::fromHttpClient($client);

        // Perform the tests
        try {
            $api->listNamesByProject(5);
            $this->fail('Expected UnexpectedResponseException was not thrown.');
        } catch (UnexpectedResponseException $e) {
            $errorResponse = $e->getResponse();
            $this->assertInstanceOf(\Redmine\Http\Response::class, $errorResponse);
            $this->assertSame('', $errorResponse->getContent());
        }

        $this->assertSame([1 => 'Version 1'], $api->listNamesByProject(5));
    }

    #[DataProvider('getInvalidValuesForListNamesByProjectData')]
    public function testListNamesByProjectWithInvalidValueThrowsException(mixed $projectIdentifier, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Version::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type (the value is invalid on purpose)
        $api->listNamesByProject($projectIdentifier);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForListNamesByProjectData(): \Iterator
    {
        yield 'path' => ['../users/5', '\'../users/5\' is not a valid project ID or identifier.'];
        yield 'query' => ['x?y', '\'x?y\' is not a valid project ID or identifier.'];
        yield 'dots' => ['..', '\'..\' is not a valid project ID or identifier.'];
    }

    #[DataProvider('getValuesWithStringFormForListNamesByProjectData')]
    public function testListNamesByProjectAcceptsValuesByTheirStringForm(mixed $projectIdentifier): void
    {
        $client = AssertingHttpClient::create(
            $this,
            ['GET', '/projects/5/versions.json', 'application/json', '', 200, 'application/json', '{"versions":[]}'],
        );

        $api = Version::fromHttpClient($client);

        // @phpstan-ignore argument.type (the value is accepted by its string form on purpose)
        $this->assertSame([], $api->listNamesByProject($projectIdentifier));
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getValuesWithStringFormForListNamesByProjectData(): \Iterator
    {
        yield 'integral float' => [5.0];
        yield 'element of a response' => [new SimpleXMLElement('<id>5</id>')];
    }

    #[DataProvider('getInvalidValuesWithTheCacheKeyOfAValidOneData')]
    public function testListNamesByProjectRejectsInvalidValuesThatShareACacheKey(string $valid, mixed $invalid): void
    {
        $client = AssertingHttpClient::create(
            $this,
            ['GET', '/projects/' . $valid . '/versions.json', 'application/json', '', 200, 'application/json', '{"versions":[]}'],
        );

        $api = Version::fromHttpClient($client);
        $api->listNamesByProject($valid);

        $this->expectException(InvalidParameterException::class);

        // @phpstan-ignore argument.type (the value is invalid on purpose)
        $api->listNamesByProject($invalid);
    }

    /**
     * @return \Iterator<string, array{string, mixed}>
     */
    public static function getInvalidValuesWithTheCacheKeyOfAValidOneData(): \Iterator
    {
        yield 'negative number' => ['-1', -1];
        yield 'fraction' => ['5', 5.5];
    }
}
