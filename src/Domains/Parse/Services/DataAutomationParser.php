<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Services;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Filesystem\Factory;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\DataAutomationClient;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\Parser;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\ParserException;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;
use RefactorCircus\Tarmac\Domains\Parse\Support\PendingParse;

/**
 * Reads a document with Amazon Bedrock Data Automation: a project's
 * standard output for documents, which gives each paragraph, table and
 * figure in reading order with its box. Always in the background, from S3
 * to S3: the document must be on an s3 disk, and the result is written
 * beside it, under `tarmac.data_automation.output_path` on the same disk,
 * and read back from there.
 */
final class DataAutomationParser implements Parser
{
    public function __construct(
        private readonly DataAutomationClient $client,
        private readonly DataAutomationBlocks $blocks,
        private readonly S3Locator $locator,
        private readonly Factory $disks,
        private readonly Repository $config,
    ) {}

    public function begin(DocumentModel $document): PendingParse
    {
        $at = $this->locator->locate($document);

        return new PendingParse($this->client->start(
            's3://'.$at['bucket'].'/'.$at['key'],
            's3://'.$at['bucket'].'/'.ltrim($at['root'].'/'.$this->outputPath().'/'.$document->uuid, '/'),
        ));
    }

    public function poll(DocumentModel $document, string $handle): ?ParsedDocument
    {
        $status = $this->client->status($handle);

        if (in_array($status['status'], ['Created', 'InProgress'], true)) {
            return null;
        }

        if ($status['status'] !== 'Success' || $status['output'] === null) {
            throw ParserException::forFailedJob('Bedrock Data Automation', $handle, $status['error'] ?? 'its status is '.$status['status'].'.');
        }

        $metadata = $this->json($document, str_ends_with($status['output'], '.json') ? $status['output'] : rtrim($status['output'], '/').'/job_metadata.json');

        $elements = [];
        $pages = 1;

        foreach ($this->standardOutputs($metadata) as $uri) {
            $output = $this->json($document, $uri);

            foreach (is_array($output['elements'] ?? null) ? $output['elements'] : [] as $element) {
                if (is_array($element)) {
                    /** @var array<string, mixed> $element */
                    $elements[] = $element;
                }
            }

            $pages = max($pages, is_array($output['pages'] ?? null) ? count($output['pages']) : 1);
        }

        if ($elements === []) {
            throw ParserException::forUnreadableResult('data-automation', 'it holds no elements.');
        }

        return $this->blocks->map($elements, $pages);
    }

    /**
     * The S3 locations of the standard output of each segment of the job.
     *
     * @param  array<array-key, mixed>  $metadata
     * @return list<string>
     */
    private function standardOutputs(array $metadata): array
    {
        $uris = [];

        foreach (is_array($metadata['output_metadata'] ?? null) ? $metadata['output_metadata'] : [] as $asset) {
            foreach (is_array($asset) && is_array($asset['segment_metadata'] ?? null) ? $asset['segment_metadata'] : [] as $segment) {
                if (is_array($segment) && is_string($segment['standard_output_path'] ?? null)) {
                    $uris[] = $segment['standard_output_path'];
                }
            }
        }

        if ($uris === []) {
            throw ParserException::forUnreadableResult('data-automation', 'its job metadata names no standard output. Turn standard output on for documents in the project.');
        }

        return $uris;
    }

    /**
     * A JSON file of the result, read through the document's disk.
     *
     * @return array<array-key, mixed>
     */
    private function json(DocumentModel $document, string $uri): array
    {
        $at = $this->locator->locate($document);
        $key = ltrim((string) preg_replace('#^s3://'.preg_quote($at['bucket'], '#').'/#', '', $uri), '/');
        $path = $at['root'] !== '' && str_starts_with($key, $at['root'].'/') ? substr($key, strlen($at['root']) + 1) : $key;

        $contents = $this->disks->disk($document->disk)->get($path);
        $decoded = is_string($contents) ? json_decode($contents, true) : null;

        return is_array($decoded) ? $decoded : throw ParserException::forUnreadableResult('data-automation', '['.$uri.'] is not on the documents disk, or is not JSON.');
    }

    private function outputPath(): string
    {
        $path = $this->config->get('tarmac.data_automation.output_path');

        return is_string($path) && trim($path, '/') !== '' ? trim($path, '/') : 'tarmac/data-automation';
    }
}
