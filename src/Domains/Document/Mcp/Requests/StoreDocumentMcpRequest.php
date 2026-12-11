<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Tarmac\Domains\Document\Actions\StoreDocumentAction;
use RefactorCircus\Tarmac\Domains\Document\Data\StoreDocumentData;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Tarmac\Mcp\Requests\Request;

final class StoreDocumentMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', DocumentModel::class);
    }

    protected function rules(): array
    {
        return StoreDocumentData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new DocumentResource(app(StoreDocumentAction::class)->execute(StoreDocumentData::fromValidated($validated), $this->user())))->toStructuredResponse();
    }
}
