<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Flows;

use DateTimeImmutable;
use RefactorCircus\Impex\Domains\Flow\Support\Flow;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\ParserException;
use RefactorCircus\Tarmac\Domains\Parse\Flows\Steps\BeginParse;
use RefactorCircus\Tarmac\Domains\Parse\Flows\Steps\PollParse;

/**
 * One parse, as an Impex run (`tarmac-parse`): hand the document to its
 * parser, and while the parser works in the background, sleep and ask
 * again. The steps store what was read; a run that fails marks its parse
 * failed (`FailParse` listens for it).
 *
 * Beginning is tried once: with the vision parser a retry would spend the
 * model's tokens on the same document again.
 */
final class ParseDocumentFlow extends Flow
{
    /**
     * @return array{parse: string, status: string}
     */
    public function handle(string $parse): array
    {
        /** @var array{seconds: int, attempts: int} $polling */
        $polling = $this->sideEffect('polling', fn (): array => [
            'seconds' => self::limit('poll_seconds', 10, 0),
            'attempts' => self::limit('poll_attempts', 90, 1),
        ]);

        /** @var array{done: bool, handle: string|null} $state */
        $state = $this->action(BeginParse::class, $parse)->tries(1)->run();

        for ($attempt = 1; ! $state['done']; $attempt++) {
            if ($attempt > $polling['attempts']) {
                throw ParserException::forTimeout($parse, $polling['attempts']);
            }

            if ($polling['seconds'] > 0) {
                /** @var string $wake */
                $wake = $this->sideEffect('wake-'.$attempt, fn (): string => now()->addSeconds($polling['seconds'])->toIso8601String());

                $this->sleepUntil(new DateTimeImmutable($wake));
            }

            /** @var array{done: bool, handle: string|null} $state */
            $state = $this->action(PollParse::class, $parse, (string) $state['handle'])->run();
        }

        return ['parse' => $parse, 'status' => 'completed'];
    }

    private static function limit(string $key, int $default, int $least): int
    {
        $value = config('tarmac.limits.'.$key);

        return is_numeric($value) && (int) $value >= $least ? (int) $value : $default;
    }
}
