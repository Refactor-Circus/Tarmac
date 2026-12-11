<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Tarmac\Domains\Extraction\Actions\ExtractFieldsAction;
use RefactorCircus\Tarmac\Domains\Extraction\Data\ExtractFieldsData;
use RefactorCircus\Tarmac\Domains\Extraction\Resources\ExtractionResource;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Mcp\Requests\Request;

final class ExtractFieldsMcpRequest extends Request
{
    private ?ParseModel $resolvedParse = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->parse());
    }

    protected function rules(): array
    {
        return ['parse' => ['required', 'string']] + ExtractFieldsData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new ExtractionResource(app(ExtractFieldsAction::class)->execute($this->parse(), ExtractFieldsData::fromValidated($validated))->refresh()))->toStructuredResponse();
    }

    private function parse(): ParseModel
    {
        return $this->resolvedParse ??= $this->parseNamed($this->get('parse'));
    }
}
