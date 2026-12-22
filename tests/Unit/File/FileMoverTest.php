<?php

declare(strict_types=1);

namespace App\Tests\Unit\File;

use App\File\FileMover;
use App\File\PathResolver;
use App\Tests\Helper\TemporaryFileSystemObjectTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(FileMover::class)]
final class FileMoverTest extends TestCase
{
    use TemporaryFileSystemObjectTrait;

    private PathResolver&Stub $pathResolverStub;
    private LoggerInterface $loggerStub;
    private FileMover $subject;

    protected function setUp(): void
    {
        $this->pathResolverStub = self::createStub(PathResolver::class);
        $this->loggerStub = $this->getLoggerStub();

        $this->subject = new FileMover($this->loggerStub, $this->pathResolverStub);
    }

    public static function tearDownAfterClass(): void
    {
        self::removeTemporaryFileObjects();
    }

    #[Test]
    public function moveZipFilesFromFinalToRsyncFolderCorrectly(): void
    {
        $finalPath = $this->createTemporaryFolder();
        $rsyncPath = $this->createTemporaryFolder();

        foreach (['bar-l10n-de.zip', 'bar-l10n-fr.zip', 'foo-l10n-it.zip'] as $file) {
            copy(__DIR__ . '/Fixtures/filemover/bar-l10n-de.zip', $finalPath . '/' . $file);
        }

        $this->pathResolverStub
            ->method('getFinalPath')
            ->willReturn($finalPath);
        $this->pathResolverStub
            ->method('getRsyncExtensionPath')
            ->willReturnMap([
                ['bar', $rsyncPath . '/bar-l10n'],
                ['foo', $rsyncPath . '/foo-l10n'],
            ]);

        $this->subject->moveZipFilesFromFinalToRsyncFolder();

        self::assertFileExists($rsyncPath . '/bar-l10n/bar-l10n-de.zip');
        self::assertFileExists($rsyncPath . '/bar-l10n/bar-l10n-fr.zip');
        self::assertFileExists($rsyncPath . '/foo-l10n/foo-l10n-it.zip');
    }

    #[Test]
    public function moveZipFilesFromFinalToRsyncFolderLogsWarningOnError(): void
    {
        $finalPath = $this->createTemporaryFolder();
        $rsyncPath = $this->createTemporaryFolder();

        foreach (['bar-l10n-de.zip', 'bar-l10n-fr.zip', 'foo-l10n-it.zip'] as $file) {
            copy(__DIR__ . '/Fixtures/filemover/bar-l10n-de.zip', $finalPath . '/' . $file);
        }
        chmod($rsyncPath, 0555);

        $this->pathResolverStub
            ->method('getFinalPath')
            ->willReturn($finalPath);
        $this->pathResolverStub
            ->method('getRsyncExtensionPath')
            ->willReturn($rsyncPath);

        $this->subject->moveZipFilesFromFinalToRsyncFolder();

        self::assertCount(3, $this->loggerStub->warningMessages);
        self::assertContains('File "' . $finalPath . '/bar-l10n-de.zip" cannot be moved to rsync folder "' . $rsyncPath . '": Permission denied (RenameFailed)', $this->loggerStub->warningMessages);
        self::assertContains('File "' . $finalPath . '/bar-l10n-fr.zip" cannot be moved to rsync folder "' . $rsyncPath . '": Permission denied (RenameFailed)', $this->loggerStub->warningMessages);
        self::assertContains('File "' . $finalPath . '/foo-l10n-it.zip" cannot be moved to rsync folder "' . $rsyncPath . '": Permission denied (RenameFailed)', $this->loggerStub->warningMessages);
    }

    private function getLoggerStub(): LoggerInterface
    {
        return new class () implements LoggerInterface {
            /**
             * @var list<string>
             */
            public array $warningMessages = [];

            public function emergency(\Stringable|string $message, array $context = []): void
            {
                throw new \Exception('Not used');
            }

            public function alert(\Stringable|string $message, array $context = []): void
            {
                throw new \Exception('Not used');
            }

            public function critical(\Stringable|string $message, array $context = []): void
            {
                throw new \Exception('Not used');
            }

            public function error(\Stringable|string $message, array $context = []): void
            {
                throw new \Exception('Not used');
            }

            public function warning(\Stringable|string $message, array $context = []): void
            {
                $this->warningMessages[] = $message;
            }

            public function notice(\Stringable|string $message, array $context = []): void
            {
                throw new \Exception('Not used');
            }

            public function info(\Stringable|string $message, array $context = []): void
            {
                throw new \Exception('Not used');
            }

            public function debug(\Stringable|string $message, array $context = []): void
            {
                throw new \Exception('Not used');
            }

            public function log($level, \Stringable|string $message, array $context = []): void
            {
                throw new \Exception('Not used');
            }
        };
    }

}
