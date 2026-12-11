<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Tarmac\Domains\Document\Actions\DeleteDocumentAction;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Mcp\Requests\Request;

final class DeleteDocumentMcpRequest extends Request
{
    private ?DocumentModel $resolvedDocument = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('delete', $this->document());
    }

    protected function rules(): array
    {
        return ['document' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        app(DeleteDocumentAction::class)->execute($this->document());

        return Response::structured(['deleted' => true]);
    }

    private function document(): DocumentModel
    {
        return $this->resolvedDocument ??= $this->documentNamed($this->get('document'));
    }
}
