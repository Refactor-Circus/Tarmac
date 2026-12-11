<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Tarmac\Domains\Parse\Actions\ShowParseAction;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Domains\Parse\Resources\ParseResource;
use RefactorCircus\Tarmac\Http\Requests\Request;

final class ShowParseRequest extends Request
{
    private ?ParseModel $resolvedParse = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->parse());
    }

    public function persist(): JsonResponse
    {
        return (new ParseResource(app(ShowParseAction::class)->execute($this->parse())))->response();
    }

    private function parse(): ParseModel
    {
        return $this->resolvedParse ??= $this->parseNamed($this->route('parse'));
    }
}
