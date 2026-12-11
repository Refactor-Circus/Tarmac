<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Testing;

use Closure;
use PHPUnit\Framework\Assert;
use RefactorCircus\Tarmac\Domains\Analysis\Contracts\Analyzer;
use RefactorCircus\Tarmac\Domains\Analysis\Support\AnalysisResult;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * Stands in for the analyzer of one kind in a host's tests: answers every
 * analysis of that kind with the scripted result, calling no model.
 *
 *     $splitter = Tarmac::fakeAnalyzer(AnalysisKind::Split, ['pages' => [...], 'segments' => [...]]);
 *     Tarmac::split($parse, [['name' => 'invoice']]);
 *     $splitter->assertAnalyzed();
 */
final class FakeAnalyzer implements Analyzer
{
    /**
     * @var list<array{parse: ParseModel, input: array<string, mixed>}>
     */
    private array $analyzed = [];

    /**
     * @param  array<string, mixed>|(Closure(ParseModel, array<string, mixed>): array<string, mixed>)  $result  What every analysis works out, or a callback given the parse and the input.
     */
    public function __construct(private readonly array|Closure $result = []) {}

    public function analyze(ParseModel $parse, array $input): AnalysisResult
    {
        $this->analyzed[] = ['parse' => $parse, 'input' => $input];

        return new AnalysisResult($this->result instanceof Closure ? ($this->result)($parse, $input) : $this->result);
    }

    /**
     * @param  (Closure(ParseModel, array<string, mixed>): bool)|null  $callback
     */
    public function assertAnalyzed(?Closure $callback = null): void
    {
        $matching = array_filter($this->analyzed, fn (array $analysis): bool => $callback === null || $callback($analysis['parse'], $analysis['input']));

        Assert::assertNotEmpty($matching, 'No matching analysis was run.');
    }

    public function assertNothingAnalyzed(): void
    {
        Assert::assertSame([], $this->analyzed, 'Analyses were run.');
    }
}
