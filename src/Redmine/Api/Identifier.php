<?php

declare(strict_types=1);

namespace Redmine\Api;

use Redmine\Exception\InvalidParameterException;
use Stringable;

/**
 * A validated value that identifies a resource in a request.
 *
 * Redmine cuts off or removes parts of many invalid values and works on whatever is left,
 * so a value is only valid if Redmine uses all of it.
 *
 * Values are checked by their string form, so numbers and stringable objects like
 * the elements of an XML response are accepted, too.
 *
 * @internal
 */
final readonly class Identifier implements Stringable
{
    private const ID = '/\A0*[1-9][0-9]*\z/';

    private const USER_ID = '/\A(?:0*[1-9][0-9]*|current)\z/';

    /** an ID or an identifier, which must not consist of digits only */
    private const PROJECT = '/\A(?:0*[1-9][0-9]*|(?![0-9]+\z)[A-Za-z0-9_-]+)\z/';

    private const WIKI_PAGE_TITLE = '/\A[^.,\/?;|:]+\z/';

    /**
     * The ID of a resource.
     *
     * @throws InvalidParameterException if the value is not a positive integer or a string of digits
     */
    public static function forResource(mixed $value): self
    {
        return self::fromPattern($value, self::ID, 'ID');
    }

    /**
     * The ID of a user or the keyword `current` for the user whose credentials are used.
     *
     * @throws InvalidParameterException if the value is neither an ID nor `current`
     */
    public static function forUserOrCurrent(mixed $value): self
    {
        return self::fromPattern($value, self::USER_ID, 'user ID');
    }

    /**
     * The ID or the identifier of a project.
     *
     * @throws InvalidParameterException if the value is neither an ID nor a project identifier
     */
    public static function forProject(mixed $value): self
    {
        // a negative number would pass as an identifier, because it may start with a hyphen
        $pattern = (is_int($value) || is_float($value)) ? self::ID : self::PROJECT;

        return self::fromPattern($value, $pattern, 'project ID or identifier');
    }

    /**
     * The title of a wiki page.
     *
     * @throws InvalidParameterException if the title is empty or contains a character that Redmine removes or does not accept
     */
    public static function forWikiPage(mixed $value): self
    {
        return self::fromPattern($value, self::WIKI_PAGE_TITLE, 'wiki page title');
    }

    /**
     * @throws InvalidParameterException if the value does not match the pattern
     */
    private static function fromPattern(mixed $value, string $pattern, string $kind): self
    {
        if (is_int($value) || is_float($value) || is_string($value) || $value instanceof Stringable) {
            $string = (string) $value;

            if (preg_match($pattern, $string) === 1) {
                return new self($string);
            }

            $shown = is_string($value) || is_object($value) ? "'" . $string . "'" : $string;
        } else {
            $shown = get_debug_type($value);
        }

        throw new InvalidParameterException(sprintf('%s is not a valid %s.', $shown, $kind));
    }

    private function __construct(private string $value) {}

    /**
     * The value encoded for the use in a path.
     */
    public function __toString(): string
    {
        return rawurlencode($this->value);
    }
}
