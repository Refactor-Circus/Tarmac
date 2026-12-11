<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Services;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Tarmac\Domains\Extraction\Enums\ReviewReason;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;
use RefactorCircus\Tarmac\Domains\Extraction\Support\Review;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;
use RefactorCircus\Tarmac\Domains\Parse\Models\BlockModel;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * Checks what an extractor read against the parse it read it from, without
 * asking a model: a field is trusted only as far as the document backs it.
 *
 * Each field is tied to the blocks it cites (their page and box, for
 * showing where a value came from) and marked for review when it cites
 * none, cites one that does not exist, holds a value that is not in the
 * cited text, or rests on a block read with low confidence. A required
 * field with no value is marked too. A field's confidence is that of its
 * least certain cited block, never the model's opinion of itself.
 */
final class FieldReviewer
{
    public function __construct(
        private readonly FieldAssembler $assembler,
        private readonly Repository $config,
    ) {}

    /**
     * @param  array<array-key, mixed>  $schema
     * @param  list<ExtractedField>  $fields
     */
    public function review(ParseModel $parse, array $schema, array $fields): Review
    {
        $blocks = $parse->blocks->keyBy('reference');
        $assembled = $this->assembler->assemble($schema, $fields);
        $threshold = $this->threshold();
        $entries = [];

        foreach ($assembled['placed'] as $path => $field) {
            $reasons = $field['reasons'];
            $cited = [];

            foreach (array_values(array_unique($field['blocks'])) as $reference) {
                $block = $blocks->get($reference);

                if ($block instanceof BlockModel) {
                    $cited[] = $block;
                } else {
                    $reasons[] = ReviewReason::UnknownBlock;
                }
            }

            $confidence = $this->confidence($cited);

            if ($field['value'] !== null) {
                if ($cited === []) {
                    $reasons[] = ReviewReason::NoSource;
                } elseif (! $this->found($field['value'], $cited)) {
                    $reasons[] = ReviewReason::NotFoundInSource;
                }

                if ($confidence !== null && $confidence < $threshold) {
                    $reasons[] = ReviewReason::LowConfidence;
                }
            }

            $entries[$path] = $this->entry($path, $field['value'], $cited, $confidence, $reasons);
        }

        foreach ($this->assembler->missingRequired($schema, $assembled['result']) as $path) {
            $reasons = [...array_map(ReviewReason::from(...), $entries[$path]['reasons'] ?? []), ReviewReason::MissingRequired];

            $entries[$path] = $this->entry($path, null, [], null, $reasons);
        }

        $entries = array_values($entries);

        return new Review(
            $assembled['result'],
            $entries,
            array_filter($entries, fn (array $entry): bool => $entry['needs_review']) !== [],
        );
    }

    /**
     * @param  list<BlockModel>  $cited
     * @param  list<ReviewReason>  $reasons
     * @return array{path: string, value: string|int|float|bool|null, blocks: list<array{reference: string, page: int, box: array{left: float, top: float, width: float, height: float}|null}>, grounding: string|null, confidence: float|null, needs_review: bool, reasons: list<string>}
     */
    private function entry(string $path, string|int|float|bool|null $value, array $cited, ?float $confidence, array $reasons): array
    {
        $reasons = array_values(array_unique(array_map(fn (ReviewReason $reason): string => $reason->value, $reasons)));

        return [
            'path' => $path,
            'value' => $value,
            'blocks' => array_map(fn (BlockModel $block): array => [
                'reference' => $block->reference,
                'page' => $block->page,
                'box' => $block->box()?->toArray(),
            ], $cited),
            'grounding' => $this->grounding($cited),
            'confidence' => $confidence,
            'needs_review' => $reasons !== [],
            'reasons' => $reasons,
        ];
    }

    /**
     * The confidence of the least certain cited block that has one.
     *
     * @param  list<BlockModel>  $cited
     */
    private function confidence(array $cited): ?float
    {
        $read = array_filter(array_map(fn (BlockModel $block): ?float => $block->confidence, $cited), fn (?float $confidence): bool => $confidence !== null);

        return $read === [] ? null : min($read);
    }

    /**
     * Measured only when every cited box was measured.
     *
     * @param  list<BlockModel>  $cited
     */
    private function grounding(array $cited): ?string
    {
        if ($cited === []) {
            return null;
        }

        foreach ($cited as $block) {
            if ($block->grounding === Grounding::Estimated) {
                return Grounding::Estimated->value;
            }
        }

        return Grounding::Measured->value;
    }

    /**
     * Whether the cited text holds the value: a string by its words, a
     * number by its amount however it is printed ("1,250.00" is 1250). A
     * boolean is a reading of the text, not a quote from it, so it is taken
     * as found.
     *
     * @param  list<BlockModel>  $cited
     */
    private function found(string|int|float|bool $value, array $cited): bool
    {
        if (is_bool($value)) {
            return true;
        }

        $text = implode("\n", array_map(fn (BlockModel $block): string => $block->text, $cited));

        if (is_string($value)) {
            $needle = $this->normalize($value);

            return $needle === '' || str_contains($this->normalize($text), $needle);
        }

        preg_match_all('/\d[\d,]*(?:\.\d+)?/', $text, $numbers);

        foreach ($numbers[0] as $number) {
            if (abs((float) str_replace(',', '', $number) - abs((float) $value)) < 0.0000001) {
                return true;
            }
        }

        return false;
    }

    private function normalize(string $text): string
    {
        return trim((string) preg_replace('/[\s|\\\\*_`#]+/u', ' ', mb_strtolower($text)));
    }

    private function threshold(): float
    {
        $threshold = $this->config->get('tarmac.review.min_confidence');

        return is_numeric($threshold) ? min(1.0, max(0.0, (float) $threshold)) : 0.8;
    }
}
