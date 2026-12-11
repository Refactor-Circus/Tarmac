<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Services;

use RefactorCircus\Tarmac\Domains\Analysis\Agents\OutlinerAgent;
use RefactorCircus\Tarmac\Domains\Analysis\Contracts\Analyzer;
use RefactorCircus\Tarmac\Domains\Analysis\Support\AnalysisResult;
use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Models\BlockModel;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * Builds the outline of a parse: its sections, nested by level, each tied
 * to the block that is its heading.
 *
 * The outliner agent is shown the blocks a parser called titles and
 * headings, or the start of every block when the parser called none, and
 * answers with headings and levels. The nesting is built here, in the
 * order the blocks appear. A section that cites no block of the parse is
 * dropped and marks the analysis for review.
 */
final class Outliner implements Analyzer
{
    /**
     * Bytes of each block shown to the agent: a heading is short.
     */
    private const int BLOCK_BYTES = 200;

    public function __construct(
        private readonly ParseReader $reader,
    ) {}

    public function analyze(ParseModel $parse, array $input): AnalysisResult
    {
        $headings = fn (BlockModel $block): bool => in_array($block->type, [BlockType::Title, BlockType::Heading], true);
        $marked = $parse->blocks->contains($headings);

        $response = (new OutlinerAgent)->prompt(
            ($marked ? 'The blocks the document\'s parser read as titles and headings' : 'The start of every block of the document').":\n\n"
                .$this->reader->blocks($parse, self::BLOCK_BYTES, $marked ? $headings : fn (BlockModel $block): bool => ! $block->type->furniture()),
            provider: $this->reader->provider(),
            model: $this->reader->model(),
            timeout: $this->reader->timeout(),
        );

        $blocks = $parse->blocks->keyBy('reference');
        $found = [];
        $needsReview = false;

        foreach ((array) ($response['sections'] ?? []) as $section) {
            $block = is_array($section) && is_string($section['block'] ?? null) ? $blocks->get(trim($section['block'], " []\t\n")) : null;

            if (! is_array($section) || ! $block instanceof BlockModel) {
                $needsReview = true;

                continue;
            }

            $title = is_string($section['title'] ?? null) && trim($section['title']) !== '' ? trim($section['title']) : trim((string) preg_replace('/\s+/', ' ', $block->text));

            $found[$block->position] = [
                'title' => $title,
                'level' => is_numeric($section['level'] ?? null) ? min(6, max(1, (int) $section['level'])) : 1,
                'block' => $block->reference,
                'page' => $block->page,
            ];
        }

        ksort($found);

        return new AnalysisResult(
            ['sections' => $this->nest(array_values($found))[0]],
            $needsReview,
            ['input_tokens' => $response->usage->inputTokens, 'output_tokens' => $response->usage->outputTokens],
        );
    }

    /**
     * The sections from `$from` on that sit under a section of level
     * `$under`, as a tree, and where the next one that does not begins:
     * each section goes under the nearest one before it with a lower level.
     *
     * @param  list<array{title: string, level: int, block: string, page: int}>  $sections
     * @return array{0: list<array<string, mixed>>, 1: int}
     */
    private function nest(array $sections, int $from = 0, int $under = 0): array
    {
        $tree = [];
        $index = $from;

        while (isset($sections[$index]) && $sections[$index]['level'] > $under) {
            $section = $sections[$index];

            [$children, $index] = $this->nest($sections, $index + 1, $section['level']);

            $tree[] = $section + ['children' => $children];
        }

        return [$tree, $index];
    }
}
