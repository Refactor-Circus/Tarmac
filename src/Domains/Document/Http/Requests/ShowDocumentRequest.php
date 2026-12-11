<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Tarmac\Domains\Document\Actions\ShowDocumentAction;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Tarmac\Http\Requests\Request;

final class ShowDocumentRequest extends Request
{
    private ?DocumentModel $resolvedDocument = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->document());
    }

    public function persist(): JsonResponse
    {
        return (new DocumentResource(app(ShowDocumentAction::class)->execute($this->document())))->response();
    }

    private function document(): DocumentModel
    {
        return $this->resolvedDocument ??= $this->documentNamed($this->route('document'));
    }
}
