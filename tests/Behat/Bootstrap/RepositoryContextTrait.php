<?php

declare(strict_types=1);

namespace Redmine\Tests\Behat\Bootstrap;

use Behat\Gherkin\Node\TableNode;

trait RepositoryContextTrait
{
    #[\Behat\Step\Given('I have a repository for the project with the id :projectId')]
    public function iHaveARepositoryForTheProjectWithTheId(int $projectId): void
    {
        // support for creating repositories via REST API is missing,
        // Redmine does not access the repository to show its changesets
        $this->redmine->excecuteDatabaseQuery(
            'INSERT INTO repositories(project_id, url, root_url, type, identifier, is_default, created_on) VALUES(:project_id, :url, :root_url, :type, :identifier, :is_default, :created_on);',
            [],
            [
                ':project_id' => $projectId,
                ':url' => '/does/not/exist.git',
                ':root_url' => '/does/not/exist.git',
                ':type' => 'Repository::Git',
                ':identifier' => '',
                ':is_default' => 1,
                ':created_on' => date('Y-m-d H:i:s'),
            ],
        );
    }

    #[\Behat\Step\Given('I have a changeset for the issue with the id :issueId with the following data')]
    public function iHaveAChangesetForTheIssueWithTheIdWithTheFollowingData(int $issueId, TableNode $table): void
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $data[$row['property']] = $row['value'];
        }

        // support for creating changesets via REST API is missing
        $this->redmine->excecuteDatabaseQuery(
            'INSERT INTO changesets(repository_id, revision, committer, committed_on, comments, commit_date, scmid) VALUES((SELECT repositories.id FROM repositories JOIN issues ON issues.project_id = repositories.project_id WHERE issues.id = :issue_id), :revision, :committer, :committed_on, :comments, :commit_date, :scmid);',
            [],
            [
                ':issue_id' => $issueId,
                ':revision' => $data['revision'],
                ':committer' => 'Redmine Admin <admin@example.net>',
                ':committed_on' => $data['committed_on'],
                ':comments' => $data['comments'],
                ':commit_date' => substr($data['committed_on'], 0, 10),
                ':scmid' => $data['revision'],
            ],
        );

        $this->redmine->excecuteDatabaseQuery(
            'INSERT INTO changesets_issues(changeset_id, issue_id) VALUES((SELECT MAX(id) FROM changesets), :issue_id);',
            [],
            [
                ':issue_id' => $issueId,
            ],
        );
    }
}
