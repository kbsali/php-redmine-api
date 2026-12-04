<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\TimeEntry;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Param;
use Redmine\Api\TimeEntry;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(TimeEntry::class)]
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
        $api = TimeEntry::fromHttpClient($client);

        // Perform the tests
        $this->assertSame('', $api->update($id, $parameters));
    }

    public function testUpdateWithIncorrectStatusCodeThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                '/time_entries/1.xml',
                'application/xml',
                '<?xml version="1.0"?><time_entry><id>1</id><hours>10.25</hours></time_entry>',
                500,
                '',
                '',
            ],
        );

        $api = TimeEntry::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->update(1, ['hours' => '10.25']);
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getUpdateData(): \Iterator
    {
        yield 'test with comments' => [
            1,
            [
                'hours' => '10.25',
                'comments' => 'some text with xml entities: & < > " \' ',
            ],
            '/time_entries/1.xml',
            <<< XML
                <?xml version="1.0"?>
                <time_entry>
                    <id>1</id>
                    <hours>10.25</hours>
                    <comments>some text with xml entities: &amp; &lt; &gt; " ' </comments>
                </time_entry>
                XML,
            204,
            '',
        ];
        yield 'test with custom fields' => [
            1,
            [
                'custom_fields' => [
                    [
                        'id' => 1,
                        'name' => 'Affected version',
                        'value' => '1.0.1',
                    ],
                    [
                        'id' => 2,
                        'name' => 'Resolution',
                        'value' => 'Fixed',
                    ],
                ],
            ],
            '/time_entries/1.xml',
            <<< XML
                <?xml version="1.0"?>
                <time_entry>
                    <id>1</id>
                    <custom_fields type="array">
                        <custom_field name="Affected version" id="1">
                            <value>1.0.1</value>
                        </custom_field>
                        <custom_field name="Resolution" id="2">
                            <value>Fixed</value>
                        </custom_field>
                    </custom_fields>
                </time_entry>
                XML,
            204,
            '',
        ];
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

        $api = TimeEntry::fromHttpClient($client);


        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"comments"');

        $api->update(1, ['comments' => $value]);
    }

    public function testUpdateWithParamClearSendsEmptyValue(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                '/time_entries/1.xml',
                'application/xml',
                '<?xml version="1.0"?><time_entry><id>1</id><comments></comments></time_entry>',
                204,
                '',
                '',
            ],
        );

        $api = TimeEntry::fromHttpClient($client);

        $this->assertSame('', $api->update(1, ['comments' => Param::Clear]));
    }

    #[DataProvider('getInvalidValuesForUpdateData')]
    public function testUpdateWithInvalidValueThrowsException(mixed $id, mixed $params, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = TimeEntry::fromHttpClient($client);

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
        yield 'empty string' => ['', [], '\'\' is not a valid ID.'];
        yield 'false' => [false, [], 'bool is not a valid ID.'];
        yield 'empty array' => [[], [], 'array is not a valid ID.'];
    }
}
