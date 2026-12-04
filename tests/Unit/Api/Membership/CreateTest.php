<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Membership;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Membership;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\MissingParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;
use SimpleXMLElement;

#[CoversClass(Membership::class)]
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
        $api = Membership::fromHttpClient($client);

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
        yield 'test with one role_id' => [
            5,
            ['user_id' => 4, 'role_ids' => [2]],
            '/projects/5/memberships.xml',
            '<?xml version="1.0" encoding="UTF-8"?><membership><user_id>4</user_id><role_ids type="array"><role_id>2</role_id></role_ids></membership>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><membership></membership>',
        ];
        yield 'test with multiple role_ids' => [
            5,
            ['user_id' => 4, 'role_ids' => [5, 6]],
            '/projects/5/memberships.xml',
            '<?xml version="1.0" encoding="UTF-8"?><membership><user_id>4</user_id><role_ids type="array"><role_id>5</role_id><role_id>6</role_id></role_ids></membership>',
            201,
            '<?xml version="1.0" encoding="UTF-8"?><membership></membership>',
        ];
    }

    public function testCreateWithCorrectStatusCodeAndEmptyBodyReturnsEmptyString(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/projects/5/memberships.xml',
                'application/xml',
                '<?xml version="1.0" encoding="UTF-8"?><membership><user_id>4</user_id><role_ids>2</role_ids></membership>',
                201,
                '',
                '',
            ],
        );

        // Create the object under test
        $api = Membership::fromHttpClient($client);

        // Perform the tests
        $return = $api->create(5, ['user_id' => 4, 'role_ids' => 2]);

        $this->assertSame('', $return);
    }

    public function testCreateAndCorrectStatusCodeAndEmptyBodyReturnsEmptyString(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/projects/5/memberships.xml',
                'application/xml',
                '<?xml version="1.0" encoding="UTF-8"?><membership><user_id>4</user_id><role_ids>2</role_ids></membership>',
                201,
                '',
                '',
            ],
        );

        // Create the object under test
        $api = Membership::fromHttpClient($client);


        // Perform the tests
        $return = $api->create(5, ['user_id' => 4, 'role_ids' => 2]);

        $this->assertSame('', $return);
    }

    public function testCreateThrowsExceptionWithEmptyParameters(): void
    {
        $client = $this->createStub(HttpClient::class);

        // Create the object under test
        $api = Membership::fromHttpClient($client);

        $this->expectException(MissingParameterException::class);
        $this->expectExceptionMessage('Theses parameters are mandatory: `user_id`, `role_ids`');

        // Perform the tests
        $api->create(5);
    }

    /**
     * @param array<mixed> $parameters
     */
    #[DataProvider('incompleteCreateParameterProvider')]
    public function testCreateThrowsExceptionIfMandatoyParametersAreMissing(array $parameters): void
    {
        $client = $this->createStub(HttpClient::class);

        // Create the object under test
        $api = Membership::fromHttpClient($client);

        $this->expectException(MissingParameterException::class);
        $this->expectExceptionMessage('Theses parameters are mandatory: `user_id`, `role_ids`');

        // Perform the tests
        $api->create('test', $parameters);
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
        yield 'missing `user_id` parameter' => [
            [
                'role_ids' => [2],
            ],
        ];
        yield 'missing `role_ids` parameter' => [
            [
                'user_id' => 4,
            ],
        ];
    }

    public function testCreateWithIncorrectStatusCodeThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/projects/5/memberships.xml',
                'application/xml',
                '<?xml version="1.0" encoding="UTF-8"?><membership><user_id>4</user_id><role_ids>2</role_ids></membership>',
                500,
                '',
                '',
            ],
        );

        $api = Membership::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->create(5, ['user_id' => 4, 'role_ids' => 2]);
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

        $api = Membership::fromHttpClient($client);


        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"user_id"');

        $api->create(1, ['user_id' => $value]);
    }

    #[DataProvider('getInvalidValuesForCreateData')]
    public function testCreateWithInvalidValueThrowsException(mixed $project, mixed $params, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Membership::fromHttpClient($client);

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
        yield 'path' => ['../users/5', ['user_id' => 1, 'role_ids' => [1]], '\'../users/5\' is not a valid project ID or identifier.'];
        yield 'query' => ['x?y', ['user_id' => 1, 'role_ids' => [1]], '\'x?y\' is not a valid project ID or identifier.'];
        yield 'dots' => ['..', ['user_id' => 1, 'role_ids' => [1]], '\'..\' is not a valid project ID or identifier.'];
    }
}
