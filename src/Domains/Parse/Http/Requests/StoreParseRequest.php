<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Actions\ParseDocumentAction;
use RefactorCircus\Tarmac\Domains\Parse\Data\ParseDocumentData;
use RefactorCircus\Tarmac\Domains\Parse\Resources\ParseResource;
use RefactorCircus\Tarmac\Http\Requests\Request;

final class StoreParseRequest extends Request
{
    private ?DocumentModel $resolvedDocument = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->document());
    }

    public function rules(): array
    {
        return ParseDocumentData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new ParseResource(app(ParseDocumentAction::class)->execute($this->document(), ParseDocumentData::fromValidated($this->validated()))->refresh()))->response()->setStatusCode(202);
    }

    private function document(): DocumentModel
    {
        return $this->resolvedDocument ??= $this->documentNamed($this->route('document'));
    }
}
