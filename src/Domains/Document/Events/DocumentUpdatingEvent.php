<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;

/**
 * The DocumentModel `updating` Eloquent event.
 */
final class DocumentUpdatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public DocumentModel $document) {}

    public function model(): Model
    {
        return $this->document;
    }

    public function hook(): string
    {
        return 'updating';
    }
}
