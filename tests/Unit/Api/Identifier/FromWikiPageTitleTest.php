<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Identifier;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Identifier;
use Redmine\Exception\InvalidParameterException;

#[CoversClass(Identifier::class)]
final class FromWikiPageTitleTest extends TestCase
{
    #[DataProvider('getValidData')]
    public function testFromWikiPageTitleReturnsValueForTheRequest(mixed $value, string $expected): void
    {
        $this->assertSame($expected, (string) Identifier::fromWikiPageTitle($value));
    }

    /**
     * @return \Iterator<string, array{mixed, string}>
     */
    public static function getValidData(): \Iterator
    {
        yield 'title' => ['Page', 'Page'];
        yield 'space' => ['Two words', 'Two%20words'];
        yield 'non-ASCII letter' => ['Ünï', '%C3%9Cn%C3%AF'];
        yield 'characters that have a meaning in a URL' => ['a#b%c&d+e', 'a%23b%25c%26d%2Be'];
        yield 'quotes and backslash' => ['a"b\'c\\d', 'a%22b%27c%5Cd'];
        yield 'newline' => ["a\nb", 'a%0Ab'];
        yield 'integer' => [5, '5'];
    }

    #[DataProvider('getInvalidData')]
    public function testFromWikiPageTitleWithInvalidValueThrowsException(mixed $value, string $expectedMessage): void
    {
        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        Identifier::fromWikiPageTitle($value);
    }

    /**
     * @return \Iterator<string, array{mixed, string}>
     */
    public static function getInvalidData(): \Iterator
    {
        yield 'empty string' => ['', '\'\' is not a valid wiki page title.'];
        yield 'null' => [null, 'null is not a valid wiki page title.'];
        yield 'true' => [true, 'bool is not a valid wiki page title.'];
        yield 'array' => [['a'], 'array is not a valid wiki page title.'];
        yield 'fraction' => [5.9, '5.9 is not a valid wiki page title.'];
        yield 'dot' => ['Version 1.0', '\'Version 1.0\' is not a valid wiki page title.'];
        yield 'single dot' => ['.', '\'.\' is not a valid wiki page title.'];
        yield 'dots' => ['..', '\'..\' is not a valid wiki page title.'];
        yield 'comma' => ['a,b', '\'a,b\' is not a valid wiki page title.'];
        yield 'slash' => ['a/b', '\'a/b\' is not a valid wiki page title.'];
        yield 'question mark' => ['a?b', '\'a?b\' is not a valid wiki page title.'];
        yield 'semicolon' => ['a;b', '\'a;b\' is not a valid wiki page title.'];
        yield 'pipe' => ['a|b', '\'a|b\' is not a valid wiki page title.'];
        yield 'colon' => ['a:b', '\'a:b\' is not a valid wiki page title.'];
    }
}
