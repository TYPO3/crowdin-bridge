<?php

declare(strict_types=1);

namespace App\Tests\Helper;

use App\Utility\FileHandling;
use Symfony\Component\Finder\Finder;

trait TemporaryFileSystemObjectTrait
{
    protected const string PROJECT_PREFIX = 'crowdinbridge';

    final protected function getTemporaryFileSystemObjectName(): string
    {
        $classNameWithoutNamespace = array_last(explode('\\', self::class));

        return \sprintf(
            '%s/%s_%s_%s',
            sys_get_temp_dir(),
            self::PROJECT_PREFIX,
            strtolower($classNameWithoutNamespace),
            bin2hex(random_bytes(12))
        );
    }

    final protected function createTemporaryFolder(int $permissions = 0777): string
    {
        $folder = $this->getTemporaryFileSystemObjectName();
        mkdir($folder, $permissions);

        return $folder;
    }

    final protected static function removeTemporaryFileObjects(): void
    {
        ini_set('error_include_args', 1);

        $finder = new Finder();
        $finder
            ->ignoreUnreadableDirs()
            ->in(sys_get_temp_dir())
            ->depth('== 0')
            ->path(self::PROJECT_PREFIX . '_');

        if (!$finder->hasResults()) {
            return;
        }

        foreach ($finder->getIterator() as $fileSystemObject) {
            if ($fileSystemObject->isFile()) {
                unlink($fileSystemObject->getRealPath());
            } elseif ($fileSystemObject->isDir()) {
                FileHandling::rmdir($fileSystemObject->getRealPath());
            }
        }
    }
}
