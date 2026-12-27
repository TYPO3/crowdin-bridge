<?php

declare(strict_types=1);

namespace App\Status\Overview;

use App\File\PathResolver;
use App\Status\StatusProcessingException;

final readonly class JsonStatusWriter
{
    public function __construct(
        private PathResolver $pathResolver,
    ) {}

    /**
     * @param array<string, mixed> $status
     */
    public function write(array $status): void
    {
        $path = $this->pathResolver->getRsyncPath() . '/status.json';
        $json = json_encode($status, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

        $context = stream_context_create([
            'stream' => [
                'error_mode' => \StreamErrorMode::Exception,
            ],
        ]);

        try {
            file_put_contents($path, $json, context: $context);
        } catch (\StreamException $e) {
            throw StatusProcessingException::fromJsonContentNotWritable($path, $e);
        }
    }
}
