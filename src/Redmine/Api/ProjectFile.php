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
 * Listing and adding the files of a project.
 *
 * @see https://www.redmine.org/projects/redmine/wiki/Rest_Files
 */
final class ProjectFile extends AbstractApi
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
     * List the files of a project.
     *
     * Redmine does not paginate this list.
     *
     * @see https://www.redmine.org/projects/redmine/wiki/Rest_Files#GET
     *
     * @param string|int $projectIdentifier project id or literal identifier
     *
     * @throws InvalidParameterException if $projectIdentifier is not a valid project ID or identifier
     * @throws UnexpectedResponseException if the Redmine server delivers an unexpected response
     *
     * @return array<mixed> the files of the project
     */
    final public function listByProject($projectIdentifier): array
    {
        $this->lastResponse = $this->getHttpClient()->request(HttpFactory::makeJsonRequest(
            'GET',
            '/projects/' . Identifier::forProject($projectIdentifier) . '/files.json',
        ));

        return $this->getJsonArrayOrThrow();
    }

    /**
     * Add an uploaded file to a project.
     *
     * Upload the content with `Attachment::upload()` first and pass the token of the upload.
     *
     * Redmine answers with `404 Not Found` and not with a validation error if the token is missing, invalid or already used.
     * This throws an `UnexpectedResponseException` as well as a project that does not exist.
     *
     * @see https://www.redmine.org/projects/redmine/wiki/Rest_Files#POST
     *
     * @param string|int   $project project id or literal identifier
     * @param array<mixed> $params  available $params:
     *                              - token: the token of the upload (mandatory)
     *                              - version_id: the ID of a version of the project to attach the file to
     *                              - filename: the name of the file
     *                              - description: the description of the file
     *
     * @throws InvalidParameterException if $project is not a valid project ID or identifier, `token` is not a non-empty string or `version_id` is not a valid ID
     * @throws \InvalidArgumentException if a parameter is `''`, `[]` or `false`, use `Param::Clear` to send an empty `description`
     * @throws MissingParameterException if `token` is missing
     * @throws SerializerException if $params contains values that cannot be sent
     * @throws UnexpectedResponseException if the Redmine server delivers an unexpected response
     *
     * @return true if the request was successful
     */
    public function create($project, array $params): bool
    {
        // reject an invalid ID before anything else happens with it
        $identifier = Identifier::forProject($project);

        $params = $this->buildRequestParams([], $params);

        if (!isset($params['token'])) {
            throw new MissingParameterException('Theses parameters are mandatory: `token`');
        }

        if (!is_string($params['token']) || $params['token'] === '') {
            throw new InvalidParameterException(sprintf(
                'The parameter "token" must be a non-empty string, %s given.',
                is_string($params['token']) ? 'an empty string' : get_debug_type($params['token']),
            ));
        }

        if (isset($params['version_id'])) {
            $params['version_id'] = (string) Identifier::forResource($params['version_id']);
        }

        $this->lastResponse = $this->getHttpClient()->request(HttpFactory::makeJsonRequest(
            'POST',
            '/projects/' . $identifier . '/files.json',
            JsonSerializer::createFromArray(['file' => $params])->getEncoded(),
        ));

        $this->throwOnUnexpectedStatusCode(204);

        return true;
    }
}
