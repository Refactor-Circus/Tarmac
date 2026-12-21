<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentDeletedActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentDeletingActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;
use RefactorCircus\Tarmac\Domains\Parse\Models\BlockModel;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Facades\Tarmac;

beforeEach(function (): void {
    Tarmac::fakeParser(['Invoice 1234']);
    Tarmac::fakeExtractor([new ExtractedField('invoice_number', '1234', ['p1-b1'])]);
});

it('deletes a document given as the model or its uuid, with everything read from it', function (string $given): void {
    $document = document();
    $kept = document();
    Tarmac::process($document, invoiceSchema());
    Tarmac::process($kept, invoiceSchema());

    expect(Tarmac::delete($given === 'model' ? $document : $document->uuid))->toBeTrue()
        ->and(DocumentModel::query()->pluck('uuid')->all())->toBe([$kept->uuid])
        ->and(ParseModel::query()->count())->toBe(1)
        ->and(BlockModel::query()->count())->toBe(1)
        ->and(ExtractionModel::query()->count())->toBe(1)
        ->and(Storage::disk('documents')->exists($document->path))->toBeFalse()
        ->and(Storage::disk('documents')->exists($kept->path))->toBeTrue();
})->with(['model', 'uuid']);

it('answers false for a uuid no document has, and changes nothing', function (): void {
    $document = document();
    Event::fake([DocumentDeletingActionEvent::class, DocumentDeletedActionEvent::class]);

    expect(Tarmac::delete('00000000-0000-0000-0000-000000000000'))->toBeFalse()
        ->and(Tarmac::delete($document->uuid))->toBeTrue()
        ->and(Tarmac::delete($document->uuid))->toBeFalse()
        ->and(DocumentModel::query()->count())->toBe(0);

    Event::assertDispatchedTimes(DocumentDeletedActionEvent::class, 1);
});

it('leaves an adopted document\'s file on its disk', function (): void {
    config()->set('filesystems.disks.library', ['driver' => 'local', 'root' => storage_path('library')]);
    Storage::fake('library');
    Storage::disk('library')->put('catalogs/locks.pdf', pdf());
    $adopted = Tarmac::adopt('library', 'catalogs/locks.pdf', 'locks.pdf');
    Tarmac::parse($adopted);

    expect(Tarmac::delete($adopted))->toBeTrue()
        ->and(DocumentModel::query()->count())->toBe(0)
        ->and(ParseModel::query()->count())->toBe(0)
        ->and(Storage::disk('library')->allFiles())->toBe(['catalogs/locks.pdf']);
});

it('announces the deletion before and after it', function (): void {
    $document = document();
    Event::fake([DocumentDeletingActionEvent::class, DocumentDeletedActionEvent::class]);

    Tarmac::delete($document);

    Event::assertDispatched(DocumentDeletingActionEvent::class, fn (DocumentDeletingActionEvent $event): bool => $event->document->is($document));
    Event::assertDispatched(DocumentDeletedActionEvent::class, fn (DocumentDeletedActionEvent $event): bool => $event->document->is($document));
});
