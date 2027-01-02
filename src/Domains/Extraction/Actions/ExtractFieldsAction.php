<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Actions;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Extraction\Data\ExtractFieldsData;
use RefactorCircus\Tarmac\Domains\Extraction\Enums\ExtractionStatus;
use RefactorCircus\Tarmac\Domains\Extraction\Events\ExtractionRequestedActionEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Events\ExtractionRequestingActionEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Events\ExtractionRequestingFailedActionEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Extraction\Support\FieldSchema;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use Throwable;

/**
 * Ask for the fields of a schema to be extracted from a parse. Stores a pending extraction; its Impex run starts once this commits and the parse is complete, so one may be asked for while its parse is still running.
 */
final class ExtractFieldsAction extends Action
{
    public function __construct(
        private readonly Repository $config,
    ) {}

    protected function handle(ParseModel $parse, ExtractFieldsData $data): ExtractionModel
    {
        ExtractionRequestingActionEvent::dispatch($parse, $data);

        try {
            $result = DB::transaction(fn (): ExtractionModel => $this->perform($parse, $data));
        } catch (Throwable $exception) {
            ExtractionRequestingFailedActionEvent::dispatch($exception, $parse, $data);

            throw $exception;
        }

        ExtractionRequestedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(ParseModel $parse, ExtractFieldsData $data): ExtractionModel
    {
        if ($parse->status === ParseStatus::Failed) {
            throw ValidationException::withMessages(['parse' => 'That parse failed, so there is nothing to extract from. Parse the document again.']);
        }

        $problems = FieldSchema::problems($data->schema, $this->limit('schema_fields', 200), $this->limit('schema_depth', 4));

        if ($problems !== []) {
            throw ValidationException::withMessages(['schema' => $problems]);
        }

        if ($data->firstPage !== null && $data->lastPage !== null && $data->lastPage < $data->firstPage) {
            throw ValidationException::withMessages(['last_page' => 'The last page must not come before the first page.']);
        }

        return ExtractionModel::query()->create([
            'parse_id' => $parse->id,
            'status' => ExtractionStatus::Pending,
            'schema' => $data->schema,
            'instructions' => $data->instructions,
            'first_page' => $data->firstPage,
            'last_page' => $data->lastPage,
        ])->setRelation('parse', $parse);
    }

    private function limit(string $key, int $default): int
    {
        $value = $this->config->get('tarmac.limits.'.$key);

        return is_numeric($value) && (int) $value > 0 ? (int) $value : $default;
    }
}
