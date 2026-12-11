<?php

declare(strict_types=1);

use RefactorCircus\Tarmac\Domains\Extraction\Support\FieldSchema;

it('accepts the invoice schema, and lists its fields by path', function (): void {
    expect(FieldSchema::problems(invoiceSchema(), 200, 4))->toBe([])
        ->and(array_keys(FieldSchema::leaves(invoiceSchema())))->toBe(['invoice_number', 'total', 'paid', 'lines[].sku', 'lines[].quantity'])
        ->and(FieldSchema::leaves(invoiceSchema())['invoice_number'])->toBe(['type' => 'string', 'description' => 'The invoice number.', 'enum' => null, 'required' => true])
        ->and(FieldSchema::leaves(invoiceSchema())['lines[].sku']['required'])->toBeTrue()
        ->and(FieldSchema::leaves(invoiceSchema())['paid']['required'])->toBeFalse();
});

it('lists a list of plain values, and a nested object', function (): void {
    $schema = ['type' => 'object', 'properties' => [
        'tags' => ['type' => 'array', 'items' => ['type' => 'string']],
        'vendor' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string', 'enum' => ['ACME', 'Globex']]]],
    ]];

    expect(FieldSchema::problems($schema, 200, 4))->toBe([])
        ->and(FieldSchema::leaves($schema))->toHaveKeys(['tags[]', 'vendor.name'])
        ->and(FieldSchema::leaves($schema)['vendor.name']['enum'])->toBe(['ACME', 'Globex']);
});

it('says what is wrong with a schema', function (array $schema, string $problem): void {
    expect(implode(' ', FieldSchema::problems($schema, 3, 2)))->toContain($problem);
})->with([
    'not an object' => [['type' => 'string'], 'The schema must be an object'],
    'no properties' => [['type' => 'object'], 'The schema needs properties.'],
    'properties as a list' => [['type' => 'object', 'properties' => [['type' => 'string']]], 'The schema needs properties.'],
    'an unknown type' => [['type' => 'object', 'properties' => ['when' => ['type' => 'date']]], '[when] has the type [date]'],
    'no type' => [['type' => 'object', 'properties' => ['when' => ['description' => 'A date.']]], '[when] has the type [none]'],
    'a property that is no schema' => [['type' => 'object', 'properties' => ['when' => 'string']], '[when] must be a schema'],
    'a bad name' => [['type' => 'object', 'properties' => ['line items' => ['type' => 'string']]], 'The property name [line items]'],
    'a list without items' => [['type' => 'object', 'properties' => ['lines' => ['type' => 'array']]], '[lines] needs items'],
    'a list of lists' => [['type' => 'object', 'properties' => ['grid' => ['type' => 'array', 'items' => ['type' => 'array', 'items' => ['type' => 'string']]]]], '[grid] is a list of lists'],
    'a bad enum' => [['type' => 'object', 'properties' => ['state' => ['type' => 'string', 'enum' => 'open']]], '[state] has an enum that is not a list'],
    'too deep' => [['type' => 'object', 'properties' => ['a' => ['type' => 'object', 'properties' => ['b' => ['type' => 'object', 'properties' => ['c' => ['type' => 'string']]]]]]], '[a.b] nests deeper than 2 levels.'],
    'too many fields' => [['type' => 'object', 'properties' => ['a' => ['type' => 'string'], 'b' => ['type' => 'string'], 'c' => ['type' => 'string'], 'd' => ['type' => 'string']]], 'defines 4 fields; an extraction takes at most 3'],
]);
