<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\IssueRelation;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\IssueRelation;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\MissingParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(IssueRelation::class)]
final class CreateTest extends TestCase
{
    /**
     * @param array<mixed> $parameters
     * @param array<mixed> $expectedReturn
     */
    #[DataProvider('getCreateData')]
    public function testCreateReturnsCorrectResponse(int $issueId, array $parameters, string $expectedPath, string $expectedBody, int $responseCode, string $response, array $expectedReturn): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                $expectedPath,
                'application/json',
                $expectedBody,
                $responseCode,
                'application/json',
                $response,
            ],
        );

        // Create the object under test
        $api = IssueRelation::fromHttpClient($client);

        // Perform the tests
        $return = $api->create($issueId, $parameters);

        $this->assertIsArray($return);
        $this->assertSame($expectedReturn, $return);
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getCreateData(): \Iterator
    {
        yield 'test with minimal parameters' => [
            5,
            ['issue_to_id' => 10],
            '/issues/5/relations.json',
            '{"relation":{"issue_to_id":10,"relation_type":"relates"}}',
            201,
            '{"relation":{}}',
            ['relation' => []],
        ];
    }

    public function testCreateThrowsExceptionWithEmptyParameters(): void
    {
        // Create the used mock objects
        $client = $this->createStub(HttpClient::class);

        // Create the object under test
        $api = IssueRelation::fromHttpClient($client);

        $this->expectException(MissingParameterException::class);
        $this->expectExceptionMessage('Theses parameters are mandatory: `issue_to_id`');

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
        $api = IssueRelation::fromHttpClient($client);

        $this->expectException(MissingParameterException::class);
        $this->expectExceptionMessage('Theses parameters are mandatory: `issue_to_id`');

        // Perform the tests
        $api->create(5, $parameters);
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
        yield 'missing `issue_to_id` parameter' => [
            [
                'relation_type' => 'relates',
            ],
        ];
    }

    #[DataProvider('getResponsesThatAreNoObject')]
    public function testCreateWithResponseThatIsNoObjectThrowsException(string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/issues/5/relations.json',
                'application/json',
                '{"relation":{"issue_to_id":10,"relation_type":"relates"}}',
                201,
                'application/json',
                $response,
            ],
        );

        $api = IssueRelation::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('The Redmine server replied with an unexpected response.');

        $api->create(5, ['issue_to_id' => 10]);
    }

    /**
     * @return \Iterator<string, array{string}>
     */
    public static function getResponsesThatAreNoObject(): \Iterator
    {
        yield 'number' => ['5'];
        yield 'string' => ['"relation"'];
        yield 'boolean' => ['true'];
        yield 'null' => ['null'];
    }

    public function testCreateWithIncorrectStatusCodeThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/issues/5/relations.json',
                'application/json',
                '{"relation":{"issue_to_id":10,"relation_type":"relates"}}',
                500,
                'application/json',
                '{"relation":{}}',
            ],
        );

        $api = IssueRelation::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->create(5, ['issue_to_id' => 10]);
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

        $api = IssueRelation::fromHttpClient($client);


        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"delay"');

        $api->create(1, ['delay' => $value]);
    }

    #[DataProvider('getInvalidValuesForCreateData')]
    public function testCreateWithInvalidValueThrowsException(mixed $issueId, mixed $params, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = IssueRelation::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type, argument.type (the value is invalid on purpose)
        $api->create($issueId, $params);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForCreateData(): \Iterator
    {
        yield 'path' => ['../users/5', ['issue_to_id' => 5], '\'../users/5\' is not a valid ID.'];
        yield 'exponent' => ['1e2', ['issue_to_id' => 5], '\'1e2\' is not a valid ID.'];
        yield 'zero' => [0, ['issue_to_id' => 5], '0 is not a valid ID.'];
    }
}
