<?php

declare(strict_types=1);

namespace App\Tests\Unit\Exception;

use App\Configuration\Project;
use App\Exception\NoFinishedProjectBuildFoundException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(NoFinishedProjectBuildFoundException::class)]
final class NoFinishedProjectBuildFoundExceptionTest extends TestCase
{
    #[Test]
    public function fromNoFinishedBuildFoundForProject(): void
    {
        $project = new Project(42, 'some-project', 'some_project', []);

        $actual = NoFinishedProjectBuildFoundException::fromNoFinishedBuildFoundForProject($project);

        self::assertSame('No finished build found for project "some-project"', $actual->getMessage());
        self::assertSame(1797084385, $actual->getCode());
    }
}
