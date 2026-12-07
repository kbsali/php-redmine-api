<?php

declare(strict_types=1);

namespace Redmine\Tests\Behat\Bootstrap;

use Behat\Gherkin\Node\TableNode;
use Redmine\Api\Journal;

trait JournalContextTrait
{
    #[\Behat\Step\When('I update the journal with the id :journalId with the following data')]
    public function iUpdateTheJournalWithTheIdWithTheFollowingData(string $journalId, TableNode $table): void
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $data[$row['property']] = match ($row['value']) {
                'true' => true,
                'false' => false,
                default => $row['value'],
            };
        }

        /** @var Journal */
        $api = $this->getNativeCurlClient()->getApi('journal');

        $this->registerClientCall(
            $api,
            fn() => $api->update($this->toId($journalId), $this->replaceClearMarker($data)),
        );
    }
}
