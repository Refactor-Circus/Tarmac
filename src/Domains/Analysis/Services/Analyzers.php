<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Services;

use Illuminate\Contracts\Container\Container;
use RefactorCircus\Tarmac\Domains\Analysis\Contracts\Analyzer;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisKind;

/**
 * The analyzer of each kind of analysis: Tarmac's own, unless one was put
 * in its place with `extend()`.
 */
final class Analyzers
{
    /**
     * @var array<string, Analyzer>
     */
    private array $extensions = [];

    public function __construct(
        private readonly Container $container,
    ) {}

    public function extend(AnalysisKind $kind, Analyzer $analyzer): void
    {
        $this->extensions[$kind->value] = $analyzer;
    }

    public function for(AnalysisKind $kind): Analyzer
    {
        return $this->extensions[$kind->value] ?? $this->container->make(match ($kind) {
            AnalysisKind::Split => Splitter::class,
            AnalysisKind::Outline => Outliner::class,
            AnalysisKind::Schema => SchemaBuilder::class,
        });
    }
}
