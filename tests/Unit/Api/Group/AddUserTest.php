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
use SimpleXMLElement;

#[CoversClass(Group::class)]
final class AddUserTest extends TestCase
{
    #[DataProvider('getAddUserData')]
    public function testAddUserReturnsCorrectResponse(int $groupId, int $userId, string $expectedPath, string $expectedBody, int $responseCode, string $response): void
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
        $api = Group::fromHttpClient($client);

        // Perform the tests
        $return = $api->addUser($groupId, $userId);

        $this->assertInstanceOf(SimpleXMLElement::class, $return);
        $this->assertXmlStringEqualsXmlString($response, (string) $return->asXml());
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getAddUserData(): \Iterator
    {
        yield 'test with integers' => [
            25,
            5,
            '/groups/25/users.xml',
            <<<XML
                <?xml version="1.0" encoding="UTF-8"?>
                <user_id>5</user_id>
                XML,
            204,
            '<?xml version="1.0" encoding="UTF-8"?><issue></issue>',
        ];
    }

    public function testAddUserWithCorrectStatusCodeAndForwardCompatibilityReturnsEmptyString(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/groups/1/users.xml',
                'application/xml',
                '<?xml version="1.0" encoding="UTF-8"?><user_id>2</user_id>',
                204,
                '',
                '',
            ],
        );

        $api = Group::fromHttpClient($client);


        $return = $api->addUser(1, 2);

        $this->assertSame('', $return);
    }

    public function testAddUserWithIncorrectStatusCodeThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/groups/1/users.xml',
                'application/xml',
                '<?xml version="1.0" encoding="UTF-8"?><user_id>2</user_id>',
                500,
                '',
                '',
            ],
        );

        $api = Group::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->addUser(1, 2);
    }

    #[DataProvider('getInvalidValuesForAddUserData')]
    public function testAddUserWithInvalidValueThrowsException(mixed $id, mixed $userId, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Group::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type, argument.type (the value is invalid on purpose)
        $api->addUser($id, $userId);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForAddUserData(): \Iterator
    {
        yield 'path' => ['../users/5', 5, '\'../users/5\' is not a valid ID.'];
        yield 'exponent' => ['1e2', 5, '\'1e2\' is not a valid ID.'];
        yield 'zero' => [0, 5, '0 is not a valid ID.'];
        yield 'markup as userId' => ['5', '<a>5</a>', '\'<a>5</a>\' is not a valid ID.'];
        yield 'list as userId' => ['5', '5,6', '\'5,6\' is not a valid ID.'];
        yield 'plus sign as userId' => ['5', '+5', '\'+5\' is not a valid ID.'];
        yield 'word as userId' => ['5', 'abc', '\'abc\' is not a valid ID.'];
        yield 'zero as userId' => ['5', 0, '0 is not a valid ID.'];
    }
}
