<?php

declare(strict_types=1);

namespace App\Tests\Unit\Zip;

use App\Zip\ZipException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ZipException::class)]
final class ZipExceptionTest extends TestCase
{
    #[Test]
    public function fromOpenZipFile(): void
    {
        $actual = ZipException::fromOpenZipFile('/some/file.zip');

        self::assertSame('Could not open ZIP file "/some/file.zip"', $actual->getMessage());
        self::assertSame(1566421924, $actual->getCode());
    }

    #[Test]
    public function fromExtractingZipFile(): void
    {
        $actual = ZipException::fromExtractingZipFile('/some/file.zip', '/some/path');

        self::assertSame('Could not extract ZIP file "/some/file.zip" to path "/some/path"', $actual->getMessage());
        self::assertSame(1795291955, $actual->getCode());
    }

    #[Test]
    public function fromCloseZipFile(): void
    {
        $actual = ZipException::fromCloseZipFile('/some/file.zip');

        self::assertSame('Could not close ZIP file "/some/file.zip"', $actual->getMessage());
        self::assertSame(1566421925, $actual->getCode());
    }
}
