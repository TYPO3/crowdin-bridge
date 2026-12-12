<?php

declare(strict_types=1);

namespace App\Tests\Unit\Exception;

use App\Configuration\Project;
use App\Exception\NoTranslationsAvailableException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(NoTranslationsAvailableException::class)]
final class NoTranslationsAvailableExceptionTest extends TestCase
{
    #[Test]
    public function fromNoDownloadInformation(): void
    {
        $project = new Project(42, 'some-project', 'some_project', []);

        $actual = NoTranslationsAvailableException::fromNoDownloadInformation($project);

        self::assertSame('No download information provided by Crowdin API for project "some-project"', $actual->getMessage());
        self::assertSame(1797086008, $actual->getCode());
    }

    #[Test]
    public function fromNoTranslationsFound(): void
    {
        $project = new Project(42, 'some-project', 'some_project', []);

        $actual = NoTranslationsAvailableException::fromNoTranslationsFound($project);

        self::assertSame('No translations found for project "some-project"', $actual->getMessage());
        self::assertSame(1797086112, $actual->getCode());
    }
}
