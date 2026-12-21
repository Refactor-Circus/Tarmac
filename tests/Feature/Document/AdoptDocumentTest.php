<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Tarmac\Domains\Document\Actions\AdoptDocumentAction;
use RefactorCircus\Tarmac\Domains\Document\Actions\DeleteDocumentAction;
use RefactorCircus\Tarmac\Domains\Document\Data\AdoptDocumentData;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentAdoptedActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentAdoptingActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Facades\Tarmac;

beforeEach(function (): void {
    config()->set('filesystems.disks.library', ['driver' => 'local', 'root' => storage_path('library')]);
    Storage::fake('library');
});

it('registers a file already on a disk without copying it', function (): void {
    Storage::disk('library')->put('catalogs/locks.pdf', pdf('Lock catalog'));
    $user = user();

    $document = Tarmac::adopt('library', 'catalogs/locks.pdf', 'Locks 2027.pdf', user: $user);

    expect($document->disk)->toBe('library')
        ->and($document->path)->toBe('catalogs/locks.pdf')
        ->and($document->name)->toBe('Locks 2027.pdf')
        ->and($document->mime_type)->toBe('application/pdf')
        ->and($document->bytes)->toBe(strlen(pdf('Lock catalog')))
        ->and($document->sha256)->toBe(hash('sha256', pdf('Lock catalog')))
        ->and($document->adopted)->toBeTrue()
        ->and($document->ownedBy($user))->toBeTrue()
        ->and(Storage::disk('documents')->allFiles())->toBe([])
        ->and(Storage::disk('library')->allFiles())->toBe(['catalogs/locks.pdf']);
});

it('announces the adoption before and after it', function (): void {
    Storage::disk('library')->put('a.png', png());
    Event::fake([DocumentAdoptingActionEvent::class, DocumentAdoptedActionEvent::class]);

    $document = app(AdoptDocumentAction::class)->execute(new AdoptDocumentData('library', 'a.png', 'a.png'));

    Event::assertDispatched(DocumentAdoptingActionEvent::class, fn (DocumentAdoptingActionEvent $event): bool => $event->data->path === 'a.png');
    Event::assertDispatched(DocumentAdoptedActionEvent::class, fn (DocumentAdoptedActionEvent $event): bool => $event->document->is($document));
});

it('reads what a file is from its bytes, and uses the given type only when they say nothing', function (): void {
    Storage::disk('library')->put('scan.pdf', png());
    Storage::disk('library')->put('blob', str_repeat("\x00\x01\x02\x03\xfe\xff", 16));
    config()->set('tarmac.documents.mimes', ['application/pdf', 'image/png', 'image/tiff']);

    expect(Tarmac::adopt('library', 'scan.pdf', 'scan.pdf', 'application/pdf')->mime_type)->toBe('image/png');

    $blob = Tarmac::adopt('library', 'blob', 'scan.tiff', 'image/tiff');

    expect($blob->mime_type)->toBe('image/tiff');
});

it('refuses what it cannot adopt, and records nothing', function (string $disk, string $path, string $field, string $message): void {
    Storage::disk('library')->put('notes.txt', 'just some words');
    Storage::disk('library')->put('big.pdf', pdf(str_repeat('x', 200)));
    config()->set('tarmac.documents.max_bytes', 150);

    try {
        app(AdoptDocumentAction::class)->execute(new AdoptDocumentData($disk, $path, 'file.pdf'));
        $this->fail('The adoption was not refused.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($field)
            ->and(implode(' ', $exception->errors()[$field]))->toContain($message);
    }

    expect(DocumentModel::query()->count())->toBe(0);
})->with([
    'an unknown disk' => ['nowhere', 'a.pdf', 'disk', 'not a disk'],
    'a missing file' => ['library', 'missing.pdf', 'path', 'no file'],
    'a file too large' => ['library', 'big.pdf', 'path', 'larger than the 150 bytes'],
    'a type it does not read' => ['library', 'notes.txt', 'path', 'is not a document Tarmac reads'],
]);

it('leaves an adopted file in place when its document is deleted, and still deletes an uploaded one', function (): void {
    Storage::disk('library')->put('catalogs/locks.pdf', pdf());
    $adopted = Tarmac::adopt('library', 'catalogs/locks.pdf', 'locks.pdf');
    $uploaded = document();
    Tarmac::fakeParser(['Locks']);
    Tarmac::parse($adopted);

    app(DeleteDocumentAction::class)->execute($adopted);
    app(DeleteDocumentAction::class)->execute($uploaded);

    expect(DocumentModel::query()->count())->toBe(0)
        ->and(Storage::disk('library')->exists('catalogs/locks.pdf'))->toBeTrue()
        ->and(Storage::disk('documents')->exists($uploaded->path))->toBeFalse();
});
