<?php

declare(strict_types=1);

namespace App\Tests\Unit\Download;

use App\Configuration\Project;
use App\Crowdin\Entity\TranslationProjectBuild;
use App\Crowdin\Enum\TranslationProjectBuildStatus;
use App\Crowdin\Repository\TranslationRepository;
use App\Download\LastFinishedBuildEvaluator;
use App\Exception\NoFinishedProjectBuildFoundException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

#[CoversClass(LastFinishedBuildEvaluator::class)]
final class LastFinishedBuildEvaluatorTest extends TestCase
{
    private TranslationRepository&Stub $translationRepositoryStub;
    private LastFinishedBuildEvaluator $subject;

    protected function setUp(): void
    {
        $this->translationRepositoryStub = self::createStub(TranslationRepository::class);
        $this->subject = new LastFinishedBuildEvaluator($this->translationRepositoryStub);
    }

    #[Test]
    public function getReturnsTranslationProjectBuildCorrectly(): void
    {
        $project = new Project(42, 'some-project', 'some_project', []);

        $this->translationRepositoryStub
            ->method('getProjectBuilds')
            ->willReturnMap([
                [
                    $project->id,
                    [
                        new TranslationProjectBuild(101, TranslationProjectBuildStatus::Canceled, ''),
                        new TranslationProjectBuild(102, TranslationProjectBuildStatus::Finished, ''),
                        new TranslationProjectBuild(103, TranslationProjectBuildStatus::InProgress, ''),
                        new TranslationProjectBuild(104, TranslationProjectBuildStatus::Finished, ''),
                    ],
                ],
            ]);

        $actual = $this->subject->get($project);

        self::assertSame(102, $actual->id);
    }

    #[Test]
    public function getThrowsExceptionIfNoFinishedProjectBuildIsFound(): void
    {
        $this->expectException(NoFinishedProjectBuildFoundException::class);
        $this->expectExceptionCode(1797084385);

        $project = new Project(42, 'some-project', 'some_project', []);

        $this->translationRepositoryStub
            ->method('getProjectBuilds')
            ->willReturnMap([
                [
                    $project->id,
                    [
                        new TranslationProjectBuild(101, TranslationProjectBuildStatus::Canceled, ''),
                        new TranslationProjectBuild(103, TranslationProjectBuildStatus::InProgress, ''),
                    ],
                ],
            ]);

        $this->subject->get($project);
    }
}
