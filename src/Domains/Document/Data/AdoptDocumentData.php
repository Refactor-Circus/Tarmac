<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for AdoptDocumentAction: a file already on one of the app's disks,
 * the name to show for it, and the content type to fall back on when its
 * bytes do not say what it is.
 */
final readonly class AdoptDocumentData extends Data
{
    public function __construct(
        public string $disk,
        public string $path,
        public string $name,
        public ?string $mimeType = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'disk' => ['required', 'string', 'max:64'],
            'path' => ['required', 'string', 'max:1024'],
            'name' => ['required', 'string', 'max:255'],
            'mime_type' => ['nullable', 'string', 'max:128'],
        ];
    }
}
