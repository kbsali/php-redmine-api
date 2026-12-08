# Usage

:warning: This file shows example commands for retrieving, creating, updating and
deleting Redmine data. As these are only examples, please **make sure, that you
do not execute them against your production instance as it may break real
content!**

## Installation

### With Composer

Please make sure you install the package `kbsali/redmine-api` with a PSR-4 autoloader like
[Composer](https://getcomposer.org/).

```bash
php composer.phar require kbsali/redmine-api
```

This will create a new entry in your `composer.json`.

```diff
{
    "require": {
+        "kbsali/redmine-api": "^3.1"
    }
}
```

### ... or without Composer

As an alternative you can download the code with all required dependencies from
[php-download.com](https://php-download.com/package/kbsali/redmine-api) and
unzip all files in your project folder. The service will create the autoloader
for you.

### Start your project

Create your project e.g. in the `index.php` by requiring the `vendor/autoload.php`
file.

```diff
+<?php
+
+require_once 'vendor/autoload.php';
```

### Instantiate a Redmine Client

You can choose between the native `cURL` client or the `PSR-18` compatible
client.

#### Native cURL Client `Redmine\Client\NativeCurlClient`

> :bulb: The `Redmine\Client\NativeCurlClient` class was introduced in `v1.8.0`.

Every client requires a URL to your Redmine instance and either a valid
Apikey...

```diff
<?php

require_once 'vendor/autoload.php';
+
+// Instantiate with ApiKey
+$client = new \Redmine\Client('http://localhost', '1234567890abcdfgh');
```

... or valid username/password.

```diff
<?php

require_once 'vendor/autoload.php';
+
+// Instantiate with Username/Password (not recommended)
+$client = new \Redmine\Client('http://redmine.example.com', 'username', 'password');
```

> :bulb: For security reason it is recommended that you use an ApiKey rather than your username/password.

After you instantiate a client you can set `cURL` options. Please note that for
functional reasons some `cURL` options (like `CURLOPT_CUSTOMREQUEST`,
    `CURLOPT_POST` and `CURLOPT_POSTFIELDS` ) can not be changed.

```diff
<?php

require_once 'vendor/autoload.php';

// Instantiate with ApiKey
$client = new \Redmine\Client('https://redmine.example.com', '1234567890abcdfgh');
+
+// [OPTIONAL] if you want to check the servers' SSL certificate on cURL call
+$client->setCurlOption(CURLOPT_SSL_VERIFYPEER, true);
+
+// [OPTIONAL] check the servers ssl version
+$client->setCurlOption(CURLOPT_SSLVERSION, CURL_SSLVERSION_DEFAULT);
+
+// [OPTIONAL] set custom http headers
+$client->setCurlOption(CURLOPT_HTTPHEADER, ['X-Redmine-API-Key: secret_access_key']);
```

#### Psr-18 compatible Client `Redmine\Client\Psr18Client`

> :bulb: The `Redmine\Client\Psr18Client` class was introduced in `v1.7.0`.

The `Psr18Client` requires

- a `Psr\Http\Client\ClientInterface` implementation (like guzzlehttp/guzzle) ([possible implementations](https://packagist.org/providers/psr/http-client-implementation))
- a `Psr\Http\Message\RequestFactoryInterface` implementation (like nyholm/psr7) ([possible implementations](https://packagist.org/providers/psr/http-factory-implementation))
- a `Psr\Http\Message\StreamFactoryInterface` implementation (like nyholm/psr7) ([possible implementations](https://packagist.org/providers/psr/http-message-implementation))
- a URL to your Redmine instance
- an Apikey or username
- and optional a password if you want tu use username/password.

> :bulb: For security reason it is recommended that you use an ApiKey rather than your username/password.

```diff
<?php

require_once 'vendor/autoload.php';
+
+$guzzle = \GuzzleHttp\Client();
+$psr17Factory = new \GuzzleHttp\Psr7\HttpFactory();
+
+// Instantiate with ApiKey
+$client = new Redmine\Client\Prs18Client($guzzle, $psr17Factory, $psr17Factory, 'https://redmine.example.com', '1234567890abcdfgh');
+// ...or Instantiate with Username/Password (not recommended)
+$client = new Redmine\Client\Prs18Client($guzzle, $psr17Factory, $psr17Factory, 'https://redmine.example.com', 'username', 'password');
```

##### Guzzle configuration

Because the `Psr18Client` is agnostic about the HTTP client implementation every
configuration specific to the transport has to be set to the
`Psr\Http\Client\ClientInterface` implementation.

This means that if you want to set any `cURL` settings to `Guzzle` you have
multiple ways to set them:

1. Using [Guzzle environment variables](https://docs.guzzlephp.org/en/stable/quickstart.html#environment-variables)
2. Using [request options](https://docs.guzzlephp.org/en/stable/request-options.html) inside a `Psr\Http\Client\ClientInterface` wrapper:

```diff
<?php

require_once 'vendor/autoload.php';

+use Psr\Http\Client\ClientInterface;
+use Psr\Http\Message\RequestInterface;
+use Psr\Http\Message\ResponseInterface;
+
$guzzle = \GuzzleHttp\Client();
$psr17Factory = new \GuzzleHttp\Psr7\HttpFactory();

+$guzzleWrapper = new class(\GuzzleHttp\Client $guzzle) implements ClientInterface
+{
+    private $guzzle;
+
+    public function __construct(\GuzzleHttp\Client $guzzle)
+    {
+        $this->guzzle = $guzzle;
+    }
+
+    public function sendRequest(RequestInterface $request): ResponseInterface
+    {
+        return $this->guzzle->send($request, [
+            // Set the options for every request here
+            'auth' => ['username', 'password', 'digest'],
+            'cert' => ['/path/server.pem', 'password'],
+            'connect_timeout' => 3.14,
+            // Set specific CURL options, see https://docs.guzzlephp.org/en/stable/faq.html#how-can-i-add-custom-curl-options
+            'curl' => [
+                CURLOPT_SSL_VERIFYPEER => 1,
+                CURLOPT_SSL_VERIFYHOST => 2,
+                CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2,
+            ],
+        ]);
+    }
+};
+
// Instantiate with ApiKey
-$client = new \Redmine\Client\Prs18Client($guzzle, $psr17Factory, $psr17Factory, 'https://redmine.example.com', '1234567890abcdfgh');
+$client = new \Redmine\Client\Prs18Client($guzzleWrapper, $psr17Factory, $psr17Factory, 'https://redmine.example.com', '1234567890abcdfgh');
```

## Built-in Redmine features

### Impersonate User

Redmine allows you [to impersonate another user](https://www.redmine.org/projects/redmine/wiki/Rest_api#User-Impersonation).
This can be done using the methods `startImpersonateUser()` and `stopImpersonateUser()`.

```php
$client->startImpersonateUser('kim');
// all requests will now impersonate the user `kim`

// To stop impersonation
$client->stopImpersonateUser();
```

## Error handling

Every exception implement the interface `Redmine\Exception` making it easy to catch Redmine specific issues.

> :bulb: The `Redmine\Exception` interface was introduced in `v2.1.0`.

```php
try {
    $client->getApi('issue')->create($data);
} catch (\Redmine\Exception $e) {
    // exceptions from kbsali/redmine-api
} catch (\Throwable $e) {
    // other errors
}
```

### Handling unexpected responses

Any unexpected status code (e.g. a 422 validation error or a 404 for a not existing resource) throws a `\Redmine\Exception\UnexpectedResponseException`. This applies to all API methods that read, create, update or delete resources. This allows you to catch and handle errors reliably.

The `show()` methods also throw `\Redmine\Exception\UnexpectedResponseException` if the response body is empty or cannot be decoded into an array. So `show()` either returns an array or throws an exception.

```php
try {
    $client->getApi('issue')->create([
        'project_id' => 1,
        'subject' => 'test',
    ]);
} catch (\Redmine\Exception\UnexpectedResponseException $e) {
    // Handle unexpected response (wrong status code)
    $response = $e->getResponse();
    $statusCode = $response->getStatusCode();
    $body = $response->getContent();
}
```

```php
try {
    $issue = $client->getApi('issue')->show(123);
} catch (\Redmine\Exception\UnexpectedResponseException $e) {
    if ($e->getResponse()->getStatusCode() === 404) {
        // Handle not existing issue
    }

    // Handle other unexpected responses, e.g. an invalid JSON body.
    // In this case $e->getPrevious() contains the decoding error.
}
```

> :bulb: Redmine 4.1 or newer is required. Older Redmine versions respond with `200 OK` instead of `204 No Content` on successful updates and deletions, which is treated as an unexpected status code.

### Name aliases in `Issue::create()` and `Issue::update()`

Instead of ids, `Issue::create()` and `Issue::update()` accept the names `project`, `category`, `status`, `tracker`, `assigned_to` (login) and `author` (login). Each name needs extra requests to look up the id. Use the `*_id` params to avoid them.

The alias `category` is resolved with the project of the same call (`project` or `project_id`). If `Issue::update()` is called without a project, the project of the issue is loaded with one extra request.

```php
$client->getApi('issue')->update($issueId, ['category' => 'Category name']);
```

### Empty values in `create()` and `update()`

Except for `Attachment::update()`, the `create()` and `update()` methods do not send top-level params with the value `null` to Redmine. A top-level value of `''`, `[]` or `false` throws an `\InvalidArgumentException`. Nested values (e.g. in `custom_fields`) are sent unchanged, only `Param::Clear` is converted to an empty string there as well. `Issue::update()` is the only method that accepts `''` for `assigned_to_id` and `fixed_version_id` to unassign the user or the version. `Param::Clear` works for all fields that Redmine accepts empty, also for the name aliases of `Issue::create()` and `Issue::update()` (e.g. `'assigned_to' => Param::Clear`). The validated fields `status` and `sharing` of `Version::create()` and `Version::update()` do not accept it and throw an `InvalidParameterException`. To clear a field, use `\Redmine\Api\Param::Clear`:

```php
use Redmine\Api\Param;

$client->getApi('issue')->update($issueId, [
    'description' => Param::Clear,
    'due_date' => Param::Clear,
]);
$client->getApi('group')->update($groupId, ['user_ids' => Param::Clear]);
```

Use `null` to skip a parameter. To switch off a boolean (e.g. `is_public`, `admin` or `is_private`), pass `0` instead of `false`.

`Attachment::update()` sends all values unchanged (`null` is sent as `null`). Omit a parameter to skip it. `Param::Clear` is sent as an empty string.

## API

### Mid-level API

You can now use the `getApi()` method to create and get a specific Redmine API.

```php
$api = $client->getApi('issue');
```

This simplifies common use-cases and gives you some features like caching and assigning a user to an issue by username instead of the user ID.

To check for failed requests you can afterwards check the status code via `$api->getLastResponse()->getStatusCode()`.

#### Tracker API

```php

$client->getApi('tracker')->list();
$client->getApi('tracker')->listNames();
```

#### IssueStatus API

```php
$client->getApi('issue_status')->list();
$client->getApi('issue_status')->listNames();

```

#### Project API

```php
$client->getApi('project')->list();
$client->getApi('project')->list([
    'limit' => 10,
]);
$client->getApi('project')->listNames();
$client->getApi('project')->show($projectId);
$client->getApi('project')->create([
    'name' => 'some name',
    'identifier' => 'the_identifier',
]);
$client->getApi('project')->update($projectId, [
    'name' => 'different name',
]);
$client->getApi('project')->close($projectId);
$client->getApi('project')->reopen($projectId);
$client->getApi('project')->archive($projectId);
$client->getApi('project')->unarchive($projectId);
$client->getApi('project')->remove($projectId);
```

#### Project Files API

Lists and adds the files of a project (Redmine 3.4.0 or later), see [Rest_Files](https://www.redmine.org/projects/redmine/wiki/Rest_Files). Upload the content first, then pass the token of the upload.

```php
$client->getApi('project_file')->listByProject($projectId);

$upload = json_decode($client->getApi('attachment')->upload(file_get_contents('example.png')), true);

$client->getApi('project_file')->create($projectId, [
    'token' => $upload['upload']['token'],
    'filename' => 'example.png',
    'description' => 'An example',
    'version_id' => $versionId, // optional
]);
```

The list is not paginated. `create()` returns `true`. Redmine answers with `404 Not Found`, and not with a validation error, if the token is missing, invalid or already used, so a `\Redmine\Exception\UnexpectedResponseException` with the status code 404 does not always mean that the project does not exist.

#### User API

```php
$client->getApi('user')->list();
$client->getApi('user')->listLogins();
$client->getApi('user')->getCurrentUser([
    'include' => [
        'memberships',
        'groups',
        'api_key',
        'status',
    ],
]);
$client->getApi('user')->show($userId, [
    'include' => [
        'memberships',
        'groups',
        'api_key',
        'status',
    ],
]);
$client->getApi('user')->update($userId, [
    'firstname' => 'Raul',
]);
$client->getApi('user')->remove($userId);
$client->getApi('user')->create([
    'login' => 'test',
    'firstname' => 'test',
    'lastname' => 'test',
    'mail' => 'test@example.com',
]);
```

#### Issue API

```php
$client->getApi('issue')->show($issueId);
$client->getApi('issue')->list([
    'limit' => 100,
]);
$client->getApi('issue')->list(['category_id' => $categoryId]);
$client->getApi('issue')->list(['tracker_id' => $trackerId]);
$client->getApi('issue')->list(['status_id' => 'closed']);
$client->getApi('issue')->list(['assigned_to_id' => $userId]);
$client->getApi('issue')->list(['project_id' => 'test']);
$client->getApi('issue')->list([
    'offset' => 100,
    'limit' => 100,
    'sort' => 'id',
    'project_id' => 'test',
    'tracker_id' => $trackerId,
    'status_id' => 'open',
    'assigned_to_id' => $userId,
    // 'cf_x'        => ,
    'query_id' => 3,
    'cf_1' => 'some value of this custom field', // where 1 = id of the customer field
    //  cf_SOME_CUSTOM_FIELD_ID => 'value'
]);
$client->getApi('issue')->create([
    'project_id' => 'test',
    'subject' => 'test api (xml) 3',
    'description' => 'test api',
    'assigned_to_id' => $userId,
    'custom_fields' => [
        [
            'id' => 2,
            'name' => 'Issuer',
            'value' => $_POST['ISSUER'],
        ],
        [
            'id' => 5,
            'name' => 'Phone',
            'value' => $_POST['PHONE'],
        ],
        [
            'id' => '8',
            'name' => 'Email',
            'value' => $_POST['EMAIL'],
        ],
    ],
]);
$client->getApi('issue')->update($issueId, [
    // 'subject'        => 'test note (xml) 1',
    // 'notes'          => 'test note api',
    // 'assigned_to_id' => $userId,
    // 'status_id'      => 2,
    'status' => 'Resolved',
    'priority_id' => 5,
    'due_date' => date('Y-m-d'),
]);

// To unassign a user or a version, use `Param::Clear` (`null` values are not sent).
// An empty string for `assigned_to_id` or `fixed_version_id` unassigns them as well.
$client->getApi('issue')->update($issueId, [
    'assigned_to_id' => \Redmine\Api\Param::Clear,
    'fixed_version_id' => \Redmine\Api\Param::Clear,
]);

$client->getApi('issue')->addWatcher($issueId, $userId);
$client->getApi('issue')->removeWatcher($issueId, $userId);
$client->getApi('issue')->setIssueStatus($issueId, 'Resolved');
$client->getApi('issue')->addNoteToIssue($issueId, 'some comment');
$client->getApi('issue')->addNoteToIssue($issueId, 'private note', true);
$client->getApi('issue')->remove($issueId);

// To upload a file + attach it to an existing issue with $issueId
$upload = json_decode($client->getApi('attachment')->upload($filecontent));
$client->getApi('issue')->attach($issueId, [
    'token' => $upload->upload->token,
    'filename' => 'MyFile.pdf',
    'description' => 'MyFile is better then YourFile...',
    'content_type' => 'application/pdf',
]);

// Or, create a new issue with the file attached in one step
$upload = json_decode($client->getApi('attachment')->upload($filecontent));
$client->getApi('issue')->create([
    'project_id' => 'myproject',
    'subject' => 'A test issue',
    'description' => 'Here goes the issue description',
    'uploads' => [
        [
            'token' => $upload->upload->token,
            'filename' => 'MyFile.pdf',
            'description' => 'MyFile is better then YourFile...',
            'content_type' => 'application/pdf',
        ],
    ],
]);

// Issues' stats (see https://github.com/kbsali/php-redmine-api/issues/44)
$issues['all'] = $client->getApi('issue')->list([
    'limit' => 1,
    'tracker_id' => 1,
    'status_id' => '*',
])['total_count'];

$issues['opened'] = $client->getApi('issue')->list([
    'limit' => 1,
    'tracker_id' => 1,
    'status_id' => 'open',
])['total_count'];

$issues['closed'] = $client->getApi('issue')->list([
    'limit' => 1,
    'tracker_id' => 1,
    'status_id' => 'closed',
])['total_count'];

print_r($issues);
/*
Array
(
    [all] => 8
    [opened] => 7
    [closed] => 1
)
*/
```

#### Journal API

Updates the notes of a journal (Redmine 5.0.0 or later), see [#10171](https://www.redmine.org/issues/10171). The journals of an issue are read with `include`.

```php
$issue = $client->getApi('issue')->show($issueId, ['include' => 'journals']);
$journalId = $issue['issue']['journals'][0]['id'];

$client->getApi('journal')->update($journalId, [
    'notes' => 'The corrected notes',
    'private_notes' => true, // optional
]);
```

At least one of `notes` and `private_notes` is mandatory, `update()` returns `true`. Emptying the notes with `\Redmine\Api\Param::Clear` deletes a journal that has no changes of attributes, Redmine has no other way to delete a journal. A journal with changes keeps them and loses only its notes. The user needs the permission to edit the notes, otherwise Redmine answers with `403` and a `\Redmine\Exception\UnexpectedResponseException` is thrown.

#### IssueCategory API

```php
$client->getApi('issue_category')->listByProject('project1');
$client->getApi('issue_category')->listNamesByProject($projectId);
$client->getApi('issue_category')->show($categoryId);
$client->getApi('issue_category')->create('otherProject', [
    'name' => 'test category',
]);
$client->getApi('issue_category')->update($categoryId, [
    'name' => 'new category name',
]);
$client->getApi('issue_category')->remove($categoryId);
$client->getApi('issue_category')->remove($categoryId, [
    'reassign_to_id' => $userId,
]);
```

#### Version API

```php
$client->getApi('version')->listByProject('test');
$client->getApi('version')->listNamesByProject('test');
$client->getApi('version')->show($versionId);
$client->getApi('version')->create('test', [
    'name' => 'v3432',
]);
$client->getApi('version')->update($versionId, [
    'name' => 'v1121',
]);
$client->getApi('version')->remove($versionId);
```

#### Attachment API

```php
$client->getApi('attachment')->show($attachmentId);
$client->getApi('attachment')->upload(file_get_contents('example.png'), [
    'filename' => 'example.png',
]);
$client->getApi('attachment')->update($attachmentId, [
    'filename' => 'example.png',
]);

$file_content = $client->getApi('attachment')->download($attachmentId);
file_put_contents('example.png', $file_content);

$client->getApi('attachment')->remove($attachmentId);
```

#### News API

```php
$client->getApi('news')->list();
$client->getApi('news')->listByProject('test');
```

#### Role API

```php
$client->getApi('role')->list();
$client->getApi('role')->listNames();
$client->getApi('role')->show(1);
```

#### Query API

```php
$client->getApi('query')->list();
```

#### TimeEntry API

```php
$client->getApi('time_entry')->list();
$client->getApi('time_entry')->show($timeEntryId);
$client->getApi('time_entry')->list([
    'issue_id' => 1234,
    'project_id' => 1234,
    'spent_on' => '2015-04-13',
    'user_id' => 168,
    'activity_id' => 13,
]);
$client->getApi('time_entry')->create([
    'project_id' => $projectId,
    // 'issue_id' => 140,
    // 'spent_on' => null,
    'hours' => 12,
    'activity_id' => 8,
    'comments' => 'BOUH!',
    'custom_fields' => [
        [
            'id' => 1,
            'name' => 'Affected version',
            'value' => '1.0.1',
        ],
    ],
]);
$client->getApi('time_entry')->update($timeEntryId, [
    'issue_id' => $issueId,
    // 'spent_on' => null,
    'hours' => 8,
    'activity_id' => 9,
    'comments' => 'blablabla!',
    'custom_fields' => [
        [
            'id' => 2,
            'name' => 'Resolution',
            'value' => 'Fixed',
        ],
    ],
]);
$client->getApi('time_entry')->remove($timeEntryId);
```

#### TimeEntryActivity API

```php
$client->getApi('time_entry_activity')->list();
$client->getApi('time_entry_activity')->listNames();
```

#### IssueRelation API

```php
$client->getApi('issue_relation')->listByIssueId($issueId);
$client->getApi('issue_relation')->show($issueRelationId);
$client->getApi('issue_relation')->create($issueId, [
    'relation_type' => 'relates',
    'issue_to_id' => $issueToId,
]);
$client->getApi('issue_relation')->remove($issueRelationId);
```

#### Group of members API

```php
$client->getApi('group')->list();
$client->getApi('group')->listNames();
$client->getApi('group')->show($groupId, ['include' => 'users,memberships']);
$client->getApi('group')->remove($groupId);
$client->getApi('group')->addUser($groupId, $userId);
$client->getApi('group')->removeUser($groupId, $userId);
$client->getApi('group')->create([
    'name' => 'asdf',
    'user_ids' => [1, 2],
    'custom_fields' => [
        [
            'id' => 123,
            'name' => 'cf_name',
            'value' => 'cf_value',
        ],
    ],
]);
$client->getApi('group')->update($groupId, [
    'name' => 'asdf',
    // Note: you can only add users this way; use removeUser to remove a user
    'user_ids' => [1, 2],
    'custom_fields' => [
        [
            'id' => 123,
            'name' => 'cf_name',
            'value' => 'cf_value',
        ],
    ],
]);
```

#### Project Membership API

```php
$client->getApi('membership')->listByProject($projectId);
$client->getApi('membership')->create($projectId, [
    'user_id' => 1,
    'role_ids' => [5],
]);
$client->getApi('membership')->update($membershipId, [
    'user_id' => 1,
    'role_ids' => [5],
]);
$client->getApi('membership')->remove($membershipId);
$client->getApi('membership')->removeMember($projectId, $userId);
```

#### IssuePriority API

```php
$client->getApi('issue_priority')->list();
```

#### Wiki API

```php
$client->getApi('wiki')->listByProject('testProject');
$client->getApi('wiki')->show('testProject', 'about');
$client->getApi('wiki')->show('testProject', 'about', $version);
$client->getApi('wiki')->create('testProject', 'about', [
    'text' => null,
    'comments' => null,
    'version' => null,
]);
$client->getApi('wiki')->update('testProject', 'about', [
    'text' => null,
    'comments' => null,
    'version' => null,
]);
$client->getApi('wiki')->remove('testProject', 'about');
```

#### Search API

```php
$client->getApi('search')->listByQuery('search query', ['limit' => 100]);
```

#### CustomField API

```php
$client->getApi('custom_field')->list();
$client->getApi('custom_field')->listNames();
```

If some features are missing in `getApi()` you are welcome to create a PR. Besides, it is always possible to use the low-level API.

### Low-level API

The low-level API allows you to send highly customized requests to the Redmine server.

> :bulb: See the [Redmine REST-API docs](https://www.redmine.org/projects/redmine/wiki/Rest_api) for available endpoints and required parameters.

The client has a method for requests:

- `request(\Redmine\Http\Request $request): \Redmine\Http\Response`

There is also a `HttpFactory` to create `Request` objects:

- `\Redmine\Http\HttpFactory::makeJsonRequest()` creates a `\Redmine\Http\Request` instance for JSON requests
- `\Redmine\Http\HttpFactory::makeXmlRequest()` creates a `\Redmine\Http\Request` instance for XML requests

Using this method and the `HttpFactory` you can use every Redmine API endpoint. The following example shows you how to rename a project and add a custom field. To build the XML body you can use the `XmlSerializer`.

```php
$response = $client->request(
    \Redmine\Http\HttpFactory::makeXmlRequest(
        'PUT',
        '/projects/1.xml',
        (string) \Redmine\Serializer\XmlSerializer::createFromArray([
            'project' => [
                'name' => 'renamed project',
                'custom_fields' => [
                    [
                        'id' => 123,
                        'name' => 'cf_name',
                        'field_format' => 'string',
                        'value' => [1, 2, 3],
                    ],
                ],
            ],
        ]),
    ),
);
```

> :bulb: Use `\Redmine\Serializer\JsonSerializer` and `HttpFactory::makeJsonRequest()` if you want to use the JSON endpoint.

Or to fetch data with complex query parameters you can use the `PathSerializer`:

```php
$response = $client->request(
    \Redmine\Http\HttpFactory::makeJsonRequest(
        'GET',
        (string) \Redmine\Serializer\PathSerializer::create(
            '/time_entries.json',
            [
                'f' => ['spent_on'],
                'op' => ['spent_on' => '><'],
                'v' => [
                    'spent_on' => [
                        '2016-01-18',
                        '2016-01-22',
                    ],
                ],
            ],
        ),
    ),
);
```

After the request you can use these 3 methods to work with the `\Redmine\Http\Response` instance:

- `getStatusCode()`
- `getContentType()`
- `getContent()`

To parse the response body to an array you can use `XmlSerializer`:

```php
if ($response->getStatusCode() === 200) {
    $responseAsArray = \Redmine\Serializer\XmlSerializer::createFromString(
        $response->getContent(),
    )->getNormalized();
}
```

> :bulb: Use `\Redmine\Serializer\JsonSerializer` if you have send the request as JSON.
