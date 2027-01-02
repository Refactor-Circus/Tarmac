<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Data\ParseDocumentData;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseRequestedActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseRequestingActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseRequestingFailedActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Domains\Parse\Services\Parsers;
use Throwable;

/**
 * Ask for a document to be parsed. Stores a pending parse; its Impex run starts once this commits, from the finished event.
 */
final class ParseDocumentAction extends Action
{
    public function __construct(
        private readonly Parsers $parsers,
    ) {}

    protected function handle(DocumentModel $document, ParseDocumentData $data = new ParseDocumentData): ParseModel
    {
        ParseRequestingActionEvent::dispatch($document, $data);

        try {
            $result = DB::transaction(fn (): ParseModel => $this->perform($document, $data));
        } catch (Throwable $exception) {
            ParseRequestingFailedActionEvent::dispatch($exception, $document, $data);

            throw $exception;
        }

        ParseRequestedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(DocumentModel $document, ParseDocumentData $data): ParseModel
    {
        $parser = $data->parser ?? $this->parsers->default();

        if (! $this->parsers->has($parser)) {
            throw ValidationException::withMessages(['parser' => "No parser [{$parser}] is configured. There is: ".implode(', ', $this->parsers->names()).'.']);
        }

        return ParseModel::query()->create([
            'document_id' => $document->id,
            'parser' => $parser,
            'status' => ParseStatus::Pending,
        ])->setRelation('document', $document);
    }
}
