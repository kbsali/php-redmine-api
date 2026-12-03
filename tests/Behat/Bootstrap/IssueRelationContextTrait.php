<?php

declare(strict_types=1);

namespace Redmine\Tests\Behat\Bootstrap;

use Behat\Gherkin\Node\TableNode;
use Redmine\Api\IssueRelation;

trait IssueRelationContextTrait
{
    #[\Behat\Step\When('I create an issue relation for issue id :issueId with the following data')]
    public function iCreateAnIssueRelationForIssueIdWithTheFollowingData(int $issueId, TableNode $table): void
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $data[$row['property']] = $row['value'];
        }

        /** @var IssueRelation */
        $api = $this->getNativeCurlClient()->getApi('issue_relation');

        $this->registerClientCall(
            $api,
            fn() => $api->create($issueId, $data),
        );
    }

    /**
     * @param mixed $relationId
     */
    #[\Behat\Step\When('I show the issue relation with the id :relationId')]
    public function iShowTheIssueRelationWithTheId($relationId): void
    {
        /** @var IssueRelation */
        $api = $this->getNativeCurlClient()->getApi('issue_relation');

        $this->registerClientCall(
            $api,
            fn() => $api->show($relationId),
        );
    }

    /**
     * @param mixed $relationId
     */
    #[\Behat\Step\When('I delete the issue relation with the id :relationId')]
    public function iDeleteTheIssueRelationWithTheId($relationId): void
    {
        /** @var IssueRelation */
        $api = $this->getNativeCurlClient()->getApi('issue_relation');

        $this->registerClientCall(
            $api,
            fn() => $api->remove($relationId),
        );
    }
}
