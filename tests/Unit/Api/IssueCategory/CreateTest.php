<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\IssueCategory;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\IssueCategory;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\MissingParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;
use SimpleXMLElement;

#[CoversClass(IssueCategory::class)]
final class CreateTest extends TestCase
{
    /**
     * @param array<mixed> $parameters
     */
    #[DataProvider('getCreateData')]
    public function testCreateReturnsCorrectResponse(int|string $identifier, array $parameters, string $expectedPath, string $expectedBody, int $responseCode, string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                $expectedPath,
                'application/xml',
                $expectedBody,
                $responseCode,
                'application/xml',
                $response,
            ],
        );

        // Create the object under test
        $api = IssueCategory::fromHttpClient($client);

        // Perform the tests
        $return = $api->create($identifier, $parameters);

        $this->assertInstanceOf(SimpleXMLElement::class, $return);
        $this->assertXmlStringEqualsXmlString($response, (string) $return->asXml());
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getCreateData(): \Iterator
    {
        yield 'test with minimal parameters' => [
            5,
            ['name' => 'Test Category'],
            '/projects/5/issue_categories.xml',
            '<?xml version="1.0" encoding="UTF-8"?><issue_category><name>Test Category</name></issue_category>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><issue_category></issue_category>',
        ];
        yield 'test with minimal parameters and project identifier as string' => [
            'test-project',
            ['name' => 'Test Category'],
            '/projects/test-project/issue_categories.xml',
            '<?xml version="1.0" encoding="UTF-8"?><issue_category><name>Test Category</name></issue_category>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><issue_category></issue_category>',
        ];
        yield 'test with all parameters' => [
            5,
            ['name' => 'Test Category', 'assigned_to_id' => 2],
            '/projects/5/issue_categories.xml',
            '<?xml version="1.0" encoding="UTF-8"?><issue_category><name>Test Category</name><assigned_to_id>2</assigned_to_id></issue_category>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><issue_category></issue_category>',
        ];
    }

    public function testCreateWithCorrectStatusCodeAndEmptyBodyReturnsEmptyString(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/projects/5/issue_categories.xml',
                'application/xml',
                '<?xml version="1.0" encoding="UTF-8"?><issue_category><name>Test Category</name></issue_category>',
                201,
                '',
                '',
            ],
        );

        // Create the object under test
        $api = IssueCategory::fromHttpClient($client);

        // Perform the tests
        $return = $api->create(5, ['name' => 'Test Category']);

        $this->assertSame('', $return);
    }

    public function testCreateAndCorrectStatusCodeAndEmptyBodyReturnsEmptyString(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/projects/5/issue_categories.xml',
                'application/xml',
                '<?xml version="1.0" encoding="UTF-8"?><issue_category><name>Test Category</name></issue_category>',
                201,
                '',
                '',
            ],
        );

        // Create the object under test
        $api = IssueCategory::fromHttpClient($client);


        // Perform the tests
        $return = $api->create(5, ['name' => 'Test Category']);

        $this->assertSame('', $return);
    }

    public function testCreateWithIncorrectStatusCodeThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/projects/5/issue_categories.xml',
                'application/xml',
                '<?xml version="1.0" encoding="UTF-8"?><issue_category><name>Test Category</name></issue_category>',
                500,
                '',
                '',
            ],
        );

        $api = IssueCategory::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->create(5, ['name' => 'Test Category']);
    }

    public function testCreateThrowsExceptionWithEmptyParameters(): void
    {
        // Create the used mock objects
        $client = $this->createStub(HttpClient::class);

        // Create the object under test
        $api = IssueCategory::fromHttpClient($client);

        $this->expectException(MissingParameterException::class);
        $this->expectExceptionMessage('Theses parameters are mandatory: `name');

        // Perform the tests
        $api->create(5);
    }

    /**
     * @param array<mixed> $parameters
     */
    #[DataProvider('incompleteCreateParameterProvider')]
    public function testCreateThrowsExceptionIfMandatoyParametersAreMissing(array $parameters): void
    {
        // Create the used mock objects
        $client = $this->createStub(HttpClient::class);

        // Create the object under test
        $api = IssueCategory::fromHttpClient($client);

        $this->expectException(MissingParameterException::class);
        $this->expectExceptionMessage('Theses parameters are mandatory: `name');

        // Perform the tests
        $api->create('5', $parameters);
    }

    /**
     * Provider for incomplete create parameters.
     *
     * @return \Iterator<int|string, mixed[]>
     */
    public static function incompleteCreateParameterProvider(): \Iterator
    {
        yield 'missing all mandatory parameters' => [
            [],
        ];
        yield 'missing `name` parameter' => [
            [
                'assigned_to_id' => 2,
            ],
        ];
    }

    /**
     * @return \Iterator<string, array{mixed}>
     */
    public static function getEmptyValues(): \Iterator
    {
        yield 'empty string' => [''];
        yield 'empty array' => [[]];
        yield 'false' => [false];
    }

    #[DataProvider('getEmptyValues')]
    public function testCreateThrowsOnEmptyValue(mixed $value): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = IssueCategory::fromHttpClient($client);


        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"assigned_to_id"');

        $api->create(1, ['assigned_to_id' => $value]);
    }

    #[DataProvider('getInvalidValuesForCreateData')]
    public function testCreateWithInvalidValueThrowsException(mixed $project, mixed $params, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = IssueCategory::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type, argument.type (the value is invalid on purpose)
        $api->create($project, $params);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForCreateData(): \Iterator
    {
        yield 'path' => ['../users/5', ['name' => 'name'], '\'../users/5\' is not a valid project ID or identifier.'];
        yield 'query' => ['x?y', ['name' => 'name'], '\'x?y\' is not a valid project ID or identifier.'];
        yield 'dots' => ['..', ['name' => 'name'], '\'..\' is not a valid project ID or identifier.'];
    }
}
