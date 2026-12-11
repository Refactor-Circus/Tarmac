<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for ExtractFieldsAction: the fields to find, as a JSON Schema, and
 * anything the extractor should know about them.
 */
final readonly class ExtractFieldsData extends Data
{
    /**
     * @param  array<array-key, mixed>  $schema
     * @param  int|null  $firstPage  Read only from this page on: one document of a split file.
     * @param  int|null  $lastPage  Read only up to this page.
     */
    public function __construct(
        public array $schema,
        public ?string $instructions = null,
        public ?int $firstPage = null,
        public ?int $lastPage = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'schema' => ['required', 'array'],
            'instructions' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'first_page' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'last_page' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }
}
