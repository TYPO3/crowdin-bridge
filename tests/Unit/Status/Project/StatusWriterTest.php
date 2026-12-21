<?php

declare(strict_types=1);

namespace App\Tests\Unit\Status\Project;

use App\Crowdin\Dto\Language;
use App\Crowdin\Dto\TranslationProgress;
use App\Crowdin\Repository\LanguageRepository;
use App\Status\Project\StatusWriter;
use App\Status\StatusProcessingException;
use App\Tests\Helper\TemporaryFileSystemObjectTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(StatusWriter::class)]
final class StatusWriterTest extends TestCase
{
    use TemporaryFileSystemObjectTrait;

    private StatusWriter $subject;

    protected function setUp(): void
    {
        $languageRepositoryStub = self::createStub(LanguageRepository::class);
        $languageRepositoryStub
            ->method('findById')
            ->willReturnMap([
                ['de', new Language('de', 'German')],
                ['es-ES', new Language('es-ES', 'Spanish')],
                ['tpi', null],
            ]);

        $this->subject = new StatusWriter($languageRepositoryStub);
    }

    public static function tearDownAfterClass(): void
    {
        self::removeTemporaryFileObjects();
    }

    #[Test]
    public function writeWritesStatusFileCorrectly(): void
    {
        $translationProgresses = [
            new TranslationProgress('de', 85, 42, 50, 40, 30),
            new TranslationProgress('tpi', 43, 28, 51, 41, 31),
            new TranslationProgress('es-ES', 44, 29, 52, 42, 32),
        ];

        $path = $this->createTemporaryFolder();

        $filePath = $path . '/status.json';
        $this->subject->write($filePath, $translationProgresses);

        self::assertFileExists($filePath);
        self::assertJsonFileEqualsJsonFile(__DIR__ . '/Expected/statuswriter.json', $filePath);
    }

    #[Test]
    public function writeThrowsExceptionIfStatusFileCannotBeWritten(): void
    {
        $this->expectException(StatusProcessingException::class);
        $this->expectExceptionCode(1763293453);

        $translationProgresses = [
            new TranslationProgress('de', 85, 42, 50, 40, 30),
            new TranslationProgress('tpi', 43, 28, 51, 41, 31),
        ];

        $path = $this->getTemporaryFileSystemObjectName();

        $filePath = $path . '/status.json';
        $this->subject->write($filePath, $translationProgresses);
    }
}
