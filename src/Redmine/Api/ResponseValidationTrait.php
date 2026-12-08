<?php

declare(strict_types=1);

namespace Redmine\Api;

use Redmine\Exception\SerializerException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Serializer\JsonSerializer;

/**
 * Validate the last response of an API.
 *
 * @internal
 */
trait ResponseValidationTrait
{
    /**
     * @throws UnexpectedResponseException if the status code of the last response is not one of the expected status codes
     */
    private function throwOnUnexpectedStatusCode(int ...$expectedStatusCodes): void
    {
        if (!in_array($this->lastResponse->getStatusCode(), $expectedStatusCodes, true)) {
            throw UnexpectedResponseException::create($this->lastResponse);
        }
    }

    /**
     * @throws UnexpectedResponseException if the last response is not a successful response with a JSON array
     *
     * @return array<mixed>
     */
    private function getJsonArrayOrThrow(): array
    {
        $this->throwOnUnexpectedStatusCode(200);

        $body = $this->lastResponse->getContent();

        if ($body === '') {
            throw UnexpectedResponseException::create($this->lastResponse);
        }

        try {
            $data = JsonSerializer::createFromString($body)->getNormalized();
        } catch (SerializerException $e) {
            throw UnexpectedResponseException::create($this->lastResponse, $e);
        }

        if (!is_array($data)) {
            throw UnexpectedResponseException::create($this->lastResponse);
        }

        return $data;
    }

    /**
     * Returns the id => name pairs of the entries of a list response.
     *
     * @param array<mixed> $list the response of a list method
     * @param string $key the key of the list in the response, e.g. `groups`
     * @param string $nameKey the key of the name in an entry, e.g. `login` for users
     *
     * @throws UnexpectedResponseException if the list is no array or an entry lacks an integer id or a string name
     *
     * @return array<int,string> an empty array if the response has no list
     */
    private function getNamesFromList(array $list, string $key, string $nameKey = 'name'): array
    {
        if (! array_key_exists($key, $list)) {
            return [];
        }

        if (! is_array($list[$key])) {
            throw UnexpectedResponseException::create($this->lastResponse);
        }

        $names = [];

        foreach ($list[$key] as $entry) {
            if (! is_array($entry) || ! isset($entry['id'], $entry[$nameKey]) || ! is_int($entry['id']) || ! is_string($entry[$nameKey])) {
                throw UnexpectedResponseException::create($this->lastResponse);
            }

            $names[$entry['id']] = $entry[$nameKey];
        }

        return $names;
    }
}
