<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Tarmac\Domains\Parse\Actions\ShowParseAction;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Domains\Parse\Resources\ParseResource;
use RefactorCircus\Tarmac\Mcp\Requests\Request;

final class ShowParseMcpRequest extends Request
{
    private ?ParseModel $resolvedParse = null;

    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->parse());
    }

    protected function rules(): array
    {
        return ['parse' => ['required', 'string']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new ParseResource(app(ShowParseAction::class)->execute($this->parse())))->toStructuredResponse();
    }

    private function parse(): ParseModel
    {
        return $this->resolvedParse ??= $this->parseNamed($this->get('parse'));
    }
}
