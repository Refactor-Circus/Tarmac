<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Tarmac\Domains\Analysis\Actions\ShowAnalysisAction;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use RefactorCircus\Tarmac\Domains\Analysis\Resources\AnalysisResource;
use RefactorCircus\Tarmac\Http\Requests\Request;

final class ShowAnalysisRequest extends Request
{
    private ?AnalysisModel $resolvedAnalysis = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->analysis());
    }

    public function persist(): JsonResponse
    {
        return (new AnalysisResource(app(ShowAnalysisAction::class)->execute($this->analysis())))->response();
    }

    private function analysis(): AnalysisModel
    {
        return $this->resolvedAnalysis ??= $this->analysisNamed($this->route('analysis'));
    }
}
