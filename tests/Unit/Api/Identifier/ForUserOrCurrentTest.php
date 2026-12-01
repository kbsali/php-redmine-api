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
final class ForUserOrCurrentTest extends TestCase
{
    #[DataProvider('getValidData')]
    public function testForUserOrCurrentReturnsValueForTheRequest(mixed $value, string $expected): void
    {
        $this->assertSame($expected, (string) Identifier::forUserOrCurrent($value));
    }

    /**
     * @return \Iterator<string, array{mixed, string}>
     */
    public static function getValidData(): \Iterator
    {
        yield 'integer' => [5, '5'];
        yield 'string of digits' => ['5', '5'];
        yield 'leading zero' => ['05', '05'];
        yield 'more digits than an integer holds' => ['99999999999999999999', '99999999999999999999'];
        yield 'element of a response' => [new SimpleXMLElement('<id>5</id>'), '5'];
        yield 'integral float' => [5.0, '5'];
        yield 'keyword current' => ['current', 'current'];
    }

    #[DataProvider('getInvalidData')]
    public function testForUserOrCurrentWithInvalidValueThrowsException(mixed $value, string $expectedMessage): void
    {
        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage($expectedMessage);

        Identifier::forUserOrCurrent($value);
    }

    /**
     * @return \Iterator<string, array{mixed, string}>
     */
    public static function getInvalidData(): \Iterator
    {
        yield 'zero' => [0, '0 is not a valid user ID.'];
        yield 'negative integer' => [-5, '-5 is not a valid user ID.'];
        yield 'fraction' => [5.9, '5.9 is not a valid user ID.'];
        yield 'true' => [true, 'bool is not a valid user ID.'];
        yield 'false' => [false, 'bool is not a valid user ID.'];
        yield 'null' => [null, 'null is not a valid user ID.'];
        yield 'array' => [[5], 'array is not a valid user ID.'];
        yield 'object' => [new \stdClass(), 'stdClass is not a valid user ID.'];
        yield 'empty string' => ['', '\'\' is not a valid user ID.'];
        yield 'string zero' => ['0', '\'0\' is not a valid user ID.'];
        yield 'zeros' => ['00', '\'00\' is not a valid user ID.'];
        yield 'negative string' => ['-5', '\'-5\' is not a valid user ID.'];
        yield 'plus sign' => ['+5', '\'+5\' is not a valid user ID.'];
        yield 'leading space' => [' 5', '\' 5\' is not a valid user ID.'];
        yield 'trailing space' => ['5 ', '\'5 \' is not a valid user ID.'];
        yield 'exponent' => ['1e2', '\'1e2\' is not a valid user ID.'];
        yield 'decimal point' => ['5.9', '\'5.9\' is not a valid user ID.'];
        yield 'suffix' => ['5-foo', '\'5-foo\' is not a valid user ID.'];
        yield 'list' => ['5,6', '\'5,6\' is not a valid user ID.'];
        yield 'path' => ['../users/5', '\'../users/5\' is not a valid user ID.'];
        yield 'query' => ['5.xml?x=', '\'5.xml?x=\' is not a valid user ID.'];
        yield 'dots' => ['..', '\'..\' is not a valid user ID.'];
        yield 'word' => ['abc', '\'abc\' is not a valid user ID.'];
        yield 'trailing newline' => ["5\n", "'5\n' is not a valid user ID."];
        yield 'upper case keyword' => ['CURRENT', '\'CURRENT\' is not a valid user ID.'];
        yield 'keyword me' => ['me', '\'me\' is not a valid user ID.'];
    }
}
