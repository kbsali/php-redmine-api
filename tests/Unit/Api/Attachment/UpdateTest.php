<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Attachment;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Attachment;
use Redmine\Api\Param;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;

#[CoversClass(Attachment::class)]
final class UpdateTest extends TestCase
{
    /**
     * @param array<mixed> $parameters
     */
    #[DataProvider('getUpdateData')]
    public function testUpdateReturnsCorrectResponse(int $id, array $parameters, string $expectedPath, string $expectedContent, bool $expectedReturn): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                $expectedPath,
                'application/json',
                $expectedContent,
                204,
                '',
                '',
            ],
        );

        // Create the object under test
        $api = Attachment::fromHttpClient($client);

        // Perform the tests
        $this->assertSame($expectedReturn, $api->update($id, $parameters));
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getUpdateData(): \Iterator
    {
        yield 'test with all params' => [
            5,
            [
                'filename' => 'renamed.zip',
                'description' => 'updated',
            ],
            '/attachments/5.json',
            '{"attachment":{"filename":"renamed.zip","description":"updated"}}',
            true,
        ];
        yield 'test clear description' => [
            5,
            [
                'description' => Param::Clear,
            ],
            '/attachments/5.json',
            '{"attachment":{"description":""}}',
            true,
        ];
        yield 'test empty values are sent unchanged' => [
            5,
            [
                'filename' => null,
                'description' => '',
            ],
            '/attachments/5.json',
            '{"attachment":{"filename":null,"description":""}}',
            true,
        ];
    }

    public function testUpdateThrowsUnexpectedResponseException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'PUT',
                '/attachments/5.json',
                'application/json',
                '{"attachment":[]}',
                403,
                '',
                '',
            ],
        );

        $api = Attachment::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('The Redmine server replied with an unexpected response.');

        $api->update(5, []);
    }

    #[DataProvider('getInvalidValuesForUpdateData')]
    public function testUpdateWithInvalidValueThrowsException(mixed $id, mixed $params, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Attachment::fromHttpClient($client);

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
