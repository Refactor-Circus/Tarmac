<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Services;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Sleep;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Document\Services\DocumentStore;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\LandingAiClient;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\ParserException;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\SyncLimitException;

/**
 * LandingAI's ADE Parse API (Gen1, DPT-2) through Laravel's HTTP client,
 * configured by `tarmac.landing_ai`, read on every call. The only class
 * that talks to LandingAI.
 *
 * A document is sent as a multipart stream read through DocumentStore, so a
 * large one is never held in memory; each attempt opens it afresh. Only a
 * 429 or 503 is tried again, after `retry.sleep_ms` doubled per attempt or
 * the `Retry-After` LandingAI sends: any other failure is thrown at once,
 * since a parse that timed out may still have been paid for.
 *
 * Docs: https://docs.landing.ai/ade/va_openapi_ade2.json
 */
final class HttpLandingAiClient implements LandingAiClient
{
    /**
     * The longest `Retry-After` honoured, in seconds: past it the step fails
     * and the run's own retries take over.
     */
    private const int MAX_RETRY_AFTER = 60;

    public function __construct(
        private readonly Factory $http,
        private readonly DocumentStore $store,
        private readonly Repository $config,
    ) {}

    public function parse(DocumentModel $document): array
    {
        $response = $this->upload($document, '/v1/ade/parse', 'parse the document');

        // 413 is a body over the endpoint's size; LandingAI answers a
        // document over its page limit with a 422 that says it "must not
        // exceed" it. Either can still be read by a parse job.
        if ($response->status() === 413 || ($response->status() === 422 && str_contains(strtolower($response->body()), 'must not exceed'))) {
            throw SyncLimitException::forDocument('LandingAI', $document->uuid, $this->detail($response), $response->toException());
        }

        return $this->json($this->successful($response, 'parse the document'), 'parse');
    }

    public function start(DocumentModel $document): string
    {
        $body = $this->json($this->successful($this->upload($document, '/v1/ade/parse/jobs', 'start a parse job'), 'start a parse job'), 'parse job');
        $id = $body['job_id'] ?? null;

        return is_string($id) && $id !== '' ? $id : throw ParserException::forUnreadableResult('landing-ai', 'the new parse job has no job_id.');
    }

    public function job(string $id): array
    {
        $operation = 'read parse job ['.$id.']';
        $body = $this->json($this->successful($this->send(fn (): Response => $this->request()->get($this->url('/v1/ade/parse/jobs/'.rawurlencode($id))), $operation), $operation), 'parse job');

        $status = is_string($body['status'] ?? null) ? strtolower($body['status']) : 'unknown';
        $failure = is_string($body['failure_reason'] ?? null) && $body['failure_reason'] !== '' ? $body['failure_reason'] : null;
        $result = null;

        if ($status === 'completed') {
            $result = is_array($body['data'] ?? null) ? $body['data'] : $this->output($body['output_url'] ?? null, $id);
        }

        return ['status' => $status, 'result' => $result, 'failure' => $failure];
    }

    /**
     * A job's result LandingAI stored at a presigned URL (one over 1 MB).
     * The URL carries its own signature: the API key is not sent there.
     *
     * @return array<array-key, mixed>
     */
    private function output(mixed $url, string $id): array
    {
        if (! is_string($url) || $url === '') {
            throw ParserException::forUnreadableResult('landing-ai', 'job ['.$id.'] completed with neither data nor an output_url.');
        }

        $operation = 'read the result of parse job ['.$id.']';
        $response = $this->send(fn (): Response => $this->http->acceptJson()
            ->timeout($this->seconds('timeout', 300))
            ->connectTimeout($this->seconds('connect_timeout', 10))
            ->get($url), $operation);

        return $this->json($this->successful($response, $operation), 'parse job result');
    }

    private function upload(DocumentModel $document, string $path, string $operation): Response
    {
        return $this->send(function () use ($document, $path): Response {
            $stream = $this->store->stream($document);

            try {
                return $this->request()
                    ->attach('document', $stream, $document->name)
                    ->post($this->url($path), ['model' => $this->model()]);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }, $operation);
    }

    /**
     * Send a request, again after a 429 or 503 while attempts remain.
     *
     * @param  callable(): Response  $send
     */
    private function send(callable $send, string $operation): Response
    {
        $retries = $this->integer('retry.times', 2, 0);
        $sleep = $this->integer('retry.sleep_ms', 1500, 0);

        for ($attempt = 0; ; $attempt++) {
            try {
                $response = $send();
            } catch (ConnectionException $exception) {
                throw ParserException::forProvider('LandingAI', $operation, $exception);
            }

            if (! in_array($response->status(), [429, 503], true) || $attempt >= $retries) {
                return $response;
            }

            $after = $response->header('Retry-After');
            $wait = is_numeric($after) ? min(self::MAX_RETRY_AFTER, (int) $after) * 1000 : $sleep * (2 ** $attempt);

            Sleep::usleep($wait * 1000);
        }
    }

    private function successful(Response $response, string $operation): Response
    {
        if ($response->failed()) {
            throw ParserException::forProvider('LandingAI', $operation, new RequestException($response));
        }

        return $response;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function json(Response $response, string $what): array
    {
        $body = $response->json();

        return is_array($body) ? $body : throw ParserException::forUnreadableResult('landing-ai', 'the '.$what.' response is not JSON.');
    }

    private function detail(Response $response): string
    {
        $detail = $response->json('detail');

        return is_string($detail) && $detail !== '' ? $detail : 'HTTP '.$response->status().'.';
    }

    private function request(): PendingRequest
    {
        $key = $this->config->get('tarmac.landing_ai.key');

        if (! is_string($key) || trim($key) === '') {
            throw ParserException::forMissingSetting('landing-ai', 'tarmac.landing_ai.key (LANDINGAI_API_KEY)');
        }

        return $this->http->withToken(trim($key))
            ->acceptJson()
            ->timeout($this->seconds('timeout', 300))
            ->connectTimeout($this->seconds('connect_timeout', 10));
    }

    private function url(string $path): string
    {
        $base = $this->config->get('tarmac.landing_ai.url');

        return rtrim(is_string($base) && $base !== '' ? $base : 'https://api.va.landing.ai', '/').$path;
    }

    private function model(): string
    {
        $model = $this->config->get('tarmac.landing_ai.model');

        return is_string($model) && $model !== '' ? $model : 'dpt-2-latest';
    }

    private function seconds(string $key, int $default): int
    {
        return $this->integer($key, $default, 1);
    }

    private function integer(string $key, int $default, int $least): int
    {
        $value = $this->config->get('tarmac.landing_ai.'.$key);

        return is_numeric($value) && (int) $value >= $least ? (int) $value : $default;
    }
}
