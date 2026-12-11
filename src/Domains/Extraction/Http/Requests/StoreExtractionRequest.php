<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Tarmac\Domains\Extraction\Actions\ExtractFieldsAction;
use RefactorCircus\Tarmac\Domains\Extraction\Data\ExtractFieldsData;
use RefactorCircus\Tarmac\Domains\Extraction\Resources\ExtractionResource;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Http\Requests\Request;

final class StoreExtractionRequest extends Request
{
    private ?ParseModel $resolvedParse = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->parse());
    }

    public function rules(): array
    {
        return ExtractFieldsData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new ExtractionResource(app(ExtractFieldsAction::class)->execute($this->parse(), ExtractFieldsData::fromValidated($this->validated()))->refresh()))->response()->setStatusCode(202);
    }

    private function parse(): ParseModel
    {
        return $this->resolvedParse ??= $this->parseNamed($this->route('parse'));
    }
}
