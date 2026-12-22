<?php

declare(strict_types=1);

namespace App\File;

use Symfony\Component\Finder\Exception\DirectoryNotFoundException;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

final readonly class FileHandler
{
    /**
     * Get the direct directories of the given path.
     * @return list<string>
     * @throws DirectoryNotFoundException
     */
    public function getDirectories(string $path): array
    {
        $finder = new Finder();
        $finder
            ->in($path)
            ->directories()
            ->depth('== 0')
            ->sortByName();

        return array_map(
            static fn(SplFileInfo $directory): string => $directory->getRelativePathname(),
            iterator_to_array($finder)
        ) |> array_values(...);
    }
}
