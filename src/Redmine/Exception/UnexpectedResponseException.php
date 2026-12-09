<?php

declare(strict_types=1);

namespace Redmine\Exception;

use Redmine\Exception as RedmineException;
use Redmine\Http\Response;
use RuntimeException;
use Throwable;

/**
 * Exception if the Redmine server delivers an unexpected response.
 *
 * Use `getResponse()` to investigate the response
 */
final class UnexpectedResponseException extends RuntimeException implements RedmineException
{
    private ?\Redmine\Http\Response $response = null;

    public static function create(Response $response, ?Throwable $prev = null): self
    {
        $exception = new self(
            'The Redmine server replied with an unexpected response.',
            ($prev instanceof \Throwable) ? $prev->getCode() : 1,
            $prev,
        );

        $exception->response = $response;

        return $exception;
    }

    public function getResponse(): ?Response
    {
        return $this->response;
    }
}
