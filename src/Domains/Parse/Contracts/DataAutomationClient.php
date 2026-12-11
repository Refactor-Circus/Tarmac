<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Contracts;

/**
 * The two calls Tarmac makes to Amazon Bedrock Data Automation.
 */
interface DataAutomationClient
{
    /**
     * Start processing a file in S3, writing the result under another S3
     * location; answers with the invocation's ARN.
     */
    public function start(string $input, string $output): string;

    /**
     * Where an invocation stands: its status as the service names it
     * (Created, InProgress, Success, ServiceError, ClientError), its error
     * when it failed, and the S3 location of its result when it succeeded.
     *
     * @return array{status: string, error: string|null, output: string|null}
     */
    public function status(string $invocation): array;
}
