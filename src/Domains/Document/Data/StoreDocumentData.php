<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for StoreDocumentAction: a file's name and its bytes, base64 encoded.
 */
final readonly class StoreDocumentData extends Data
{
    public function __construct(
        public string $name,
        public string $content,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
        ];
    }
}
