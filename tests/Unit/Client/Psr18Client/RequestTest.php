<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Client\Psr18ClientTest;

use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;
use Redmine\Client\Psr18Client;
use Redmine\Exception\ClientException;
use Redmine\Http\Request;
use Redmine\Http\Response;

#[CoversClass(Psr18Client::class)]
final class RequestTest extends TestCase
{
    #[DataProvider('getRequestReponseData')]
    public function testRequestReturnsCorrectResponse(string $method, string $data, int $statusCode, string $contentType, string $content): void
    {
        $stream = $this->createStub(StreamInterface::class);
        $stream->method('__toString')->willReturn($content);

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn($statusCode);
        $response->method('getHeaderLine')->willReturn($contentType);
        $response->method('getBody')->willReturn($stream);

        $httpClient = $this->createStub(ClientInterface::class);
        $httpClient->method('sendRequest')->willReturn($response);

        $request = $this->createStub(RequestInterface::class);
        $request->method('withHeader')->willReturn($request);
        $request->method('withBody')->willReturn($request);

        $requestFactory = $this->createStub(RequestFactoryInterface::class);
        $requestFactory->method('createRequest')->willReturn($request);

        $client = new Psr18Client(
            $httpClient,
            $requestFactory,
            $this->createStub(StreamFactoryInterface::class),
            'http://test.local',
            'access_token',
        );

        $request = $this->createStub(Request::class);
        $request->method('getMethod')->willReturn($method);
        $request->method('getPath')->willReturn('/path');
        $request->method('getContentType')->willReturn($contentType);
        $request->method('getContent')->willReturn($data);

        $response = $client->request($request);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertSame($statusCode, $response->getStatusCode());
        $this->assertSame($contentType, $response->getContentType());
        $this->assertSame($content, $response->getContent());
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getRequestReponseData(): \Iterator
    {
        yield ['GET', '', 101, '', ''];
        yield ['GET', '', 101, 'text/plain', ''];
        yield ['GET', '', 200, 'application/json', '{"foo_bar": 12345}'];
        yield ['GET', '', 301, 'application/xml', ''];
        yield ['GET', '', 404, 'application/json', '{"title": "404 Not Found"}'];
        yield ['GET', '', 500, 'text/plain', 'Internal Server Error'];
        yield ['POST', '{"foo":"bar"}', 101, 'text/plain', ''];
        yield ['POST', '{"foo":"bar"}', 200, 'application/json', '{"foo_bar": 12345}'];
        yield ['POST', '{"foo":"bar"}', 301, 'application/json', ''];
        yield ['POST', '{"foo":"bar"}', 404, 'application/json', '{"title": "404 Not Found"}'];
        yield ['POST', '{"foo":"bar"}', 500, 'text/plain', 'Internal Server Error'];
        yield ['PUT', '{"foo":"bar"}', 101, 'text/plain', ''];
        yield ['PUT', '{"foo":"bar"}', 200, 'application/json', '{"foo_bar": 12345}'];
        yield ['PUT', '{"foo":"bar"}', 301, 'application/json', ''];
        yield ['PUT', '{"foo":"bar"}', 404, 'application/json', '{"title": "404 Not Found"}'];
        yield ['PUT', '{"foo":"bar"}', 500, 'text/plain', 'Internal Server Error'];
        yield ['DELETE', '', 101, 'text/plain', ''];
        yield ['DELETE', '', 200, 'application/json', '{"foo_bar": 12345}'];
        yield ['DELETE', '', 301, 'application/json', ''];
        yield ['DELETE', '', 404, 'application/json', '{"title": "404 Not Found"}'];
        yield ['DELETE', '', 500, 'text/plain', 'Internal Server Error'];
    }

    public function testRequestThrowsClientException(): void
    {
        $httpClient = $this->createMock(ClientInterface::class);
        $httpClient->expects($this->exactly(1))->method('sendRequest')->willThrowException(
            new class ('error message') extends Exception implements ClientExceptionInterface {},
        );

        $request = $this->createStub(RequestInterface::class);
        $request->method('withHeader')->willReturn($request);
        $request->method('withBody')->willReturn($request);

        $requestFactory = $this->createStub(RequestFactoryInterface::class);
        $requestFactory->method('createRequest')->willReturn($request);

        $client = new Psr18Client(
            $httpClient,
            $requestFactory,
            $this->createStub(StreamFactoryInterface::class),
            'http://test.local',
            'access_token',
        );

        $request = $this->createStub(Request::class);
        $request->method('getMethod')->willReturn('GET');
        $request->method('getPath')->willReturn('/path');
        $request->method('getContentType')->willReturn('application/json');
        $request->method('getContent')->willReturn('');

        $this->expectException(ClientException::class);
        $this->expectExceptionMessage('error message');

        $client->request($request);
    }

    #[DataProvider('getGuessedContentTypeData')]
    public function testRequestGuessesContentTypeFromPath(string $path, ?string $expectedContentType): void
    {
        $stream = $this->createStub(StreamInterface::class);
        $stream->method('__toString')->willReturn('');

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getHeaderLine')->willReturn('');
        $response->method('getBody')->willReturn($stream);

        $httpClient = $this->createStub(ClientInterface::class);
        $httpClient->method('sendRequest')->willReturn($response);

        $psrRequest = $this->createMock(RequestInterface::class);
        $psrRequest->method('withBody')->willReturn($psrRequest);
        $contentTypes = [];
        $psrRequest->method('withHeader')->willReturnCallback(function (string $name, string $value) use ($psrRequest, &$contentTypes): RequestInterface {
            if ($name === 'Content-Type') {
                $contentTypes[] = $value;
            }

            return $psrRequest;
        });

        $requestFactory = $this->createStub(RequestFactoryInterface::class);
        $requestFactory->method('createRequest')->willReturn($psrRequest);

        $client = new Psr18Client(
            $httpClient,
            $requestFactory,
            $this->createStub(StreamFactoryInterface::class),
            'http://test.local',
            'access_token',
        );

        $request = $this->createStub(Request::class);
        $request->method('getMethod')->willReturn('GET');
        $request->method('getPath')->willReturn($path);
        $request->method('getContentType')->willReturn('');
        $request->method('getContent')->willReturn('');

        $client->request($request);

        $this->assertSame($expectedContentType === null ? [] : [$expectedContentType], $contentTypes);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getGuessedContentTypeData(): \Iterator
    {
        yield 'json path' => ['/issues.json', 'application/json'];
        yield 'xml path' => ['/issues.xml', 'text/xml'];
        yield 'upload path' => ['/uploads.json', 'application/octet-stream'];
        yield 'network path' => ['//issues.json', 'application/json'];
        yield 'other path' => ['/path', null];
        yield 'empty path' => ['', null];
        yield 'query without path' => ['?q=1', null];
        yield 'unparsable url, accepted by the request factory' => [':abc', null];
    }
}
