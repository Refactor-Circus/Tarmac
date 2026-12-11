<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Pagination\Pagination;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisKind;

/**
 * Input for ListAnalysesAction: the kind to list, and the page to show.
 */
final readonly class ListAnalysesData extends Data
{
    public function __construct(
        public ?AnalysisKind $kind = null,
        public int $perPage = 25,
        public ?string $cursor = null,
    ) {}

    /**
     * How the list pages; its tool states the same limits.
     */
    public static function pagination(): Pagination
    {
        return Pagination::cursor(default: 25);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return ['kind' => ['sometimes', 'nullable', Rule::enum(AnalysisKind::class)]] + self::pagination()->rules();
    }
}
