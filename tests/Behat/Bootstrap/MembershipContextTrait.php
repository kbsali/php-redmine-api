<?php

declare(strict_types=1);

namespace Redmine\Tests\Behat\Bootstrap;

use Behat\Gherkin\Node\TableNode;
use Redmine\Api\Membership;

trait MembershipContextTrait
{
    #[\Behat\Step\When('I create a membership to project with identifier :identifier and the following data')]
    public function iCreateAMembershipToProjectWithIdentifierAndTheFollowingData(string $identifier, TableNode $table): void
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $data[$row['property']] = $row['value'];
        }

        if (array_key_exists('role_ids', $data)) {
            $data['role_ids'] = json_decode($data['role_ids'], true);
        }

        /** @var Membership */
        $api = $this->getNativeCurlClient()->getApi('membership');

        $this->registerClientCall(
            $api,
            fn() => $api->create($identifier, $data),
        );
    }

    #[\Behat\Step\When('I update the membership with id :id and the following data')]
    public function iUpdateTheMembershipWithIdAndTheFollowingData(string $id, TableNode $table): void
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $data[$row['property']] = $row['value'];
        }

        if (array_key_exists('role_ids', $data)) {
            $data['role_ids'] = json_decode($data['role_ids'], true);
        }

        /** @var Membership */
        $api = $this->getNativeCurlClient()->getApi('membership');

        $this->registerClientCall(
            $api,
            fn() => $api->update($this->toId($id), $data),
        );
    }

    #[\Behat\Step\When('I remove the membership with id :id')]
    public function iRemoveTheMembershipWithId(string $id): void
    {
        /** @var Membership */
        $api = $this->getNativeCurlClient()->getApi('membership');

        $this->registerClientCall(
            $api,
            fn() => $api->remove($this->toId($id)),
        );
    }

    #[\Behat\Step\When('I remove the user with id :userId from the project with identifier :identifier')]
    public function iRemoveTheUserWithIdFromTheProjectWithIdentifier(string $userId, string $identifier): void
    {
        /** @var Membership */
        $api = $this->getNativeCurlClient()->getApi('membership');

        $this->registerClientCall(
            $api,
            fn() => $api->removeMember($identifier, $this->toId($userId)),
        );
    }
}
