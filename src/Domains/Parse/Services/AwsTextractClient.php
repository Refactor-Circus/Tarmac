<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Services;

use Aws\Exception\AwsException;
use Aws\Textract\TextractClient as AwsClient;
use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\TextractClient;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\ParserException;

/**
 * Amazon Textract through aws/aws-sdk-php, configured by `tarmac.textract`.
 * The only class that names the SDK, which is made on first use so a host
 * that never parses with Textract need not install it.
 */
final class AwsTextractClient implements TextractClient
{
    private ?AwsClient $client = null;

    public function __construct(
        private readonly Repository $config,
    ) {}

    public function analyze(string $bytes, array $features): array
    {
        try {
            $result = $this->client()->analyzeDocument(['Document' => ['Bytes' => $bytes], 'FeatureTypes' => $this->features($features)]);
        } catch (AwsException $exception) {
            throw ParserException::forProvider('Textract', 'analyse the document', $exception);
        }

        return $this->blocks($result->get('Blocks'));
    }

    public function start(string $bucket, string $key, array $features): string
    {
        try {
            $result = $this->client()->startDocumentAnalysis([
                'DocumentLocation' => ['S3Object' => ['Bucket' => $bucket, 'Name' => $key]],
                'FeatureTypes' => $this->features($features),
            ]);
        } catch (AwsException $exception) {
            throw ParserException::forProvider('Textract', 'start analysing the document', $exception);
        }

        $job = $result->get('JobId');

        return is_string($job) ? $job : throw ParserException::forFailedJob('Textract', '', 'Textract gave the job no id.');
    }

    public function result(string $job): ?array
    {
        $blocks = [];
        $token = null;

        do {
            try {
                $page = $this->client()->getDocumentAnalysis(array_filter(['JobId' => $job, 'NextToken' => $token]));
            } catch (AwsException $exception) {
                throw ParserException::forProvider('Textract', 'read the result of job ['.$job.']', $exception);
            }

            $status = $page->get('JobStatus');

            if ($status === 'IN_PROGRESS') {
                return null;
            }

            if ($status !== 'SUCCEEDED') {
                $reason = $page->get('StatusMessage');

                throw ParserException::forFailedJob('Textract', $job, is_string($reason) && $reason !== '' ? $reason : 'its status is '.(is_string($status) ? $status : 'unknown').'.');
            }

            array_push($blocks, ...$this->blocks($page->get('Blocks')));

            $token = $page->get('NextToken');
        } while (is_string($token) && $token !== '');

        return $blocks;
    }

    private function client(): AwsClient
    {
        if (! class_exists(AwsClient::class)) {
            throw ParserException::forMissingSdk('textract');
        }

        if ($this->client !== null) {
            return $this->client;
        }

        $region = $this->config->get('tarmac.textract.region');
        $credentials = $this->config->get('tarmac.textract.credentials');

        return $this->client = new AwsClient(array_filter([
            'version' => 'latest',
            'region' => is_string($region) && $region !== '' ? $region : null,
            'credentials' => is_array($credentials) && $credentials !== [] ? $credentials : null,
        ]));
    }

    /**
     * The features Textract knows, of those asked for.
     *
     * @param  list<string>  $features
     * @return list<'FORMS'|'LAYOUT'|'QUERIES'|'SIGNATURES'|'TABLES'>
     */
    private function features(array $features): array
    {
        $known = [];

        foreach ($features as $feature) {
            if (in_array($feature, ['FORMS', 'LAYOUT', 'QUERIES', 'SIGNATURES', 'TABLES'], true)) {
                $known[] = $feature;
            }
        }

        return $known;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function blocks(mixed $blocks): array
    {
        $kept = [];

        foreach (is_array($blocks) ? $blocks : [] as $block) {
            if (is_array($block)) {
                /** @var array<string, mixed> $block */
                $kept[] = $block;
            }
        }

        return $kept;
    }
}
