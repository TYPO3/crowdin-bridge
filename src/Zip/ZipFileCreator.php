<?php

declare(strict_types=1);

namespace App\Zip;

use App\Download\TargetLanguageModifier;
use Psr\Log\LoggerInterface;
use Symfony\Component\Finder\Finder;

final readonly class ZipFileCreator
{
    public function __construct(
        private LoggerInterface $logger,
        private TargetLanguageModifier $targetLanguageModifier,
    ) {}

    public function create(string $sourcePath, string $destinationZipFile, string $prefix, string $originalLanguage, string $typo3Language): int
    {
        $finder = new Finder();
        $finder->in($sourcePath);

        $prefix = trim($prefix, '/') . '/';

        $zip = new \ZipArchive();
        if (!$zip->open($destinationZipFile, \ZipArchive::CREATE)) {
            throw ZipException::fromOpenZipFile($destinationZipFile);
        }
        $zip->addEmptyDir($prefix);

        $fileContext = stream_context_create([
            'stream' => [
                'error_mode' => \StreamErrorMode::Exception,
            ],
        ]);

        $fileCount = 0;
        foreach ($finder as $fileObject) {
            $file = $fileObject->getRealPath();
            if ($file === false) {
                $this->logger->warning(
                    sprintf('Cannot determine real path of file "%s"', $fileObject->getPath())
                );
                continue;
            }

            if (is_dir($file)) {
                $zip->addEmptyDir($prefix . str_replace($sourcePath . '/', '', $file . '/'));
                continue;
            }

            if (is_file($file)) {
                $fileHasContent = $this->targetLanguageModifier->modify($file, $originalLanguage, $typo3Language);
                if (!$fileHasContent) {
                    unlink($file);
                    continue;
                }
                $fileCount++;

                try {
                    $zip->addFromString($prefix . str_replace($sourcePath . '/', '', $file), file_get_contents($file, context: $fileContext));
                } catch (\StreamException $e) {
                    $error = $e->getErrors()[0];
                    throw new \RuntimeException(\sprintf(
                        'Error on reading the XLIFF file "%s": %s (%s)',
                        $file,
                        $error->message,
                        $error->code->name,
                    ), 1797864494, $e);
                }
            }
        }

        $this->logger->info(sprintf('Added %d files to ZIP file "%s"', $fileCount, $destinationZipFile));

        if (!$zip->close()) {
            throw ZipException::fromCloseZipFile($destinationZipFile);
        }

        // Remove ZIP file if no files are available
        if ($fileCount === 0) {
            unlink($destinationZipFile);
        }

        return $fileCount;
    }
}
