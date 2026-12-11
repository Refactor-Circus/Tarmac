<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Flows\Steps;

use RefactorCircus\Tarmac\Domains\Parse\Actions\SettleParseAction;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Domains\Parse\Services\Parsers;

/**
 * Ask a parser working in the background whether it is done, and complete
 * the parse once it is.
 */
final class PollParse
{
    public function __construct(
        private readonly Parsers $parsers,
        private readonly SettleParseAction $settle,
    ) {}

    /**
     * @return array{done: bool, handle: string|null}
     */
    public function execute(string $parse, string $handle): array
    {
        $model = ParseModel::query()->with('document')->where('uuid', $parse)->first();

        if ($model === null || $model->status->settled()) {
            return ['done' => true, 'handle' => null];
        }

        $result = $this->parsers->for($model->parser)->poll($model->document, $handle);

        if ($result === null) {
            return ['done' => false, 'handle' => $handle];
        }

        $this->settle->execute($model, ParseStatus::Completed, $result);

        return ['done' => true, 'handle' => null];
    }
}
