<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Tarmac\Domains\Analysis\Actions\ShowAnalysisAction;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use RefactorCircus\Tarmac\Domains\Analysis\Resources\AnalysisResource;
use RefactorCircus\Tarmac\Mcp\Requests\Request;

final class ShowAnalysisMcpRequest extends Request
{
    private ?AnalysisModel $resolvedAnalysis = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->analysis());
    }

    protected function rules(): array
    {
        return ['analysis' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new AnalysisResource(app(ShowAnalysisAction::class)->execute($this->analysis())))->toStructuredResponse();
    }

    private function analysis(): AnalysisModel
    {
        return $this->resolvedAnalysis ??= $this->analysisNamed($this->get('analysis'));
    }
}
