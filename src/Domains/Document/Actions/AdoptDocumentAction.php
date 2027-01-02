<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Actions;

use finfo;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Document\Data\AdoptDocumentData;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentAdoptedActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentAdoptingActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentAdoptingFailedActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Document\Services\DocumentStore;
use Throwable;

/**
 * Register a file that is already on one of the app's disks as a document,
 * without copying it: read once as a stream for its size, SHA-256 and type,
 * checked as an upload is, and left where it is, also when the document is
 * deleted.
 *
 * Internal: no route or tool offers it, because it reads any path on any
 * disk the app has. Only the app's own code (`Tarmac::adopt()`) may ask.
 */
final class AdoptDocumentAction extends Action
{
    public function __construct(
        private readonly DocumentStore $store,
        private readonly Repository $config,
    ) {}

    protected function handle(AdoptDocumentData $data, ?Authenticatable $user = null): DocumentModel
    {
        DocumentAdoptingActionEvent::dispatch($data);

        try {
            $result = DB::transaction(fn (): DocumentModel => $this->perform($data, $user));
        } catch (Throwable $exception) {
            DocumentAdoptingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        DocumentAdoptedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(AdoptDocumentData $data, ?Authenticatable $user = null): DocumentModel
    {
        if (! $this->store->hasDisk($data->disk)) {
            throw ValidationException::withMessages(['disk' => "[{$data->disk}] is not a disk of config/filesystems.php."]);
        }

        $file = $this->store->inspect($data->disk, $data->path);

        if ($file === null) {
            throw ValidationException::withMessages(['path' => "There is no file at [{$data->path}] on the [{$data->disk}] disk."]);
        }

        $limit = $this->config->get('tarmac.documents.max_bytes');
        $limit = is_numeric($limit) && (int) $limit > 0 ? (int) $limit : 20 * 1024 * 1024;

        if ($file['bytes'] > $limit) {
            throw ValidationException::withMessages(['path' => "The file is larger than the {$limit} bytes a document may be."]);
        }

        $mimeType = $this->mimeType($file['head'], $data->mimeType);
        $allowed = array_values(array_filter((array) $this->config->get('tarmac.documents.mimes', []), is_string(...)));

        if (! in_array($mimeType, $allowed, true)) {
            throw ValidationException::withMessages(['path' => "A [{$mimeType}] file is not a document Tarmac reads. It reads: ".implode(', ', $allowed).'.']);
        }

        $owner = $user instanceof Model ? $user : null;

        return DocumentModel::query()->create([
            'uuid' => (string) Str::uuid7(),
            'user_type' => $owner?->getMorphClass(),
            'user_id' => $owner === null ? null : (string) $owner->getKey(),
            'name' => basename(str_replace('\\', '/', $data->name)),
            'mime_type' => $mimeType,
            'disk' => $data->disk,
            'path' => $data->path,
            'bytes' => $file['bytes'],
            'sha256' => $file['sha256'],
            'adopted' => true,
        ]);
    }

    /**
     * What the file is, read from its first bytes. The type the caller
     * gives is used only when those bytes say nothing (a format `finfo`
     * does not know).
     */
    private function mimeType(string $head, ?string $given): string
    {
        $detected = (string) (new finfo(FILEINFO_MIME_TYPE))->buffer($head);

        return $detected === 'application/octet-stream' && $given !== null && $given !== '' ? $given : $detected;
    }
}
