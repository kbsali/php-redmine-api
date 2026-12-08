<?php

declare(strict_types=1);

namespace Redmine\Api;

use Redmine\Exception\InvalidParameterException;
use Redmine\Exception\MissingParameterException;
use Redmine\Exception\SerializerException;
use Redmine\Exception\UnexpectedResponseException;
use Redmine\Http\HttpClient;
use Redmine\Http\HttpFactory;
use Redmine\Serializer\PathSerializer;
use Redmine\Serializer\XmlSerializer;
use SimpleXMLElement;

/**
 * Listing users, creating, editing.
 *
 * @see   http://www.redmine.org/projects/redmine/wiki/Rest_Users
 *
 * @author Kevin Saliou <kevin at saliou dot name>
 */
final class User extends AbstractApi
{
    use RequestParamsTrait;
    use ResponseValidationTrait;

    public static function fromHttpClient(HttpClient $httpClient): self
    {
        return new self($httpClient);
    }

    /**
     * @var null|array<int,string>
     */
    private ?array $userLogins = null;

    private function __construct(HttpClient $httpClient)
    {
        parent::__construct($httpClient);
    }

    /**
     * List users.
     *
     * @see http://www.redmine.org/projects/redmine/wiki/Rest_Users#GET
     *
     * @param array<mixed> $params to allow offset/limit (and more) to be passed
     *
     * @throws UnexpectedResponseException if response body could not be converted into array
     * @throws UnexpectedResponseException if the Redmine server delivers an unexpected status code
     *
     * @return array<mixed> list of users found
     */
    final public function list(array $params = []): array
    {
        try {
            return $this->retrieveData('/users.json', $params);
        } catch (SerializerException $th) {
            throw UnexpectedResponseException::create($this->getLastResponse(), $th);
        }
    }

    /**
     * Returns an array of all users with id/login pairs.
     *
     * @throws UnexpectedResponseException if the response is invalid, the list is no array or a user lacks an integer id or a string login
     *
     * @return array<int,string> list of users (id => login)
     */
    final public function listLogins(): array
    {
        if ($this->userLogins !== null) {
            return $this->userLogins;
        }

        $logins = [];

        $limit = 100;
        $offset = 0;

        do {
            $list = $this->list([
                'limit' => $limit,
                'offset' => $offset,
            ]);

            $offset += $limit;

            // throws on a malformed list, so a list found here is an array
            $pageLogins = $this->getNamesFromList($list, 'users', 'login');
            $listCount = isset($list['users']) && is_array($list['users']) ? count($list['users']) : 0;

            $logins = array_replace($logins, $pageLogins);
        } while ($listCount === $limit);

        $this->userLogins = $logins;

        return $this->userLogins;
    }

    /**
     * Return the current user data.
     *
     * @see http://www.redmine.org/projects/redmine/wiki/Rest_Users#usersidformat
     *
     * @param array<mixed> $params extra associated data
     *
     * @return array<mixed> current user data
     */
    public function getCurrentUser(array $params = []): array
    {
        return $this->show('current', $params);
    }

    /**
     * Get extended information about a user (including memberships + groups).
     *
     * @see http://www.redmine.org/projects/redmine/wiki/Rest_Users#GET-2
     * @see http://www.redmine.org/projects/redmine/wiki/Rest_Users#usersidformat
     * available $params :
     * include: fetch associated data (optional). Possible values:
     *  - memberships: adds extra information about user's memberships and roles on the projects
     *  - groups (added in 2.1): adds extra information about user's groups
     *  - api_key: the API key of the user, visible for admins and for yourself (added in 2.3.0)
     *  - status: a numeric id representing the status of the user, visible for admins only (added in 2.4.0)
     *
     * @param int|string   $id     the user id or `current` for retrieving the user whose credentials are used
     * @param array<mixed> $params extra associated data
     *
     * @throws InvalidParameterException if $id is neither a valid ID nor `current` or `include` is neither a string nor an array of strings and integers
     * @throws UnexpectedResponseException if the Redmine server delivers an unexpected response
     *
     * @return array<mixed> information about the user
     */
    public function show($id, array $params = []): array
    {
        $include = isset($params['include']) ? $this->getIncludeParam($params['include']) : [];

        if (is_string($include)) {
            $include = explode(',', $include);
        }

        // set default ones
        $params['include'] = implode(',', array_unique(array_merge($include, ['memberships', 'groups'])));

        $this->lastResponse = $this->getHttpClient()->request(HttpFactory::makeJsonRequest(
            'GET',
            PathSerializer::create('/users/' . Identifier::forUserOrCurrent($id) . '.json', $params)->getPath(),
        ));

        return $this->getJsonArrayOrThrow();
    }

    /**
     * Create a new user given an array of $params.
     *
     * @see http://www.redmine.org/projects/redmine/wiki/Rest_Users#POST
     *
     * @param array<mixed> $params the new user data
     *
     * @throws MissingParameterException Missing mandatory parameters
     */
    public function create(array $params = []): \SimpleXMLElement|string
    {
        $params = $this->buildRequestParams([], $params);

        if (
            !isset($params['login'])
         || !isset($params['lastname'])
         || !isset($params['firstname'])
         || !isset($params['mail'])
        ) {
            throw new MissingParameterException('Theses parameters are mandatory: `login`, `lastname`, `firstname`, `mail`');
        }

        $this->lastResponse = $this->getHttpClient()->request(HttpFactory::makeXmlRequest(
            'POST',
            '/users.xml',
            XmlSerializer::createFromArray(['user' => $params])->getEncoded(),
        ));

        $body = $this->lastResponse->getContent();

        $this->throwOnUnexpectedStatusCode(201);

        if ('' !== $body) {
            return new SimpleXMLElement($body);
        }

        return $body;
    }

    /**
     * Update user's information.
     *
     * @see http://www.redmine.org/projects/redmine/wiki/Rest_Users#PUT
     *
     * @param int|decimal-int-string|'current' $id     the user id
     * @param array<mixed>                     $params
     *
     * @throws InvalidParameterException if $id is neither a valid ID nor `current`
     */
    public function update($id, array $params): string
    {
        // reject an invalid ID before anything else happens with it
        $identifier = Identifier::forUserOrCurrent($id);

        $defaults = [
            'id' => $id,
        ];
        $params = $this->buildRequestParams($defaults, $params);

        $this->lastResponse = $this->getHttpClient()->request(HttpFactory::makeXmlRequest(
            'PUT',
            '/users/' . $identifier . '.xml',
            XmlSerializer::createFromArray(['user' => $params])->getEncoded(),
        ));

        $body = $this->lastResponse->getContent();

        $this->throwOnUnexpectedStatusCode(204);

        return $body;
    }

    /**
     * Delete a user.
     *
     * @see http://www.redmine.org/projects/redmine/wiki/Rest_Users#DELETE
     *
     * @param int|decimal-int-string $id id of the user
     *
     * @throws InvalidParameterException if $id is neither a valid ID nor `current`
     *
     * @return string empty string on success
     */
    public function remove($id): string
    {
        $this->lastResponse = $this->getHttpClient()->request(HttpFactory::makeXmlRequest(
            'DELETE',
            '/users/' . Identifier::forUserOrCurrent($id) . '.xml',
        ));

        $body = $this->lastResponse->getContent();

        $this->throwOnUnexpectedStatusCode(204);

        return $body;
    }

}
