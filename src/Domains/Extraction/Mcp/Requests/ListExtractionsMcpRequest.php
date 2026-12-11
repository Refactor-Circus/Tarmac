<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Tarmac\Domains\Extraction\Actions\ListExtractionsAction;
use RefactorCircus\Tarmac\Domains\Extraction\Data\ListExtractionsData;
use RefactorCircus\Tarmac\Domains\Extraction\Resources\ExtractionResource;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Mcp\Requests\Request;

final class ListExtractionsMcpRequest extends Request
{
    private ?ParseModel $resolvedParse = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->parse());
    }

    protected function rules(): array
    {
        return ['parse' => ['required', 'string']] + ListExtractionsData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return ExtractionResource::collection(app(ListExtractionsAction::class)->execute($this->parse(), ListExtractionsData::fromValidated($validated)))->toStructuredResponse();
    }

    private function parse(): ParseModel
    {
        return $this->resolvedParse ??= $this->parseNamed($this->get('parse'));
    }
}
