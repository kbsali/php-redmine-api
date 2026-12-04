<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Issue;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Issue;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\SerializerException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Issue::class)]
final class ShowTest extends TestCase
{
    /**
     * @param int|decimal-int-string $issueId
     * @param array<mixed>       $parameters
     * @param array<mixed>       $expectedReturn
     */
    #[DataProvider('getShowData')]
    public function testShowReturnsCorrectResponse(int|string $issueId, array $parameters, string $expectedPath, string $response, array $expectedReturn): void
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
                $response,
            ],
        );

        // Create the object under test
        $api = Issue::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($expectedReturn, $api->show($issueId, $parameters));
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getShowData(): \Iterator
    {
        yield 'array response with integer id' => [
            5,
            [],
            '/issues/5.json',
            '["API Response"]',
            ['API Response'],
        ];
        yield 'array response with string id' => [
            '5',
            [],
            '/issues/5.json',
            '["API Response"]',
            ['API Response'],
        ];
        yield 'include as string' => [
            5,
            ['include' => 'children,journals'],
            '/issues/5.json?include=children%2Cjournals',
            '["API Response"]',
            ['API Response'],
        ];
        yield 'include as array with an integer' => [
            5,
            ['include' => ['journals', 5]],
            '/issues/5.json?include=journals%2C5',
            '["API Response"]',
            ['API Response'],
        ];
        yield 'array response with parameters' => [
            5,
            ['include' => ['parameter1', 'parameter2'], 'not-used'],
            '/issues/5.json?include=parameter1%2Cparameter2&0=not-used',
            '["API Response"]',
            ['API Response'],
        ];
    }

    #[DataProvider('getUnexpectedResponseData')]
    public function testShowWithUnexpectedResponseThrowsException(int $responseCode, string $responseContentType, string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/issues/5.json',
                'application/json',
                '',
                $responseCode,
                $responseContentType,
                $response,
            ],
        );

        $api = Issue::fromHttpClient($client);


        try {
            $api->show(5);
            $this->fail('Expected UnexpectedResponseException was not thrown.');
        } catch (UnexpectedResponseException $e) {
            $errorResponse = $e->getResponse();
            $this->assertInstanceOf(\Redmine\Http\Response::class, $errorResponse);
            $this->assertSame($responseCode, $errorResponse->getStatusCode());
            $this->assertNull($e->getPrevious());
        }
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getUnexpectedResponseData(): \Iterator
    {
        yield 'status code 404 with empty body' => [404, 'application/json', ''];
        yield 'status code 403 with empty body' => [403, 'application/json', ''];
        yield 'status code 500 with HTML body' => [500, 'text/html', '<html><body>Internal Server Error</body></html>'];
        yield 'status code 500 with JSON body' => [500, 'application/json', '["API Response"]'];
        yield 'status code 200 with empty body' => [200, 'application/json', ''];
        yield 'status code 200 with JSON null' => [200, 'application/json', 'null'];
        yield 'status code 200 with JSON integer' => [200, 'application/json', '5'];
        yield 'status code 200 with JSON string' => [200, 'application/json', '"text"'];
    }

    public function testShowWithInvalidJsonThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/issues/5.json',
                'application/json',
                '',
                200,
                'application/json',
                'string',
            ],
        );

        $api = Issue::fromHttpClient($client);


        try {
            $api->show(5);
            $this->fail('Expected UnexpectedResponseException was not thrown.');
        } catch (UnexpectedResponseException $e) {
            $errorResponse = $e->getResponse();
            $this->assertInstanceOf(\Redmine\Http\Response::class, $errorResponse);
            $this->assertSame(200, $errorResponse->getStatusCode());
            $this->assertInstanceOf(SerializerException::class, $e->getPrevious());
        }
    }

    #[DataProvider('getInvalidValuesForShowData')]
    public function testShowWithInvalidValueThrowsException(mixed $id, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Issue::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type (the value is invalid on purpose)
        $api->show($id);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForShowData(): \Iterator
    {
        yield 'path' => ['../users/5', '\'../users/5\' is not a valid ID.'];
        yield 'exponent' => ['1e2', '\'1e2\' is not a valid ID.'];
        yield 'zero' => [0, '0 is not a valid ID.'];
    }

    #[DataProvider('getInvalidIncludeData')]
    public function testShowWithInvalidIncludeThrowsException(mixed $include, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Issue::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        $api->show(5, ['include' => $include]);
    }

    /**
     * @return \Iterator<string, array{mixed, string}>
     */
    public static function getInvalidIncludeData(): \Iterator
    {
        yield 'integer' => [5, 'The parameter "include" must be a string or an array of strings and integers, int given.'];
        yield 'boolean' => [true, 'The parameter "include" must be a string or an array of strings and integers, bool given.'];
        yield 'object' => [new \stdClass(), 'The parameter "include" must be a string or an array of strings and integers, stdClass given.'];
        yield 'boolean in array' => [['journals', true], 'The parameter "include" must be a string or an array of strings and integers, an array with bool given.'];
        yield 'array in array' => [['journals', ['children']], 'The parameter "include" must be a string or an array of strings and integers, an array with array given.'];
        yield 'float in array' => [['journals', 5.0], 'The parameter "include" must be a string or an array of strings and integers, an array with float given.'];
    }
}
