<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Actions\ListParsesAction;
use RefactorCircus\Tarmac\Domains\Parse\Data\ListParsesData;
use RefactorCircus\Tarmac\Domains\Parse\Resources\ParseResource;
use RefactorCircus\Tarmac\Mcp\Requests\Request;

final class ListParsesMcpRequest extends Request
{
    private ?DocumentModel $resolvedDocument = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->document());
    }

    protected function rules(): array
    {
        return ['document' => ['required', 'string']] + ListParsesData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return ParseResource::collection(app(ListParsesAction::class)->execute($this->document(), ListParsesData::fromValidated($validated)))->toStructuredResponse();
    }

    private function document(): DocumentModel
    {
        return $this->resolvedDocument ??= $this->documentNamed($this->get('document'));
    }
}
