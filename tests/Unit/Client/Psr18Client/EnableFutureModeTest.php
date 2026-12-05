<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Client\Psr18Client;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Redmine\Client\Psr18Client;

#[CoversClass(Psr18Client::class)]
final class EnableFutureModeTest extends TestCase
{
    public function testEnableFutureModeDoesNothing(): void
    {
        $client = $this->createClient();

        $api = $client->getApi('issue');

        // @phpstan-ignore method.deprecated (the deprecated method is under test)
        @$client->enableFutureMode();

        $this->assertSame($api, $client->getApi('issue'));
    }

    public function testEnableFutureModeTriggersDeprecationNotice(): void
    {
        $client = $this->createClient();

        $messages = [];

        set_error_handler(
            function (int $errno, string $errstr) use (&$messages): bool {
                $messages[] = $errstr;

                return true;
            },
            E_USER_DEPRECATED,
        );

        try {
            // @phpstan-ignore method.deprecated (the deprecated method is under test)
            $client->enableFutureMode();
        } finally {
            restore_error_handler();
        }

        $this->assertSame(
            ['`Redmine\\Client\\Psr18Client::enableFutureMode()` is deprecated since v3.1.0 and will be removed in v4.0.0, it does nothing since v3.0.0. Remove the call.'],
            $messages,
        );
    }

    private function createClient(): Psr18Client
    {
        return new Psr18Client(
            $this->createStub(ClientInterface::class),
            $this->createStub(RequestFactoryInterface::class),
            $this->createStub(StreamFactoryInterface::class),
            '',
            '',
        );
    }
}
