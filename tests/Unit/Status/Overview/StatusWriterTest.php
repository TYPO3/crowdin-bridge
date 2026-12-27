<?php

declare(strict_types=1);

namespace App\Tests\Unit\Status\Overview;

use App\Configuration\Language;
use App\Configuration\Project;
use App\Configuration\ProjectCollection;
use App\Console\Output\OutputInterface;
use App\Crowdin\Dto\TranslationProgress;
use App\Crowdin\Repository\TranslationStatusRepository;
use App\File\PathResolver;
use App\Status\Overview\FrontendWriter;
use App\Status\Overview\JsonStatusWriter;
use App\Status\Overview\StatusWriter;
use App\Tests\Helper\TemporaryFileSystemObjectTrait;
use Lcobucci\Clock\FrozenClock;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(StatusWriter::class)]
final class StatusWriterTest extends TestCase
{
    use TemporaryFileSystemObjectTrait;

    public static function tearDownAfterClass(): void
    {
        self::removeTemporaryFileObjects();
    }

    #[Test]
    public function writeWritesJsonCorrectly(): void
    {
        $rsyncPath = $this->createTemporaryFolder();

        $pathResolverStub = self::createStub(PathResolver::class);
        $pathResolverStub
            ->method('getRsyncPath')
            ->willReturn($rsyncPath);
        $jsonStatusWriter = new JsonStatusWriter($pathResolverStub);
        $frontendWriterStub = self::createStub(FrontendWriter::class);

        $project1 = new Project(
            1,
            'typo3-cms',
            'typo3-cms',
            [
                new Language('ro', 'Romanian'),
                new Language('de', 'German'),
                new Language('it', 'Italian'),
            ]
        );
        $project2 = new Project(
            2,
            'typo3-extension-some-project',
            'some_project',
            [
                new Language('de', 'German'),
                new Language('fr', 'French'),
            ]
        );
        $project3 = new Project(
            3,
            'typo3-extension-another-project',
            'some_project',
            [
                new Language('ro', 'Romanian'),
                new Language('it', 'Italian'),
            ]
        );
        $project4 = new Project(
            4,
            'typo3-extension-nonusable-project',
            'nonusable_project',
            [
                new Language('de', 'German'),
            ]
        );
        $project5 = new Project(
            5,
            'typo3-extension-project-without-approvals',
            'project_without_approvals',
            [
                new Language('de', 'German'),
            ]
        );
        $projectCollection = new ProjectCollection($project1, $project2, $project3, $project4, $project5);

        $translationStatusRepositoryStub = self::createStub(TranslationStatusRepository::class);
        $translationStatusRepositoryStub
            ->method('findByProjectId')
            ->willReturnMap([
                [
                    1,
                    [
                        new TranslationProgress('de', 85, 85, 30, 20, 10),
                        new TranslationProgress('it', 33, 22, 31, 21, 11),
                        new TranslationProgress('ro', 48, 41, 32, 22, 12),
                    ],
                ],
                [
                    2,
                    [
                        new TranslationProgress('de', 48, 42, 80, 70, 60),
                        new TranslationProgress('fr', 12, 3, 81, 71, 61),
                    ],
                ],
                [
                    3,
                    [
                        new TranslationProgress('it', 100, 72, 90, 80, 70),
                        new TranslationProgress('ro', 27, 27, 91, 81, 71),
                    ],
                ],
                [
                    4,
                    [
                        new TranslationProgress('de', 0, 0, 60, 50, 40),
                    ],
                ],
                [
                    5,
                    [
                        new TranslationProgress('de', 3, 0, 50, 40, 30),
                    ],
                ],
            ]);

        $outputDummy = new class () implements OutputInterface {
            public function start(int $max): void
            {
                // do nothing
            }

            public function advance(string $text): void
            {
                // do nothing
            }

            public function finish(array $errors): void
            {
                // do nothing
            }
        };

        $subject = new StatusWriter(
            new FrozenClock(new \DateTimeImmutable(
                '2026-08-07 00:00:00',
                new \DateTimeZone('UTC')
            )),
            $jsonStatusWriter,
            $frontendWriterStub,
            $projectCollection,
            $translationStatusRepositoryStub
        );
        $subject->write($outputDummy);

        self::assertJsonFileEqualsJsonFile(__DIR__ . '/Expected/statuswriter.json', $rsyncPath . '/status.json');
    }

    #[Test]
    public function writeCollectsErrorForTranslationStatusRepositoryCorrectly(): void
    {
        $jsonStatusWriter = new JsonStatusWriter(self::createStub(PathResolver::class));
        $frontendWriterDummy = self::createStub(FrontendWriter::class);

        $project1 = new Project(
            1,
            'typo3-cms',
            'typo3-cms',
            [
                new Language('ro', 'Romanian'),
                new Language('de', 'German'),
                new Language('it', 'Italian'),
            ]
        );
        $projectCollection = new ProjectCollection($project1);

        $translationStatusRepositoryStub = self::createStub(TranslationStatusRepository::class);
        $translationStatusRepositoryStub
            ->method('findByProjectId')
            ->willThrowException(new \Exception('Some foo error'));

        $outputStub = new class () implements OutputInterface {
            public array $errors = [];

            public function start(int $max): void
            {
                // do nothing
            }

            public function advance(string $text): void
            {
                // do nothing
            }

            public function finish(array $errors): void
            {
                $this->errors = $errors;
            }
        };

        $subject = new StatusWriter(
            new FrozenClock(new \DateTimeImmutable(
                '2026-08-07 00:00:00',
                new \DateTimeZone('UTC')
            )),
            $jsonStatusWriter,
            $frontendWriterDummy,
            $projectCollection,
            $translationStatusRepositoryStub,
        );
        $subject->write($outputStub);

        self::assertCount(2, $outputStub->errors);
        self::assertSame('Error while retrieving progress for project "typo3-cms": Some foo error', $outputStub->errors[0]);
        self::assertSame('An error occurred while writing the frontend: JSON with path "/status.json" cannot be written: Failed to open stream: Permission denied (OpenFailed)', $outputStub->errors[1]);
    }
}
