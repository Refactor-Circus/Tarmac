<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Contracts;

/**
 * The three calls Tarmac makes to Amazon Textract. Each answers with
 * Textract's `Blocks`, as the API returns them.
 */
interface TextractClient
{
    /**
     * Analyse an image at once.
     *
     * @param  list<string>  $features
     * @return list<array<string, mixed>>
     */
    public function analyze(string $bytes, array $features): array;

    /**
     * Start analysing a document in S3; answers with the job's id.
     *
     * @param  list<string>  $features
     */
    public function start(string $bucket, string $key, array $features): string;

    /**
     * The blocks of a finished job, every page of them; null while the job
     * is still running. A failed job is thrown.
     *
     * @return list<array<string, mixed>>|null
     */
    public function result(string $job): ?array;
}
