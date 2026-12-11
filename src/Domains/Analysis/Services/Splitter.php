<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Services;

use RefactorCircus\Tarmac\Domains\Analysis\Agents\SplitterAgent;
use RefactorCircus\Tarmac\Domains\Analysis\Contracts\Analyzer;
use RefactorCircus\Tarmac\Domains\Analysis\Support\AnalysisResult;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * Classifies each page of a parse as one of the types it was given, and
 * splits the parse into the documents it holds.
 *
 * The splitter agent answers per page; the segments are built here, so
 * they always cover every page once, in order. A page the agent skipped,
 * or gave a type it was not offered, has no type and marks the analysis
 * for review.
 */
final class Splitter implements Analyzer
{
    public function __construct(
        private readonly ParseReader $reader,
    ) {}

    public function analyze(ParseModel $parse, array $input): AnalysisResult
    {
        $types = $this->types($input);

        $response = (new SplitterAgent)->prompt(
            "A page is one of these types:\n".implode("\n", array_map(
                fn (string $name, ?string $description): string => '- '.$name.($description === null ? '' : ': '.$description),
                array_keys($types),
                $types,
            ))."\n\nThe pages:\n\n".$this->reader->pages($parse),
            provider: $this->reader->provider(),
            model: $this->reader->model(),
            timeout: $this->reader->timeout(),
        );

        $answers = [];

        foreach ((array) ($response['pages'] ?? []) as $answer) {
            if (is_array($answer) && is_numeric($answer['page'] ?? null) && ! isset($answers[(int) $answer['page']])) {
                $answers[(int) $answer['page']] = $answer;
            }
        }

        $names = [];

        foreach (array_keys($types) as $name) {
            $names[mb_strtolower($name)] = $name;
        }

        $pages = [];
        $needsReview = false;

        for ($page = 1; $page <= max(1, $parse->page_count ?? 1); $page++) {
            $answer = $answers[$page] ?? [];
            $type = is_string($answer['type'] ?? null) ? ($names[mb_strtolower(trim($answer['type']))] ?? null) : null;
            $needsReview = $needsReview || $type === null;

            $pages[] = ['page' => $page, 'type' => $type, 'starts_document' => $page === 1 || ($answer['starts_document'] ?? false) === true];
        }

        return new AnalysisResult(
            ['pages' => $pages, 'segments' => $this->segments($pages)],
            $needsReview,
            ['input_tokens' => $response->usage->inputTokens, 'output_tokens' => $response->usage->outputTokens],
        );
    }

    /**
     * The runs of pages that are one document: a new one starts where a
     * page says so, and where the type changes.
     *
     * @param  list<array{page: int, type: string|null, starts_document: bool}>  $pages
     * @return list<array{type: string|null, first_page: int, last_page: int, page_count: int}>
     */
    private function segments(array $pages): array
    {
        $segments = [];

        foreach ($pages as $page) {
            $last = count($segments) - 1;

            if ($last < 0 || $page['starts_document'] || $segments[$last]['type'] !== $page['type']) {
                $segments[] = ['type' => $page['type'], 'first_page' => $page['page'], 'last_page' => $page['page'], 'page_count' => 1];
            } else {
                $segments[$last]['last_page'] = $page['page'];
                $segments[$last]['page_count']++;
            }
        }

        return $segments;
    }

    /**
     * The types by name, each with its description.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string|null>
     */
    private function types(array $input): array
    {
        $types = [];

        foreach ((array) ($input['types'] ?? []) as $type) {
            if (is_array($type) && is_string($type['name'] ?? null) && trim($type['name']) !== '') {
                $types[trim($type['name'])] = is_string($type['description'] ?? null) && $type['description'] !== '' ? $type['description'] : null;
            }
        }

        return $types;
    }
}
