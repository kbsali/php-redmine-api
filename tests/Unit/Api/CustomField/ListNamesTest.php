<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\CustomField;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\CustomField;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(CustomField::class)]
final class ListNamesTest extends TestCase
{
    /**
     * @param array<mixed> $expectedResponse
     */
    #[DataProvider('getListNamesData')]
    public function testListNamesReturnsCorrectResponse(string $expectedPath, int $responseCode, string $response, array $expectedResponse): void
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
        $api = CustomField::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($expectedResponse, $api->listNames());
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getListNamesData(): \Iterator
    {
        yield 'test without custom fields' => [
            '/custom_fields.json',
            200,
            <<<JSON
                {
                    "custom_fields": []
                }
                JSON,
            [],
        ];
        yield 'test with multiple custom fields' => [
            '/custom_fields.json',
            200,
            <<<JSON
                {
                    "custom_fields": [
                        {"id": 7, "name": "CustomField 3"},
                        {"id": 8, "name": "CustomField 2"},
                        {"id": 9, "name": "CustomField 1"}
                    ]
                }
                JSON,
            [
                7 => "CustomField 3",
                8 => "CustomField 2",
                9 => "CustomField 1",
            ],
        ];
    }

    #[DataProvider('getMalformedListNamesData')]
    public function testListNamesWithMalformedResponseThrowsException(string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/custom_fields.json',
                'application/json',
                '',
                200,
                'application/json',
                $response,
            ],
        );

        $api = CustomField::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('The Redmine server replied with an unexpected response.');

        $api->listNames();
    }

    /**
     * @return \Iterator<string, array{string}>
     */
    public static function getMalformedListNamesData(): \Iterator
    {
        yield 'list is no array' => ['{"custom_fields": "Field 1"}'];
        yield 'entry is no object' => ['{"custom_fields": [7]}'];
        yield 'entry without id' => ['{"custom_fields": [{"name": "Field 1"}]}'];
        yield 'id is no integer' => ['{"custom_fields": [{"id": "7", "name": "Field 1"}]}'];
        yield 'entry without name' => ['{"custom_fields": [{"id": 7}]}'];
        yield 'name is no string' => ['{"custom_fields": [{"id": 7, "name": 1}]}'];
    }

    public function testListNamesCallsHttpClientOnlyOnce(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/custom_fields.json',
                'application/json',
                '',
                200,
                'application/json',
                <<<JSON
                {
                    "custom_fields": [
                        {
                            "id": 1,
                            "name": "CustomField 1"
                        }
                    ]
                }
                JSON,
            ],
        );

        // Create the object under test
        $api = CustomField::fromHttpClient($client);

        // Perform the tests
        $firstResult = $api->listNames();
        $secondResult = $api->listNames();
        $thirdResult = $api->listNames();

        $this->assertSame([1 => 'CustomField 1'], $firstResult);
        $this->assertSame([1 => 'CustomField 1'], $secondResult);
        $this->assertSame([1 => 'CustomField 1'], $thirdResult);
    }

    public function testListNamesAfterUnexpectedResponseRequestsDataAgain(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/custom_fields.json',
                'application/json',
                '',
                200,
                'application/json',
                '',
            ],
            [
                'GET',
                '/custom_fields.json',
                'application/json',
                '',
                200,
                'application/json',
                '{"custom_fields":[{"id":1,"name":"CustomField 1"}]}',
            ],
        );

        // Create the object under test
        $api = CustomField::fromHttpClient($client);

        // Perform the tests
        try {
            $api->listNames();
            $this->fail('Expected UnexpectedResponseException was not thrown.');
        } catch (UnexpectedResponseException $e) {
            $errorResponse = $e->getResponse();
            $this->assertInstanceOf(\Redmine\Http\Response::class, $errorResponse);
            $this->assertSame('', $errorResponse->getContent());
        }

        $this->assertSame([1 => 'CustomField 1'], $api->listNames());
    }
}
