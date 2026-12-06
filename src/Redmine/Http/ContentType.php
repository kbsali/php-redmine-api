<?php

declare(strict_types=1);

namespace Redmine\Http;

/**
 * Guesses the Content-Type of a request from its path.
 *
 * @internal
 */
final class ContentType
{
    /**
     * @param string $path    the path of the request or the full URL, with or without query
     * @param string $xmlType the type of an XML request, `application/xml` or `text/xml`
     *
     * @return string the Content-Type, or an empty string if the path does not tell it
     */
    public static function guessFromPath(string $path, string $xmlType): string
    {
        $urlPath = (string) parse_url($path, PHP_URL_PATH);

        // only the path is checked, not the query, see #629
        $lowerUrlPath = strtolower($urlPath);

        if (str_ends_with($lowerUrlPath, '/uploads.json') || str_ends_with($lowerUrlPath, '/uploads.xml')) {
            return 'application/octet-stream';
        }

        if (str_ends_with($urlPath, 'json')) {
            return 'application/json';
        }

        if (str_ends_with($urlPath, 'xml')) {
            return $xmlType;
        }

        return '';
    }
}
