<?php

declare(strict_types=1);

use RefactorCircus\Tarmac\Domains\Extraction\Enums\ReviewReason;
use RefactorCircus\Tarmac\Domains\Extraction\Services\FieldAssembler;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;

it('shapes fields as the schema, with every field present', function (): void {
    $assembled = (new FieldAssembler)->assemble(invoiceSchema(), [
        new ExtractedField('invoice_number', '1234', ['p1-b1']),
        new ExtractedField('lines[1].sku', 'CL3351', ['p1-b3']),
        new ExtractedField('lines[0].sku', 'L9080', ['p1-b3']),
        new ExtractedField('lines[0].quantity', 2, ['p1-b3']),
    ]);

    expect($assembled['result'])->toBe([
        'invoice_number' => '1234',
        'total' => null,
        'paid' => null,
        'lines' => [
            ['sku' => 'L9080', 'quantity' => 2],
            ['sku' => 'CL3351', 'quantity' => null],
        ],
    ])->and(array_keys($assembled['placed']))->toBe(['invoice_number', 'lines[1].sku', 'lines[0].sku', 'lines[0].quantity']);
});

it('closes the gaps in a list the extractor numbered loosely', function (): void {
    $result = (new FieldAssembler)->assemble(invoiceSchema(), [
        new ExtractedField('lines[7].sku', 'B'),
        new ExtractedField('lines[2].sku', 'A'),
    ])['result'];

    expect($result['lines'])->toBe([['sku' => 'A', 'quantity' => null], ['sku' => 'B', 'quantity' => null]]);
});

it('drops what the schema does not define, and what is no path', function (string $path): void {
    $assembled = (new FieldAssembler)->assemble(invoiceSchema(), [new ExtractedField($path, 'x')]);

    expect($assembled['placed'])->toBe([])
        ->and($assembled['result']['invoice_number'])->toBeNull();
})->with(['vendor', 'lines.sku', 'lines[0]', 'invoice_number[0]', 'lines[x].sku', 'lines[0].sku; drop', '', 'lines[99999].sku']);

it('keeps the first value an extractor gives a field', function (): void {
    $assembled = (new FieldAssembler)->assemble(invoiceSchema(), [
        new ExtractedField('invoice_number', '1234'),
        new ExtractedField('invoice_number', '9999'),
    ]);

    expect($assembled['result']['invoice_number'])->toBe('1234');
});

it('turns a value into its field\'s type when that loses nothing', function (string $type, mixed $given, mixed $kept): void {
    $schema = ['type' => 'object', 'properties' => ['field' => ['type' => $type]]];

    $assembled = (new FieldAssembler)->assemble($schema, [new ExtractedField('field', $given)]);

    expect($assembled['result']['field'])->toBe($kept)
        ->and($assembled['placed']['field']['reasons'])->toBe([]);
})->with([
    ['number', '1,250.00', 1250.0],
    ['number', '$1 250.5', 1250.5],
    ['number', '€90', 90],
    ['number', 12, 12],
    ['integer', '2', 2],
    ['integer', 2.0, 2],
    ['integer', '1,000', 1000],
    ['string', 1234, '1234'],
    ['string', true, 'true'],
    ['boolean', 'Yes', true],
    ['boolean', '[ ]', false],
    ['boolean', false, false],
]);

it('leaves a value that is not of its field\'s type out, and marks it', function (string $type, mixed $given): void {
    $schema = ['type' => 'object', 'properties' => ['field' => ['type' => $type]]];

    $assembled = (new FieldAssembler)->assemble($schema, [new ExtractedField('field', $given)]);

    expect($assembled['result']['field'])->toBeNull()
        ->and($assembled['placed']['field']['reasons'])->toBe([ReviewReason::TypeMismatch]);
})->with([
    ['number', '12 units'],
    ['number', true],
    ['number', '1,25'],
    ['integer', 2.5],
    ['integer', 'two'],
    ['boolean', 'maybe'],
]);

it('holds a field to its enum', function (): void {
    $schema = ['type' => 'object', 'properties' => ['state' => ['type' => 'string', 'enum' => ['open', 'paid']]]];
    $assembler = new FieldAssembler;

    expect($assembler->assemble($schema, [new ExtractedField('state', 'paid')])['result']['state'])->toBe('paid')
        ->and($assembler->assemble($schema, [new ExtractedField('state', 'overdue')])['placed']['state']['reasons'])->toBe([ReviewReason::TypeMismatch]);
});

it('finds the required fields a document did not give, by their place', function (): void {
    $assembler = new FieldAssembler;

    $result = $assembler->assemble(invoiceSchema(), [
        new ExtractedField('invoice_number', '1234'),
        new ExtractedField('lines[0].quantity', 2),
        new ExtractedField('lines[1].sku', 'CL3351'),
    ])['result'];

    expect($assembler->missingRequired(invoiceSchema(), $result))->toBe(['total', 'lines[0].sku']);
});
