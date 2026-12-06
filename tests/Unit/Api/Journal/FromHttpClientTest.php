<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Journal;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Journal;
use Redmine\Http\HttpClient;

#[CoversClass(Journal::class)]
final class FromHttpClientTest extends TestCase
{
    public function testReturnsCorrectObject(): void
    {
        $httpClient = $this->createStub(HttpClient::class);

        $api = Journal::fromHttpClient($httpClient);

        $this->assertInstanceOf(Journal::class, $api);
    }
}
