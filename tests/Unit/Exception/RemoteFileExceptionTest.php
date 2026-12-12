<?php

declare(strict_types=1);

namespace App\Tests\Unit\Exception;

use App\Exception\RemoteFileException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Uri\WhatWg\Url;

#[CoversClass(RemoteFileException::class)]
final class RemoteFileExceptionTest extends TestCase
{
    #[Test]
    public function fromStatusCode(): void
    {
        $url = new Url('https://example.com/some-url');

        $actual = RemoteFileException::fromStatusCode($url, 303);

        self::assertSame('Retrieving URL "https://example.com/some-url" returned status code "303"', $actual->getMessage());
        self::assertSame(1797089778, $actual->getCode());

    }

    #[Test]
    public function fromContentTooSmall(): void
    {
        $url = new Url('https://example.com/some-url');

        $actual = RemoteFileException::fromContentTooSmall($url, 42, 100);

        self::assertSame('Retrieved content has only 42 bytes for URL "https://example.com/some-url", threshold is at 100 bytes', $actual->getMessage());
        self::assertSame(1797086112, $actual->getCode());
    }

}
