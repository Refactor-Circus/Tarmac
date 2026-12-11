<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Tarmac\Domains\Document\Actions\DeleteDocumentAction;
use RefactorCircus\Tarmac\Domains\Document\Actions\ListDocumentsAction;
use RefactorCircus\Tarmac\Domains\Document\Actions\ShowDocumentAction;
use RefactorCircus\Tarmac\Domains\Document\Actions\StoreDocumentAction;
use RefactorCircus\Tarmac\Domains\Document\Data\ListDocumentsData;
use RefactorCircus\Tarmac\Domains\Document\Data\StoreDocumentData;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentStoredActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Facades\Tarmac;

it('stores a document on the documents disk, for the user who uploaded it', function (): void {
    $user = user();

    $document = Tarmac::store('invoice.pdf', pdf(), $user);

    expect($document->name)->toBe('invoice.pdf')
        ->and($document->mime_type)->toBe('application/pdf')
        ->and($document->bytes)->toBe(strlen(pdf()))
        ->and($document->sha256)->toBe(hash('sha256', pdf()))
        ->and($document->disk)->toBe('documents')
        ->and($document->path)->toBe('tarmac/documents/'.$document->uuid.'/document.pdf')
        ->and($document->ownedBy($user))->toBeTrue()
        ->and(Storage::disk('documents')->get($document->path))->toBe(pdf());
});

it('reads what a file is from its bytes, not from its name', function (): void {
    $document = Tarmac::store('really-a-photo.pdf', png());

    expect($document->mime_type)->toBe('image/png')
        ->and($document->path)->toEndWith('/document.png');
});

it('keeps only the file name of a path it is given', function (): void {
    expect(Tarmac::store('../../etc/passwd.pdf', pdf())->name)->toBe('passwd.pdf')
        ->and(Tarmac::store('C:\\scans\\po.pdf', pdf())->name)->toBe('po.pdf');
});

it('refuses what it does not read', function (string $content, string $message): void {
    expect(fn () => app(StoreDocumentAction::class)->execute(new StoreDocumentData('file.pdf', $content)))
        ->toThrow(ValidationException::class, $message);

    expect(DocumentModel::query()->count())->toBe(0)
        ->and(Storage::disk('documents')->allFiles())->toBe([]);
})->with([
    'not base64' => ['not base64!', 'base64 encoded'],
    'a text file' => [base64_encode('just some words'), 'is not a document Tarmac reads'],
    'a script' => [base64_encode("<?php echo 'hi';"), 'is not a document Tarmac reads'],
]);

it('refuses a file larger than a document may be', function (): void {
    config()->set('tarmac.documents.max_bytes', 10);

    expect(fn () => Tarmac::store('invoice.pdf', pdf()))->toThrow(ValidationException::class, 'larger than the 10 bytes');
});

it('lists one person\'s documents, or everyone\'s, newest first', function (): void {
    $ada = user('Ada Lovelace');
    $grace = user('Grace Hopper');

    $first = document($ada, 'first.pdf');
    $second = document($ada, 'second.pdf');
    document($grace, 'hers.pdf');

    $own = app(ListDocumentsAction::class)->execute(new ListDocumentsData, $ada);
    $all = app(ListDocumentsAction::class)->execute(new ListDocumentsData);

    expect(collect($own->items())->pluck('uuid')->all())->toBe([$second->uuid, $first->uuid])
        ->and($all->items())->toHaveCount(3);
});

it('shows a document', function (): void {
    $document = document();

    expect(app(ShowDocumentAction::class)->execute($document)->is($document))->toBeTrue();
});

it('deletes a document with its file and everything read from it', function (): void {
    Tarmac::fakeParser(['Invoice 1234']);
    Tarmac::fakeExtractor();

    $document = document();
    $extraction = Tarmac::process($document, invoiceSchema());

    app(DeleteDocumentAction::class)->execute($document);

    expect(DocumentModel::query()->count())->toBe(0)
        ->and($extraction->parse->newQuery()->count())->toBe(0)
        ->and($extraction->newQuery()->count())->toBe(0)
        ->and(Storage::disk('documents')->allFiles())->toBe([])
        ->and(Storage::disk('documents')->allDirectories())->toBe(['tarmac', 'tarmac/documents']);
});

it('announces a stored document once it is stored', function (): void {
    Event::fake([DocumentStoredActionEvent::class]);

    $document = document();

    Event::assertDispatched(DocumentStoredActionEvent::class, fn (DocumentStoredActionEvent $event): bool => $event->document->is($document));
});
