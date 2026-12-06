<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\ProjectFile;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Redmine\Api\ProjectFile;
use Redmine\Http\HttpClient;

#[CoversClass(ProjectFile::class)]
final class FromHttpClientTest extends TestCase
{
    public function testReturnsCorrectObject(): void
    {
        $httpClient = $this->createStub(HttpClient::class);

        $api = ProjectFile::fromHttpClient($httpClient);

        $this->assertInstanceOf(ProjectFile::class, $api);
    }
}
