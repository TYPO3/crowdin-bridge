<?php

declare(strict_types=1);

namespace App\Download;

use App\Configuration\Project;
use App\Crowdin\Entity\TranslationProjectBuild;
use App\Crowdin\Enum\TranslationProjectBuildStatus;
use App\Crowdin\Repository\TranslationRepository;
use App\Exception\NoFinishedProjectBuildFoundException;

/**
 * Evaluates the last finished build for a project.
 */
final readonly class LastFinishedBuildEvaluator
{
    public function __construct(
        private TranslationRepository $translationRepository,
    ) {}

    /**
     * @throws NoFinishedProjectBuildFoundException
     */
    public function get(Project $project): TranslationProjectBuild
    {
        return array_find(
            $this->translationRepository->getProjectBuilds($project->id),
            static fn(TranslationProjectBuild $build): bool => $build->status === TranslationProjectBuildStatus::Finished
        ) ?? throw NoFinishedProjectBuildFoundException::fromNoFinishedBuildFoundForProject($project);
    }
}
