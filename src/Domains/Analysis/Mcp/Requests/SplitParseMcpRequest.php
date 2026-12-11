<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Tarmac\Domains\Analysis\Actions\SplitParseAction;
use RefactorCircus\Tarmac\Domains\Analysis\Data\SplitParseData;
use RefactorCircus\Tarmac\Domains\Analysis\Resources\AnalysisResource;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Mcp\Requests\Request;

final class SplitParseMcpRequest extends Request
{
    private ?ParseModel $resolvedParse = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->parse());
    }

    protected function rules(): array
    {
        return ['parse' => ['required', 'string']] + SplitParseData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new AnalysisResource(app(SplitParseAction::class)->execute($this->parse(), SplitParseData::fromValidated($validated))->refresh()))->toStructuredResponse();
    }

    private function parse(): ParseModel
    {
        return $this->resolvedParse ??= $this->parseNamed($this->get('parse'));
    }
}
