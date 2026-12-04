<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Wiki;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Wiki;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;
use SimpleXMLElement;

#[CoversClass(Wiki::class)]
final class CreateTest extends TestCase
{
    /**
     * @param array<mixed> $parameters
     */
    #[DataProvider('getCreateData')]
    public function testCreateReturnsCorrectResponse(int $id, string $page, array $parameters, string $expectedPath, string $expectedBody, int $responseCode, string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                $expectedPath,
                'application/xml',
                $expectedBody,
                $responseCode,
                'application/xml',
                $response,
            ],
        );

        // Create the object under test
        $api = Wiki::fromHttpClient($client);

        // Perform the tests
        $return = $api->create($id, $page, $parameters);

        $this->assertInstanceOf(SimpleXMLElement::class, $return);
        $this->assertXmlStringEqualsXmlString($response, (string) $return->asXml());
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getCreateData(): \Iterator
    {
        yield 'test without params' => [
            5,
            'test',
            [],
            '/projects/5/wiki/test.xml',
            <<< XML
                <?xml version="1.0"?>
                <wiki_page/>
                XML,
            201,
            '<?xml version="1.0" encoding="UTF-8"?><wiki_page></wiki_page>',
        ];
        yield 'test without special char in page name' => [
            5,
            'about page',
            [],
            '/projects/5/wiki/about%20page.xml',
            <<< XML
                <?xml version="1.0"?>
                <wiki_page/>
                XML,
            201,
            '<?xml version="1.0" encoding="UTF-8"?><wiki_page></wiki_page>',
        ];
        yield 'test with params' => [
            5,
            'test',
            [
                'title' => 'Test Wikipage with xml entities: & < > " \' ',
                'comments' => 'Initial Edit with xml entities: & < > " \' ',
                'text' => 'Some page text with xml entities: & < > " \' ',
            ],
            '/projects/5/wiki/test.xml',
            <<< XML
                <?xml version="1.0"?>
                <wiki_page>
                    <title>Test Wikipage with xml entities: &amp; &lt; &gt; " ' </title>
                    <comments>Initial Edit with xml entities: &amp; &lt; &gt; " ' </comments>
                    <text>Some page text with xml entities: &amp; &lt; &gt; " ' </text>
                </wiki_page>
                XML,
            201,
            '<?xml version="1.0" encoding="UTF-8"?><wiki_page></wiki_page>',
        ];
    }

    public function testCreateWithIncorrectStatusCodeThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                '/projects/5/wiki/test.xml',
                'application/xml',
                '<?xml version="1.0"?><wiki_page/>',
                500,
                '',
                '',
            ],
        );

        $api = Wiki::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->create(5, 'test', []);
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

        $api = Wiki::fromHttpClient($client);


        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"comments"');

        $api->create('p', 'page', ['comments' => $value]);
    }

    #[DataProvider('getInvalidValuesForCreateData')]
    public function testCreateWithInvalidValueThrowsException(mixed $project, mixed $page, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Wiki::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type, argument.type (the value is invalid on purpose)
        $api->create($project, $page);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForCreateData(): \Iterator
    {
        yield 'path as project' => ['../users/5', 'Page', '\'../users/5\' is not a valid project ID or identifier.'];
        yield 'query as project' => ['x?y', 'Page', '\'x?y\' is not a valid project ID or identifier.'];
        yield 'dots as project' => ['..', 'Page', '\'..\' is not a valid project ID or identifier.'];
        yield 'slash as page' => ['test', 'a/b', '\'a/b\' is not a valid wiki page title.'];
        yield 'dots as page' => ['test', '..', '\'..\' is not a valid wiki page title.'];
        yield 'empty string as page' => ['test', '', '\'\' is not a valid wiki page title.'];
    }
}
