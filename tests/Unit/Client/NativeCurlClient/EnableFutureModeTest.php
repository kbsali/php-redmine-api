<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Client\NativeCurlClient;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Redmine\Client\NativeCurlClient;

#[CoversClass(NativeCurlClient::class)]
final class EnableFutureModeTest extends TestCase
{
    public function testEnableFutureModeDoesNothing(): void
    {
        $client = new NativeCurlClient('', '');

        $api = $client->getApi('issue');

        // @phpstan-ignore method.deprecated (the deprecated method is under test)
        @$client->enableFutureMode();

        $this->assertSame($api, $client->getApi('issue'));
    }

    public function testEnableFutureModeTriggersDeprecationNotice(): void
    {
        $client = new NativeCurlClient('', '');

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
            ['`Redmine\\Client\\NativeCurlClient::enableFutureMode()` is deprecated since v3.1.0 and will be removed in v4.0.0, it does nothing since v3.0.0. Remove the call.'],
            $messages,
        );
    }
}
