<?php

declare(strict_types=1);

namespace App\Tests\Unit\Zip;

use App\Tests\Helper\TemporaryFileSystemObjectTrait;
use App\Zip\ZipFileExtractionException;
use App\Zip\ZipFileExtractor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ZipFileExtractor::class)]
final class ZipFileExtractorTest extends TestCase
{
    use TemporaryFileSystemObjectTrait;

    private ZipFileExtractor $subject;

    protected function setUp(): void
    {
        $this->subject = new ZipFileExtractor();
    }

    public static function tearDownAfterClass(): void
    {
        self::removeTemporaryFileObjects();
    }

    #[Test]
    public function extractExtractsZipFileCorrectly(): void
    {
        $extractionPath = $this->getTemporaryFileSystemObjectName();

        $this->subject->extract(__DIR__ . '/Fixtures/zipfileextractortest.zip', $extractionPath);

        self::assertFileExists($extractionPath . '/test.txt');
    }

    #[Test]
    public function extractThrowsExceptionIfZipFileDoesNotExist(): void
    {
        $nonExistingZipFile = __DIR__ . '/nonexisting.zip';
        $extractionPath = $this->getTemporaryFileSystemObjectName();

        $this->expectException(ZipFileExtractionException::class);
        $this->expectExceptionCode(1566421924);

        $this->subject->extract($nonExistingZipFile, $extractionPath);
    }

    #[Test]
    public function extractReturnsFalseIfPathToIsNotWritable(): void
    {
        $extractionPath = $this->createTemporaryFolder(0555);

        $this->expectException(ZipFileExtractionException::class);
        $this->expectExceptionCode(1795291955);

        $this->subject->extract(__DIR__ . '/Fixtures/zipfileextractortest.zip', $extractionPath);
    }
}
