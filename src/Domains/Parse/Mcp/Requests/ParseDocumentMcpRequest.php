<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Actions\ParseDocumentAction;
use RefactorCircus\Tarmac\Domains\Parse\Data\ParseDocumentData;
use RefactorCircus\Tarmac\Domains\Parse\Resources\ParseResource;
use RefactorCircus\Tarmac\Mcp\Requests\Request;

final class ParseDocumentMcpRequest extends Request
{
    private ?DocumentModel $resolvedDocument = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->document());
    }

    protected function rules(): array
    {
        return ['document' => ['required', 'string']] + ParseDocumentData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new ParseResource(app(ParseDocumentAction::class)->execute($this->document(), ParseDocumentData::fromValidated($validated))->refresh()))->toStructuredResponse();
    }

    private function document(): DocumentModel
    {
        return $this->resolvedDocument ??= $this->documentNamed($this->get('document'));
    }
}
