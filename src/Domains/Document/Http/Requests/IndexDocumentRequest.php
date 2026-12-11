<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Tarmac\Domains\Document\Actions\ListDocumentsAction;
use RefactorCircus\Tarmac\Domains\Document\Data\ListDocumentsData;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Tarmac\Http\Requests\Request;

final class IndexDocumentRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', DocumentModel::class);
    }

    public function rules(): array
    {
        return ListDocumentsData::rules();
    }

    public function persist(): JsonResponse
    {
        return DocumentResource::collection(app(ListDocumentsAction::class)->execute(ListDocumentsData::fromValidated($this->validated()), $this->holds('view_any_document') ? null : $this->actor()))->response();
    }
}
