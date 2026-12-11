<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Http\Requests;

use RefactorCircus\Keystone\Http\Requests\Request as KeystoneRequest;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Support\Authorization\TarmacAbilities;

/**
 * Base of Tarmac's HTTP requests: Keystone's, with the checks and the
 * lookups every domain shares.
 */
abstract class Request extends KeystoneRequest
{
    /**
     * Whether the caller holds the ability configured under
     * `tarmac.abilities.{key}`; everyone does while authorization is off.
     */
    protected function holds(string $key): bool
    {
        return $this->authorizer()->allows($this->user(), TarmacAbilities::name($key));
    }

    /**
     * A document by its id; an unknown one answers as not found.
     */
    protected function documentNamed(mixed $id): DocumentModel
    {
        return DocumentModel::query()->where('uuid', is_string($id) ? $id : '')->firstOrFail();
    }

    /**
     * A parse by its id; an unknown one answers as not found.
     */
    protected function parseNamed(mixed $id): ParseModel
    {
        return ParseModel::query()->where('uuid', is_string($id) ? $id : '')->firstOrFail();
    }

    /**
     * An analysis by its id; an unknown one answers as not found.
     */
    protected function analysisNamed(mixed $id): AnalysisModel
    {
        return AnalysisModel::query()->where('uuid', is_string($id) ? $id : '')->firstOrFail();
    }

    /**
     * An extraction by its id; an unknown one answers as not found.
     */
    protected function extractionNamed(mixed $id): ExtractionModel
    {
        return ExtractionModel::query()->where('uuid', is_string($id) ? $id : '')->firstOrFail();
    }
}
