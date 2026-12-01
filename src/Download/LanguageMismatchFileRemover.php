<?php

declare(strict_types=1);

namespace App\Download;

use App\Info\LanguageInformation;
use Psr\Log\LoggerInterface;
use Symfony\Component\Finder\Finder;

/**
 * Checks, if an XLIFF file's language key matches the given language.
 * If not, the file is removed.
 *
 * For Core, the XLIFF files are in separate folders for each language.
 * For extensions, the XLIFF files are in one folder.
 */
final readonly class LanguageMismatchFileRemover
{
    public function __construct(
        private LoggerInterface $logger,
    ) {}

    public function removeFilesFromDifferentLanguage(string $folder, string $language): void
    {
        try {
            $finder = new Finder()
                ->files()
                ->in($folder)
                ->notName($language . '.*')
                ->notName(LanguageInformation::getLanguageForTypo3($language) . '.*');

            foreach ($finder as $file) {
                unlink($file->getRealPath());
            }
        } catch (\Throwable $t) {
            $this->logger->error($t->getMessage());
        }
    }
}
