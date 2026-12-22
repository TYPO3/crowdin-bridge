<?php

declare(strict_types=1);

namespace App\Download;

use App\Configuration\Project;
use App\Crowdin\Dto\DownloadFile;
use App\Crowdin\Repository\TranslationRepository;
use App\Exception\NoTranslationsAvailableException;
use App\File\PathResolver;
use App\Utility\FileHandling;
use App\Zip\ZipFileExtractor;
use Psr\Log\LoggerInterface;

/**
 * Download the translations of any project from Crowdin.
 * The downloaded ZIP file from Crowdin is stored in the folder "export/export/".
 * It is then extracted into "export/downloads/<projectname>/ folder. The downloads
 * path is then returned by the download() method.
 */
final readonly class ProjectDownloader
{
    public function __construct(
        private LastFinishedBuildEvaluator $lastFinishedBuildEvaluator,
        private LoggerInterface $logger,
        private PathResolver $pathResolver,
        private RemoteFileDownloader $remoteFileDownloader,
        private TranslationRepository $translationRepository,
        private ZipFileExtractor $zipFileExtractor,
    ) {}

    public function download(Project $project, string $pathSuffix): string
    {
        $downloadTarget = $this->pathResolver->getDownloadsPath() . '/' . $pathSuffix;
        $zipFile = $this->downloadFromCrowdin($project);
        FileHandling::rmdir($downloadTarget, true);
        FileHandling::mkdir_deep($downloadTarget);
        $this->zipFileExtractor->extract($zipFile, $downloadTarget);

        return $downloadTarget;
    }

    private function downloadFromCrowdin(Project $project): string
    {
        $path = $this->pathResolver->getExportPath();
        FileHandling::mkdir_deep($path);

        $finalName = $path . '/' . $project->identifier . '.zip';
        if (!is_file($finalName)) {
            // File is not downloaded, yet. This is especially helpful when developing.
            $buildId = $this->lastFinishedBuildEvaluator->get($project)->id;
            $downloadFile = $this->translationRepository->downloadProjectBuild($project->id, $buildId);

            if (!$downloadFile instanceof DownloadFile) {
                throw NoTranslationsAvailableException::fromNoDownloadInformation($project);
            }

            $this->remoteFileDownloader->download($downloadFile->url, $finalName);

            $this->logger->info(sprintf('Downloaded translations from project "%s" into path "%s"', $project->identifier, $finalName));
        } else {
            $this->logger->info(sprintf('Translations from project "%s" already available under path "%s"', $project->identifier, $finalName));
        }

        return $finalName;
    }
}
