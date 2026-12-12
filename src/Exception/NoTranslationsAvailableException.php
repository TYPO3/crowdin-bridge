<?php

declare(strict_types=1);

namespace App\Exception;

use App\Configuration\Project;

final class NoTranslationsAvailableException extends \DomainException
{
    public static function fromNoDownloadInformation(Project $project): self
    {
        return new self(
            sprintf(
                'No download information provided by Crowdin API for project "%s"',
                $project->identifier
            ),
            1797086008,
        );
    }

    public static function fromNoTranslationsFound(Project $project): self
    {
        return new self(
            sprintf(
                'No translations found for project "%s"',
                $project->identifier
            ),
            1797086112,
        );
    }
}
