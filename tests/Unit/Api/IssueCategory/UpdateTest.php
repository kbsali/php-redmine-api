<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\IssueCategory;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\IssueCategory;
use Redmine\Api\Param;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(IssueCategory::class)]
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
        $api = IssueCategory::fromHttpClient($client);

        // Perform the tests
        $this->assertSame('', $api->update($id, $parameters));
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getUpdateData(): \Iterator
    {
        yield 'test update the name' => [
            5,
            [
                'name' => 'new name',
            ],
            '/issue_categories/5.xml',
            <<< XML
                <?xml version="1.0"?>
                <issue_category>
                    <name>new name</name>
                </issue_category>
                XML,
            204,
            '',
        ];
        yield 'test assign user to category' => [
            5,
            [
                'assigned_to_id' => 2,
            ],
            '/issue_categories/5.xml',
            <<< XML
                <?xml version="1.0"?>
                <issue_category>
                    <assigned_to_id>2</assigned_to_id>
                </issue_category>
                XML,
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
                '/issue_categories/5.xml',
                'application/xml',
                '<?xml version="1.0"?><issue_category><name>new name</name></issue_category>',
                500,
                '',
                '',
            ],
        );

        $api = IssueCategory::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->update(5, ['name' => 'new name']);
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

        $api = IssueCategory::fromHttpClient($client);


        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"assigned_to_id"');

        $api->update(1, ['assigned_to_id' => $value]);
    }

    public function testUpdateWithParamClearSendsEmptyValue(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                '/issue_categories/1.xml',
                'application/xml',
                '<?xml version="1.0"?><issue_category><assigned_to_id></assigned_to_id></issue_category>',
                204,
                '',
                '',
            ],
        );

        $api = IssueCategory::fromHttpClient($client);

        $this->assertSame('', $api->update(1, ['assigned_to_id' => Param::Clear]));
    }

    #[DataProvider('getInvalidValuesForUpdateData')]
    public function testUpdateWithInvalidValueThrowsException(mixed $id, mixed $params, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = IssueCategory::fromHttpClient($client);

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
        yield 'path' => ['../users/5', [], '\'../users/5\' is not a valid ID.'];
        yield 'exponent' => ['1e2', [], '\'1e2\' is not a valid ID.'];
        yield 'zero' => [0, [], '0 is not a valid ID.'];
    }
}
