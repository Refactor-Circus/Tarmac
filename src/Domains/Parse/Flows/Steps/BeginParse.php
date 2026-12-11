<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Flows\Steps;

use RefactorCircus\Tarmac\Domains\Parse\Actions\SettleParseAction;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Domains\Parse\Services\Parsers;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;

/**
 * The first step of a parse: mark it running and hand its document to its
 * parser. A parser that answers at once completes the parse here; one that
 * works in the background leaves a handle to ask it with.
 */
final class BeginParse
{
    public function __construct(
        private readonly Parsers $parsers,
        private readonly SettleParseAction $settle,
    ) {}

    /**
     * @return array{done: bool, handle: string|null}
     */
    public function execute(string $parse): array
    {
        $model = ParseModel::query()->with('document')->where('uuid', $parse)->first();

        // Deleted with its document while the run was queued: nothing to do.
        if ($model === null || $model->status->settled()) {
            return ['done' => true, 'handle' => null];
        }

        /** @var ParseModel $model */
        $model = $this->settle->execute($model, ParseStatus::Running);

        $result = $this->parsers->for($model->parser)->begin($model->document);

        if ($result instanceof ParsedDocument) {
            $this->settle->execute($model, ParseStatus::Completed, $result);

            return ['done' => true, 'handle' => null];
        }

        return ['done' => false, 'handle' => $result->handle];
    }
}
