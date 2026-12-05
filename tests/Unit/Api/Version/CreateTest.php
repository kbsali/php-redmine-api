<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Version;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Version;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\MissingParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;
use SimpleXMLElement;

#[CoversClass(Version::class)]
final class CreateTest extends TestCase
{
    /**
     * @param array<mixed> $parameters
     */
    #[DataProvider('getCreateData')]
    public function testCreateReturnsCorrectResponse(int $identifier, array $parameters, string $expectedPath, string $expectedBody, int $responseCode, string $response): void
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
        $api = Version::fromHttpClient($client);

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
            ['name' => 'test'],
            '/projects/5/versions.xml',
            '<?xml version="1.0" encoding="UTF-8"?><version><name>test</name></version>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><version></version>',
        ];
        yield 'test with status parameter' => [
            5,
            ['name' => 'test', 'status' => 'locked'],
            '/projects/5/versions.xml',
            '<?xml version="1.0" encoding="UTF-8"?><version><name>test</name><status>locked</status></version>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><version></version>',
        ];
        yield 'test with sharing parameter none' => [
            5,
            ['name' => 'test', 'sharing' => 'none'],
            '/projects/5/versions.xml',
            '<?xml version="1.0" encoding="UTF-8"?><version><name>test</name><sharing>none</sharing></version>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><version></version>',
        ];
        yield 'test with sharing parameter descendants' => [
            5,
            ['name' => 'test', 'sharing' => 'descendants'],
            '/projects/5/versions.xml',
            '<?xml version="1.0" encoding="UTF-8"?><version><name>test</name><sharing>descendants</sharing></version>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><version></version>',
        ];
        yield 'test with sharing parameter hierarchy' => [
            5,
            ['name' => 'test', 'sharing' => 'hierarchy'],
            '/projects/5/versions.xml',
            '<?xml version="1.0" encoding="UTF-8"?><version><name>test</name><sharing>hierarchy</sharing></version>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><version></version>',
        ];
        yield 'test with sharing parameter tree' => [
            5,
            ['name' => 'test', 'sharing' => 'tree'],
            '/projects/5/versions.xml',
            '<?xml version="1.0" encoding="UTF-8"?><version><name>test</name><sharing>tree</sharing></version>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><version></version>',
        ];
        yield 'test with sharing parameter system' => [
            5,
            ['name' => 'test', 'sharing' => 'system'],
            '/projects/5/versions.xml',
            '<?xml version="1.0" encoding="UTF-8"?><version><name>test</name><sharing>system</sharing></version>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><version></version>',
        ];
        yield 'test with empty sharing parameter null' => [
            5,
            ['name' => 'test', 'sharing' => null],
            '/projects/5/versions.xml',
            '<?xml version="1.0" encoding="UTF-8"?><version><name>test</name></version>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><version></version>',
        ];
    }

    public function testCreateWithCorrectStatusCodeAndEmptyBodyReturnsEmptyString(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/projects/5/versions.xml',
                'application/xml',
                '<?xml version="1.0" encoding="UTF-8"?><version><name>test</name></version>',
                201,
                '',
                '',
            ],
        );

        // Create the object under test
        $api = Version::fromHttpClient($client);

        // Perform the tests
        $return = $api->create(5, ['name' => 'test']);

        $this->assertSame('', $return);
    }

    public function testCreateAndCorrectStatusCodeAndEmptyBodyReturnsEmptyString(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/projects/5/versions.xml',
                'application/xml',
                '<?xml version="1.0" encoding="UTF-8"?><version><name>test</name></version>',
                201,
                '',
                '',
            ],
        );

        // Create the object under test
        $api = Version::fromHttpClient($client);


        // Perform the tests
        $return = $api->create(5, ['name' => 'test']);

        $this->assertSame('', $return);
    }

    public function testCreateWithEmptyParametersThrowsMissingParameterException(): void
    {
        // Create the used mock objects
        $client = $this->createStub(HttpClient::class);

        // Create the object under test
        $api = Version::fromHttpClient($client);

        $this->expectException(MissingParameterException::class);
        $this->expectExceptionMessage('Theses parameters are mandatory: `name`');

        // Perform the tests
        $api->create(5);
    }

    public function testCreateWithMissingNameInParametersThrowsMissingParameterException(): void
    {
        // Test values
        $parameters = [
            'description' => 'Test version description',
        ];

        // Create the used mock objects
        $client = $this->createStub(HttpClient::class);

        // Create the object under test
        $api = Version::fromHttpClient($client);

        $this->expectException(MissingParameterException::class);
        $this->expectExceptionMessage('Theses parameters are mandatory: `name`');

        // Perform the tests
        $api->create(5, $parameters);
    }

    public function testCreateWithInvalidStatusThrowsInvalidParameterException(): void
    {
        // Test values
        $parameters = [
            'name' => 'test',
            'description' => 'Test version description',
            'status' => 'invalid',
        ];

        // Create the used mock objects
        $client = $this->createStub(HttpClient::class);

        // Create the object under test
        $api = Version::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('Possible values for status are: open, locked, closed');

        // Perform the tests
        $api->create('test', $parameters);
    }

    #[DataProvider('getInvalidSharingData')]
    public function testCreateWithInvalidSharingThrowsInvalidParameterException(mixed $sharing): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Version::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('Possible values for sharing are: none, descendants, hierarchy, tree, system');

        $api->create('test', ['name' => 'test', 'sharing' => $sharing]);
    }

    /**
     * @return \Iterator<string, array{mixed}>
     */
    public static function getInvalidSharingData(): \Iterator
    {
        yield 'unknown string' => ['invalid'];
        yield 'integer' => [5];
        yield 'true' => [true];
        yield 'float' => [1.5];
        yield 'array' => [['none']];
        yield 'object' => [new \stdClass()];
    }

    public function testCreateWithIncorrectStatusCodeThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/projects/5/versions.xml',
                'application/xml',
                '<?xml version="1.0" encoding="UTF-8"?><version><name>test</name></version>',
                500,
                '',
                '',
            ],
        );

        $api = Version::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->create(5, ['name' => 'test']);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getEmptyValueData(): \Iterator
    {
        yield 'test with empty sharing parameter false' => [
            5,
            ['name' => 'test', 'sharing' => false],
            '/projects/5/versions.xml',
            '<?xml version="1.0" encoding="UTF-8"?><version><name>test</name></version>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><version></version>',
        ];
        yield 'test with empty sharing parameter empty string' => [
            5,
            ['name' => 'test', 'sharing' => ''],
            '/projects/5/versions.xml',
            '<?xml version="1.0" encoding="UTF-8"?><version><name>test</name></version>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><version></version>',
        ];
    }

    /**
     * @param array<mixed> $parameters
     */
    /**
     * @param array<mixed> $parameters
     */
    #[DataProvider('getEmptyValueData')]
    public function testCreateThrowsOnEmptyValues(int $identifier, array $parameters, string $expectedPath, string $expectedBody, int $responseCode, string $response): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Version::fromHttpClient($client);


        $this->expectException(\InvalidArgumentException::class);

        $api->create($identifier, $parameters);
    }

    #[DataProvider('getInvalidValuesForCreateData')]
    public function testCreateWithInvalidValueThrowsException(mixed $project, mixed $params, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Version::fromHttpClient($client);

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
