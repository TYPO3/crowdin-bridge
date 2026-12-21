<?php

declare(strict_types=1);

namespace App\Tests\Unit\Status\Overview;

use App\File\PathResolver;
use App\Status\Overview\JsonStatusWriter;
use App\Status\StatusProcessingException;
use App\Tests\Helper\TemporaryFileSystemObjectTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(JsonStatusWriter::class)]
final class JsonStatusWriterTest extends TestCase
{
    use TemporaryFileSystemObjectTrait;

    public static function tearDownAfterClass(): void
    {
        self::removeTemporaryFileObjects();
    }

    #[Test]
    public function writeWritesPassedStatusCorrectly(): void
    {
        $path = $this->createTemporaryFolder();

        $pathResolverStub = self::createStub(PathResolver::class);
        $pathResolverStub
            ->method('getRsyncPath')
            ->willReturn($path);

        $subject = new JsonStatusWriter($pathResolverStub);
        $subject->write(['test' => 'ok']);

        self::assertFileExists($path . '/status.json');
        self::assertJsonStringEqualsJsonString('{"test": "ok"}', file_get_contents($path . '/status.json'));
    }

    #[Test]
    public function writeThrowsExceptionIfStatusFileCannotBeWritten(): void
    {
        $this->expectException(StatusProcessingException::class);
        $this->expectExceptionCode(1763293453);

        $path = $this->getTemporaryFileSystemObjectName();

        $pathResolverStub = self::createStub(PathResolver::class);
        $pathResolverStub
            ->method('getRsyncPath')
            ->willReturn($path);

        $subject = new JsonStatusWriter($pathResolverStub);
        $subject->write(['test' => 'exception']);
    }
}
