<?php

declare(strict_types=1);

namespace App\Exception;

use App\Configuration\Project;

final class NoFinishedProjectBuildFoundException extends \RuntimeException
{
    public static function fromNoFinishedBuildFoundForProject(Project $project): self
    {
        return new self(
            sprintf(
                'No finished build found for project "%s"',
                $project->identifier
            ),
            1797084385,
        );
    }
}
