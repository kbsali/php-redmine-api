<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Api\Identifier;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Api\Identifier;
use Redmine\Exception\InvalidParameterException;
use SimpleXMLElement;

#[CoversClass(Identifier::class)]
final class FromProjectTest extends TestCase
{
    #[DataProvider('getValidData')]
    public function testFromProjectReturnsValueForTheRequest(mixed $value, string $expected): void
    {
        $this->assertSame($expected, (string) Identifier::fromProject($value));
    }

    /**
     * @return \Iterator<string, array{mixed, string}>
     */
    public static function getValidData(): \Iterator
    {
        yield 'integer' => [5, '5'];
        yield 'string of digits' => ['05', '05'];
        yield 'element of a response' => [new SimpleXMLElement('<id>5</id>'), '5'];
        yield 'identifier' => ['my-project_2', 'my-project_2'];
        yield 'identifier starting with a digit' => ['5-foo', '5-foo'];
        yield 'identifier starting with a hyphen' => ['-5', '-5'];
        yield 'identifier in upper case' => ['Project', 'Project'];
        yield 'reserved identifier' => ['new', 'new'];
    }

    #[DataProvider('getInvalidData')]
    public function testFromProjectWithInvalidValueThrowsException(mixed $value, string $expectedMessage): void
    {
        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        Identifier::fromProject($value);
    }

    /**
     * @return \Iterator<string, array{mixed, string}>
     */
    public static function getInvalidData(): \Iterator
    {
        yield 'zero' => [0, '0 is not a valid project ID or identifier.'];
        yield 'string zero' => ['0', '\'0\' is not a valid project ID or identifier.'];
        yield 'negative integer' => [-5, '-5 is not a valid project ID or identifier.'];
        yield 'fraction' => [5.9, '5.9 is not a valid project ID or identifier.'];
        yield 'true' => [true, 'bool is not a valid project ID or identifier.'];
        yield 'null' => [null, 'null is not a valid project ID or identifier.'];
        yield 'array' => [['a'], 'array is not a valid project ID or identifier.'];
        yield 'empty string' => ['', '\'\' is not a valid project ID or identifier.'];
        yield 'dot' => ['a.b', '\'a.b\' is not a valid project ID or identifier.'];
        yield 'dots' => ['..', '\'..\' is not a valid project ID or identifier.'];
        yield 'slash' => ['a/b', '\'a/b\' is not a valid project ID or identifier.'];
        yield 'path' => ['../users/5', '\'../users/5\' is not a valid project ID or identifier.'];
        yield 'query' => ['a?b', '\'a?b\' is not a valid project ID or identifier.'];
        yield 'fragment' => ['a#b', '\'a#b\' is not a valid project ID or identifier.'];
        yield 'space' => ['a b', '\'a b\' is not a valid project ID or identifier.'];
        yield 'leading space' => [' abc', '\' abc\' is not a valid project ID or identifier.'];
        yield 'umlaut' => ['äbc', '\'äbc\' is not a valid project ID or identifier.'];
        yield 'percent' => ['a%2Fb', '\'a%2Fb\' is not a valid project ID or identifier.'];
        yield 'trailing newline' => ["abc\n", "'abc\n' is not a valid project ID or identifier."];
    }
}
