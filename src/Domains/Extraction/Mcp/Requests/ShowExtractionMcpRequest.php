<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Tarmac\Domains\Extraction\Actions\ShowExtractionAction;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Extraction\Resources\ExtractionResource;
use RefactorCircus\Tarmac\Mcp\Requests\Request;

final class ShowExtractionMcpRequest extends Request
{
    private ?ExtractionModel $resolvedExtraction = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->extraction());
    }

    protected function rules(): array
    {
        return ['extraction' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new ExtractionResource(app(ShowExtractionAction::class)->execute($this->extraction())))->toStructuredResponse();
    }

    private function extraction(): ExtractionModel
    {
        return $this->resolvedExtraction ??= $this->extractionNamed($this->get('extraction'));
    }
}
