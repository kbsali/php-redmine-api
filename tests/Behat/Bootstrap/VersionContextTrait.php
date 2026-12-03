<?php

declare(strict_types=1);

namespace Redmine\Tests\Behat\Bootstrap;

use Behat\Gherkin\Node\TableNode;
use Redmine\Api\Version;

trait VersionContextTrait
{
    #[\Behat\Step\When('I create a version with name :versionName and project identifier :identifier')]
    public function iCreateAVersionWithNameAndProjectIdentifier(string $versionName, string $identifier): void
    {
        $this->iCreateAVersionWithProjectIdentifierAndWithTheFollowingData(
            $identifier,
            new TableNode([
                ['property', 'value'],
                ['name', $versionName],
            ]),
        );
    }

    #[\Behat\Step\When('I create a version with project identifier :identifier with the following data')]
    public function iCreateAVersionWithProjectIdentifierAndWithTheFollowingData(string $identifier, TableNode $table): void
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $data[$row['property']] = $row['value'];
        }

        /** @var Version */
        $api = $this->getNativeCurlClient()->getApi('version');

        $this->registerClientCall(
            $api,
            fn() => $api->create($identifier, $data),
        );
    }

    #[\Behat\Step\When('I show the version with id :versionId')]
    public function iShowTheVersionWithId(int $versionId): void
    {
        /** @var Version */
        $api = $this->getNativeCurlClient()->getApi('version');

        $this->registerClientCall(
            $api,
            fn() => $api->show($versionId),
        );
    }

    /**
     * @param mixed $identifier
     */
    #[\Behat\Step\When('I list all versions for project identifier :identifier')]
    public function iListAllVersionsForProjectIdentifier($identifier): void
    {
        /** @var Version */
        $api = $this->getNativeCurlClient()->getApi('version');

        $this->registerClientCall(
            $api,
            fn() => $api->listByProject($identifier),
        );
    }

    /**
     * @param mixed $identifier
     */
    #[\Behat\Step\When('I list all version names for project identifier :identifier')]
    public function iListAllVersionNamesForProjectIdentifier($identifier): void
    {
        /** @var Version */
        $api = $this->getNativeCurlClient()->getApi('version');

        $this->registerClientCall(
            $api,
            fn() => $api->listNamesByProject($identifier),
        );
    }

    /**
     * @param mixed $id
     */
    #[\Behat\Step\When('I update the version with id :id and the following data')]
    public function iUpdateTheVersionWithIdAndTheFollowingData($id, TableNode $table): void
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $data[$row['property']] = $row['value'];
        }

        /** @var Version */
        $api = $this->getNativeCurlClient()->getApi('version');

        $this->registerClientCall(
            $api,
            fn() => $api->update($id, $this->replaceClearMarker($data)),
        );
    }

    /**
     * @param mixed $versionId
     */
    #[\Behat\Step\When('I remove the version with id :versionId')]
    public function iRemoveTheVersionWithId($versionId): void
    {
        /** @var Version */
        $api = $this->getNativeCurlClient()->getApi('version');

        $this->registerClientCall(
            $api,
            fn() => $api->remove($versionId),
        );
    }
}
