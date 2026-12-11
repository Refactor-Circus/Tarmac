<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Http\Requests;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use RefactorCircus\Tarmac\Domains\Document\Actions\StoreDocumentAction;
use RefactorCircus\Tarmac\Domains\Document\Data\StoreDocumentData;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Tarmac\Http\Requests\Request;

final class StoreDocumentRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', DocumentModel::class);
    }

    /**
     * A multipart upload under `file` is the same input as `name` and
     * `content`: its client name, unless one was sent, and its bytes.
     */
    protected function prepareForValidation(): void
    {
        $file = $this->file('file');

        if ($file instanceof UploadedFile && $file->isValid()) {
            $this->merge([
                'name' => $this->input('name') ?? $file->getClientOriginalName(),
                'content' => base64_encode((string) $file->getContent()),
            ]);
        }
    }

    public function rules(): array
    {
        return StoreDocumentData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new DocumentResource(app(StoreDocumentAction::class)->execute(StoreDocumentData::fromValidated($this->validated()), $this->user())))->response()->setStatusCode(201);
    }
}
