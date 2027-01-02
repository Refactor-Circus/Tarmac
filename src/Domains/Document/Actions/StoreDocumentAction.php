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
use RefactorCircus\Tarmac\Domains\Document\Data\StoreDocumentData;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentStoredActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentStoringActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentStoringFailedActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Document\Services\DocumentStore;
use Throwable;

/**
 * Store an uploaded document: check what it is, put its file on the
 * documents disk and record it for the user who uploaded it.
 */
final class StoreDocumentAction extends Action
{
    public function __construct(
        private readonly DocumentStore $store,
        private readonly Repository $config,
    ) {}

    protected function handle(StoreDocumentData $data, ?Authenticatable $user = null): DocumentModel
    {
        DocumentStoringActionEvent::dispatch($data);

        try {
            $result = DB::transaction(fn (): DocumentModel => $this->perform($data, $user));
        } catch (Throwable $exception) {
            DocumentStoringFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        DocumentStoredActionEvent::dispatch($result);

        return $result;
    }

    private function perform(StoreDocumentData $data, ?Authenticatable $user = null): DocumentModel
    {
        $bytes = base64_decode($data->content, true);

        if ($bytes === false || $bytes === '') {
            throw ValidationException::withMessages(['content' => 'The content must be the file, base64 encoded.']);
        }

        $limit = $this->config->get('tarmac.documents.max_bytes');
        $limit = is_numeric($limit) && (int) $limit > 0 ? (int) $limit : 20 * 1024 * 1024;

        if (strlen($bytes) > $limit) {
            throw ValidationException::withMessages(['content' => "The file is larger than the {$limit} bytes a document may be."]);
        }

        // What the file is, read from its bytes: the name it was given and
        // the type its uploader claims are not evidence.
        $mimeType = (string) (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $allowed = array_values(array_filter((array) $this->config->get('tarmac.documents.mimes', []), is_string(...)));

        if (! in_array($mimeType, $allowed, true)) {
            throw ValidationException::withMessages(['content' => "A [{$mimeType}] file is not a document Tarmac reads. It reads: ".implode(', ', $allowed).'.']);
        }

        $owner = $user instanceof Model ? $user : null;
        $uuid = (string) Str::uuid7();
        $disk = $this->store->disk();
        $path = $this->store->pathFor($uuid, $mimeType);

        $this->store->put($path, $bytes, $data->name);

        try {
            return DocumentModel::query()->create([
                'uuid' => $uuid,
                'user_type' => $owner?->getMorphClass(),
                'user_id' => $owner === null ? null : (string) $owner->getKey(),
                'name' => basename(str_replace('\\', '/', $data->name)),
                'mime_type' => $mimeType,
                'disk' => $disk,
                'path' => $path,
                'bytes' => strlen($bytes),
                'sha256' => hash('sha256', $bytes),
            ]);
        } catch (Throwable $exception) {
            // No record names the file, so nothing would ever delete it.
            $this->store->forget($disk, $path);

            throw $exception;
        }
    }
}
