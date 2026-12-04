<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Issue;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Issue;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Tests\Fixtures\AssertingHttpClient;
use SimpleXMLElement;

#[CoversClass(Issue::class)]
final class AddWatcherTest extends TestCase
{
    #[DataProvider('getAddWatcherData')]
    public function testAddWatcherReturnsCorrectResponse(int $issueId, int $watcherUserId, string $expectedPath, string $expectedBody, int $responseCode, string $response): void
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
        $api = Issue::fromHttpClient($client);

        // Perform the tests
        $return = $api->addWatcher($issueId, $watcherUserId);

        $this->assertInstanceOf(SimpleXMLElement::class, $return);
        $this->assertXmlStringEqualsXmlString($response, (string) $return->asXml());
    }

    /**
     * @return \Iterator<int|string, mixed[]>
     */
    public static function getAddWatcherData(): \Iterator
    {
        yield 'test with integers' => [
            25,
            5,
            '/issues/25/watchers.xml',
            <<<XML
                <?xml version="1.0" encoding="UTF-8"?>
                <user_id>5</user_id>
                XML,
            204,
            '<?xml version="1.0" encoding="UTF-8"?><issue></issue>',
        ];
    }

    public function testAddWatcherWithCorrectStatusCodeAndForwardCompatibilityReturnsEmptyString(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/issues/1/watchers.xml',
                'application/xml',
                '<?xml version="1.0" encoding="UTF-8"?><user_id>2</user_id>',
                204,
                '',
                '',
            ],
        );

        $api = Issue::fromHttpClient($client);


        $return = $api->addWatcher(1, 2);

        $this->assertSame('', $return);
    }

    public function testAddWatcherWithIncorrectStatusCodeThrowsException(): void
    {
        $client = AssertingHttpClient::create(
            $this,
            [
                'POST',
                '/issues/1/watchers.xml',
                'application/xml',
                '<?xml version="1.0" encoding="UTF-8"?><user_id>2</user_id>',
                500,
                '',
                '',
            ],
        );

        $api = Issue::fromHttpClient($client);

        $this->expectException(UnexpectedResponseException::class);


        $api->addWatcher(1, 2);
    }

    #[DataProvider('getInvalidValuesForAddWatcherData')]
    public function testAddWatcherWithInvalidValueThrowsException(mixed $id, mixed $watcherUserId, string $expectedMessage): void
    {
        $client = $this->createMock(HttpClient::class);
        $client->expects($this->never())->method('request');

        $api = Issue::fromHttpClient($client);

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        // @phpstan-ignore argument.type, argument.type (the value is invalid on purpose)
        $api->addWatcher($id, $watcherUserId);
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidValuesForAddWatcherData(): \Iterator
    {
        yield 'path' => ['../users/5', 5, '\'../users/5\' is not a valid ID.'];
        yield 'exponent' => ['1e2', 5, '\'1e2\' is not a valid ID.'];
        yield 'zero' => [0, 5, '0 is not a valid ID.'];
        yield 'markup as watcherUserId' => ['5', '<a>5</a>', '\'<a>5</a>\' is not a valid ID.'];
        yield 'list as watcherUserId' => ['5', '5,6', '\'5,6\' is not a valid ID.'];
        yield 'plus sign as watcherUserId' => ['5', '+5', '\'+5\' is not a valid ID.'];
        yield 'word as watcherUserId' => ['5', 'abc', '\'abc\' is not a valid ID.'];
        yield 'zero as watcherUserId' => ['5', 0, '0 is not a valid ID.'];
    }
}
