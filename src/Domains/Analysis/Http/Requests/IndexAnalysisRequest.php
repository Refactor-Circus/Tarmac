<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Tarmac\Domains\Analysis\Actions\ListAnalysesAction;
use RefactorCircus\Tarmac\Domains\Analysis\Data\ListAnalysesData;
use RefactorCircus\Tarmac\Domains\Analysis\Resources\AnalysisResource;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Http\Requests\Request;

final class IndexAnalysisRequest extends Request
{
    private ?ParseModel $resolvedParse = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->parse());
    }

    public function rules(): array
    {
        return ListAnalysesData::rules();
    }

    public function persist(): JsonResponse
    {
        return AnalysisResource::collection(app(ListAnalysesAction::class)->execute($this->parse(), ListAnalysesData::fromValidated($this->validated())))->response();
    }

    private function parse(): ParseModel
    {
        return $this->resolvedParse ??= $this->parseNamed($this->route('parse'));
    }
}
