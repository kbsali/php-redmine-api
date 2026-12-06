<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Http\ContentType;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Http\ContentType;

#[CoversClass(ContentType::class)]
final class GuessFromPathTest extends TestCase
{
    #[DataProvider('getPathData')]
    public function testGuessFromPathReturnsContentType(string $path, string $xmlType, string $expected): void
    {
        $this->assertSame($expected, ContentType::guessFromPath($path, $xmlType));
    }

    /**
     * @return \Iterator<string, array{string, string, string}>
     */
    public static function getPathData(): \Iterator
    {
        yield 'json' => ['/issues.json', 'application/xml', 'application/json'];
        yield 'json with query' => ['/issues.json?limit=25', 'application/xml', 'application/json'];
        yield 'xml' => ['/issues.xml', 'application/xml', 'application/xml'];
        yield 'xml with the type of the clients' => ['/issues.xml', 'text/xml', 'text/xml'];
        yield 'xml with query' => ['/issues.xml?limit=25', 'text/xml', 'text/xml'];
        yield 'upload as json' => ['/uploads.json', 'application/xml', 'application/octet-stream'];
        yield 'upload as xml' => ['/uploads.xml?filename=a.txt', 'text/xml', 'application/octet-stream'];
        yield 'upload in upper case' => ['/UPLOADS.JSON', 'application/xml', 'application/octet-stream'];
        yield 'upload as full URL' => ['https://example.com/uploads.json', 'text/xml', 'application/octet-stream'];
        // only the path counts, see #629
        yield 'upload in the query' => ['/issues.json?q=/uploads.json', 'application/xml', 'application/json'];
        yield 'upload xml in the query' => ['/issues.xml?q=/uploads.xml', 'text/xml', 'text/xml'];
        yield 'upload in the middle of the path' => ['/projects/uploads.json-files/issues.json', 'application/xml', 'application/json'];
        yield 'upload as the end of a file name' => ['/myuploads.json', 'application/xml', 'application/json'];
        yield 'upload in the base URL' => ['https://example.com/uploads.json/issues.json', 'text/xml', 'application/json'];
        yield 'other suffix' => ['/issues.csv', 'application/xml', ''];
        yield 'suffix only in the query' => ['/issues?format=.json', 'application/xml', ''];
        yield 'no path part' => ['?q=1', 'application/xml', ''];
        yield 'empty path' => ['', 'application/xml', ''];
    }
}
