<?php

declare(strict_types=1);

namespace Redmine\Tests\Behat\Bootstrap;

use Behat\Gherkin\Node\TableNode;
use Redmine\Api\ProjectFile;

trait ProjectFileContextTrait
{
    #[\Behat\Step\When('I list the files of the project with the identifier :identifier')]
    public function iListTheFilesOfTheProjectWithTheIdentifier(string $identifier): void
    {
        /** @var ProjectFile */
        $api = $this->getNativeCurlClient()->getApi('project_file');

        $this->registerClientCall(
            $api,
            fn() => $api->listByProject($identifier),
        );
    }

    #[\Behat\Step\When('I add a file to the project with the identifier :identifier with the following data')]
    public function iAddAFileToTheProjectWithTheIdentifierWithTheFollowingData(string $identifier, TableNode $table): void
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $data[$row['property']] = $row['value'];
        }

        /** @var ProjectFile */
        $api = $this->getNativeCurlClient()->getApi('project_file');

        $this->registerClientCall(
            $api,
            fn() => $api->create($identifier, $data),
        );
    }
}
