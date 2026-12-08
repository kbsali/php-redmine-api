# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased](https://github.com/kbsali/php-redmine-api/compare/v3.1.0...v3.x)

### Fixed

- Malformed response data and custom field values no longer end in PHP warnings, a `TypeError` or a wrong return value (#640):
    - `Redmine\Api\User::listLogins()` throws a `Redmine\Exception\UnexpectedResponseException` if the list of users is no array or a user lacks an integer `id` or a string `login`, as the `listNames()` methods do. An `id` given as a string is no longer cast to an integer.
    - `Redmine\Serializer\XmlSerializer::createFromArray()` converts a stringable object as the single value of a custom field to a string and throws a `SerializerException` for other objects instead of a `TypeError`. A custom field without a `value` is sent with an empty value, as with `null`, without a PHP warning.

## [v3.1.0](https://github.com/kbsali/php-redmine-api/compare/v3.0.0...v3.1.0) - 2026-12-08

### Added

- `Redmine\Api\ProjectFile` (`$client->getApi('project_file')`) lists the files of a project with `listByProject()` and adds an uploaded file to it with `create()`, see [Rest_Files](https://www.redmine.org/projects/redmine/wiki/Rest_Files) (#506).
- `Redmine\Api\Journal` (`$client->getApi('journal')`) updates the notes of a journal with `update()`, see [#10171](https://www.redmine.org/issues/10171). Emptying the notes with `Param::Clear` deletes a journal that has no changes of attributes (#633).

### Changed

- Behaviour-driven tests are run against Redmine 7.0.4, 6.1.7, 6.0.13, 5.1.12 (#615).

### Deprecated

- `Redmine\Client\NativeCurlClient::enableFutureMode()` and `Redmine\Client\Psr18Client::enableFutureMode()` are deprecated and trigger an `E_USER_DEPRECATED` notice. They do nothing since v3.0.0 and will be removed in v4.0.0, remove the calls (#597).

### Fixed

- IDs, project identifiers, wiki page titles and wiki versions are validated before a request is sent, because Redmine cuts off or removes parts of many invalid values and works on whatever is left. Several methods also put them into the path without encoding. Invalid values now throw a `Redmine\Exception\InvalidParameterException` (#604):
    - IDs and wiki versions must be positive integers or strings of digits. Rejected are for example `0`, `''`, `null`, `'1e2'`, `'+5'`, `' 5'` and `'5-foo'`. This includes the user IDs of `Redmine\Api\Group::addUser()` and `Redmine\Api\Issue::addWatcher()`.
    - `Redmine\Api\User::show()`, `update()` and `remove()` also accept `current`.
    - Projects are given by an ID or an identifier of `A-Z a-z 0-9 _ -`.
    - Wiki page titles must not be empty and must not contain `. , / ? ; | :`. For example, `Q&A: Setup?` is no longer saved as `Q&A_Setup`.
    - Values are checked by their string form, so the elements of an XML response can still be passed.
- A request whose path has no path part, e.g. `?q=1`, no longer ends in a `TypeError` while the `Content-Type` is guessed. This concerns `retrieveData()` of `Redmine\Api\AbstractApi` and requests without a content type sent with `NativeCurlClient` or `Psr18Client`. The clients guess it from the full URL, so a request to `http://redmine.example.com?q=1` is sent without one (#581).
- `Redmine\Serializer\XmlSerializer::createFromArray()` converts integers and floats in lists and `uploads` to strings instead of ending in a `TypeError`. Booleans, objects and arrays there, an integer key in an upload and an integer key with an array as value throw a `SerializerException` instead of a `TypeError` (#581).
- Malformed response data no longer ends in PHP warnings, a `TypeError` or a wrong return value (#610):
    - `Redmine\Api\Group::listNames()` returns an empty array if the response has no list of groups, as the other `listNames()` methods do.
    - The `listNames()` methods of `CustomField`, `Group`, `IssueStatus`, `Project`, `Role`, `TimeEntryActivity` and `Tracker` and `listNamesByProject()` of `IssueCategory` and `Version` throw a `Redmine\Exception\UnexpectedResponseException` if the list is no array or an entry lacks an integer `id` or a string `name`.
    - `Redmine\Api\IssueRelation::create()` throws a `Redmine\Exception\UnexpectedResponseException` if the response is no JSON object or array.
    - `Redmine\Api\Membership::removeMember()` skips a membership whose `id` is no integer.
- Invalid parameters no longer end in PHP warnings, a `TypeError` or a request with a wrong value (#610):
    - `Redmine\Api\Issue::show()`, `Redmine\Api\Project::show()` and `Redmine\Api\User::show()` throw a `Redmine\Exception\InvalidParameterException` if `include` is neither a string nor an array of strings and integers. `Redmine\Api\User::show()` also accepts a string now, e.g. `'api_key,status'`.
    - All `list()` methods and `retrieveData()` of `Redmine\Api\AbstractApi` throw a `Redmine\Exception\InvalidParameterException` if `limit` or `offset` is neither an integer nor a string of an integer, e.g. `null`, `5.0` or `'all'`. Negative values and `0` keep their behaviour.
    - `Redmine\Api\Version::create()` and `update()` throw the `Redmine\Exception\InvalidParameterException` for invalid `sharing` values also if the value is no string, e.g. an array.
    - `Redmine\Client\NativeCurlClient::setCurlOption()` throws an `InvalidArgumentException` if a header of `CURLOPT_HTTPHEADER` is no string.
    - `Redmine\Serializer\XmlSerializer::createFromArray()` throws a `Redmine\Exception\SerializerException` for an entry of `custom_fields` or `uploads` that is no array, for an attribute `name`, `field_format` or `id` of a custom field that is no string, number or stringable object, for an entry of a list of IDs like `watcher_user_ids` that cannot be converted to a string, and for a root value that is no string, number or `null`. Numbers and stringable objects as `name` or `field_format` of a custom field are converted to strings.
- `Redmine\Api\Project::show()` sends an `include` parameter given as a string, e.g. `['include' => 'enabled_modules']`, instead of ignoring it and sending its defaults `trackers,issue_categories,attachments,relations`. Callers that pass a string and rely on the defaults must add them to the string (#624).
- `Redmine\Serializer\XmlSerializer::createFromArray()` sends strings with `&` unchanged in lists (e.g. `enabled_module_names`), `uploads`, multi-value custom fields. A bare `&` emptied the value there and a string like `&amp;` or `&#65;` was decoded. A root value like `['issue' => 'a & b']` is escaped too, it threw a `SerializerException` or was read as markup before. Callers that escaped `&` themselves in these places now send the escaped text (#600).
- `Redmine\Serializer\XmlSerializer::createFromArray()` throws a `Redmine\Exception\SerializerException` for a string with invalid UTF-8 or a character that XML does not allow, e.g. `"\x01"`, instead of sending the value empty or without that character (#600).
- The guessed `Content-Type` is `application/octet-stream` only for a request to the upload endpoint, i.e. a path ending with `/uploads.json` or `/uploads.xml`. Before, a request whose query contained one of them, e.g. `/issues.json?q=/uploads.json`, or whose path contained it in the middle got that type too. An explicitly given `Content-Type` is not affected (#629).

## [v3.0.0](https://github.com/kbsali/php-redmine-api/compare/v2.11.0...v3.0.0) - 2026-11-24

### Added

- Add support for PHP 8.6 (#566)
- Migration guide [docs/migrate-to-v3.md](docs/migrate-to-v3.md) for the upgrade from v2.11 to v3.0 (#539).

### Changed

- The README lists v3.0 in the table of supported Redmine versions and its build badge shows the branch `v3.x` (#539).
- **BREAKING**: Code that used the removed `all()` methods must now handle exceptions. The `list*()` methods throw an `UnexpectedResponseException` on an error response, while `all()` returned `false` or the error message as a string (#348).
- **BREAKING**: Code that used the removed `listing()` methods must adapt to the `listNames()` methods: they return `[id => name]` instead of `[name => id]` and have no `$forceUpdate`, `$reverse` or `$params` arguments. They fetch the list once per API instance (once per project for `IssueCategory` and `Version`), so create a new instance to get fresh data (#415).
- **BREAKING**: Code that used the removed `getIdByName()` methods must search the result of `listNames()` itself (`listNamesByProject()` for `IssueCategory` and `Version`), e.g. `array_search((string) $name, $api->listNames(), true)`, which returns `false` if the name is not found. Names are not always unique (e.g. projects and versions): `getIdByName()` returned the ID of the last match, `array_search()` returns the first one, so decide yourself which ID you need. `CustomField`, `Project` and `Version` accepted `$params` (e.g. `offset`, `limit`) and searched only the requested page. If you rely on that, call `list($params)` (`listByProject($project, $params)` for `Version`) and search the returned records for the `name`. Without `$params`, `getIdByName()` searched only the first page, `listNames()` reads all pages (#418).
- **BREAKING**: Code that used the removed `User::getIdByUsername()` must search the result of `listLogins()` itself, e.g. `array_search((string) $username, $api->listLogins(), true)`. `listLogins()` returns only active users. For locked or registered users, or any other filter you passed in `$params`, call `User::list()` with that filter and search the returned `users` for the `login` (#418).
- **BREAKING**: Subclasses of `Redmine\Api\AbstractApi` that called the removed `retrieveAll()` must now handle exceptions. `retrieveData()` throws on an invalid response body, while `retrieveAll()` returned `false` or the error message as a string (#349).
- **BREAKING**: Code that used the removed `lastCallFailed()` must check the status code itself with `getLastResponse()->getStatusCode()` of the API instance that made the request. An instance that made no request reports `0`, while `lastCallFailed()` fell back to the status of the client. `lastCallFailed()` treated every 2xx code except `200` and `201` as a failure, e.g. `204` (#343).
- **BREAKING**: Subclasses of `Redmine\Api\Project` that called the removed `prepareParamsXml()` must now call `\Redmine\Serializer\XmlSerializer::createFromArray(['project' => $params])` themselves. The `project` key is required, it is the root element of the XML. `createFromArray()` returns an `XmlSerializer` and not a `SimpleXMLElement`, use `new SimpleXMLElement($serializer->getEncoded())` if you need one (#346).
- **BREAKING**: Subclasses of `Redmine\Api\AbstractApi` that called the removed `attachCustomFieldXML()` can no longer attach the custom fields to an existing `SimpleXMLElement`. Pass them as the `custom_fields` key of the array you give to `\Redmine\Serializer\XmlSerializer::createFromArray()`, e.g. `createFromArray(['issue' => ['custom_fields' => $fields]])`. It returns an `XmlSerializer` and not a `SimpleXMLElement`, use `new SimpleXMLElement($serializer->getEncoded())` if you need one (#345).
- **BREAKING**: Code that used the removed `request...()` and `getLastResponse...()` methods of a client must call `request()` of `Redmine\Http\HttpClient` instead. It returns a `Redmine\Http\Response` with `getStatusCode()`, `getContentType()` and `getContent()`, while the removed `request...()` methods returned `true` for a status code below `400` and `false` otherwise. To get the last response of an API call use `getLastResponse()` of the API instance (#427).
- **BREAKING**: A custom implementation of `Redmine\Client\Client` that is passed to the constructor of `Redmine\Api\AbstractApi` or of an API class must also implement `Redmine\Http\HttpClient`. The constructor of `Redmine\Api\AbstractApi` and of the API classes throws an `InvalidArgumentException` for a `Client` that is not a `HttpClient`, it no longer wraps it using the removed methods (#427).
- **BREAKING**: Subclasses of `Redmine\Api\AbstractApi` that read the removed property `$client` must use `getHttpClient()` instead, it returns the `Redmine\Http\HttpClient` of the API. `Redmine\Api\Issue` no longer asks a custom `Redmine\Client\Client` for the APIs it needs to resolve names to ids, it always creates them with its own `HttpClient`. The constructor of `Redmine\Api\AbstractApi` now only accepts a `Redmine\Http\HttpClient`, its `InvalidArgumentException` message for any other argument, including a `Client` that is not a `HttpClient`, is now `... Argument #1 ($client) must be of type Redmine\Http\HttpClient, `<type>` given` (#556).
- **BREAKING**: Subclasses of `Redmine\Api\AbstractApi` that called the removed `get()`, `post()`, `put()` or `delete()` must call `$this->getHttpClient()->request()` with a request created by `\Redmine\Http\HttpFactory::makeRequest()` (or `makeJsonRequest()`/`makeXmlRequest()`) themselves. It returns a `Redmine\Http\Response`. The removed methods returned: `get()` a `SimpleXMLElement` for XML, an array for JSON (the string `Error decoding body as JSON: ...` if decoding failed), `false` for an empty body and the raw body otherwise; `post()` and `put()` a `SimpleXMLElement` for XML and the raw body otherwise; `delete()` always the raw body as a string. `getLastResponse()` only reflects calls that were made through `retrieveData()` or the API methods, not through `HttpClient::request()` directly (#557).
- **BREAKING**: The content passed to `Redmine\Api\Attachment::upload()` is always sent as is. Code that passed a file path to upload the file must read the file itself, e.g. `$api->upload(file_get_contents($filepath))`. If the content is a string that happens to be a path of an existing file, the path itself is now uploaded instead of the file's content (#344).
- **BREAKING**: Code that provided Argument #2 (`$requestFactory`) of `Redmine\Client\Psr18Client::__construct()` as a `Psr\Http\Message\ServerRequestFactoryInterface` must provide a `Psr\Http\Message\RequestFactoryInterface` instead. The constructor throws an `Exception` for any other type, as before (#347).
- **BREAKING**: The methods `Wiki::show()`, `create()`, `update()` and `remove()`, `Role::show()`, `Membership::create()`, `update()` and `remove()` and `IssueRelation::show()`, `create()` and `remove()` now always behave like the future mode: on an unexpected status code they throw an `UnexpectedResponseException` instead of returning `false`, an empty array, an empty string, an error string or the body of the error response. `show()` also throws it for an empty body and for a body that is not a JSON object or array (for invalid JSON the original `SerializerException` is available via `getPrevious()`). The return types of `Wiki::show()`, `Wiki::create()`, `Wiki::update()`, `Role::show()` and `IssueRelation::show()` no longer include `false` or an error string. Handle the exceptions, see [Preparing for v3.0.0](docs/usage.md#handling-unexpected-responses) (#508).
- **BREAKING**: The methods `Group::show()`, `create()`, `update()`, `remove()`, `addUser()` and `removeUser()` and `IssueCategory::show()`, `create()`, `update()` and `remove()` now always behave like the future mode: on an unexpected status code they throw an `UnexpectedResponseException` instead of returning `false`, an empty string, an error string or the body of the error response. `show()` also throws it for an empty body and for a body that is not a JSON object or array (for invalid JSON the original `SerializerException` is available via `getPrevious()`). The return types of `Group::create()`, `Group::show()`, `IssueCategory::show()` and `IssueCategory::update()` no longer include `false` or an error string. Handle the exceptions, see [Preparing for v3.0.0](docs/usage.md#handling-unexpected-responses) (#508).
- **BREAKING**: The methods `Attachment::show()`, `download()`, `upload()` and `remove()`, `Version::show()`, `create()`, `update()` and `remove()` and `TimeEntry::show()`, `create()`, `update()` and `remove()` now always behave like the future mode: on an unexpected status code they throw an `UnexpectedResponseException` instead of returning `false`, an empty string, an error string or the body of the error response. `show()` also throws it for an empty body and for a body that is not a JSON object or array (for invalid JSON the original `SerializerException` is available via `getPrevious()`). The return types of `Attachment::show()`, `Attachment::download()`, `Version::show()`, `Version::update()`, `TimeEntry::show()` and `TimeEntry::update()` no longer include `false` or an error string. Handle the exceptions, see [Preparing for v3.0.0](docs/usage.md#handling-unexpected-responses) (#508).
- **BREAKING**: The methods `Project::show()`, `create()`, `update()` and `remove()` and `User::show()`, `create()`, `update()` and `remove()` now always behave like the future mode: on an unexpected status code they throw an `UnexpectedResponseException` instead of returning `false`, an empty string, an error string or the body of the error response. `show()` also throws it for an empty body and for a body that is not a JSON object or array (for invalid JSON the original `SerializerException` is available via `getPrevious()`). The return types of `Project::show()`, `Project::update()`, `User::show()` and `User::update()` no longer include `false` or an error string. Handle the exceptions, see [Preparing for v3.0.0](docs/usage.md#handling-unexpected-responses) (#508).
- **BREAKING**: The methods `Issue::show()`, `create()`, `update()`, `addWatcher()`, `removeWatcher()`, `attachMany()` and `remove()` now always behave like the future mode: on an unexpected status code they throw an `UnexpectedResponseException` instead of returning `false`, an empty string, an error string or the body of the error response. `show()` also throws it for an empty body and for a body that is not a JSON object or array (for invalid JSON the original `SerializerException` is available via `getPrevious()`). The return types of `Issue::show()`, `create()`, `update()`, `setIssueStatus()` and `addNoteToIssue()` no longer include `false` or an error string. Handle the exceptions, see [Preparing for v3.0.0](docs/usage.md#handling-unexpected-responses) (#508).
- **BREAKING**: `Redmine\Api\Issue` also always applies the following behaviour of the future mode to the parameters of `create()`, `update()` and `setIssueStatus()`: an unknown name in `project`, `category`, `status`, `tracker`, `assigned_to` or `author` throws an `InvalidParameterException` instead of being dropped from the request, `update()` resolves a `category` name with the project of the issue if the params contain no project, and an empty string for `assigned_to_id` unassigns the user in `update()` (sent as JSON), like `Param::Clear` (#508).
- **BREAKING**: All `list*()` methods (e.g. `News::list()`, `Tracker::list()`, `Search::listByQuery()`) and all `create()` and `update()` methods now always behave like the future mode for the rest of the API: the `list*()` methods throw an `UnexpectedResponseException` on an unexpected status code instead of returning the data of the error response, and a top-level parameter with the value `''`, `[]` or `false` throws an `InvalidArgumentException` instead of being dropped, except that `Issue::update()` still accepts `''` for `assigned_to_id` and `fixed_version_id` to unassign the user or the version. Use `null` to skip a parameter, `Param::Clear` to clear a field or `0` to switch off a boolean. `Attachment::update()` still sends all values unchanged. Handle the exceptions, see [Preparing for v3.0.0](docs/usage.md#handling-unexpected-responses) (#508).
- **BREAKING**: `Redmine\Client\NativeCurlClient::enableFutureMode()` and `Redmine\Client\Psr18Client::enableFutureMode()` do nothing anymore, the future mode is the only behaviour. Remove the calls, they will be removed in a future version. The properties and methods that were used internally to hand the mode to the API classes are removed, as is the protected method `Redmine\Api\AbstractApi::isFutureModeEnabled()` that subclasses could call (#508).
- **BREAKING**: The exceptions `Redmine\Exception\ClientException`, `Redmine\Exception\InvalidApiNameException`, `Redmine\Exception\InvalidParameterException`, `Redmine\Exception\MissingParameterException` and `Redmine\Exception\SerializerException` are now `final`, they were deprecated for extending since v2.11.0. Catch them or the interface `Redmine\Exception` instead of extending them (#342).
- **BREAKING**: All API classes `Redmine\Api\Attachment`, `CustomField`, `Group`, `Issue`, `IssueCategory`, `IssuePriority`, `IssueRelation`, `IssueStatus`, `Membership`, `News`, `Project`, `Query`, `Role`, `Search`, `TimeEntry`, `TimeEntryActivity`, `Tracker`, `User`, `Version` and `Wiki` are now `final` and their constructors are `private`. Stop extending them and use `fromHttpClient()` or `$client->getApi()` instead of `new ...()`. For custom API classes extend `Redmine\Api\AbstractApi` (#371).
- The public methods of the final API classes now declare their return types (e.g. `Issue::show(): array`, `Issue::update(): string`, `Wiki::create(): string|\SimpleXMLElement`), the types are the ones the `@return` tags already documented (#371).

### Removed

- **BREAKING**: The `all()` methods of the `Redmine\Api\...` classes were removed, they were deprecated since v2.4.0. Use `list()` instead. Use `listByProject()` instead for `IssueCategory`, `Membership`, `Version` and `Wiki`, `listByIssueId()` for `IssueRelation`, and `list()` or `listByProject()` for `News` (#348).
- **BREAKING**: The `listing()` methods of the `Redmine\Api\...` classes were removed, they were deprecated since v2.7.0. Use `listNames()` instead. Use `listNamesByProject()` instead for `IssueCategory` and `Version`, and `listLogins()` for `User` (#415).
- **BREAKING**: The `getIdByName()` methods of the `Redmine\Api\...` classes and `User::getIdByUsername()` were removed, they were deprecated since v2.7.0. Use `listNames()` (`listNamesByProject()` for `IssueCategory` and `Version`) or `listLogins()` instead (#418).
- **BREAKING**: The protected method `Redmine\Api\AbstractApi::retrieveAll()` was removed, it was deprecated since v2.2.0. Use `retrieveData()` instead (#349).
- **BREAKING**: `Redmine\Api\AbstractApi::lastCallFailed()` was removed, it was deprecated since v2.1.0. Use `getLastResponse()->getStatusCode()` instead (#343).
- **BREAKING**: The protected methods `Redmine\Api\AbstractApi::sanitizeParams()` and `Redmine\Api\AbstractApi::isNotNull()` were removed, they were deprecated since v2.11.0. Subclasses that need them must merge the defaults with the params and filter empty values (`null`, `false`, `''`, `[]`) themselves, e.g. with `array_filter(array_merge($defaults, $params), static fn($value) => $value !== null && $value !== false && $value !== '' && $value !== [])`. A plain `array_filter()` would also remove `0` and `'0'` (#531).
- **BREAKING**: The constants `Redmine\Api\Issue::PRIO_LOW`, `PRIO_NORMAL`, `PRIO_HIGH`, `PRIO_URGENT` and `PRIO_IMMEDIATE` were removed, they were deprecated since v2.6.0. The IDs of the issue priorities are not fixed in Redmine and differ between servers, use `IssuePriority::list()` and search the `issue_priorities` in the result for the `name` to get the ID of a priority (#385).
- **BREAKING**: The protected method `Redmine\Api\Project::prepareParamsXml()` was removed, it was deprecated since v2.3.0. Use `\Redmine\Serializer\XmlSerializer::createFromArray()` instead (#346).
- **BREAKING**: The protected method `Redmine\Api\AbstractApi::attachCustomFieldXML()` was removed, it was deprecated since v2.3.0. Use `\Redmine\Serializer\XmlSerializer::createFromArray()` instead (#345).
- **BREAKING**: The methods `requestGet()`, `requestPost()`, `requestPut()`, `requestDelete()`, `getLastResponseStatusCode()`, `getLastResponseContentType()` and `getLastResponseBody()` were removed from the interface `Redmine\Client\Client` and from the classes `Redmine\Client\NativeCurlClient` and `Redmine\Client\Psr18Client`, they were deprecated since v2.8.0. Use `\Redmine\Http\HttpClient::request()` or `\Redmine\Api\AbstractApi::getLastResponse()` instead (#427).
- **BREAKING**: The protected property `Redmine\Api\AbstractApi::$client` was removed, it was deprecated since v2.11.0. Use `getHttpClient()` instead (#556).
- **BREAKING**: The protected methods `Redmine\Api\AbstractApi::get()`, `post()`, `put()` and `delete()` were removed, they were deprecated since v2.6.0. Use `\Redmine\Http\HttpClient::request()` instead (#557).
- **BREAKING**: Uploading an attachment by file path was removed from `Redmine\Client\NativeCurlClient` and `Redmine\Client\Psr18Client`, it was deprecated since v2.1.0. Use `file_get_contents()` to upload the file content instead (#344).
- **BREAKING**: Support for `Psr\Http\Message\ServerRequestFactoryInterface` as Argument #2 (`$requestFactory`) in `Redmine\Client\Psr18Client::__construct()` was removed, it was deprecated since v2.3.0. Provide a `Psr\Http\Message\RequestFactoryInterface` instead (#347).
- The migration guides `docs/migrate-to-psr18client.md` and `docs/migrate-to-nativecurlclient.md` were removed, they described the upgrade from the old `Redmine\Client` of v1.x to the `Psr18Client` and to the `NativeCurlClient` (#427).
- **BREAKING**: The method `Redmine\Api\Search::search()` was removed, it was deprecated since v2.4.0. Use `listByQuery()` instead: it throws an `UnexpectedResponseException` on an unexpected response, while `search()` returned `false` or the error message as a string (#575).

## [v2.11.0](https://github.com/kbsali/php-redmine-api/compare/v2.10.0...v2.11.0) - 2026-11-24

### Added

- `Redmine\Api\Param::Clear` clears a field in `create()` and `update()` methods, e.g. `['description' => Param::Clear]`. `null`, `false`, `''` and `[]` are still not sent (#470).

### Changed

- If `enableFutureMode()` was called on the client, a top-level value of `''`, `[]` or `false` in the params of `create()` and `update()` methods now throws an `InvalidArgumentException` instead of being dropped silently. Use `null` to skip a parameter, `Param::Clear` to clear a field or `0` to switch off a boolean. `Issue::update()` still accepts `''` for `assigned_to_id` and `fixed_version_id` (#470).
- If `enableFutureMode()` was called on the client, `Issue::create()`, `Issue::update()` and `Issue::setIssueStatus()` now throw an `InvalidParameterException` for a name that does not exist in Redmine (`project`, `category`, `status`, `tracker`, `assigned_to`, `author`). The exception names the parameter and the unknown value. Before, the name was dropped silently (#530).
- If `enableFutureMode()` was called on the client, `Issue::update()` now resolves the name alias `category` with the project of the issue (one extra request) if the params contain neither `project` nor `project_id`. Before, the key `category` was sent to Redmine, which ignored it silently (#536).
- The order of the XML elements in the request bodies of some `create()` and `update()` methods has changed. Redmine ignores the order, but tests that compare exact request bodies may need an update.
- All `list*()` methods and `Attachment::download()` now verify the response status code. The return value only changes if `enableFutureMode()` was called on the client – a status code other than `200` then throws `UnexpectedResponseException`, e.g. on a `422` response with `{"errors":[...]}` that was returned as data before. This also affects the `listNames()` methods and the deprecated `all()`, `listing()` and `getIdByName()` methods, which call the `list*()` methods.
- The exception message of `AbstractApi::__construct()` for an invalid client now uses `get_debug_type()`, e.g. `int` instead of `integer`.
- The exception message of `NativeCurlClient::setCurlOption()` for an invalid `CURLOPT_HTTPHEADER` value now uses `get_debug_type()`, e.g. `int` instead of `integer`.
- Behaviour-driven tests are run against Redmine 7.0.3, 6.1.6, 6.0.12, 5.1.12.

### Deprecated

- `AbstractApi::isNotNull()` and `AbstractApi::sanitizeParams()` are deprecated and will be removed in v3.0.0 (#470).
- `AbstractApi::$client` is deprecated and will be removed in v3.0.0, use `getHttpClient()` instead (#556).
- Passing a `Redmine\Client\Client` that does not implement `Redmine\Http\HttpClient` to the constructor of `AbstractApi` or of an API class is deprecated. From v3.0.0 on the constructor throws an `InvalidArgumentException` for it, implement `Redmine\Http\HttpClient` in your client (#427).
- The exceptions `Redmine\Exception\ClientException`, `Redmine\Exception\InvalidApiNameException`, `Redmine\Exception\InvalidParameterException`, `Redmine\Exception\MissingParameterException` and `Redmine\Exception\SerializerException` will be declared `final` in v3.0.0. Stop extending them (#342).
- The behaviour without `enableFutureMode()` is deprecated. v3.0.0 will only have the behaviour of the future mode, `enableFutureMode()` will then do nothing. See [Preparing for v3.0.0](docs/usage.md#handling-unexpected-responses) (#508).

### Removed

- Support for PHP 7.4, 8.0 and 8.1. Please stay on v2.10 if you cannot update to PHP 8.2 or newer.

### Fixed

- `Issue::update()` now unassigns an issue if `assigned_to_id` is an empty string and `enableFutureMode()` was called on the client. Redmine ignores an empty `assigned_to_id` in XML requests, so the update is sent as a JSON request in this case (#502).
- The internal lookups of `Issue::setIssueStatus()`, `Issue::create()` and `Issue::update()` (project, issue category, issue status, tracker and user names) now use future mode if `enableFutureMode()` was called on the client. A failing lookup then throws `UnexpectedResponseException` instead of sending `false` as the id (#526).
- `listNames()` of `CustomField`, `Group`, `IssueStatus`, `Project`, `Role`, `TimeEntryActivity` and `Tracker`, `listNamesByProject()` of `IssueCategory` and `Version` and `User::listLogins()` no longer cache an empty or partial result if a request throws an exception. The next call sends the requests again.

## [v2.10.0](https://github.com/kbsali/php-redmine-api/compare/v2.9.1...v2.10.0) - 2026-10-26

### Added

- Add support for Redmine 7.0.
- `\Redmine\Client\NativeCurlClient::enableFutureMode()` to opt-in to throwing `UnexpectedResponseException` on unexpected status codes.
- `\Redmine\Client\Psr18Client::enableFutureMode()` to opt-in to throwing `UnexpectedResponseException` on unexpected status codes.
- API methods that create, update, or delete resources now verify the HTTP response status code. The return value only changes if `enableFutureMode()` was called on the client – unexpected status codes then throw `UnexpectedResponseException`.

### Changed

- Behaviour-driven tests are run against Redmine 7.0.2, 6.1.5, 6.0.11, 5.1.12.
- All source files now declare `strict_types=1`.
- The `show()` methods of `Attachment`, `Group`, `Issue`, `IssueCategory`, `IssueRelation`, `Project`, `Role`, `TimeEntry`, `User`, `Version` and `Wiki` now verify the response. The return value only changes if `enableFutureMode()` was called on the client – an unexpected status code, an empty body or a body that cannot be decoded into an array then throws `UnexpectedResponseException`.

### Fixed

- Wiki page titles with spaces are now encoded as `%20` instead of `+`, so `Redmine\Api\Wiki` creates, shows and removes the page `Test_Page` for the title `Test Page`. Pages created with a `+` in their title since v2.6.0 can still be accessed by passing the title with `+`, e.g. `Test+Page`.

## [v2.9.1](https://github.com/kbsali/php-redmine-api/compare/v2.9.0...v2.9.1) - 2026-04-03

### Fixed

- Fixed wrongly triggered deprecation messages in `Redmine\Client\NativeCurlClient` and `Redmine\Client\Psr18Client`.
- Allow unset version from an issue.

## [v2.9.0](https://github.com/kbsali/php-redmine-api/compare/v2.8.0...v2.9.0) - 2026-03-08

### Added

- New method `Redmine\Api\Attachment::fromHttpClient()` for creating the class.
- New method `Redmine\Api\CustomField::fromHttpClient()` for creating the class.
- New method `Redmine\Api\Group::fromHttpClient()` for creating the class.
- New method `Redmine\Api\Issue::fromHttpClient()` for creating the class.
- New method `Redmine\Api\IssueCategory::fromHttpClient()` for creating the class.
- New method `Redmine\Api\IssuePriority::fromHttpClient()` for creating the class.
- New method `Redmine\Api\IssueRelation::fromHttpClient()` for creating the class.
- New method `Redmine\Api\IssueStatus::fromHttpClient()` for creating the class.
- New method `Redmine\Api\Membership::fromHttpClient()` for creating the class.
- New method `Redmine\Api\News::fromHttpClient()` for creating the class.
- New method `Redmine\Api\Project::fromHttpClient()` for creating the class.
- New method `Redmine\Api\Query::fromHttpClient()` for creating the class.
- New method `Redmine\Api\Role::fromHttpClient()` for creating the class.
- New method `Redmine\Api\Search::fromHttpClient()` for creating the class.
- New method `Redmine\Api\TimeEntry::fromHttpClient()` for creating the class.
- New method `Redmine\Api\TimeEntryActivity::fromHttpClient()` for creating the class.
- New method `Redmine\Api\Tracker::fromHttpClient()` for creating the class.
- New method `Redmine\Api\User::fromHttpClient()` for creating the class.
- New method `Redmine\Api\Version::fromHttpClient()` for creating the class.
- New method `Redmine\Api\Wiki::fromHttpClient()` for creating the class.
- Add support for PHP 8.5
- Add support for Redmine 6.1.

### Changed

- Behaviour-driven tests are run against Redmine 6.1.1, 6.0.8, 5.1.11.

### Deprecated

- `Redmine\Api\Attachment::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\Attachment::fromHttpClient()` instead.
- Extending `Redmine\Api\Attachment` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\CustomField::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\CustomField::fromHttpClient()` instead.
- Extending `Redmine\Api\CustomField` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\Group::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\Group::fromHttpClient()` instead.
- Extending `Redmine\Api\Group` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\Issue::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\Issue::fromHttpClient()` instead.
- Extending `Redmine\Api\Issue` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\IssueCategory::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\IssueCategory::fromHttpClient()` instead.
- Extending `Redmine\Api\IssueCategory` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\IssuePriority::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\IssuePriority::fromHttpClient()` instead.
- Extending `Redmine\Api\IssuePriority` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\IssueRelation::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\IssueRelation::fromHttpClient()` instead.
- Extending `Redmine\Api\IssueRelation` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\IssueStatus::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\IssueStatus::fromHttpClient()` instead.
- Extending `Redmine\Api\IssueStatus` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\Membership::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\Membership::fromHttpClient()` instead.
- Extending `Redmine\Api\Membership` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\News::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\News::fromHttpClient()` instead.
- Extending `Redmine\Api\News` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\Project::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\Project::fromHttpClient()` instead.
- Extending `Redmine\Api\Project` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\Query::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\Query::fromHttpClient()` instead.
- Extending `Redmine\Api\Query` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\Role::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\Role::fromHttpClient()` instead.
- Extending `Redmine\Api\Role` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\Search::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\Search::fromHttpClient()` instead.
- Extending `Redmine\Api\Search` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\TimeEntry::__construct()` is deprecated and will be set to private in future, use `\Redmine\TimeEntry::fromHttpClient()` instead.
- Extending `Redmine\TimeEntry` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\TimeEntryActivity::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\TimeEntryActivity::fromHttpClient()` instead.
- Extending `Redmine\Api\TimeEntryActivity` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\Tracker::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\Tracker::fromHttpClient()` instead.
- Extending `Redmine\Api\Tracker` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\User::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\User::fromHttpClient()` instead.
- Extending `Redmine\Api\User` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\Version::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\Version::fromHttpClient()` instead.
- Extending `Redmine\Api\Version` is deprecated and will be set to final in future, create a wrapper class instead.
- `Redmine\Api\Wiki::__construct()` is deprecated and will be set to private in future, use `\Redmine\Api\Wiki::fromHttpClient()` instead.
- Extending `Redmine\Api\Wiki` is deprecated and will be set to final in future, create a wrapper class instead.

### Removed

- Drop support for Redmine 5.0.x.

## [v2.8.0](https://github.com/kbsali/php-redmine-api/compare/v2.7.0...v2.8.0) - 2025-05-30

### Added

- Added support for PHP 8.4
- Support for Redmine 6.0.x was added.
- New class `Redmine\Http\HttpFactory` to create `Redmine\Http\Request` and `Redmine\Http\Response` instances.

### Changed

- Improvement in `Redmine\Client\AbstractApi::retrieveData()` by using `total_count` from redmine response to avoid unnecessary http requests.
- Behaviour-driven tests are run against Redmine 6.0.5, 5.1.8, 5.0.12.

### Deprecated

- `Redmine\Client\Client::requestGet()` is deprecated, use `\Redmine\Client\Client::request()` instead.
- `Redmine\Client\Client::requestPost()` is deprecated, use `\Redmine\Client\Client::request()` instead.
- `Redmine\Client\Client::requestPut()` is deprecated, use `\Redmine\Client\Client::request()` instead.
- `Redmine\Client\Client::requestDelete()` is deprecated, use `\Redmine\Client\Client::request()` instead.
- `Redmine\Client\Client::getLastResponseStatusCode()` is deprecated, use `\Redmine\Client\Client::request()` or `\Redmine\Api\AbstractApi::getLastResponse()->getStatusCode()` instead.
- `Redmine\Client\Client::getLastResponseContentType()` is deprecated, use `\Redmine\Client\Client::request()` or `\Redmine\Api\AbstractApi::getLastResponse()->getContentType()` instead.
- `Redmine\Client\Client::getLastResponseBody()` is deprecated, use `\Redmine\Client\Client::request()` or `\Redmine\Api\AbstractApi::getLastResponse()->getContent()` instead.

### Removed

- Support for Redmine 4.2.x was dropped.

## [v2.7.0](https://github.com/kbsali/php-redmine-api/compare/v2.6.0...v2.7.0) - 2024-07-10

### Added

- New method `Redmine\Api\CustomField::listNames()` for listing the ids and names of all custom fields.
- New method `Redmine\Api\Group::listNames()` for listing the ids and names of all groups.
- New method `Redmine\Api\IssueCategory::listNamesByProject()` for listing the ids and names of all issue categories of a project.
- New method `Redmine\Api\IssueStatus::listNames()` for listing the ids and names of all issue statuses.
- New method `Redmine\Api\Project::listNames()` for listing the ids and names of all projects.
- New method `Redmine\Api\Role::listNames()` for listing the ids and names of all roles.
- New method `Redmine\Api\TimeEntryActivity::listNames()` for listing the ids and names of all time entry activities.
- New method `Redmine\Api\Tracker::listNames()` for listing the ids and names of all trackers.
- New method `Redmine\Api\User::listLogins()` for listing the ids and logins of all users.
- New method `Redmine\Api\Version::listNamesByProject()` for listing the ids and names of all versions of a project.
- Support for Redmine 4.2.x was added.

### Changed

- Behaviour-driven tests are run against Redmine 4.2.10, 5.0.9 and 5.1.3.

### Deprecated

- `Redmine\Api\CustomField::listing()` is deprecated, use `\Redmine\Api\CustomField::listNames()` instead.
- `Redmine\Api\CustomField::getIdByName()` is deprecated, use `\Redmine\Api\CustomField::listNames()` instead.
- `Redmine\Api\Group::listing()` is deprecated, use `\Redmine\Api\Group::listNames()` instead.
- `Redmine\Api\IssueCategory::listing()` is deprecated, use `\Redmine\Api\IssueCategory::listNamesByProject()` instead.
- `Redmine\Api\IssueCategory::getIdByName()` is deprecated, use `\Redmine\Api\IssueCategory::listNamesByProject()` instead.
- `Redmine\Api\IssueStatus::listing()` is deprecated, use `\Redmine\Api\IssueStatus::listNames()` instead.
- `Redmine\Api\IssueStatus::getIdByName()` is deprecated, use `\Redmine\Api\IssueStatus::listNames()` instead.
- `Redmine\Api\Project::listing()` is deprecated, use `\Redmine\Api\Project::listNames()` instead.
- `Redmine\Api\Project::getIdByName()` is deprecated, use `\Redmine\Api\Project::listNames()` instead.
- `Redmine\Api\Role::listing()` is deprecated, use `\Redmine\Api\Role::listNames()` instead.
- `Redmine\Api\TimeEntryActivity::listing()` is deprecated, use `\Redmine\Api\TimeEntryActivity::listNames()` instead.
- `Redmine\Api\TimeEntryActivity::getIdByName()` is deprecated, use `\Redmine\Api\TimeEntryActivity::listNames()` instead.
- `Redmine\Api\Tracker::listing()` is deprecated, use `\Redmine\Api\Tracker::listNames()` instead.
- `Redmine\Api\Tracker::getIdByName()` is deprecated, use `\Redmine\Api\Tracker::listNames()` instead.
- `Redmine\Api\User::listing()` is deprecated, use `\Redmine\Api\User::listLogins()` instead.
- `Redmine\Api\User::getIdByUsername()` is deprecated, use `\Redmine\Api\User::listLogins()` instead.
- `Redmine\Api\Version::listing()` is deprecated, use `\Redmine\Api\Version::listNamesByProject()` instead.
- `Redmine\Api\Version::getIdByName()` is deprecated, use `\Redmine\Api\Version::listNamesByProject()` instead.

### Removed

- Tests and development files were removed from releases.

## [v2.6.0](https://github.com/kbsali/php-redmine-api/compare/v2.5.0...v2.6.0) - 2024-03-25

### Added

- New method `Redmine\Api\Attachment::update()` for updating attachments.
- New interface `Redmine\Http\HttpClient` for new minimalistic HTTP clients.
- New interface `Redmine\Http\Request` for sending data with new minimalistic HTTP clients.
- New method `Redmine\Api\...::getLastResponse()` to get the last response made by the API class.
- Add support for custom arrays in `Redmine\Serializer\XmlSerializer`.

### Changed

- Calling `Redmine\Api\IssueRelation::create()` without the mandatory parameter `issue_to_id` throws a `Redmine\Exception\MissingParameterException` instead of returning a error array

### Fixed

- Parameter types for IDs were fixed in API for attachments, groups, issues, project, users and versions.
- Return types were fixed in API for attachments, groups, time entries, issues, project, users, versions and wiki.
- Wiki pages with special characters are now handled correctly.
- `Redmine\Api\Attachment::download()` returns false on error instead of the HTML error page.

### Deprecated

- `Redmine\Api\AbstractApi::get()` is deprecated, use `\Redmine\Http\HttpClient::request()` instead.
- `Redmine\Api\AbstractApi::post()` is deprecated, use `\Redmine\Http\HttpClient::request()` instead.
- `Redmine\Api\AbstractApi::put()` is deprecated, use `\Redmine\Http\HttpClient::request()` instead.
- `Redmine\Api\AbstractApi::delete()` is deprecated, use `\Redmine\Http\HttpClient::request()` instead.
- The constant `Redmine\Api\Issue::PRIO_LOW` is deprecated.
- The constant `Redmine\Api\Issue::PRIO_NORMAL` is deprecated.
- The constant `Redmine\Api\Issue::PRIO_HIGH` is deprecated.
- The constant `Redmine\Api\Issue::PRIO_URGENT` is deprecated.
- The constant `Redmine\Api\Issue::PRIO_IMMEDIATE` is deprecated.

## [v2.5.0](https://github.com/kbsali/php-redmine-api/compare/v2.4.0...v2.5.0) - 2024-02-05

### Added

- Added support for updating groups with method `Redmine\Api\Group::update()`.
- New method `Redmine\Api\Project::close()` to close a project.
- New method `Redmine\Api\Project::reopen()` to reopen a project.
- New method `Redmine\Api\Project::archive()` to archive a project.
- New method `Redmine\Api\Project::unarchive()` to unarchive a project.
- New interface `Redmine\Http\Response` as a data object for Redmine server responses.
- New method `UnexpectedResponseException::getResponse()` to get the last response responsible for the exception.

### Changed

- The last response is saved in `Redmine\Api\AbstractApi` to prevent race conditions with `Redmine\Client\Client` implementations.

## [v2.4.0](https://github.com/kbsali/php-redmine-api/compare/v2.3.0...v2.4.0) - 2024-01-04

### Added

- Added support for PHP 8.3
- New method `Redmine\Api\CustomField::list()` to list custom fields.
- New method `Redmine\Api\Group::list()` to list groups.
- New method `Redmine\Api\Issue::list()` to list issues.
- New method `Redmine\Api\IssueCategory::listByProject()` to list issue categories from a project.
- New method `Redmine\Api\IssuePriority::list()` to list issue priorities.
- New method `Redmine\Api\IssueRelation::listByIssueId()` to list relations from an issue.
- New method `Redmine\Api\IssueStatus::list()` to list issue statuses.
- New method `Redmine\Api\Membership::listByProject()` to list memberships from a project.
- New method `Redmine\Api\News::list()` to list news from all project.
- New method `Redmine\Api\News::listByProject()` to list news from a project.
- New method `Redmine\Api\Project::list()` to list projects.
- New method `Redmine\Api\Query::list()` to list queries.
- New method `Redmine\Api\Role::list()` to list roles.
- New method `Redmine\Api\Search::listByQuery()` to list search results by query.
- New method `Redmine\Api\TimeEntry::list()` to list time entries.
- New method `Redmine\Api\TimeEntryActivity::list()` to list time entry activities.
- New method `Redmine\Api\Tracker::list()` to list trackers.
- New method `Redmine\Api\User::list()` to list users.
- New method `Redmine\Api\Version::listByProject()` to list versions from a project.
- New method `Redmine\Api\Wiki::listByProject()` to list wiki pages from a project.
- New exception `Redmine\Exception\UnexpectedResponseException` if the Redmine server responded with an unexpected body.

### Fixed

- Restore BC in possible return types in `Redmine\Api\...::all()` methods

### Deprecated

- `Redmine\Api\CustomField::all()` is deprecated, use `Redmine\Api\CustomField::list()` instead
- `Redmine\Api\Group::all()` is deprecated, use `Redmine\Api\Group::list()` instead
- `Redmine\Api\Issue::all()` is deprecated, use `Redmine\Api\Issue::list()` instead
- `Redmine\Api\IssueCategory::all()` is deprecated, use `Redmine\Api\IssueCategory::listByProject()` instead
- `Redmine\Api\IssuePriority::all()` is deprecated, use `Redmine\Api\IssuePriority::list()` instead
- `Redmine\Api\IssueRelation::all()` is deprecated, use `Redmine\Api\IssueRelation::listByIssueId()` instead
- `Redmine\Api\IssueStatus::all()` is deprecated, use `Redmine\Api\IssueStatus::list()` instead
- `Redmine\Api\Membership::all()` is deprecated, use `Redmine\Api\Membership::listByProject()` instead
- `Redmine\Api\News::all()` is deprecated, use `Redmine\Api\News::list()` or `Redmine\Api\News::listByProject()` instead
- `Redmine\Api\Project::all()` is deprecated, use `Redmine\Api\Project::list()` instead
- `Redmine\Api\Query::all()` is deprecated, use `Redmine\Api\Query::list()` instead
- `Redmine\Api\Role::all()` is deprecated, use `Redmine\Api\Role::list()` instead
- `Redmine\Api\Search::search()` is deprecated, use `Redmine\Api\Search::listByQuery()` instead
- `Redmine\Api\TimeEntry::all()` is deprecated, use `Redmine\Api\TimeEntry::list()` instead
- `Redmine\Api\TimeEntryActivity::all()` is deprecated, use `Redmine\Api\TimeEntryActivity::list()` instead
- `Redmine\Api\Tracker::all()` is deprecated, use `Redmine\Api\Tracker::list()` instead
- `Redmine\Api\User::all()` is deprecated, use `Redmine\Api\User::list()` instead
- `Redmine\Api\Version::all()` is deprecated, use `Redmine\Api\Version::listByProject()` instead
- `Redmine\Api\Wiki::all()` is deprecated, use `Redmine\Api\Wiki::listByProject()` instead

## [v2.3.0](https://github.com/kbsali/php-redmine-api/compare/v2.2.0...v2.3.0) - 2023-10-09

### Added

- New class `Redmine\Serializer\PathSerializer` to build an URL path with query parameters.
- New class `Redmine\Serializer\JsonSerializer` to encode or normalize JSON data.
- New class `Redmine\Serializer\XmlSerializer` to encode or normalize XML data.
- Allow `Psr\Http\Message\RequestFactoryInterface` as Argument #2 ($requestFactory) in `Redmine\Client\Psr18Client::__construct()`
- Added support for PHP 8.2

### Deprecated

- Providing Argument #2 ($requestFactory) in `Redmine\Client\Psr18Client::__construct()` as type `Psr\Http\Message\ServerRequestFactoryInterface` is deprecated, provide as type `Psr\Http\Message\RequestFactoryInterface` instead
- `Redmine\Api\AbstractApi::attachCustomFieldXML()` is deprecated, use `Redmine\Serializer\XmlSerializer::createFromArray()` instead
- `Redmine\Api\Project::prepareParamsXml()` is deprecated, use `Redmine\Serializer\XmlSerializer::createFromArray()` instead

## [v2.2.0](https://github.com/kbsali/php-redmine-api/compare/v2.1.1...v2.2.0) - 2022-03-01

### Added

- New method `Redmine\Client\AbstractApi::retrieveData()` to retrieve as many elements as you want as array (even if the total number of elements is greater than 100).
- New exception `Redmine\Client\SerializerException` for JSON/XML serializer related exceptions

### Fixed

- Allow unassign user from an issue

### Deprecated

- `Redmine\Api\AbstractApi::retrieveAll()` is deprecated, use `Redmine\Api\AbstractApi::retrieveData()` instead

## [v2.1.1](https://github.com/kbsali/php-redmine-api/compare/v2.1.0...v2.1.1) - 2022-01-15

### Fixed

- Special characters in comments when updating time entries will be escaped

## [v2.1.0](https://github.com/kbsali/php-redmine-api/compare/v2.0.1...v2.1.0) - 2022-01-04

### Added

- Added support for PHP 8.1
- New interface `Redmine\Exception` that is implemented by every library-related exception
- New exception `Redmine\Exception\ClientException` for client related exceptions
- New exception `Redmine\Exception\InvalidApiNameException` if an invalid API instance is requested
- New exception `Redmine\Exception\InvalidParameterException` for invalid parameter provided to an API instance
- New exception `Redmine\Exception\MissingParameterException` for missing parameter while using an API instance

### Changed

- Switched from Travis-CI to Github Actions

### Fixed

- Avoid warning if path of uploaded file is longer than the maximum allowed path length

### Deprecated

- `Redmine\Api\AbstractApi::lastCallFailed()` is deprecated, use `Redmine\Client\Client::getLastResponseStatusCode()` instead
- Uploading an attachment using `Redmine\Api\Attachment::upload()` with filepath is deprectead, use `file_get_contents()` to upload the file content instead

## [v2.0.1](https://github.com/kbsali/php-redmine-api/compare/v2.0.0...v2.0.1) - 2021-09-22

### Fixed

- Fixed the handling of a response if the content type header is missing

## [v2.0.0](https://github.com/kbsali/php-redmine-api/compare/v1.8.1...v2.0.0) - 2021-06-08

### Removed

- **BREAKING**: Deprecated client `Redmine\Client` was removed, use `Redmine\Client\NativeCurlClient` or `Redmine\Client\Psr18Client` instead
- **BREAKING**: `src/autoload.php` was removed, use the `vendor/autoload.php` from Composer instead

## [v1.8.1](https://github.com/kbsali/php-redmine-api/compare/v1.8.0...v1.8.1) - 2021-06-01

### Fixed

- `AbstractApi::get()` returns `null` on empty response body instead of `false` for BC reasons
- Use uppercase in HTTP verbs

## [v1.8.0](https://github.com/kbsali/php-redmine-api/compare/v1.7.0...v1.8.0) - 2021-04-19

### Added

- New native cURL client `Redmine\Client\NativeCurlClient` as a replacement for  `Redmine\Client`
- This `CHANGELOG.md` file

### Changed

- Better type checking thanks to typed properties
- Move `example.php` into new `docs` folder

### Removed

- Drop support for PHP 7.3

### Fixed

- `Redmine\Client::getCheckSslHost()` always returns as boolean

### Deprecated

- `Redmine\Client` is deprecated, use `Redmine\Client\NativeCurlClient` or `Redmine\Client\Psr18Client` instead
- Magic getter in `Redmine\Client` is deprecated, use `Redmine\Client::getApi()` instead
- `Redmine\Client::api()` is deprecated, use `Redmine\Client::getApi()` instead
- `Redmine\Client::get()` is deprecated, use `Redmine\Client::requestGet()` instead
- `Redmine\Client::post()` is deprecated, use `Redmine\Client::requestPost()` instead
- `Redmine\Client::put()` is deprecated, use `Redmine\Client::requestPut()` instead
- `Redmine\Client::delete()` is deprecated, use `Redmine\Client::requestDelete()` instead
- `Redmine\Client::setCheckSslCertificate()` is deprecated, use `Redmine\Client::setCurlOption()` instead
- `Redmine\Client::setCheckSslHost()` is deprecated, use `Redmine\Client::setCurlOption()` instead
- `Redmine\Client::setSslVersion()` is deprecated, use `Redmine\Client::setCurlOption()` instead
- `Redmine\Client::setUseHttpAuth()` is deprecated, use `Redmine\Client::setCurlOption()` instead
- `Redmine\Client::setPort()` is deprecated, use `Redmine\Client::setCurlOption()` instead
- `Redmine\Client::getResponseCode()` is deprecated, use `Redmine\Client::getLastResponseStatusCode()` instead
- `Redmine\Client::setImpersonateUser()` is deprecated, use `Redmine\Client::startImpersonateUser()` and `Redmine\Client::stopImpersonateUser()` instead
- `Redmine\Client::setCustomHost()` is deprecated, use `Redmine\Client::setCurlOption()` instead
- `Redmine\Client::getUrl()` is deprecated, you should stop using it
- `Redmine\Client::decode()` is deprecated, you should stop using it
- `Redmine\Client::getCheckSslCertificate()` is deprecated, you should stop using it
- `Redmine\Client::getCheckSslHost()` is deprecated, you should stop using it
- `Redmine\Client::getSslVersion()` is deprecated, you should stop using it
- `Redmine\Client::getUseHttpAuth()` is deprecated, you should stop using it
- `Redmine\Client::getPort()` is deprecated, you should stop using it
- `Redmine\Client::getImpersonateUser()` is deprecated, you should stop using it
- `Redmine\Client::getCustomHost()` is deprecated, you should stop using it
- `Redmine\Client::getCurlOptions()` is deprecated, you should stop using it
- `Redmine\Client::prepareRequest()` is deprecated, you should stop using it
- `Redmine\Client::processCurlResponse()` is deprecated, you should stop using it
- `Redmine\Client::runRequest()` is deprecated, you should stop using it

## [v1.7.0](https://github.com/kbsali/php-redmine-api/compare/v1.6.0...v1.7.0) - 2021-03-22

### Added

- New interface `Redmine\Client\Client` for all clients
- New PSR-18 based client `Redmine\Client\Psr18Client` for usage with e.g. `Guzzle`
- New method `Redmine\Client::getApi()` for returning an API instance, `Redmine\Client::api()` and magic getter `Redmine\Client->issue` will be deprecated in future.
- New method `Redmine\Client::startImpersonateUser()` to set an impersonated user, `Redmine\Client::setImpersonateUser()` will be deprecated in future.
- New method `Redmine\Client::stopImpersonateUser()` to stop impersonating an user.
- New method `Redmine\Client::requestGet()` to create and send a GET request, `Redmine\Client::get()` will be deprecated in future.
- New method `Redmine\Client::requestPost()` to create and send a POST request, `Redmine\Client::post()` will be deprecated in future.
- New method `Redmine\Client::requestPut()` to create and send a PUT request, `Redmine\Client::put()` will be deprecated in future.
- New method `Redmine\Client::requestDelete()` to create and send a DELETE request, `Redmine\Client::delete()` will be deprecated in future.
- New method `Redmine\Client::getLastResponseStatusCode()` returns status code of the last response, `Redmine\Client::getResponseCode()` will be deprecated in future.
- New method `Redmine\Client::getLastResponseContentType()` returns the content type of the last response.
- New method `Redmine\Client::getLastResponseBody()` returns the raw body of the last response.

### Changed

- Move JSON and XML decoding directly into `Redmine\Api\AbstractApi` instead of the client.

### Fixed

- escape special chars in title, description, etc in wiki, issue, project and time_entry api.

## [v1.6.0](https://github.com/kbsali/php-redmine-api/compare/v1.5.22...v1.6.0) - 2021-01-02

### Added

- Added support for PHP 8.0
- New method `Redmine\Api\Attachment::remove()` to delete an attachment
- New method `Redmine\Api\TimeEntryActivity::listing()` to list time entry activities
- New method `Redmine\Api\TimeEntryActivity::getIdByName()` to get a time entry activity id by its name

### Removed

- Removed support for PHP 5.6, 7.0, 7.1 and 7.2

## [v1.5.22](https://github.com/kbsali/php-redmine-api/compare/v1.5.21...v1.5.22) - 2020-08-07

### Added

- Added support for filename parameter to attachment upload
- Added file upload with wiki

### Fixed

- Fixed a warning on file upload
- Fixed a lot of warnings related to `custom_field`
- Fixed custom field file type
