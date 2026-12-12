<?php

declare(strict_types=1);

namespace App\Exception;

use Uri\WhatWg\Url;

final class RemoteFileException extends \RuntimeException
{
    public static function fromStatusCode(Url $url, int $statusCode): self
    {
        return new self(
            sprintf(
                'Retrieving URL "%s" returned status code "%d"',
                $url->toAsciiString(),
                $statusCode,
            ),
            1797089778
        );
    }

    public static function fromContentTooSmall(Url $url, int $contentLength, int $contentLengthThreshold): self
    {
        return new self(
            sprintf(
                'Retrieved content has only %d bytes for URL "%s", threshold is at %d bytes',
                $contentLength,
                $url->toAsciiString(),
                $contentLengthThreshold,
            ),
            1797086112,
        );
    }
}
