<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for SuggestSchemaAction: what the schema is wanted for.
 */
final readonly class SuggestSchemaData extends Data
{
    public function __construct(
        public ?string $instructions = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'instructions' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
