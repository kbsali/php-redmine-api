<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Project;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Param;
use Redmine\Api\Project;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Project::class)]
final class UpdateTest extends TestCase
{
    /**
     * @param array<mixed> $parameters
     */
    #[DataProvider('getUpdateData')]
    public function testUpdateReturnsCorrectResponse(int $id, array $parameters, string $expectedPath, string $expectedBody, int $responseCode, string $response): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                $expectedPath,
                'application/xml',
                $expectedBody,
                $responseCode,
                '',
                $response,
            ],
        );

        // Create the object under test
        $api = Project::fromHttpClient($client);

        // Perform the tests
        $this->assertSame('', $api->update($id, $parameters));
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getUpdateData(): \Iterator
    {
        yield 'test with title' => [
            1,
            ['name' => 'Test Project'],
            '/projects/1.xml',
            '<?xml version="1.0"?><project><id>1</id><name>Test Project</name></project>',
            204,
            '',
        ];
    }

    public function testUpdateWithIncorrectStatusCodeThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                '/projects/1.xml',
                'application/xml',
                '<?xml version="1.0"?><project><id>1</id></project>',
                500,
                '',
                '',
            ],
        );

        $api = Project::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->update(1, []);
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
    public function testUpdateThrowsOnEmptyValue(mixed $value): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Project::fromHttpClient($client);


        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"description"');

        $api->update(1, ['description' => $value]);
    }

    public function testUpdateWithParamClearSendsEmptyValue(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                '/projects/1.xml',
                'application/xml',
                '<?xml version="1.0"?><project><id>1</id><description></description></project>',
                204,
                '',
                '',
            ],
        );

        $api = Project::fromHttpClient($client);

        $this->assertSame('', $api->update(1, ['description' => Param::Clear]));
    }

    #[DataProvider('getInvalidValuesForUpdateData')]
    public function testUpdateWithInvalidValueThrowsException(mixed $id, mixed $params, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Project::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type, argument.type (the value is invalid on purpose)
        $api->update($id, $params);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForUpdateData(): \Iterator
    {
        yield 'path' => ['../users/5', ['name' => 'name'], '\'../users/5\' is not a valid project ID or identifier.'];
        yield 'query' => ['x?y', ['name' => 'name'], '\'x?y\' is not a valid project ID or identifier.'];
        yield 'dots' => ['..', ['name' => 'name'], '\'..\' is not a valid project ID or identifier.'];
        yield 'empty string' => ['', ['name' => 'name'], '\'\' is not a valid project ID or identifier.'];
        yield 'false' => [false, ['name' => 'name'], 'bool is not a valid project ID or identifier.'];
        yield 'empty array' => [[], ['name' => 'name'], 'array is not a valid project ID or identifier.'];
    }
}
