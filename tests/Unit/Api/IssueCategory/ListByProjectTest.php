<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\IssueCategory;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Redmine\Api\IssueCategory;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;
use Redmine\Tests\Fixtures\TestDataProvider;
use SimpleXMLElement;

#[CoversClass(IssueCategory::class)]
final class ListByProjectTest extends TestCase
{
    public function testListByProjectWithoutParametersReturnsResponse(): void
    {
        // Test values
        $projectId = 5;
        $response = '["API Response"]';
        $expectedReturn = ['API Response'];

        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/projects/5/issue_categories.json',
                'application/json',
                '',
                200,
                'application/json',
                $response,
            ],
        );

        // Create the object under test
        $api = IssueCategory::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($expectedReturn, $api->listByProject($projectId));
    }

    public function testListByProjectWithParametersReturnsResponse(): void
    {
        // Test values
        $projectId = 'project-slug';
        $parameters = ['not-used'];
        $response = '["API Response"]';
        $expectedReturn = ['API Response'];

        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/projects/project-slug/issue_categories.json?limit=25&offset=0&0=not-used',
                'application/json',
                '',
                200,
                'application/json',
                $response,
            ],
        );

        // Create the object under test
        $api = IssueCategory::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($expectedReturn, $api->listByProject($projectId, $parameters));
    }

    /**
     * @param mixed $projectIdentifier
     */
    #[DataProviderExternal(TestDataProvider::class, 'getInvalidProjectIdentifiers')]
    public function testListByProjectWithWrongProjectIdentifierThrowsException($projectIdentifier): void
    {
        $api = IssueCategory::fromHttpClient($this->createStub(HttpClient::class));

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('is not a valid project ID or identifier.');

        // @phpstan-ignore argument.type (the value is invalid on purpose)
        $api->listByProject($projectIdentifier);
    }

    public function testListByProjectThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/projects/5/issue_categories.json',
                'application/json',
                '',
                200,
                'application/json',
                '',
            ],
        );

        // Create the object under test
        $api = IssueCategory::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('The Redmine server replied with an unexpected response.');

        // Perform the tests
        $api->listByProject(5);
    }

    #[DataProvider('getInvalidValuesForListByProjectData')]
    public function testListByProjectWithInvalidValueThrowsException(mixed $projectIdentifier, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = IssueCategory::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type (the value is invalid on purpose)
        $api->listByProject($projectIdentifier);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForListByProjectData(): \Iterator
    {
        yield 'path' => ['../users/5', '\'../users/5\' is not a valid project ID or identifier.'];
        yield 'query' => ['x?y', '\'x?y\' is not a valid project ID or identifier.'];
        yield 'dots' => ['..', '\'..\' is not a valid project ID or identifier.'];
    }

    #[DataProvider('getValuesWithStringFormForListByProjectData')]
    public function testListByProjectAcceptsValuesByTheirStringForm(mixed $projectIdentifier): void
    {
        $client = AssertingHttpClient::create(
            $this,
            ['GET', '/projects/5/issue_categories.json', 'application/json', '', 200, 'application/json', '{"issue_categories":[]}'],
        );

        $api = IssueCategory::fromHttpClient($client);

        // @phpstan-ignore argument.type (the value is accepted by its string form on purpose)
        $this->assertSame(['issue_categories' => []], $api->listByProject($projectIdentifier));
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getValuesWithStringFormForListByProjectData(): \Iterator
    {
        yield 'integral float' => [5.0];
        yield 'element of a response' => [new SimpleXMLElement('<id>5</id>')];
    }
}
