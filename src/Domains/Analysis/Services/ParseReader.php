<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Services;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Tarmac\Domains\Analysis\Exceptions\AnalysisException;
use RefactorCircus\Tarmac\Domains\Parse\Models\BlockModel;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * A parse as the text an analyzer shows its model, each block under its
 * reference, held to `tarmac.limits.model_bytes`; and the settings every
 * analyzer's model call shares.
 */
final class ParseReader
{
    public function __construct(
        private readonly Repository $config,
    ) {}

    /**
     * The blocks as `[p1-b3] (text, page 1)` and their text, each cut to
     * `$perBlock` bytes when one is given.
     *
     * @param  (callable(BlockModel): bool)|null  $only
     */
    public function blocks(ParseModel $parse, ?int $perBlock = null, ?callable $only = null): string
    {
        $lines = [];

        foreach ($parse->blocks as $block) {
            $text = trim($block->text);

            if ($text === '' || ($only !== null && ! $only($block))) {
                continue;
            }

            $lines[] = '['.$block->reference.'] ('.$block->type->value.', page '.$block->page.")\n".($perBlock === null ? $text : mb_strcut($text, 0, $perBlock));
        }

        return $this->fits($parse, implode("\n\n", $lines));
    }

    /**
     * The start of each page, as `Page 3:` and its text, cut to
     * `tarmac.limits.page_bytes`.
     */
    public function pages(ParseModel $parse): string
    {
        $pages = [];

        foreach ($parse->blocks as $block) {
            if (trim($block->text) !== '') {
                $pages[$block->page][] = trim($block->text);
            }
        }

        $limit = $this->limit('page_bytes', 1500);
        $lines = [];

        for ($page = 1; $page <= max($parse->page_count ?? 0, $pages === [] ? 0 : max(array_keys($pages))); $page++) {
            $lines[] = 'Page '.$page.":\n".(isset($pages[$page]) ? mb_strcut(implode("\n", $pages[$page]), 0, $limit) : '(blank)');
        }

        return $this->fits($parse, implode("\n\n", $lines));
    }

    public function provider(): ?string
    {
        return $this->setting('provider');
    }

    public function model(): ?string
    {
        return $this->setting('model');
    }

    public function timeout(): int
    {
        $timeout = $this->config->get('tarmac.models.timeout');

        return is_numeric($timeout) && (int) $timeout > 0 ? (int) $timeout : 300;
    }

    public function limit(string $key, int $default): int
    {
        $value = $this->config->get('tarmac.limits.'.$key);

        return is_numeric($value) && (int) $value > 0 ? (int) $value : $default;
    }

    private function fits(ParseModel $parse, string $text): string
    {
        if ($text === '') {
            throw AnalysisException::forEmptyParse($parse->uuid);
        }

        $limit = $this->limit('model_bytes', 400_000);

        if (strlen($text) > $limit) {
            throw AnalysisException::forTooLarge($parse->uuid, strlen($text), $limit);
        }

        return $text;
    }

    private function setting(string $key): ?string
    {
        $value = $this->config->get('tarmac.models.analyzer.'.$key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
