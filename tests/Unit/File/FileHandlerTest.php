<?php

declare(strict_types=1);

namespace App\Tests\Unit\File;

use App\File\FileHandler;
use App\Tests\Helper\TemporaryFileSystemObjectTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(FileHandler::class)]
final class FileHandlerTest extends TestCase
{
    use TemporaryFileSystemObjectTrait;

    private FileHandler $subject;

    protected function setUp(): void
    {
        $this->subject = new FileHandler();
    }

    #[Test]
    public function getDirectories(): void
    {
        $path = $this->createTemporaryFolder();
        mkdir($path . '/foo');
        mkdir($path . '/bar');
        mkdir($path . '/qux/qoo', recursive: true);

        $actual = $this->subject->getDirectories($path);

        self::assertCount(3, $actual);
        self::assertSame('bar', $actual[0]);
        self::assertSame('foo', $actual[1]);
        self::assertSame('qux', $actual[2]);
    }
}
