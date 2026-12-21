<?php

declare(strict_types=1);

namespace App\File;

use App\Utility\FileHandling;
use Psr\Log\LoggerInterface;
use Symfony\Component\Finder\Finder;

final readonly class FileMover
{
    public function __construct(
        private LoggerInterface $logger,
        private PathResolver $pathResolver,
    ) {}

    /**
     * Move the ready ZIP files from the final folder into the rsync folder,
     * the special path expected by the translation server is used.
     */
    public function moveZipFilesFromFinalToRsyncFolder(): void
    {
        $finder = new Finder();
        $finder
            ->in($this->pathResolver->getFinalPath())
            ->depth('== 0')
            ->name('*.zip');

        $context = stream_context_create([
            'stream' => [
                'error_mode' => \StreamErrorMode::Exception,
            ],
        ]);

        foreach ($finder as $zipFile) {
            $basename = $zipFile->getBasename();
            [$extensionKey] = explode('-', $basename, 2);

            $rsyncExtensionPath = $this->pathResolver->getRsyncExtensionPath($extensionKey);
            FileHandling::mkdir_deep($rsyncExtensionPath);

            try {
                rename($zipFile->getRealPath(), $rsyncExtensionPath . '/' . $basename, $context);
            } catch (\StreamException $e) {
                $error = $e->getErrors()[0];
                $this->logger->warning(
                    sprintf(
                        'File "%s" cannot be moved to rsync folder "%s": %s (%s)',
                        $zipFile->getRealPath(),
                        $rsyncExtensionPath,
                        $error->message,
                        $error->code->name,
                    )
                );
            }
        }
    }
}
