<?php

declare(strict_types=1);

namespace App\Tests\Unit\Zip;

use App\Download\TargetLanguageModifier;
use App\Tests\Helper\TemporaryFileSystemObjectTrait;
use App\Zip\ZipFileCreator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

#[CoversClass(ZipFileCreator::class)]
final class ZipFileCreatorTest extends TestCase
{
    use TemporaryFileSystemObjectTrait;

    private TargetLanguageModifier&Stub $targetLanguageModifierStub;
    private ZipFileCreator $subject;

    protected function setUp(): void
    {
        $this->targetLanguageModifierStub = self::createStub(TargetLanguageModifier::class);

        $this->subject = new ZipFileCreator(
            new NullLogger(),
            $this->targetLanguageModifierStub,
        );
    }

    public static function tearDownAfterClass(): void
    {
        self::removeTemporaryFileObjects();
    }

    #[Test]
    public function createCreatesZipFileWithFilesSuccessfully(): void
    {
        $sourcePath = __DIR__ . '/Fixtures/zipfilecreatortest';
        $destinationPath = $this->getTemporaryFileSystemObjectName();
        $destinationZipFile = $destinationPath . '.zip';
        $prefix = 'schema';
        $language = 'de';

        $sourceXliffPath = $sourcePath . '/de/Resources/Private/Language';

        $this->targetLanguageModifierStub
            ->method('modify')
            ->willReturnMap([
                [$sourceXliffPath . '/de.locallang.xlf', $language, $language, true],
                [$sourceXliffPath . '/de.locallang_be.xlf', $language, $language, false],
                [$sourceXliffPath . '/de.locallang_db.xlf', $language, $language, true],
            ]);

        $actual = $this->subject->create($sourcePath, $destinationZipFile, $prefix, $language, $language);

        self::assertSame(2, $actual);
        self::assertFileExists($destinationZipFile);

        $this->extractZipFile($destinationZipFile, $destinationPath);
        $destinationXliffFileFolder = $destinationPath . '/schema/de/Resources/Private/Language';

        self::assertFileExists($destinationXliffFileFolder . '/de.locallang.xlf');
        self::assertFileExists($destinationXliffFileFolder . '/de.locallang_db.xlf');
        self::assertFileDoesNotExist($destinationXliffFileFolder . '/de.locallang_be.xlf');
    }

    #[Test]
    public function createRemovesZipFileIfNoFileHasBeenZipped(): void
    {
        $sourcePath =  $this->createTemporaryFolder();
        $destinationPath = $this->getTemporaryFileSystemObjectName();
        $destinationZipFile = $destinationPath . '.zip';
        $prefix = 'schema';
        $language = 'de';

        $actual = $this->subject->create($sourcePath, $destinationZipFile, $prefix, $language, $language);

        self::assertSame(0, $actual);
        self::assertFileDoesNotExist($destinationZipFile);
    }

    private function extractZipFile(string $zipFile, string $extractionPath): void
    {
        $zip = new \ZipArchive();
        $zip->open($zipFile);
        $zip->extractTo($extractionPath);
        $zip->close();
    }
}
