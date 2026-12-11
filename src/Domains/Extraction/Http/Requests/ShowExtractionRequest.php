<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Tarmac\Domains\Extraction\Actions\ShowExtractionAction;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Extraction\Resources\ExtractionResource;
use RefactorCircus\Tarmac\Http\Requests\Request;

final class ShowExtractionRequest extends Request
{
    private ?ExtractionModel $resolvedExtraction = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->extraction());
    }

    public function persist(): JsonResponse
    {
        return (new ExtractionResource(app(ShowExtractionAction::class)->execute($this->extraction())))->response();
    }

    private function extraction(): ExtractionModel
    {
        return $this->resolvedExtraction ??= $this->extractionNamed($this->route('extraction'));
    }
}
