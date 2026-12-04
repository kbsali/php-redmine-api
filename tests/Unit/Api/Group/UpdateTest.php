<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Group;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Group;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Group::class)]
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
        $api = Group::fromHttpClient($client);

        // Perform the tests
        $this->assertSame('', $api->update($id, $parameters));
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getUpdateData(): \Iterator
    {
        yield 'test with name' => [
            1,
            ['name' => 'Group Name'],
            '/groups/1.xml',
            '<?xml version="1.0"?><group><name>Group Name</name></group>',
            204,
            '',
        ];
        yield 'test with user ids' => [
            1,
            ['user_ids' => [1, 2, 3]],
            '/groups/1.xml',
            '<?xml version="1.0"?><group><user_ids type="array"><user_id>1</user_id><user_id>2</user_id><user_id>3</user_id></user_ids></group>',
            204,
            '',
        ];
        yield 'test with name and user ids' => [
            1,
            ['name' => 'Developers', 'user_ids' => [3, 5]],
            '/groups/1.xml',
            <<< XML
                <?xml version="1.0"?>
                <group>
                    <name>Developers</name>
                    <user_ids type="array">
                        <user_id>3</user_id>
                        <user_id>5</user_id>
                    </user_ids>
                </group>
                XML,
            204,
            '',
        ];
        yield 'test with custom fields' => [
            1,
            ['custom_fields' => [['id' => 1, 'value' => 5]]],
            '/groups/1.xml',
            '<?xml version="1.0"?><group><custom_fields type="array"><custom_field id="1"><value>5</value></custom_field></custom_fields></group>',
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
                '/groups/1.xml',
                'application/xml',
                '<?xml version="1.0"?><group></group>',
                500,
                '',
                '',
            ],
        );

        $api = Group::fromHttpClient($client);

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

        $api = Group::fromHttpClient($client);


        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"name"');

        $api->update(1, ['name' => $value]);
    }

    #[DataProvider('getInvalidValuesForUpdateData')]
    public function testUpdateWithInvalidValueThrowsException(mixed $id, mixed $params, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Group::fromHttpClient($client);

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
        yield 'zero' => [0, [], '0 is not a valid ID.'];
        yield 'negative number' => [-5, [], '-5 is not a valid ID.'];
    }
}
