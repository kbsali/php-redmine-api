<?php

declare(strict_types=1);

namespace Redmine\Tests\Behat\Bootstrap;

use Behat\Gherkin\Node\TableNode;
use Redmine\Api\Issue;

trait IssueContextTrait
{
    #[\Behat\Step\When('I create an issue with the following data')]
    public function iCreateAnIssueWithTheFollowingData(TableNode $table): void
    {
        $data = $this->prepareIssueData($table);

        /** @var Issue */
        $api = $this->getNativeCurlClient()->getApi('issue');

        $this->registerClientCall(
            $api,
            fn() => $api->create($data),
        );
    }

    #[\Behat\Step\When('I update the issue with id :issueId and the following data')]
    public function iUpdateTheIssueWithIdAndTheFollowingData(string $issueId, TableNode $table): void
    {
        $data = $this->prepareIssueData($table);

        /** @var Issue */
        $api = $this->getNativeCurlClient()->getApi('issue');

        $this->registerClientCall(
            $api,
            fn() => $api->update($this->toId($issueId), $data),
        );
    }

    #[\Behat\Step\When('I show the issue with id :issueId')]
    public function iShowTheIssueWithId(string $issueId): void
    {
        /** @var Issue */
        $api = $this->getNativeCurlClient()->getApi('issue');

        $this->registerClientCall(
            $api,
            fn() => $api->show($this->toId($issueId)),
        );
    }

    #[\Behat\Step\When('I list all issues with the following parameters')]
    public function iListAllIssuesWithTheFollowingParameters(TableNode $table): void
    {
        $params = $this->prepareIssueData($table);

        /** @var Issue */
        $api = $this->getNativeCurlClient()->getApi('issue');

        $this->registerClientCall(
            $api,
            fn() => $api->list($params),
        );
    }

    #[\Behat\Step\When('I show the issue with id :issueId including journals')]
    public function iShowTheIssueWithIdIncludingJournals(string $issueId): void
    {
        /** @var Issue */
        $api = $this->getNativeCurlClient()->getApi('issue');

        $this->registerClientCall(
            $api,
            fn() => $api->show($this->toId($issueId), ['include' => 'journals']),
        );
    }

    #[\Behat\Step\When('I show the issue with id :issueId including changesets')]
    public function iShowTheIssueWithIdIncludingChangesets(string $issueId): void
    {
        /** @var Issue */
        $api = $this->getNativeCurlClient()->getApi('issue');

        $this->registerClientCall(
            $api,
            fn() => $api->show($this->toId($issueId), ['include' => 'changesets']),
        );
    }

    #[\Behat\Step\When('I add the user id :userId as a watcher to the issue with id :issueId')]
    public function iAddTheUserIdAsAWatcherToTheIssueWithId(string $userId, string $issueId): void
    {
        /** @var Issue */
        $api = $this->getNativeCurlClient()->getApi('issue');

        $this->registerClientCall(
            $api,
            fn() => $api->addWatcher($this->toId($issueId), $this->toId($userId)),
        );
    }

    #[\Behat\Step\When('I remove the user id :userId as a watcher from the issue with id :issueId')]
    public function iRemoveTheUserIdAsAWatcherFromTheIssueWithId(string $userId, string $issueId): void
    {
        /** @var Issue */
        $api = $this->getNativeCurlClient()->getApi('issue');

        $this->registerClientCall(
            $api,
            fn() => $api->removeWatcher($this->toId($issueId), $this->toId($userId)),
        );
    }

    #[\Behat\Step\When('I remove the issue with id :issueId')]
    public function iRemoveTheIssueWithId(string $issueId): void
    {
        /** @var Issue */
        $api = $this->getNativeCurlClient()->getApi('issue');

        $this->registerClientCall(
            $api,
            fn() => $api->remove($this->toId($issueId)),
        );
    }

    /**
     * @return array<mixed>
     */
    private function prepareIssueData(TableNode $table): array
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $key = $row['property'];
            $value = $row['value'];

            // Support for json in custom_fields
            if ($key === 'custom_fields') {
                $value = json_decode($value, true);
            }

            $data[$key] = $value;
        }

        return $this->replaceClearMarker($data);
    }
}
