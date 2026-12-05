<?php

declare(strict_types=1);

namespace Redmine\Api;

use InvalidArgumentException;
use Redmine\Api;
use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\SerializerException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Http\HttpFactory;
use Redmine\Http\Response;
use Redmine\Serializer\JsonSerializer;
use Redmine\Serializer\PathSerializer;
use Redmine\Serializer\XmlSerializer;

/**
 * Abstract class for Api classes.
 *
 * @author Kevin Saliou <kevin at saliou dot name>
 */
abstract class AbstractApi implements Api
{
    use ResponseValidationTrait;

    private \Redmine\Http\HttpClient $httpClient;

    /**
     * @var Response
     */
    protected $lastResponse;

    /**
     * @param HttpClient $client
     */
    public function __construct($client)
    {
        if (! $client instanceof HttpClient) {
            throw new InvalidArgumentException(sprintf(
                '%s(): Argument #1 ($client) must be of type %s, `%s` given',
                __METHOD__,
                HttpClient::class,
                get_debug_type($client),
            ));
        }

        $this->httpClient = $client;
    }

    final protected function getHttpClient(): HttpClient
    {
        return $this->httpClient;
    }

    final public function getLastResponse(): Response
    {
        return ($this->lastResponse instanceof Response) ? $this->lastResponse : HttpFactory::makeResponse(0, '', '');
    }

    /**
     * Retrieves as many elements as you want of a given endpoint (even if the
     * total number of elements is greater than 100).
     *
     * @param string       $endpoint API end point
     * @param array<mixed> $params   optional query parameters to be passed to the api (offset, limit, ...)
     *
     * @throws InvalidParameterException if `limit` or `offset` is neither an integer nor a string of an integer
     * @throws UnexpectedResponseException if the status code is not 200
     * @throws SerializerException if response body could not be converted into array
     *
     * @return array<mixed> elements found
     */
    protected function retrieveData(string $endpoint, array $params = []): array
    {
        if ($params === []) {
            return $this->requestDataAsArray($endpoint);
        }

        $params = array_merge(
            [
                'limit' => 25,
                'offset' => 0,
            ],
            $params,
        );

        $limit = $this->toIntegerParam('limit', $params['limit']);
        $offset = $this->toIntegerParam('offset', $params['offset']);

        $params = array_filter(
            $params,
            static fn($value): bool => false !== $value
                && null !== $value
                && '' !== $value
                && (!is_array($value) && !is_object($value) || !empty($value)),
        );

        $returnData = [];

        // Redmine max limit is 100,
        // @see https://www.redmine.org/projects/redmine/wiki/Rest_api#Collection-resources-and-pagination
        $redmineLimit = 100;
        $requestedLimit = $remaininglimit = $limit;

        while ($remaininglimit > 0) {
            if ($remaininglimit > $redmineLimit) {
                $realLimit = $redmineLimit;
                $remaininglimit -= $redmineLimit;
            } else {
                $realLimit = $remaininglimit;
                $remaininglimit = 0;
            }
            $params['limit'] = $realLimit;
            $params['offset'] = $offset;

            $newDataSet = $this->requestDataAsArray(PathSerializer::create($endpoint, $params)->getPath());

            $returnData = array_merge_recursive($returnData, $newDataSet);

            // After the first request we know the total_count for this endpoint
            // so lets use the total_count to correct $requestedLimit to save us
            // from making unnecessary requests
            // e.g. total_count = 5 and $requestedLimit = 500 will make only 1 request instead of 2
            if (isset($newDataSet['total_count']) && is_numeric($newDataSet['total_count']) && $newDataSet['total_count'] < $requestedLimit) {
                $requestedLimit = $remaininglimit = (int) $newDataSet['total_count'];

                if ($remaininglimit > $redmineLimit) {
                    $realLimit = $redmineLimit;
                    $remaininglimit -= $redmineLimit;
                } else {
                    $realLimit = $remaininglimit;
                    $remaininglimit = 0;
                }
            }

            $offset += $realLimit;

            if (
                $newDataSet === []
                || !isset($newDataSet['limit'])
                || (
                    isset($newDataSet['offset'])
                    && isset($newDataSet['total_count'])
                    && $newDataSet['offset'] >= $newDataSet['total_count']
                )
            ) {
                $remaininglimit = 0;
            }
        }

        return $returnData;
    }

    /**
     * Requests the path and returns the response body as array.
     *
     * @throws UnexpectedResponseException if the status code is not 200
     * @throws SerializerException if response body could not be converted into array
     *
     * @return array<mixed>
     */
    private function requestDataAsArray(string $path): array
    {
        $this->lastResponse = $this->getHttpClient()->request(HttpFactory::makeRequest(
            'GET',
            $path,
            $this->getContentTypeFromPath($path),
        ));

        $this->throwOnUnexpectedStatusCode(200);

        return $this->getResponseAsArray($this->lastResponse);
    }

    /**
     * Returns an integer param like `limit` or `offset` as integer.
     *
     * @throws InvalidParameterException if the value is neither an integer nor a string of an integer
     */
    private function toIntegerParam(string $name, mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/\A-?[0-9]+\z/', $value) === 1) {
            return (int) $value;
        }

        throw new InvalidParameterException(sprintf(
            'The parameter "%s" must be an integer or a string of an integer, %s given.',
            $name,
            is_string($value) ? "'" . $value . "'" : get_debug_type($value),
        ));
    }

    /**
     * returns the last response body as array.
     *
     * @throws SerializerException if response body could not be converted into array
     *
     * @return array<mixed>
     */
    private function getResponseAsArray(Response $response): array
    {
        $body = $response->getContent();
        $contentType = $response->getContentType();
        $returnData = null;

        // parse XML
        if (str_starts_with($contentType, 'application/xml')) {
            $returnData = XmlSerializer::createFromString($body)->getNormalized();
        } elseif (str_starts_with($contentType, 'application/json')) {
            $returnData = JsonSerializer::createFromString($body)->getNormalized();
        }

        if (!is_array($returnData)) {
            throw new SerializerException('Could not convert response body into array: ' . $body);
        }

        return $returnData;
    }

    private function getContentTypeFromPath(string $path): string
    {
        $urlPath = (string) parse_url($path, PHP_URL_PATH);

        $path = strtolower($path);

        if (str_contains($path, '/uploads.json') || str_contains($path, '/uploads.xml')) {
            return 'application/octet-stream';
        }

        if (str_ends_with($urlPath, 'json')) {
            return 'application/json';
        }

        if (str_ends_with($urlPath, 'xml')) {
            return 'application/xml';
        }

        return '';
    }
}
