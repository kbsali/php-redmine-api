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
 * Updating the journals of issues.
 *
 * Journals are read with `Issue::show($id, ['include' => 'journals'])`.
 *
 * @see https://www.redmine.org/issues/10171
 */
final class Journal extends AbstractApi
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
     * Update the notes of a journal (since Redmine 5.0.0).
     *
     * Use `Param::Clear` for `notes` to empty them. Redmine deletes a journal that has no changes of attributes
     * when its notes are emptied.
     *
     * @see https://www.redmine.org/issues/10171
     *
     * @param int|decimal-int-string $id     the ID of the journal
     * @param array<mixed>           $params available $params:
     *                                       - notes: the new notes of the journal
     *                                       - private_notes: `true` to make the notes private, `false` to make them public
     *                                       At least one of them is mandatory.
     *
     * @throws \InvalidArgumentException if `notes` is `''`, `[]` or `false`, use `Param::Clear` to empty the notes
     * @throws InvalidParameterException if $id is not a valid ID, `notes` is no string or `private_notes` is no boolean
     * @throws MissingParameterException if neither `notes` nor `private_notes` is given
     * @throws SerializerException if $params contains values that cannot be sent
     * @throws UnexpectedResponseException if the Redmine server delivers an unexpected response
     *
     * @return true if the request was successful
     */
    public function update($id, array $params): bool
    {
        // reject an invalid ID before anything else happens with it
        $identifier = Identifier::forResource($id);

        // `false` is a valid value of `private_notes`, but buildRequestParams() rejects it
        $privateNotes = $params['private_notes'] ?? null;
        unset($params['private_notes']);

        $params = $this->buildRequestParams([], $params);

        if (null !== $privateNotes) {
            if (!is_bool($privateNotes)) {
                throw new InvalidParameterException(sprintf(
                    'The parameter "private_notes" must be a boolean, %s given.',
                    get_debug_type($privateNotes),
                ));
            }

            $params['private_notes'] = $privateNotes;
        }

        if (!isset($params['notes']) && !isset($params['private_notes'])) {
            throw new MissingParameterException('At least one of these parameters is mandatory: `notes`, `private_notes`');
        }

        if (isset($params['notes']) && !is_string($params['notes'])) {
            throw new InvalidParameterException(sprintf(
                'The parameter "notes" must be a string, %s given.',
                get_debug_type($params['notes']),
            ));
        }

        $this->lastResponse = $this->getHttpClient()->request(HttpFactory::makeJsonRequest(
            'PUT',
            '/journals/' . $identifier . '.json',
            JsonSerializer::createFromArray(['journal' => $params])->getEncoded(),
        ));

        $this->throwOnUnexpectedStatusCode(204);

        return true;
    }
}
