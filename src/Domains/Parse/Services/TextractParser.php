<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Services;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Document\Services\DocumentStore;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\Parser;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\TextractClient;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;
use RefactorCircus\Tarmac\Domains\Parse\Support\PendingParse;

/**
 * Reads a document with Amazon Textract, which measures where every line
 * and table sits and how sure it is of each. An image is analysed at once;
 * a PDF is analysed in the background from S3, so its document must be on
 * an s3 disk, and its parse polls for the result.
 */
final class TextractParser implements Parser
{
    public function __construct(
        private readonly TextractClient $client,
        private readonly TextractBlocks $blocks,
        private readonly DocumentStore $store,
        private readonly S3Locator $locator,
        private readonly Repository $config,
    ) {}

    public function begin(DocumentModel $document): ParsedDocument|PendingParse
    {
        if (! $document->isPdf()) {
            return $this->blocks->map($this->client->analyze($this->store->contents($document), $this->features()));
        }

        $at = $this->locator->locate($document);

        return new PendingParse($this->client->start($at['bucket'], $at['key'], $this->features()));
    }

    public function poll(DocumentModel $document, string $handle): ?ParsedDocument
    {
        $blocks = $this->client->result($handle);

        return $blocks === null ? null : $this->blocks->map($blocks);
    }

    /**
     * @return list<string>
     */
    private function features(): array
    {
        $features = array_values(array_filter((array) $this->config->get('tarmac.textract.features', []), is_string(...)));

        return $features === [] ? ['LAYOUT', 'TABLES'] : $features;
    }
}
