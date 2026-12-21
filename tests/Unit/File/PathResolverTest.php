<?php

declare(strict_types=1);

namespace App\Tests\Unit\File;

use App\File\PathResolver;
use App\Tests\Helper\TemporaryFileSystemObjectTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(PathResolver::class)]
final class PathResolverTest extends TestCase
{
    use TemporaryFileSystemObjectTrait;

    private PathResolver $subject;

    protected function setUp(): void
    {
        $projectPath = $this->createTemporaryFolder();

        $this->subject = new PathResolver($projectPath);
    }

    public static function tearDownAfterClass(): void
    {
        self::removeTemporaryFileObjects();
    }

    #[Test]
    public function getDownloadsPathCreatesNonExistingPathCorrectly(): void
    {
        $actual = $this->subject->getDownloadsPath();

        self::assertDirectoryExists($actual);
    }

    #[Test]
    public function getExportPathCreatesNonExistingPathCorrectly(): void
    {
        $actual = $this->subject->getExportPath();

        self::assertDirectoryExists($actual);
    }

    #[Test]
    public function getFinalPathCreatesNonExistingPathCorrectly(): void
    {
        $actual = $this->subject->getFinalPath();

        self::assertDirectoryExists($actual);
    }

    #[Test]
    public function getRsyncPathCreatesNonExistingPathCorrectly(): void
    {
        $actual = $this->subject->getRsyncPath();

        self::assertDirectoryExists($actual);
    }

    #[Test]
    public function getRsyncExtensionPathReturnsPathCorrectly(): void
    {
        $actual = $this->subject->getRsyncExtensionPath('some_key');

        self::assertStringEndsWith('/export/rsync/s/o/some_key-l10n/', $actual);
    }
}
