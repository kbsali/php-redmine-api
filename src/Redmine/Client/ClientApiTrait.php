<?php

declare(strict_types=1);

namespace Redmine\Client;

use Redmine\Api;
use Redmine\Api\AbstractApi;
use Redmine\Exception\InvalidApiNameException;

/**
 * Provide API instantiation to clients.
 *
 * @internal
 */
trait ClientApiTrait
{
    /**
     * @var array<AbstractApi>
     */
    private array $apiInstances = [];

    /**
     * @var array<string,class-string>
     */
    private array $apiClassnames = [
        'attachment' => \Redmine\Api\Attachment::class,
        'group' => \Redmine\Api\Group::class,
        'custom_fields' => \Redmine\Api\CustomField::class,
        'issue' => \Redmine\Api\Issue::class,
        'issue_category' => \Redmine\Api\IssueCategory::class,
        'issue_priority' => \Redmine\Api\IssuePriority::class,
        'issue_relation' => \Redmine\Api\IssueRelation::class,
        'issue_status' => \Redmine\Api\IssueStatus::class,
        'journal' => \Redmine\Api\Journal::class,
        'membership' => \Redmine\Api\Membership::class,
        'news' => \Redmine\Api\News::class,
        'project' => \Redmine\Api\Project::class,
        'project_file' => \Redmine\Api\ProjectFile::class,
        'query' => \Redmine\Api\Query::class,
        'role' => \Redmine\Api\Role::class,
        'search' => \Redmine\Api\Search::class,
        'time_entry' => \Redmine\Api\TimeEntry::class,
        'time_entry_activity' => \Redmine\Api\TimeEntryActivity::class,
        'tracker' => \Redmine\Api\Tracker::class,
        'user' => \Redmine\Api\User::class,
        'version' => \Redmine\Api\Version::class,
        'wiki' => \Redmine\Api\Wiki::class,
    ];

    /**
     * @throws InvalidApiNameException if $name is not a valid api name
     */
    public function getApi(string $name): Api
    {
        if (!isset($this->apiClassnames[$name])) {
            throw new InvalidApiNameException(sprintf('`%s` is not a valid api. Possible apis are `%s`', $name, implode('`, `', array_keys($this->apiClassnames))));
        }
        if (isset($this->apiInstances[$name])) {
            return $this->apiInstances[$name];
        }
        $class = $this->apiClassnames[$name];
        /** @var AbstractApi $api every class in $apiClassnames is an API class with fromHttpClient() */
        $api = $class::fromHttpClient($this);
        $this->apiInstances[$name] = $api;

        return $this->apiInstances[$name];
    }

    /**
     * Does nothing, the future mode is the only behaviour since v3.0.0.
     *
     * @deprecated v3.1.0 Remove the call, the method will be removed in v4.0.0.
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator") the @ hides the deprecation unless the caller asks for E_USER_DEPRECATED, the usual way to deprecate
     */
    public function enableFutureMode(): void
    {
        @trigger_error('`' . self::class . '::enableFutureMode()` is deprecated since v3.1.0 and will be removed in v4.0.0, it does nothing since v3.0.0. Remove the call.', E_USER_DEPRECATED);
    }
}
