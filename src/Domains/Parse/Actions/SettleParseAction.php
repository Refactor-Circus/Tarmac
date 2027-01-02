<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseSettledActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseSettlingActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseSettlingFailedActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Models\BlockModel;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Domains\Parse\Services\MarkdownAssembler;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;
use Throwable;

/**
 * Move a parse on: to running when its parser starts, then to completed, with the blocks it read, or failed. A settled parse never changes again.
 */
final class SettleParseAction extends Action
{
    public function __construct(
        private readonly MarkdownAssembler $markdown,
    ) {}

    protected function handle(ParseModel $parse, ParseStatus $status, ?ParsedDocument $parsed = null, ?string $failure = null): ParseModel
    {
        ParseSettlingActionEvent::dispatch($parse, $status);

        try {
            $result = DB::transaction(fn (): ParseModel => $this->perform($parse, $status, $parsed, $failure));
        } catch (Throwable $exception) {
            ParseSettlingFailedActionEvent::dispatch($exception, $parse, $status);

            throw $exception;
        }

        ParseSettledActionEvent::dispatch($result);

        return $result;
    }

    private function perform(ParseModel $parse, ParseStatus $status, ?ParsedDocument $parsed, ?string $failure): ParseModel
    {
        $current = ParseModel::query()->whereKey($parse->getKey())->lockForUpdate()->firstOrFail();

        if ($current->status->settled()) {
            return $current;
        }

        $current->status = $status;
        $current->failure = $status === ParseStatus::Failed ? $failure : null;

        if ($status === ParseStatus::Completed && $parsed !== null) {
            $this->keep($current, $parsed);
        }

        if ($status->settled()) {
            $current->finished_at = Carbon::now();
        }

        $current->save();

        return $current;
    }

    /**
     * Store what the parser read: each block under the reference an
     * extraction cites it by, and the whole as Markdown.
     */
    private function keep(ParseModel $parse, ParsedDocument $parsed): void
    {
        $rows = [];
        $perPage = [];
        $now = Carbon::now();

        foreach ($parsed->blocks as $position => $block) {
            $page = max(1, $block->page);
            $perPage[$page] = ($perPage[$page] ?? 0) + 1;

            $rows[] = [
                'parse_id' => $parse->id,
                'reference' => 'p'.$page.'-b'.$perPage[$page],
                'page' => $page,
                'position' => $position + 1,
                'type' => $block->type->value,
                'level' => $block->level,
                'text' => $block->text,
                'left' => $block->box?->left,
                'top' => $block->box?->top,
                'width' => $block->box?->width,
                'height' => $block->box?->height,
                'grounding' => $block->grounding->value,
                'confidence' => $block->confidence === null ? null : round(min(1.0, max(0.0, $block->confidence)), 5),
                'created_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            BlockModel::query()->insert($chunk);
        }

        $parse->page_count = max($parsed->pages, $perPage === [] ? 0 : max(array_keys($perPage)));
        $parse->markdown = $this->markdown->assemble($parsed->blocks);
        $parse->usage = $parsed->usage === [] ? null : $parsed->usage;
    }
}
