<?php

declare(strict_types=1);

namespace App\Tests\Functional\Http;

use App\Http\GuzzleClientFactory;
use donatj\MockWebServer\MockWebServer;
use donatj\MockWebServer\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Uri\WhatWg\UrlBuilder;

#[CoversClass(GuzzleClientFactory::class)]
final class GuzzleClientFactoryTest extends TestCase
{
    private static MockWebServer $server;

    public static function setUpBeforeClass(): void
    {
        self::$server = new MockWebServer();
        self::$server->start();
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop();
    }

    #[Test]
    public function invokeSetsUserAgentCorrectly(): void
    {
        self::$server->setResponseOfPath(
            '/',
            new Response(
                'foo',
                ['content-type' => 'text/plain'],
                200,
            ),
        );

        $url = new UrlBuilder()
            ->setScheme('http')
            ->setHost(self::$server->getHost())
            ->setPort(self::$server->getPort())
            ->setPath('/')
            ->build();

        $client = new GuzzleClientFactory()();
        $client->request('GET', $url->toAsciiString());

        $headers = self::$server->getLastRequest()->getHeaders();

        self::assertArrayHasKey('User-Agent', $headers);
        self::assertSame('TYPO3-Crowdin-Bridge (+https://github.com/TYPO3/crowdin-bridge)', $headers['User-Agent']);
    }
}
