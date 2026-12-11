<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use Illuminate\Pagination\CursorPaginator;
use RefactorCircus\Tarmac\Domains\Extraction\Http\Requests\IndexExtractionRequest;
use RefactorCircus\Tarmac\Domains\Extraction\Http\Requests\ShowExtractionRequest;
use RefactorCircus\Tarmac\Domains\Extraction\Http\Requests\StoreExtractionRequest;
use RefactorCircus\Tarmac\Domains\Extraction\Resources\ExtractionResource;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for an OpenAPI document: the first docblock line is the operation's summary.
 */
final class ExtractionController
{
    /**
     * List the extractions made from a parse.
     *
     * @response AnonymousResourceCollection<CursorPaginator<ExtractionResource>>
     */
    public function index(IndexExtractionRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Extract the fields of a schema from a parse. Answers at once with a pending extraction; poll it until it is completed or failed.
     *
     * @response JsonResponse<ResourceResponse<ExtractionResource>, 202>
     */
    public function store(StoreExtractionRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show an extraction: its values, and the blocks that back each.
     *
     * @response ExtractionResource
     */
    public function show(ShowExtractionRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
