<?php

declare(strict_types=1);

namespace Redmine\Tests\Behat\Bootstrap;

use Behat\Gherkin\Node\TableNode;
use Redmine\Api\IssueCategory;

trait IssueCategoryContextTrait
{
    #[\Behat\Step\Given('I create :count issue categories for project identifier :identifier')]
    public function iCreateIssueCategoriesForProjectIdentifier(int $count, string $identifier): void
    {
        while ($count > 0) {
            $this->iCreateAnIssueCategoryForProjectIdentifierAndWithTheName(
                $identifier,
                'Issue Category ' . $count,
            );

            $count--;
        }
    }

    #[\Behat\Step\When('I create an issue category for project identifier :identifier and with the name :name')]
    public function iCreateAnIssueCategoryForProjectIdentifierAndWithTheName(string $identifier, string $name): void
    {
        $table = new TableNode([
            ['property', 'value'],
            ['name', $name],
        ]);

        $this->iCreateAnIssueCategoryForProjectIdentifierAndWithTheFollowingData($identifier, $table);
    }

    #[\Behat\Step\When('I create an issue category for project identifier :identifier and with the following data')]
    public function iCreateAnIssueCategoryForProjectIdentifierAndWithTheFollowingData(string $identifier, TableNode $table): void
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $data[$row['property']] = $row['value'];
        }

        /** @var IssueCategory */
        $api = $this->getNativeCurlClient()->getApi('issue_category');

        $this->registerClientCall(
            $api,
            fn() => $api->create($identifier, $data),
        );
    }

    #[\Behat\Step\When('I list all issue categories for project identifier :identifier')]
    public function iListAllIssueCategoriesForProjectIdentifier(string $identifier): void
    {
        /** @var IssueCategory */
        $api = $this->getNativeCurlClient()->getApi('issue_category');

        $this->registerClientCall(
            $api,
            fn() => $api->listByProject($identifier),
        );
    }

    #[\Behat\Step\When('I list all issue category names for project identifier :identifier')]
    public function iListAllIssueCategoryNamesForProjectIdentifier(string $identifier): void
    {
        /** @var IssueCategory */
        $api = $this->getNativeCurlClient()->getApi('issue_category');

        $this->registerClientCall(
            $api,
            fn() => $api->listNamesByProject($identifier),
        );
    }

    #[\Behat\Step\When('I show the issue category with id :id')]
    public function iShowTheIssueCategoryWithId(string $id): void
    {
        /** @var IssueCategory */
        $api = $this->getNativeCurlClient()->getApi('issue_category');

        $this->registerClientCall(
            $api,
            fn() => $api->show($this->toId($id)),
        );
    }

    #[\Behat\Step\When('I update the issue category with id :id and the following data')]
    public function iUpdateTheIssueCategoryWithIdAndTheFollowingData(string $id, TableNode $table): void
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $data[$row['property']] = $row['value'];
        }

        /** @var IssueCategory */
        $api = $this->getNativeCurlClient()->getApi('issue_category');

        $this->registerClientCall(
            $api,
            fn() => $api->update($this->toId($id), $data),
        );
    }

    #[\Behat\Step\When('I remove the issue category with id :id')]
    public function iRemoveTheIssueCategoryWithId(string $id): void
    {
        /** @var IssueCategory */
        $api = $this->getNativeCurlClient()->getApi('issue_category');

        $this->registerClientCall(
            $api,
            fn() => $api->remove($this->toId($id)),
        );
    }
}
