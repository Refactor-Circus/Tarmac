<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Tarmac\Domains\Analysis\Actions\SuggestSchemaAction;
use RefactorCircus\Tarmac\Domains\Analysis\Data\SuggestSchemaData;
use RefactorCircus\Tarmac\Domains\Analysis\Resources\AnalysisResource;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Http\Requests\Request;

final class SuggestSchemaRequest extends Request
{
    private ?ParseModel $resolvedParse = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->parse());
    }

    public function rules(): array
    {
        return SuggestSchemaData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new AnalysisResource(app(SuggestSchemaAction::class)->execute($this->parse(), SuggestSchemaData::fromValidated($this->validated()))->refresh()))->response()->setStatusCode(202);
    }

    private function parse(): ParseModel
    {
        return $this->resolvedParse ??= $this->parseNamed($this->route('parse'));
    }
}
