<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Attachment;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Attachment;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Attachment::class)]
final class DownloadTest extends TestCase
{
    /**
     * @param int|decimal-int-string $id
     */
    #[DataProvider('getDownloadData')]
    public function testDownloadReturnsCorrectResponse(int|string $id, string $expectedPath, int $responseCode, string $response, string $expectedReturn): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                $expectedPath,
                '',
                '',
                $responseCode,
                'application/json',
                $response,
            ],
        );

        // Create the object under test
        $api = Attachment::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($expectedReturn, $api->download($id));
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getDownloadData(): \Iterator
    {
        yield 'string response with integer id' => [5, '/attachments/download/5', 200, 'attachment-content', 'attachment-content'];
        yield 'string response with string id' => ['5', '/attachments/download/5', 200, 'attachment-content', 'attachment-content'];
        yield 'empty response' => [5, '/attachments/download/5', 200, '', ''];
    }

    #[DataProvider('getUnexpectedResponseData')]
    public function testDownloadAndUnexpectedResponseThrowsException(int $responseCode, string $responseContentType, string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'GET',
                '/attachments/download/5',
                '',
                '',
                $responseCode,
                $responseContentType,
                $response,
            ],
        );

        // Create the object under test
        $api = Attachment::fromHttpClient($client);

        // Perform the tests
        try {
            $api->download(5);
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
        yield 'status code 403' => [403, 'application/json', ''];
        yield 'status code 404' => [404, 'text/html', ''];
        yield 'status code 500' => [500, 'text/html', 'Internal Server Error'];
    }

    #[DataProvider('getInvalidValuesForDownloadData')]
    public function testDownloadWithInvalidValueThrowsException(mixed $id, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Attachment::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type (the value is invalid on purpose)
        $api->download($id);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForDownloadData(): \Iterator
    {
        yield 'path' => ['../users/5', '\'../users/5\' is not a valid ID.'];
        yield 'exponent' => ['1e2', '\'1e2\' is not a valid ID.'];
        yield 'zero' => [0, '0 is not a valid ID.'];
    }
}
