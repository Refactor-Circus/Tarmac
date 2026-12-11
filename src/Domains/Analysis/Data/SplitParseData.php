<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for SplitParseAction: the types of document a page may be.
 */
final readonly class SplitParseData extends Data
{
    /**
     * @param  list<array{name: string, description?: string|null}>  $types
     */
    public function __construct(
        public array $types,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'types' => ['required', 'array', 'list', 'min:1', 'max:50'],
            'types.*.name' => ['required', 'string', 'max:64', 'distinct:ignore_case'],
            'types.*.description' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
