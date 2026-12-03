<?php

declare(strict_types=1);

namespace Redmine\Tests\Behat\Bootstrap;

use Behat\Gherkin\Node\TableNode;
use Redmine\Api\TimeEntry;

trait TimeEntryContextTrait
{
    #[\Behat\Step\When('I create a time entry with the following data')]
    public function iCreateATimeEntryWithTheFollowingData(TableNode $table): void
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $data[$row['property']] = $row['value'];
        }

        /** @var TimeEntry */
        $api = $this->getNativeCurlClient()->getApi('time_entry');

        $this->registerClientCall(
            $api,
            fn() => $api->create($data),
        );
    }

    #[\Behat\Step\When('I update the time entry with id :id and the following data')]
    public function iUpdateTheTimeEntryWithIdAndTheFollowingData(string $id, TableNode $table): void
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $data[$row['property']] = $row['value'];
        }

        /** @var TimeEntry */
        $api = $this->getNativeCurlClient()->getApi('time_entry');

        $this->registerClientCall(
            $api,
            fn() => $api->update($this->toId($id), $this->replaceClearMarker($data)),
        );
    }

    #[\Behat\Step\When('I show the time entry with the id :activityId')]
    public function iShowTheTimeEntryWithTheId(int $activityId): void
    {
        /** @var TimeEntry */
        $api = $this->getNativeCurlClient()->getApi('time_entry');

        $this->registerClientCall(
            $api,
            fn() => $api->show($activityId),
        );
    }

    #[\Behat\Step\When('I remove the time entry with id :activityId')]
    public function iRemoveTheTimeEntryWithId(string $activityId): void
    {
        /** @var TimeEntry */
        $api = $this->getNativeCurlClient()->getApi('time_entry');

        $this->registerClientCall(
            $api,
            fn() => $api->remove($this->toId($activityId)),
        );
    }
}
