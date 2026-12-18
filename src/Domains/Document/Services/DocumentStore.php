<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Services;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Contracts\Filesystem\Filesystem;
use RefactorCircus\Tarmac\Domains\Document\Exceptions\DocumentFileException;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;

/**
 * The disk documents are kept on (`tarmac.documents`): the only code that
 * writes, reads or deletes a document's file, or reads a file a document
 * is adopted from.
 */
final class DocumentStore
{
    /**
     * The file extension kept for each content type.
     *
     * @var array<string, string>
     */
    private const array EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/tiff' => 'tiff',
        'image/gif' => 'gif',
    ];

    public function __construct(
        private readonly Factory $disks,
        private readonly Repository $config,
    ) {}

    /**
     * The disk new documents go to; null is the application's default.
     */
    public function disk(): ?string
    {
        $disk = $this->config->get('tarmac.documents.disk');

        return is_string($disk) && $disk !== '' ? $disk : null;
    }

    /**
     * Where a new document's file goes: its own folder, named by the
     * document, never by what the uploader called the file.
     */
    public function pathFor(string $uuid, string $mimeType): string
    {
        $folder = $this->config->get('tarmac.documents.path');
        $folder = is_string($folder) ? trim($folder, '/') : 'tarmac/documents';

        return ltrim($folder.'/'.$uuid.'/document.'.(self::EXTENSIONS[$mimeType] ?? 'bin'), '/');
    }

    public function put(string $path, string $bytes, string $name): void
    {
        if (! $this->filesystem($this->disk())->put($path, $bytes)) {
            throw DocumentFileException::forUnwritten($name);
        }
    }

    /**
     * The bytes of a document's file.
     */
    public function contents(DocumentModel $document): string
    {
        $bytes = $this->filesystem($document->disk)->get($document->path);

        if ($bytes === null) {
            throw DocumentFileException::forMissing($document);
        }

        return $bytes;
    }

    /**
     * A stream of a document's file, for handing a large file on without
     * holding it in memory. The caller closes it.
     *
     * @return resource
     */
    public function stream(DocumentModel $document): mixed
    {
        $stream = $this->filesystem($document->disk)->readStream($document->path);

        return is_resource($stream) ? $stream : throw DocumentFileException::forMissing($document);
    }

    /**
     * Whether the app has a disk of that name in config/filesystems.php.
     */
    public function hasDisk(string $disk): bool
    {
        return is_array($this->config->get('filesystems.disks.'.$disk));
    }

    /**
     * A file on a disk, read once as a stream: its size, its SHA-256 and its
     * first bytes (to tell what it is). Null when there is no such file.
     *
     * @return array{bytes: int, sha256: string, head: string}|null
     */
    public function inspect(string $disk, string $path): ?array
    {
        $filesystem = $this->filesystem($disk);

        if (! $filesystem->exists($path)) {
            return null;
        }

        $stream = $filesystem->readStream($path);

        if (! is_resource($stream)) {
            return null;
        }

        $hash = hash_init('sha256');
        $bytes = 0;
        $head = '';

        try {
            while (! feof($stream)) {
                $chunk = fread($stream, 1024 * 1024);

                if ($chunk === false) {
                    break;
                }

                if (strlen($head) < 4096) {
                    $head .= substr($chunk, 0, 4096 - strlen($head));
                }

                hash_update($hash, $chunk);
                $bytes += strlen($chunk);
            }
        } finally {
            fclose($stream);
        }

        return ['bytes' => $bytes, 'sha256' => hash_final($hash), 'head' => $head];
    }

    public function delete(DocumentModel $document): void
    {
        $this->forget($document->disk, $document->path);
    }

    /**
     * Remove a file, and its folder once that is empty.
     */
    public function forget(?string $disk, string $path): void
    {
        $filesystem = $this->filesystem($disk);
        $filesystem->delete($path);

        $folder = dirname($path);

        if ($folder !== '.' && $filesystem->files($folder) === [] && $filesystem->directories($folder) === []) {
            $filesystem->deleteDirectory($folder);
        }
    }

    private function filesystem(?string $disk): Filesystem
    {
        return $this->disks->disk($disk);
    }
}
