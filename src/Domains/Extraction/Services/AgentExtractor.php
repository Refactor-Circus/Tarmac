<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Services;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Tarmac\Domains\Extraction\Agents\ExtractorAgent;
use RefactorCircus\Tarmac\Domains\Extraction\Contracts\Extractor;
use RefactorCircus\Tarmac\Domains\Extraction\Exceptions\ExtractionException;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedFields;
use RefactorCircus\Tarmac\Domains\Extraction\Support\FieldSchema;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * Extracts with the extractor agent, on the model of
 * `tarmac.models.extractor`: the agent is shown the schema's fields and the
 * parse's blocks, and answers with values that cite blocks.
 */
final class AgentExtractor implements Extractor
{
    public function __construct(
        private readonly Repository $config,
    ) {}

    public function extract(ParseModel $parse, array $schema, ?string $instructions = null): ExtractedFields
    {
        $response = (new ExtractorAgent)->prompt(
            $this->prompt($parse, $schema, $instructions),
            provider: $this->setting('provider'),
            model: $this->setting('model'),
            timeout: $this->timeout(),
        );

        $fields = [];

        foreach ((array) ($response['fields'] ?? []) as $field) {
            if (! is_array($field) || ! is_string($field['path'] ?? null)) {
                continue;
            }

            $value = $this->decode($field['value'] ?? null);

            if (is_array($value)) {
                continue;
            }

            $fields[] = new ExtractedField(
                $field['path'],
                $value,
                array_values(array_filter((array) ($field['blocks'] ?? []), is_string(...))),
            );
        }

        return new ExtractedFields($fields, ['input_tokens' => $response->usage->inputTokens, 'output_tokens' => $response->usage->outputTokens]);
    }

    /**
     * @param  array<array-key, mixed>  $schema
     */
    private function prompt(ParseModel $parse, array $schema, ?string $instructions): string
    {
        $fields = [];

        foreach (FieldSchema::leaves($schema) as $path => $leaf) {
            $fields[] = '- '.$path.' ('.$leaf['type'].($leaf['required'] ? ', required' : '').')'
                .($leaf['enum'] === null ? '' : ', one of '.json_encode($leaf['enum'], JSON_UNESCAPED_UNICODE))
                .($leaf['description'] === null ? '' : ': '.$leaf['description']);
        }

        $blocks = [];
        $bytes = 0;

        foreach ($parse->blocks as $block) {
            if (trim($block->text) === '') {
                continue;
            }

            $blocks[] = '['.$block->reference.'] ('.$block->type->value.', page '.$block->page.")\n".$block->text;
            $bytes += strlen($block->text);
        }

        if ($blocks === []) {
            throw ExtractionException::forEmptyParse($parse->uuid);
        }

        $limit = $this->config->get('tarmac.limits.model_bytes');
        $limit = is_numeric($limit) && (int) $limit > 0 ? (int) $limit : 400_000;

        if ($bytes > $limit) {
            throw ExtractionException::forTooLarge($parse->uuid, $bytes, $limit);
        }

        return implode("\n\n", array_filter([
            "Fields to extract:\n".implode("\n", $fields),
            $instructions === null || trim($instructions) === '' ? null : "About these fields:\n".trim($instructions),
            "The document:\n\n".implode("\n\n", $blocks),
        ]));
    }

    /**
     * The value an agent wrote as JSON; what is not JSON is taken as the
     * text it is.
     *
     * @return string|int|float|bool|array<array-key, mixed>|null
     */
    private function decode(mixed $value): string|int|float|bool|array|null
    {
        if (! is_string($value)) {
            return is_int($value) || is_float($value) || is_bool($value) ? $value : null;
        }

        $decoded = json_decode($value, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return $value;
        }

        return is_string($decoded) || is_int($decoded) || is_float($decoded) || is_bool($decoded) || is_array($decoded) ? $decoded : null;
    }

    private function setting(string $key): ?string
    {
        $value = $this->config->get('tarmac.models.extractor.'.$key);

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function timeout(): int
    {
        $timeout = $this->config->get('tarmac.models.timeout');

        return is_numeric($timeout) && (int) $timeout > 0 ? (int) $timeout : 300;
    }
}
