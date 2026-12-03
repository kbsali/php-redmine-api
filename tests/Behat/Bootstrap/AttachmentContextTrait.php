<?php

declare(strict_types=1);

namespace Redmine\Tests\Behat\Bootstrap;

use Behat\Gherkin\Node\TableNode;
use Redmine\Api\Attachment;
use RuntimeException;

trait AttachmentContextTrait
{
    #[\Behat\Step\When('I upload the content of the file :filepath with the following data')]
    public function iUploadTheContentOfTheFileWithTheFollowingData(string $filepath, TableNode $table): void
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $data[$row['property']] = $row['value'];
        }

        $filepath = str_replace('%tests_dir%', dirname(__FILE__, 3), $filepath);
        $content = file_get_contents($filepath);

        if (false === $content) {
            throw new RuntimeException(sprintf('The file "%s" could not be read.', $filepath));
        }

        /** @var Attachment */
        $api = $this->getNativeCurlClient()->getApi('attachment');

        $this->registerClientCall(
            $api,
            fn() => $api->upload($content, $data),
        );
    }

    #[\Behat\Step\When('I update the attachment with the id :attachmentId with the following data')]
    public function iUpdateTheAttachmentWithTheIdWithTheFollowingData(int $attachmentId, TableNode $table): void
    {
        $data = [];

        foreach ($table->getHash() as $row) {
            $data[$row['property']] = $row['value'];
        }

        /** @var Attachment */
        $api = $this->getNativeCurlClient()->getApi('attachment');

        $this->registerClientCall(
            $api,
            fn() => $api->update($attachmentId, $data),
        );
    }

    #[\Behat\Step\When('I show the attachment with the id :attachmentId')]
    public function iShowTheAttachmentWithTheId(int $attachmentId): void
    {
        /** @var Attachment */
        $api = $this->getNativeCurlClient()->getApi('attachment');

        $this->registerClientCall(
            $api,
            fn() => $api->show($attachmentId),
        );
    }

    #[\Behat\Step\When('I download the attachment with the id :attachmentId')]
    public function iDownloadTheAttachmentWithTheId(int $attachmentId): void
    {
        /** @var Attachment */
        $api = $this->getNativeCurlClient()->getApi('attachment');

        $this->registerClientCall(
            $api,
            fn() => $api->download($attachmentId),
        );
    }

    /**
     * @param mixed $attachmentId
     */
    #[\Behat\Step\When('I remove the attachment with the id :attachmentId')]
    public function iRemoveTheAttachmentWithTheId($attachmentId): void
    {
        /** @var Attachment */
        $api = $this->getNativeCurlClient()->getApi('attachment');

        $this->registerClientCall(
            $api,
            fn() => $api->remove($attachmentId),
        );
    }
}
