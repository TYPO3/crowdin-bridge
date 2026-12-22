<?php

declare(strict_types=1);

namespace App\Download;

use App\Exception\RemoteFileException;
use GuzzleHttp\ClientInterface;
use Uri\WhatWg\Url;

/**
 * Downloads the content of a URL and stores it under the given file path.
 */
final readonly class RemoteFileDownloader
{
    public function __construct(
        private ClientInterface $client
    ) {}

    public function download(Url $url, string $filePathToStore, int $contentLengthThreshold = 130): void
    {
        $response = $this->client
            ->request(
                'GET',
                $url->toAsciiString(),
                [
                    'allow_redirects' => false,
                    'http_errors' => false,
                    'sink' => $filePathToStore,
                ]
            );

        if ($response->getStatusCode() !== 200) {
            throw RemoteFileException::fromStatusCode($url, $response->getStatusCode());
        }

        if ($response->hasHeader('content-length') && $response->getHeader('content-length')[0] < $contentLengthThreshold) {
            throw RemoteFileException::fromContentTooSmall($url, (int)$response->getHeader('content-length')[0], $contentLengthThreshold);
        }
    }
}
