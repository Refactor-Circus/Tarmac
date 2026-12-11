<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Tarmac\Domains\Analysis\Actions\SplitParseAction;
use RefactorCircus\Tarmac\Domains\Analysis\Data\SplitParseData;
use RefactorCircus\Tarmac\Domains\Analysis\Resources\AnalysisResource;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Http\Requests\Request;

final class SplitParseRequest extends Request
{
    private ?ParseModel $resolvedParse = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->parse());
    }

    public function rules(): array
    {
        return SplitParseData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new AnalysisResource(app(SplitParseAction::class)->execute($this->parse(), SplitParseData::fromValidated($this->validated()))->refresh()))->response()->setStatusCode(202);
    }

    private function parse(): ParseModel
    {
        return $this->resolvedParse ??= $this->parseNamed($this->route('parse'));
    }
}
