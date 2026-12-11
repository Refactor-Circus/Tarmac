<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Support;

/**
 * The part of JSON Schema an extraction schema may use: an object of
 * properties, each a string, number, integer or boolean (optionally one of
 * an `enum`), a nested object, or an array of either. Objects may name
 * their `required` properties; every property may carry a `description`,
 * which the extractor reads.
 */
final class FieldSchema
{
    /**
     * @var list<string>
     */
    public const array SCALARS = ['string', 'number', 'integer', 'boolean'];

    /**
     * What is wrong with a schema, each problem a sentence; empty when it
     * can be extracted with.
     *
     * @param  array<array-key, mixed>  $schema
     * @return list<string>
     */
    public static function problems(array $schema, int $maxFields, int $maxDepth): array
    {
        if (($schema['type'] ?? null) !== 'object') {
            return ['The schema must be an object: {"type": "object", "properties": {...}}.'];
        }

        $problems = [];

        self::check($schema, '', 1, $maxDepth, $problems);

        if ($problems !== []) {
            return $problems;
        }

        $fields = count(self::leaves($schema));

        return $fields > $maxFields ? ["The schema defines {$fields} fields; an extraction takes at most {$maxFields}."] : [];
    }

    /**
     * Every field of the schema by its path, a list marked `[]`:
     * `invoice_number`, `line_items[].sku`, `tags[]`.
     *
     * @param  array<array-key, mixed>  $schema
     * @return array<string, array{type: string, description: string|null, enum: list<string|int|float|bool>|null, required: bool}>
     */
    public static function leaves(array $schema): array
    {
        $leaves = [];

        self::walk($schema, '', false, $leaves);

        return $leaves;
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @param  list<string>  $problems
     */
    private static function check(array $node, string $path, int $depth, int $maxDepth, array &$problems): void
    {
        $type = $node['type'] ?? null;
        $label = $path === '' ? 'The schema' : "[{$path}]";

        if ($type === 'object') {
            $properties = $node['properties'] ?? null;

            if ($depth > $maxDepth) {
                $problems[] = "{$label} nests deeper than {$maxDepth} levels.";
            } elseif (! is_array($properties) || $properties === [] || array_is_list($properties)) {
                $problems[] = "{$label} needs properties.";
            } else {
                foreach ($properties as $name => $child) {
                    $name = (string) $name;
                    $at = $path === '' ? $name : $path.'.'.$name;

                    if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) !== 1) {
                        $problems[] = "The property name [{$name}] may hold only letters, digits and underscores, and not start with a digit.";
                    } elseif (! is_array($child)) {
                        $problems[] = "[{$at}] must be a schema: {\"type\": ...}.";
                    } else {
                        self::check($child, $at, $depth + 1, $maxDepth, $problems);
                    }
                }
            }

            return;
        }

        if ($type === 'array') {
            $items = $node['items'] ?? null;

            if (! is_array($items)) {
                $problems[] = "{$label} needs items: {\"type\": \"array\", \"items\": {...}}.";
            } elseif (($items['type'] ?? null) === 'array') {
                $problems[] = "{$label} is a list of lists, which Tarmac does not extract.";
            } else {
                self::check($items, $path.'[]', $depth, $maxDepth, $problems);
            }

            return;
        }

        if (! is_string($type) || ! in_array($type, self::SCALARS, true)) {
            $problems[] = "{$label} has the type [".(is_string($type) ? $type : 'none').']; Tarmac extracts string, number, integer, boolean, object and array.';

            return;
        }

        if (array_key_exists('enum', $node) && self::enum($node['enum']) === null) {
            $problems[] = "{$label} has an enum that is not a list of values.";
        }
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @param  array<string, array{type: string, description: string|null, enum: list<string|int|float|bool>|null, required: bool}>  $leaves
     */
    private static function walk(array $node, string $path, bool $required, array &$leaves): void
    {
        $type = $node['type'] ?? null;

        if ($type === 'object') {
            $requires = array_filter((array) ($node['required'] ?? []), is_string(...));

            foreach ((array) ($node['properties'] ?? []) as $name => $child) {
                if (is_array($child)) {
                    self::walk($child, $path === '' ? (string) $name : $path.'.'.$name, in_array((string) $name, $requires, true), $leaves);
                }
            }

            return;
        }

        if ($type === 'array') {
            if (is_array($node['items'] ?? null)) {
                self::walk($node['items'], $path.'[]', false, $leaves);
            }

            return;
        }

        if (is_string($type) && in_array($type, self::SCALARS, true)) {
            $leaves[$path] = [
                'type' => $type,
                'description' => is_string($node['description'] ?? null) && $node['description'] !== '' ? $node['description'] : null,
                'enum' => array_key_exists('enum', $node) ? self::enum($node['enum']) : null,
                'required' => $required,
            ];
        }
    }

    /**
     * @return list<string|int|float|bool>|null
     */
    private static function enum(mixed $values): ?array
    {
        if (! is_array($values) || $values === [] || ! array_is_list($values)) {
            return null;
        }

        $kept = [];

        foreach ($values as $value) {
            if (! is_string($value) && ! is_int($value) && ! is_float($value) && ! is_bool($value)) {
                return null;
            }

            $kept[] = $value;
        }

        return $kept;
    }
}
