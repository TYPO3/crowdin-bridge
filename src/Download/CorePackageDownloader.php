<?php

declare(strict_types=1);

namespace App\Download;

use App\Build\ProjectNotFoundException;
use App\Configuration\Language;
use App\Configuration\Project;
use App\Configuration\ProjectCollection;
use App\File\FileHandler;
use App\File\FileMover;
use App\File\PathResolver;
use App\Info\CoreInformation;
use App\Info\LanguageInformation;
use App\Utility\FileHandling;
use App\Zip\ZipFileCreator;
use Psr\Log\LoggerInterface;

/**
 * Download the translations of TYPO3 Core and store ZIP files ready for rsyncing
 * to the translation server.
 */
final readonly class CorePackageDownloader
{
    private const string PROJECT_IDENTIFIER = 'typo3-cms';

    public function __construct(
        private CoreInformation $coreInformation,
        private FileHandler $fileHandler,
        private FileMover $fileMover,
        private LanguageMismatchFileRemover $languageMismatchFileRemover,
        private LoggerInterface $logger,
        private PathResolver $pathResolver,
        private ProjectCollection $projectCollection,
        private ProjectDownloader $projectDownloader,
        private ZipFileCreator $zipFileCreator,
    ) {}

    /**
     * @param list<string> $listOfLanguages
     */
    public function download(array $listOfLanguages = []): void
    {
        $this->logger->info('Start download of TYPO3 Core translations');

        $project = $this->projectCollection->findByIdentifier(self::PROJECT_IDENTIFIER);
        if (!$project instanceof Project) {
            throw ProjectNotFoundException::fromProjectIdentifier(self::PROJECT_IDENTIFIER);
        }

        $downloadTarget = $this->projectDownloader->download($project, self::PROJECT_IDENTIFIER . '/');

        $listOfLanguages = array_unique($listOfLanguages) ?: array_map(static fn(Language $language): string => $language->id, $project->languages);
        foreach ($listOfLanguages as $language) {
            $this->processLanguage($downloadTarget, $language);
        }

        $this->fileMover->moveZipFilesFromFinalToRsyncFolder();

        $this->logger->info('End download of TYPO3 Core translations');
    }

    private function processLanguage(string $downloadTarget, string $language): void
    {
        $directory = $downloadTarget . $language . '/';
        $this->logger->info('Target directory: ' . $directory);

        $this->languageMismatchFileRemover->removeFilesFromDifferentLanguage($directory, $language);

        $typo3Language = LanguageInformation::getLanguageForTypo3($language);
        $this->processBranches($directory, $language, $typo3Language);
    }

    private function processBranches(string $directory, string $originalLanguage, string $typo3Language): void
    {
        $branches = $this->coreInformation->getAllCoreBranches();
        foreach ($branches as $branch) {
            $systemExtensionFolder = $directory . $branch . '/typo3/sysext/';
            if (!is_dir($systemExtensionFolder)) {
                continue;
            }
            $this->logger->info(sprintf('Branch "%s", working at folder "%s"', $branch, $systemExtensionFolder));

            $systemExtensionList = $this->fileHandler->getDirectories($systemExtensionFolder);
            if ($systemExtensionList === []) {
                $this->logger->error(sprintf('No system extensions found in folder "%s"', $systemExtensionFolder));
                throw new \RuntimeException(sprintf('No system extensions found in folder "%s"', $systemExtensionFolder), 1566422270);
            }

            $finalPath = $this->pathResolver->getFinalPath();
            FileHandling::mkdir_deep($finalPath);
            $zipBranchName = $this->coreInformation->getVersionForBranchName($branch);
            foreach ($systemExtensionList as $extensionKey) {
                $source = $systemExtensionFolder . $extensionKey;
                if (in_array($extensionKey, $this->coreInformation->getAllCoreExtensionKeys(), true)) {
                    $zipPath = $finalPath . sprintf('/%s-l10n-%s.v%s.zip', $extensionKey, $typo3Language, $zipBranchName);
                } else {
                    $zipPath = $finalPath . sprintf('/%s-l10n-%s.zip', $extensionKey, $typo3Language);
                }

                $this->logger->info(sprintf('ZIP file for extension "%s" in branch "%s" in language "%s" ', $extensionKey, $zipBranchName, $typo3Language), ['source' => $source]);

                $this->zipFileCreator->create($source, $zipPath, $extensionKey, $originalLanguage, $typo3Language);
            }
        }
    }
}
