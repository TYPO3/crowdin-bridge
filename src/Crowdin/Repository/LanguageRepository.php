<?php

declare(strict_types=1);

namespace App\Crowdin\Repository;

use App\Crowdin\Dto\Language;
use App\File\PathResolver;

/**
 * The repository provides methods around the available Crowdin languages.
 * As languages do not change often, not the API is called directly, but
 * the languages are stored in a file and provided from that file for
 * performance reasons.
 * @see https://support.crowdin.com/developer/api/v2/#tag/Languages
 */
class LanguageRepository
{
    private const string LANGUAGES_FILE = 'languages.json';

    /**
     * @var list<Language>|null
     */
    private ?array $languages = null;

    public function __construct(
        private readonly PathResolver $pathResolver,
    ) {}

    /**
     * @throws \JsonException
     * @throws \RuntimeException
     */
    public function findById(string $id): ?Language
    {
        return $this->getAllLanguages()
            |> array_filter(?, static fn(Language $language): bool => $language->id === $id)
            |> array_first(...);
    }

    /**
     * @return list<Language>
     */
    private function getAllLanguages(): array
    {
        if (!is_array($this->languages)) {
            $path = $this->pathResolver->getAssetsPath() . '/' . self::LANGUAGES_FILE;

            $context = stream_context_create([
                'stream' => [
                    'error_mode' => \StreamErrorMode::Exception,
                ],
            ]);

            try {
                $languagesFromFile = file_get_contents($path, context: $context);

                $this->languages = \json_decode($languagesFromFile, true, flags: \JSON_THROW_ON_ERROR)
                        |> array_map(static fn(array $language): Language => new Language($language['id'], $language['name']), ?)
                        |> array_values(...);
            } catch (\StreamException $e) {
                $error = $e->getErrors()[0];
                throw new \RuntimeException(\sprintf(
                    'Error on reading the language file "%s": %s (%s)',
                    $path,
                    $error->message,
                    $error->code->name,
                ), 1763660710, $e);
            }
        }

        return $this->languages;
    }
}
