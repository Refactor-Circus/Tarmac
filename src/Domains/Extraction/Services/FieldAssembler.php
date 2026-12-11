<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Services;

use RefactorCircus\Tarmac\Domains\Extraction\Enums\ReviewReason;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;
use RefactorCircus\Tarmac\Domains\Extraction\Support\FieldSchema;

/**
 * Puts an extractor's fields into the shape of the schema. A field the
 * schema does not define is dropped; a value that is not of its field's
 * type is turned into it when that loses nothing ("1,250.00" for a number)
 * and otherwise left null and marked. Every field of the schema is in the
 * result, null when the document gave no value.
 */
final class FieldAssembler
{
    /**
     * The longest list an extraction fills.
     */
    private const int MAX_INDEX = 9999;

    /**
     * @param  array<array-key, mixed>  $schema
     * @param  list<ExtractedField>  $fields
     * @return array{result: array<string, mixed>, placed: array<string, array{value: string|int|float|bool|null, blocks: list<string>, reasons: list<ReviewReason>}>}
     */
    public function assemble(array $schema, array $fields): array
    {
        $leaves = FieldSchema::leaves($schema);
        $placed = [];
        $tree = [];

        foreach ($fields as $field) {
            $path = trim($field->path);
            $leaf = $leaves[(string) preg_replace('/\[\d+\]/', '[]', $path)] ?? null;
            $keys = $this->keys($path);

            if ($leaf === null || $keys === null || isset($placed[$path])) {
                continue;
            }

            [$value, $fits] = $this->coerce($field->value, $leaf['type'], $leaf['enum']);

            $placed[$path] = ['value' => $value, 'blocks' => $field->blocks, 'reasons' => $fits ? [] : [ReviewReason::TypeMismatch]];

            $this->set($tree, $keys, $value);
        }

        /** @var array<string, mixed> $result */
        $result = $this->shape($schema, $tree);

        return ['result' => $result, 'placed' => $placed];
    }

    /**
     * The value at each concrete path of a required field that has none:
     * `invoice_number`, `line_items[2].sku`.
     *
     * @param  array<array-key, mixed>  $schema
     * @param  array<string, mixed>  $result
     * @return list<string>
     */
    public function missingRequired(array $schema, array $result): array
    {
        $missing = [];

        $this->findMissing($schema, $result, '', $missing);

        return $missing;
    }

    /**
     * A path as the keys to walk: `line_items[0].sku` is `line_items`, 0,
     * `sku`. Null for anything that is not a path.
     *
     * @return list<string|int>|null
     */
    private function keys(string $path): ?array
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\[\d+\])?(\.[A-Za-z_][A-Za-z0-9_]*(\[\d+\])?)*$/', $path) !== 1) {
            return null;
        }

        $keys = [];

        foreach (explode('.', $path) as $segment) {
            if (preg_match('/^([^\[]+)(?:\[(\d+)\])?$/', $segment, $parts) !== 1) {
                return null;
            }

            $keys[] = $parts[1];

            if (isset($parts[2])) {
                if ((int) $parts[2] > self::MAX_INDEX) {
                    return null;
                }

                $keys[] = (int) $parts[2];
            }
        }

        return $keys;
    }

    /**
     * @param  array<array-key, mixed>  $tree
     * @param  list<string|int>  $keys
     */
    private function set(array &$tree, array $keys, string|int|float|bool|null $value): void
    {
        $node = &$tree;

        foreach ($keys as $index => $key) {
            if ($index === count($keys) - 1) {
                $node[$key] = $value;

                return;
            }

            if (! isset($node[$key]) || ! is_array($node[$key])) {
                $node[$key] = [];
            }

            $node = &$node[$key];
        }
    }

    /**
     * The collected values in the shape of the schema: every property
     * present, lists in the order of their indices and without gaps.
     *
     * @param  array<array-key, mixed>  $node
     */
    private function shape(array $node, mixed $value): mixed
    {
        $type = $node['type'] ?? null;

        if ($type === 'object') {
            $object = [];

            foreach ((array) ($node['properties'] ?? []) as $name => $child) {
                if (is_array($child)) {
                    $object[(string) $name] = $this->shape($child, is_array($value) ? ($value[$name] ?? null) : null);
                }
            }

            return $object;
        }

        if ($type === 'array') {
            $items = is_array($node['items'] ?? null) ? $node['items'] : [];
            $value = is_array($value) ? $value : [];

            ksort($value);

            return array_map(fn (mixed $item): mixed => $this->shape($items, $item), array_values($value));
        }

        return is_array($value) ? null : $value;
    }

    /**
     * The value as its field's type, and whether it fit.
     *
     * @param  list<string|int|float|bool>|null  $enum
     * @return array{0: string|int|float|bool|null, 1: bool}
     */
    private function coerce(string|int|float|bool|null $value, string $type, ?array $enum): array
    {
        if ($value === null) {
            return [null, true];
        }

        $coerced = match ($type) {
            'string' => is_bool($value) ? ($value ? 'true' : 'false') : (string) $value,
            'number' => $this->number($value),
            'integer' => $this->integer($value),
            'boolean' => $this->boolean($value),
            default => null,
        };

        if ($coerced === null || ($enum !== null && ! in_array($coerced, $enum, true))) {
            return [null, false];
        }

        return [$coerced, true];
    }

    private function number(string|int|float|bool $value): int|float|null
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_bool($value)) {
            return null;
        }

        // "$1,250.00" and "1 250.00" are the number 1250; "12 units" is not one.
        $bare = (string) preg_replace('/^[\s$€£¥]+|[\s$€£¥]+$/u', '', $value);
        $digits = (string) preg_replace('/(?<=\d)[,\s](?=\d{3}(?!\d))/', '', $bare);

        if (! is_numeric($digits)) {
            return null;
        }

        return str_contains($digits, '.') || stripos($digits, 'e') !== false ? (float) $digits : (int) $digits;
    }

    private function integer(string|int|float|bool $value): ?int
    {
        $number = $this->number($value);

        if (is_int($number)) {
            return $number;
        }

        return is_float($number) && floor($number) === $number ? (int) $number : null;
    }

    private function boolean(string|int|float|bool $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return match (is_string($value) ? strtolower(trim($value)) : $value) {
            'true', 'yes', 'y', '[x]', 1 => true,
            'false', 'no', 'n', '[ ]', 0 => false,
            default => null,
        };
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @param  list<string>  $missing
     */
    private function findMissing(array $node, mixed $value, string $path, array &$missing): void
    {
        $type = $node['type'] ?? null;

        if ($type === 'object' && is_array($value)) {
            $requires = array_filter((array) ($node['required'] ?? []), is_string(...));

            foreach ((array) ($node['properties'] ?? []) as $name => $child) {
                $name = (string) $name;
                $at = $path === '' ? $name : $path.'.'.$name;

                if (! is_array($child)) {
                    continue;
                }

                if (in_array($child['type'] ?? null, FieldSchema::SCALARS, true)) {
                    if (in_array($name, $requires, true) && ($value[$name] ?? null) === null) {
                        $missing[] = $at;
                    }
                } else {
                    $this->findMissing($child, $value[$name] ?? null, $at, $missing);
                }
            }
        } elseif ($type === 'array' && is_array($value) && is_array($node['items'] ?? null)) {
            foreach (array_values($value) as $index => $item) {
                $this->findMissing($node['items'], $item, $path.'['.$index.']', $missing);
            }
        }
    }
}
