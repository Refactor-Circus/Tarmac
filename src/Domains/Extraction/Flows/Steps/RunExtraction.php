<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Flows\Steps;

use RefactorCircus\Tarmac\Domains\Extraction\Actions\SettleExtractionAction;
use RefactorCircus\Tarmac\Domains\Extraction\Contracts\Extractor;
use RefactorCircus\Tarmac\Domains\Extraction\Enums\ExtractionStatus;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Extraction\Services\FieldReviewer;
use RefactorCircus\Tarmac\Domains\Parse\Models\BlockModel;

/**
 * The one step of an extraction: mark it running, have the extractor read
 * the fields from the parse, check them against the blocks they cite, and
 * store the result.
 */
final class RunExtraction
{
    public function __construct(
        private readonly Extractor $extractor,
        private readonly FieldReviewer $reviewer,
        private readonly SettleExtractionAction $settle,
    ) {}

    public function execute(string $extraction): bool
    {
        $model = ExtractionModel::query()->with('parse.blocks')->where('uuid', $extraction)->first();

        // Deleted with its document while the run was queued: nothing to do.
        if ($model === null || $model->status->settled()) {
            return false;
        }

        /** @var ExtractionModel $model */
        $model = $this->settle->execute($model, ExtractionStatus::Running);

        // An extraction of some pages sees only their blocks: the extractor
        // is shown no others, and a value citing one elsewhere cites nothing.
        $parse = $model->parse;
        $parse->setRelation('blocks', $parse->blocks->filter(
            fn (BlockModel $block): bool => $block->page >= ($model->first_page ?? 1) && ($model->last_page === null || $block->page <= $model->last_page),
        )->values());

        $extracted = $this->extractor->extract($parse, $model->schema, $model->instructions);

        $this->settle->execute(
            $model,
            ExtractionStatus::Completed,
            $this->reviewer->review($parse, $model->schema, $extracted->fields),
            usage: $extracted->usage,
        );

        return true;
    }
}
