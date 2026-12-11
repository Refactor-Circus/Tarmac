<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Support;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Impex\Domains\Run\Models\RunModel;
use RefactorCircus\Impex\Impex;

/**
 * Starts Tarmac's Impex flows, on the queue `tarmac.flows` names, or inside
 * the calling process while `tarmac.flows.sync` is on. A run is tagged with
 * the record it works on, and started once per record: asking twice finds
 * the first run.
 */
final class FlowRunner
{
    public const string PARSE = 'tarmac-parse';

    public const string EXTRACT = 'tarmac-extract';

    public const string ANALYZE = 'tarmac-analyze';

    /**
     * The tag a run carries the id of its record under, by flow.
     *
     * @var array<string, string>
     */
    public const array TAGS = [
        self::PARSE => 'tarmac_parse',
        self::EXTRACT => 'tarmac_extraction',
        self::ANALYZE => 'tarmac_analysis',
    ];

    public function __construct(
        private readonly Impex $impex,
        private readonly Repository $config,
    ) {}

    public function start(string $flow, string $id): RunModel
    {
        $tags = [self::TAGS[$flow] => $id];
        $key = $flow.':'.$id;

        if ($this->config->get('tarmac.flows.sync') === true) {
            return $this->impex->runSync($flow, [$id], idempotencyKey: $key, tags: $tags);
        }

        $connection = $this->config->get('tarmac.flows.connection');
        $queue = $this->config->get('tarmac.flows.queue');

        return $this->impex->run(
            $flow,
            [$id],
            idempotencyKey: $key,
            tags: $tags,
            queue: is_string($queue) && $queue !== '' ? $queue : null,
            connection: is_string($connection) && $connection !== '' ? $connection : null,
        );
    }

    /**
     * The id of the record a failed run of the given flow was working on,
     * with what the run failed of; null for any other run.
     *
     * @return array{id: string, message: string}|null
     */
    public function failure(string $runId, string $flow): ?array
    {
        $run = RunModel::query()->find($runId);

        if (! $run instanceof RunModel || $run->flow !== $flow) {
            return null;
        }

        $id = ($run->tags ?? [])[self::TAGS[$flow]] ?? null;

        if (! is_string($id) || $id === '') {
            return null;
        }

        $message = is_array($run->error) && is_string($run->error['message'] ?? null) && $run->error['message'] !== ''
            ? $run->error['message']
            : 'Its run failed.';

        return ['id' => $id, 'message' => $message];
    }
}
