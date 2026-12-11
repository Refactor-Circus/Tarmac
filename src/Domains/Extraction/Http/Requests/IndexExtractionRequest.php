<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Tarmac\Domains\Extraction\Actions\ListExtractionsAction;
use RefactorCircus\Tarmac\Domains\Extraction\Data\ListExtractionsData;
use RefactorCircus\Tarmac\Domains\Extraction\Resources\ExtractionResource;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Http\Requests\Request;

final class IndexExtractionRequest extends Request
{
    private ?ParseModel $resolvedParse = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->parse());
    }

    public function rules(): array
    {
        return ListExtractionsData::rules();
    }

    public function persist(): JsonResponse
    {
        return ExtractionResource::collection(app(ListExtractionsAction::class)->execute($this->parse(), ListExtractionsData::fromValidated($this->validated())))->response();
    }

    private function parse(): ParseModel
    {
        return $this->resolvedParse ??= $this->parseNamed($this->route('parse'));
    }
}
