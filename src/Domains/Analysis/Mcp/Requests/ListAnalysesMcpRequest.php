<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Tarmac\Domains\Analysis\Actions\ListAnalysesAction;
use RefactorCircus\Tarmac\Domains\Analysis\Data\ListAnalysesData;
use RefactorCircus\Tarmac\Domains\Analysis\Resources\AnalysisResource;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Mcp\Requests\Request;

final class ListAnalysesMcpRequest extends Request
{
    private ?ParseModel $resolvedParse = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->parse());
    }

    protected function rules(): array
    {
        return ['parse' => ['required', 'string']] + ListAnalysesData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return AnalysisResource::collection(app(ListAnalysesAction::class)->execute($this->parse(), ListAnalysesData::fromValidated($validated)))->toStructuredResponse();
    }

    private function parse(): ParseModel
    {
        return $this->resolvedParse ??= $this->parseNamed($this->get('parse'));
    }
}
