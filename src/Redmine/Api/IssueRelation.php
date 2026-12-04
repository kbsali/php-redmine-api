<?php

declare(strict_types=1);

namespace Redmine\Api;

use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\MissingParameterException;
use Redmine\Exception\SerializerException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Http\HttpFactory;
use Redmine\Serializer\JsonSerializer;

/**
 * Handling issue relations.
 *
 * @see   http://www.redmine.org/projects/redmine/wiki/Rest_IssueRelations
 *
 * @author Kevin Saliou <kevin at saliou dot name>
 */
final class IssueRelation extends AbstractApi
{
    use RequestParamsTrait;
    use ResponseValidationTrait;

    public static function fromHttpClient(HttpClient $httpClient): self
    {
        return new self($httpClient);
    }

    private function __construct(HttpClient $httpClient)
    {
        parent::__construct($httpClient);
    }

    /**
     * List relations of the given $issueId.
     *
     * @see http://www.redmine.org/projects/redmine/wiki/Rest_IssueRelations#GET
     *
     * @param int          $issueId the issue id
     * @param array<mixed> $params  optional parameters to be passed to the api (offset, limit, ...)
     *
     * @throws InvalidParameterException if $issueId is not a valid ID
     * @throws UnexpectedResponseException if response body could not be converted into array
     * @throws UnexpectedResponseException if the Redmine server delivers an unexpected status code
     *
     * @return array<mixed> list of relations found
     */
    final public function listByIssueId(int $issueId, array $params = []): array
    {
        try {
            return $this->retrieveData('/issues/' . Identifier::forResource($issueId) . '/relations.json', $params);
        } catch (SerializerException $th) {
            throw UnexpectedResponseException::create($this->getLastResponse(), $th);
        }
    }

    /**
     * Get extended information about the given relation $id.
     *
     * @see http://www.redmine.org/projects/redmine/wiki/Rest_IssueRelations#GET-2
     *
     * @param int|decimal-int-string $id the relation id
     *
     * @throws InvalidParameterException if $id is not a valid ID
     * @throws UnexpectedResponseException if the Redmine server delivers an unexpected response
     *
     * @return array<mixed> relation's details
     */
    public function show($id)
    {
        $this->lastResponse = $this->getHttpClient()->request(HttpFactory::makeJsonRequest(
            'GET',
            '/relations/' . Identifier::forResource($id) . '.json',
        ));

        $data = $this->getJsonArrayOrThrow();

        if (!array_key_exists('relation', $data) || !is_array($data['relation'])) {
            throw UnexpectedResponseException::create($this->lastResponse);
        }

        return $data['relation'];
    }

    /**
     * Delete a relation.
     *
     * @see http://www.redmine.org/projects/redmine/wiki/Rest_IssueRelations#DELETE
     *
     * @param int|decimal-int-string $id the relation id
     *
     * @throws InvalidParameterException if $id is not a valid ID
     *
     * @return string empty string on success
     */
    public function remove($id): string
    {
        $this->lastResponse = $this->getHttpClient()->request(HttpFactory::makeXmlRequest(
            'DELETE',
            '/relations/' . Identifier::forResource($id) . '.xml',
        ));

        $body = $this->lastResponse->getContent();

        $this->throwOnUnexpectedStatusCode(204);

        return $body;
    }

    /**
     * Create a new issue relation.
     *
     * @see http://www.redmine.org/projects/redmine/wiki/Rest_IssueRelations#POST
     * available $params:
     * - issue_to_id (required): the id of the related issue
     * - relation_type (required to explicit : default "relates"): the type of relation
     *   (in: "relates", "duplicates", "duplicated", "blocks", "blocked", "precedes", "follows", "copied_to", "copied_from")
     * - delay (optional): the delay for a "precedes" or "follows" relation
     *
     * @param int|decimal-int-string $issueId the ID of the issue we are creating the relation on
     * @param array<mixed>           $params  the new issue relation data
     *
     * @throws InvalidParameterException if $issueId is not a valid ID
     * @throws MissingParameterException Missing mandatory parameters
     * @throws UnexpectedResponseException if the Redmine server delivers an unexpected status code or a response that is no JSON object or array
     * @throws SerializerException if the response body is no valid JSON
     *
     * @return array<mixed>
     */
    public function create($issueId, array $params = [])
    {
        $defaults = [
            'relation_type' => 'relates',
        ];

        $params = $this->buildRequestParams($defaults, $params);

        if (!isset($params['issue_to_id'])) {
            throw new MissingParameterException('Theses parameters are mandatory: `issue_to_id`');
        }

        $this->lastResponse = $this->getHttpClient()->request(HttpFactory::makeJsonRequest(
            'POST',
            '/issues/' . Identifier::forResource($issueId) . '/relations.json',
            JsonSerializer::createFromArray(['relation' => $params])->getEncoded(),
        ));

        $body = $this->lastResponse->getContent();

        $this->throwOnUnexpectedStatusCode(201);

        $relation = JsonSerializer::createFromString($body)->getNormalized();

        if (! is_array($relation)) {
            throw UnexpectedResponseException::create($this->lastResponse);
        }

        return $relation;
    }
}
