<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Support\Policies\Policy;

/**
 * People read their own documents; `view_any_document` opens everyone's.
 * Uploading one, and parsing or extracting from one (`update`), needs
 * `process`.
 */
class DocumentPolicy extends Policy
{
    public function viewAny(Model $user): bool
    {
        return true;
    }

    public function view(Model $user, DocumentModel $document): bool
    {
        return $document->ownedBy($user) || $this->holds($user, 'view_any_document');
    }

    public function create(Model $user): bool
    {
        return $this->holds($user, 'process');
    }

    public function update(Model $user, DocumentModel $document): bool
    {
        return $this->view($user, $document) && $this->holds($user, 'process');
    }

    public function delete(Model $user, DocumentModel $document): bool
    {
        return $this->view($user, $document);
    }
}
