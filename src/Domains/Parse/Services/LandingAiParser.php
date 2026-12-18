<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Services;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\LandingAiClient;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\Parser;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\ParserException;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\SyncLimitException;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;
use RefactorCircus\Tarmac\Domains\Parse\Support\PendingParse;

/**
 * Reads a document with LandingAI's Agentic Document Extraction (ADE Parse,
 * DPT-2 by default), which measures where every chunk sits and how sure it
 * is of it.
 *
 * `tarmac.landing_ai.mode`:
 * - `auto` (the default): a document within `sync_max_bytes` is parsed at
 *   once; a larger one, or one LandingAI refuses as over its synchronous
 *   limit (100 pages), becomes a parse job;
 * - `sync`: always at once; a refusal fails the parse;
 * - `async`: always a parse job.
 *
 * A job is polled by the parse's run, which sleeps between asks and
 * resumes with the same job after a restart.
 */
final class LandingAiParser implements Parser
{
    public function __construct(
        private readonly LandingAiClient $client,
        private readonly LandingAiBlocks $blocks,
        private readonly Repository $config,
    ) {}

    public function begin(DocumentModel $document): ParsedDocument|PendingParse
    {
        $mode = $this->mode();

        if ($mode === 'async' || ($mode === 'auto' && $document->bytes > $this->syncMaxBytes())) {
            return new PendingParse($this->client->start($document));
        }

        try {
            return $this->blocks->map($this->client->parse($document));
        } catch (SyncLimitException $exception) {
            if ($mode === 'sync') {
                throw $exception;
            }

            return new PendingParse($this->client->start($document));
        }
    }

    public function poll(DocumentModel $document, string $handle): ?ParsedDocument
    {
        $job = $this->client->job($handle);

        if (in_array($job['status'], ['pending', 'processing'], true)) {
            return null;
        }

        if ($job['status'] !== 'completed' || $job['result'] === null) {
            throw ParserException::forFailedJob('LandingAI', $handle, $job['failure'] ?? 'its status is '.$job['status'].'.');
        }

        return $this->blocks->map($job['result']);
    }

    private function mode(): string
    {
        $mode = $this->config->get('tarmac.landing_ai.mode');

        return is_string($mode) && in_array($mode, ['auto', 'sync', 'async'], true) ? $mode : 'auto';
    }

    private function syncMaxBytes(): int
    {
        $bytes = $this->config->get('tarmac.landing_ai.sync_max_bytes');

        return is_numeric($bytes) && (int) $bytes > 0 ? (int) $bytes : 10 * 1024 * 1024;
    }
}
