<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for ParseDocumentAction: which parser reads the document.
 */
final readonly class ParseDocumentData extends Data
{
    /**
     * @param  string|null  $parser  A key of `tarmac.parsers`; null uses `tarmac.parser`.
     */
    public function __construct(
        public ?string $parser = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'parser' => ['sometimes', 'nullable', 'string', 'max:64'],
        ];
    }
}
