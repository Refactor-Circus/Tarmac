<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Contracts;

use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\SyncLimitException;

/**
 * The calls Tarmac makes to LandingAI's Agentic Document Extraction (ADE)
 * Parse API. Each answers with LandingAI's JSON as plain arrays; a failure
 * is thrown as a ParserException.
 */
interface LandingAiClient
{
    /**
     * Parse a document at once (`POST /v1/ade/parse`): LandingAI's
     * `ParseResponse`.
     *
     * @return array<array-key, mixed>
     *
     * @throws SyncLimitException When LandingAI refuses the document as over what it parses at once.
     */
    public function parse(DocumentModel $document): array;

    /**
     * Start a parse job for a document (`POST /v1/ade/parse/jobs`); answers
     * with the job's id.
     */
    public function start(DocumentModel $document): string;

    /**
     * Where a parse job stands (`GET /v1/ade/parse/jobs/{job_id}`). `result`
     * is the job's `ParseResponse` once it is `completed`, read from
     * `output_url` when LandingAI stored it there; `failure` is its
     * `failure_reason`.
     *
     * @return array{status: string, result: array<array-key, mixed>|null, failure: string|null}
     */
    public function job(string $id): array;
}
