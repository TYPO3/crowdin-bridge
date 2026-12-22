<?php

declare(strict_types=1);

namespace App\Tests\Unit\Download;

use App\Download\LanguageMismatchFileRemover;
use App\Tests\Helper\TemporaryFileSystemObjectTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(LanguageMismatchFileRemover::class)]
final class LanguageMismatchFileRemoverTest extends TestCase
{
    use TemporaryFileSystemObjectTrait;

    private LoggerInterface $loggerStub;
    private LanguageMismatchFileRemover $subject;

    protected function setUp(): void
    {
        $this->loggerStub = $this->getLoggerStub();
        $this->subject = new LanguageMismatchFileRemover($this->loggerStub);
    }

    public static function tearDownAfterClass(): void
    {
        self::removeTemporaryFileObjects();
    }

    #[Test]
    public function removeFilesFromDifferentLanguageDoesNothingIfFolderDoesNotExist(): void
    {
        $folder = __DIR__ . '/non-existing';

        $this->subject->removeFilesFromDifferentLanguage($folder, 'sv-SE');

        self::assertCount(1, $this->loggerStub->errors);
        self::assertSame('The "' . $folder . '" directory does not exist.', $this->loggerStub->errors[0]);
    }

    #[Test]
    #[TestWith(['de'])]
    #[TestWith(['es-ES'])]
    public function removeFilesFromDifferentLanguageLeavesFilesUntouched(string $language): void
    {
        $folder = $this->createTemporaryFolder();
        copy(__DIR__ . '/Fixtures/LanguageMismatchFileRemover/' . $language . '.locallang.xlf', $folder . '/' . $language . '.locallang.xlf');

        $this->subject->removeFilesFromDifferentLanguage($folder, $language);

        self::assertCount(0, $this->loggerStub->errors);
        self::assertFileExists($folder . '/' . $language . '.locallang.xlf');
    }

    private function getLoggerStub(): LoggerInterface
    {
        return new class () implements LoggerInterface {
            /**
             * @var list<string>
             */
            public private(set) array $errors = [];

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
                $this->errors[] = (string)$message;
            }

            public function warning(\Stringable|string $message, array $context = []): void
            {
                throw new \Exception('Not used');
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
