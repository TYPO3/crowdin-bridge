<?php

declare(strict_types=1);

namespace App\Zip;

final readonly class ZipFileExtractor
{
    public function extract(string $zipFile, string $pathTo): void
    {
        $zip = new \ZipArchive();
        $openResult = $zip->open($zipFile);
        if ($openResult !== true) {
            throw ZipException::fromOpenZipFile($zipFile);
        }

        $extractionResult = @$zip->extractTo($pathTo);
        if ($extractionResult === false) {
            throw ZipException::fromExtractingZipFile($zipFile, $pathTo);
        }
        $zip->close();
    }
}
