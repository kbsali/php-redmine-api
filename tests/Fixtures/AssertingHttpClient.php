<?php

declare(strict_types=1);

namespace Redmine\Tests\Fixtures;

use PHPUnit\Framework\MockObject\MockBuilder;
use PHPUnit\Framework\MockObject\Rule\InvokedCount;
use PHPUnit\Framework\TestCase;
use Redmine\Http\HttpClient;
use Redmine\Http\Request;
use Redmine\Http\Response;

/**
 * Asserting http client.
 *
 * The reqeust method of this client class can be configured with asserting requests and responses.
 *
 * A data set lists the arguments of assertRequestData() in their order.
 *
 * @phpstan-type DataSet array{0: string, 1: string, 2: string, 3?: string, 4?: int, 5?: string, 6?: string}
 * @phpstan-type RequestData array{method: string, path: string, contentType: string, content: string, responseCode: int, responseContentType: string, responseContent: string}
 */
final class AssertingHttpClient implements HttpClient
{
    /**
     * @param DataSet $dataSet
     * @param DataSet ...$dataSets
     */
    public static function create(TestCase $testCase, array $dataSet, array ...$dataSets): self
    {
        $dataSets = array_merge([$dataSet], $dataSets);

        /** @var \PHPUnit\Framework\MockObject\MockObject&HttpClient */
        $mock = (new MockBuilder($testCase, HttpClient::class))->getMock();
        $mock->expects(new InvokedCount(count($dataSets)))->method('request');

        $client = new self($testCase, $mock);

        foreach ($dataSets as $data) {
            $client->assertRequestData(...$data);
        }

        return $client;
    }

    /**
     * @var list<RequestData>
     */
    private array $fifoStack = [];

    private function __construct(private readonly TestCase $testCase, private readonly HttpClient $client) {}

    private function assertRequestData(
        string $method,
        string $path,
        string $contentType,
        string $content = '',
        int $responseCode = 200,
        string $responseContentType = '',
        string $responseContent = '',
    ): void {
        if ($responseContentType === '') {
            $responseContentType = $contentType;
        }

        $this->fifoStack[] = [
            'method' => $method,
            'path' => $path,
            'contentType' => $contentType,
            'content' => $content,
            'responseCode' => $responseCode,
            'responseContentType' => $responseContentType,
            'responseContent' => $responseContent,
        ];
    }

    public function request(Request $request): Response
    {
        $this->client->request($request);

        $data = array_shift($this->fifoStack);

        if (! is_array($data)) {
            throw new \Exception(sprintf(
                'Mssing request data for Request "%s %s" with Content-Type "%s".',
                $request->getMethod(),
                $request->getPath(),
                $request->getContentType(),
            ));
        }

        $this->testCase->assertSame($data['method'], $request->getMethod());
        $this->testCase->assertSame($data['path'], $request->getPath());
        $this->testCase->assertSame($data['contentType'], $request->getContentType());

        if ($data['content'] !== '' && $data['contentType'] === 'application/xml') {
            $this->testCase->assertXmlStringEqualsXmlString($data['content'], $request->getContent());
        } elseif ($data['content'] !== '' && $data['contentType'] === 'application/json') {
            $this->testCase->assertJsonStringEqualsJsonString($data['content'], $request->getContent());
        } else {
            $this->testCase->assertSame($data['content'], $request->getContent());
        }

        $createStubMethod = new \ReflectionMethod($this->testCase, 'createStub');

        /** @var \PHPUnit\Framework\MockObject\Stub&Response $response */
        $response = $createStubMethod->invoke($this->testCase, Response::class);

        $response->method('getStatusCode')->willReturn($data['responseCode']);
        $response->method('getContentType')->willReturn($data['responseContentType']);
        $response->method('getContent')->willReturn($data['responseContent']);

        return $response;
    }
}
