<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Tarmac\Domains\Document\Actions\ShowDocumentAction;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Tarmac\Mcp\Requests\Request;

final class ShowDocumentMcpRequest extends Request
{
    private ?DocumentModel $resolvedDocument = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->document());
    }

    protected function rules(): array
    {
        return ['document' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new DocumentResource(app(ShowDocumentAction::class)->execute($this->document())))->toStructuredResponse();
    }

    private function document(): DocumentModel
    {
        return $this->resolvedDocument ??= $this->documentNamed($this->get('document'));
    }
}
