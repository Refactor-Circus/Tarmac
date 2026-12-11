<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Services;

use Aws\BedrockDataAutomationRuntime\BedrockDataAutomationRuntimeClient as AwsClient;
use Aws\Exception\AwsException;
use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\DataAutomationClient;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\ParserException;

/**
 * Amazon Bedrock Data Automation through aws/aws-sdk-php, configured by
 * `tarmac.data_automation`. The SDK client is made on first use, so a host
 * that never parses with it need not install the SDK.
 */
final class AwsDataAutomationClient implements DataAutomationClient
{
    private ?AwsClient $client = null;

    public function __construct(
        private readonly Repository $config,
    ) {}

    public function start(string $input, string $output): string
    {
        try {
            $result = $this->client()->invokeDataAutomationAsync([
                'inputConfiguration' => ['s3Uri' => $input],
                'outputConfiguration' => ['s3Uri' => $output],
                'dataAutomationConfiguration' => [
                    'dataAutomationProjectArn' => $this->setting('project_arn'),
                    'stage' => $this->config->get('tarmac.data_automation.stage') === 'DEVELOPMENT' ? 'DEVELOPMENT' : 'LIVE',
                ],
                'dataAutomationProfileArn' => $this->setting('profile_arn'),
            ]);
        } catch (AwsException $exception) {
            throw ParserException::forProvider('Bedrock Data Automation', 'start processing the document', $exception);
        }

        $invocation = $result->get('invocationArn');

        return is_string($invocation) ? $invocation : throw ParserException::forFailedJob('Bedrock Data Automation', '', 'the service gave the invocation no ARN.');
    }

    public function status(string $invocation): array
    {
        try {
            $result = $this->client()->getDataAutomationStatus(['invocationArn' => $invocation]);
        } catch (AwsException $exception) {
            throw ParserException::forProvider('Bedrock Data Automation', 'read the status of ['.$invocation.']', $exception);
        }

        $status = $result->get('status');
        $error = $result->get('errorMessage');
        $output = $result->get('outputConfiguration');

        return [
            'status' => is_string($status) ? $status : 'Unknown',
            'error' => is_string($error) && $error !== '' ? $error : null,
            'output' => is_array($output) && is_string($output['s3Uri'] ?? null) ? $output['s3Uri'] : null,
        ];
    }

    private function client(): AwsClient
    {
        if (! class_exists(AwsClient::class)) {
            throw ParserException::forMissingSdk('data-automation');
        }

        if ($this->client !== null) {
            return $this->client;
        }

        $region = $this->config->get('tarmac.data_automation.region');
        $credentials = $this->config->get('tarmac.data_automation.credentials');

        return $this->client = new AwsClient(array_filter([
            'version' => 'latest',
            'region' => is_string($region) && $region !== '' ? $region : null,
            'credentials' => is_array($credentials) && $credentials !== [] ? $credentials : null,
        ]));
    }

    private function setting(string $key): string
    {
        $value = $this->config->get('tarmac.data_automation.'.$key);

        return is_string($value) && $value !== '' ? $value : throw ParserException::forMissingSetting('data-automation', 'tarmac.data_automation.'.$key);
    }
}
