<?php

declare(strict_types=1);

namespace App\Tests\Functional\Download;

use App\Download\RemoteFileDownloader;
use App\Exception\RemoteFileException;
use App\Tests\Helper\TemporaryFileSystemObjectTrait;
use donatj\MockWebServer\MockWebServer;
use donatj\MockWebServer\Response;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Uri\WhatWg\Url;
use Uri\WhatWg\UrlBuilder;

#[CoversClass(RemoteFileDownloader::class)]
final class RemoteFileDownloaderTest extends TestCase
{
    use TemporaryFileSystemObjectTrait;

    private static MockWebServer $server;
    private RemoteFileDownloader $subject;
    private Url $url;

    public static function setUpBeforeClass(): void
    {
        self::$server = new MockWebServer();
        self::$server->start();
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop();
        self::removeTemporaryFileObjects();
    }

    protected function setUp(): void
    {
        $this->subject = new RemoteFileDownloader(new Client());
        $this->url = new UrlBuilder()
            ->setScheme('http')
            ->setHost(self::$server->getHost())
            ->setPort(self::$server->getPort())
            ->setPath('/90805931/391559/0/pack.zip')
            ->build();
    }

    #[Test]
    public function downloadWithDefaultThresholdStoresDownloadedFileCorrectly(): void
    {
        $filePathForResponse = __DIR__ . '/Fixtures/lorem-ipsum.txt';
        $filePathToStore = $this->getTemporaryFileSystemObjectName();

        self::$server->setResponseOfPath(
            $this->url->getPath(),
            new Response(
                \file_get_contents($filePathForResponse),
                ['content-type' => 'text/plain'],
                200,
            ),
        );

        $this->subject->download($this->url, $filePathToStore);

        self::assertFileExists($filePathToStore);
        self::assertFileEquals($filePathForResponse, $filePathToStore);

        unlink($filePathToStore);
    }

    #[Test]
    #[TestWith([303])]
    #[TestWith([404])]
    #[TestWith([500])]
    public function downloadWithResponseReturningStatusCodeIsNotOK(int $statusCode): void
    {
        $this->expectException(RemoteFileException::class);
        $this->expectExceptionCode(1797089778);

        $filePathToStore = $this->getTemporaryFileSystemObjectName();

        self::$server->setResponseOfPath(
            $this->url->getPath(),
            new Response(
                '',
                [],
                $statusCode,
            ),
        );

        $this->subject->download($this->url, $filePathToStore);

        unlink($filePathToStore);
    }

    #[Test]
    public function downloadWithResponseReturningContentLengthLessThanThreshold(): void
    {
        $this->expectException(RemoteFileException::class);
        $this->expectExceptionCode(1797086112);

        $filePathToStore = $this->getTemporaryFileSystemObjectName();

        self::$server->setResponseOfPath(
            $this->url->getPath(),
            new Response(
                'foobar',
                [
                    'Content-Length' => 6,
                ],
                200,
            ),
        );

        $this->subject->download($this->url, $filePathToStore);

        unlink($filePathToStore);
    }
}
