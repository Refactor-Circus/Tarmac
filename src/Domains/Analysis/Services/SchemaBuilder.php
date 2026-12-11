<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Services;

use RefactorCircus\Tarmac\Domains\Analysis\Agents\SchemaAgent;
use RefactorCircus\Tarmac\Domains\Analysis\Contracts\Analyzer;
use RefactorCircus\Tarmac\Domains\Analysis\Exceptions\AnalysisException;
use RefactorCircus\Tarmac\Domains\Analysis\Support\AnalysisResult;
use RefactorCircus\Tarmac\Domains\Extraction\Support\FieldSchema;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * Proposes a schema of the fields a parsed document holds, with the
 * schema agent. The answer is accepted only when it is a schema an
 * extraction takes, so what this returns can be handed to one as it is.
 */
final class SchemaBuilder implements Analyzer
{
    public function __construct(
        private readonly ParseReader $reader,
    ) {}

    public function analyze(ParseModel $parse, array $input): AnalysisResult
    {
        $instructions = is_string($input['instructions'] ?? null) ? trim($input['instructions']) : '';

        $response = (new SchemaAgent)->prompt(
            ($instructions === '' ? '' : "What the data is wanted for:\n".$instructions."\n\n")."The document:\n\n".$this->reader->blocks($parse),
            provider: $this->reader->provider(),
            model: $this->reader->model(),
            timeout: $this->reader->timeout(),
        );

        $proposed = $response['schema'] ?? null;
        $schema = is_string($proposed) ? json_decode($this->unfenced($proposed), true) : $proposed;

        if (! is_array($schema)) {
            throw AnalysisException::forUnreadableSchema();
        }

        $problems = FieldSchema::problems($schema, $this->reader->limit('schema_fields', 200), $this->reader->limit('schema_depth', 4));

        if ($problems !== []) {
            throw AnalysisException::forUnusableSchema($problems);
        }

        return new AnalysisResult(
            ['schema' => $schema],
            usage: ['input_tokens' => $response->usage->inputTokens, 'output_tokens' => $response->usage->outputTokens],
        );
    }

    /**
     * The JSON a model wrapped in a Markdown code fence.
     */
    private function unfenced(string $json): string
    {
        return trim((string) preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($json)));
    }
}
