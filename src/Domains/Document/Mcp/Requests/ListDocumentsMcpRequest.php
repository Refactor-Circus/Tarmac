<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Tarmac\Domains\Document\Actions\ListDocumentsAction;
use RefactorCircus\Tarmac\Domains\Document\Data\ListDocumentsData;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Tarmac\Mcp\Requests\Request;

final class ListDocumentsMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', DocumentModel::class);
    }

    protected function rules(): array
    {
        return ListDocumentsData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return DocumentResource::collection(app(ListDocumentsAction::class)->execute(ListDocumentsData::fromValidated($validated), $this->holds('view_any_document') ? null : $this->actor()))->toStructuredResponse();
    }
}
