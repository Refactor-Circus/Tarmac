<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Actions\ListParsesAction;
use RefactorCircus\Tarmac\Domains\Parse\Data\ListParsesData;
use RefactorCircus\Tarmac\Domains\Parse\Resources\ParseResource;
use RefactorCircus\Tarmac\Http\Requests\Request;

final class IndexParseRequest extends Request
{
    private ?DocumentModel $resolvedDocument = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->document());
    }

    public function rules(): array
    {
        return ListParsesData::rules();
    }

    public function persist(): JsonResponse
    {
        return ParseResource::collection(app(ListParsesAction::class)->execute($this->document(), ListParsesData::fromValidated($this->validated())))->response();
    }

    private function document(): DocumentModel
    {
        return $this->resolvedDocument ??= $this->documentNamed($this->route('document'));
    }
}
