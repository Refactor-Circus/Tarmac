<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use Illuminate\Pagination\CursorPaginator;
use RefactorCircus\Tarmac\Domains\Parse\Http\Requests\IndexParseRequest;
use RefactorCircus\Tarmac\Domains\Parse\Http\Requests\ShowParseRequest;
use RefactorCircus\Tarmac\Domains\Parse\Http\Requests\StoreParseRequest;
use RefactorCircus\Tarmac\Domains\Parse\Resources\ParseResource;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for an OpenAPI document: the first docblock line is the operation's summary.
 */
final class ParseController
{
    /**
     * List the parses of a document.
     *
     * @response AnonymousResourceCollection<CursorPaginator<ParseResource>>
     */
    public function index(IndexParseRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Parse a document. Answers at once with a pending parse; poll it until it is completed or failed.
     *
     * @response JsonResponse<ResourceResponse<ParseResource>, 202>
     */
    public function store(StoreParseRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show a parse: its status, and once completed its Markdown and blocks.
     *
     * @response ParseResource
     */
    public function show(ShowParseRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
