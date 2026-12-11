<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use Illuminate\Pagination\CursorPaginator;
use RefactorCircus\Tarmac\Domains\Analysis\Http\Requests\IndexAnalysisRequest;
use RefactorCircus\Tarmac\Domains\Analysis\Http\Requests\OutlineParseRequest;
use RefactorCircus\Tarmac\Domains\Analysis\Http\Requests\ShowAnalysisRequest;
use RefactorCircus\Tarmac\Domains\Analysis\Http\Requests\SplitParseRequest;
use RefactorCircus\Tarmac\Domains\Analysis\Http\Requests\SuggestSchemaRequest;
use RefactorCircus\Tarmac\Domains\Analysis\Resources\AnalysisResource;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for the OpenAPI document: the first docblock line is the operation's summary.
 */
final class AnalysisController
{
    /**
     * List the analyses made of a parse.
     *
     * @response AnonymousResourceCollection<CursorPaginator<AnalysisResource>>
     */
    public function index(IndexAnalysisRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Classify each page of a parse and split it into the documents it holds. Answers at once with a pending analysis.
     *
     * @response JsonResponse<ResourceResponse<AnalysisResource>, 202>
     */
    public function split(SplitParseRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Outline a parse: its sections, as a table of contents. Answers at once with a pending analysis.
     *
     * @response JsonResponse<ResourceResponse<AnalysisResource>, 202>
     */
    public function outline(OutlineParseRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Propose a schema of the fields a parsed document holds. Answers at once with a pending analysis.
     *
     * @response JsonResponse<ResourceResponse<AnalysisResource>, 202>
     */
    public function schema(SuggestSchemaRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show an analysis.
     *
     * @response AnalysisResource
     */
    public function show(ShowAnalysisRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
