<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Services;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\ParserException;

/**
 * Where a document's file is in S3, read from its disk's configuration,
 * for the parsers AWS hands a bucket and a key rather than bytes.
 */
final class S3Locator
{
    public function __construct(
        private readonly Repository $config,
    ) {}

    /**
     * @return array{bucket: string, key: string, root: string}
     */
    public function locate(DocumentModel $document): array
    {
        $default = $this->config->get('filesystems.default');
        $name = $document->disk ?? (is_string($default) ? $default : '');
        $disk = $this->config->get('filesystems.disks.'.$name);

        if (! is_array($disk) || ($disk['driver'] ?? null) !== 's3' || ! is_string($disk['bucket'] ?? null) || $disk['bucket'] === '') {
            throw ParserException::forNeedsS3($name);
        }

        $root = is_string($disk['root'] ?? null) ? trim($disk['root'], '/') : '';

        return ['bucket' => $disk['bucket'], 'key' => ltrim($root.'/'.$document->path, '/'), 'root' => $root];
    }
}
