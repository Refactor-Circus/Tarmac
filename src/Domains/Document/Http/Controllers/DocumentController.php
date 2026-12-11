<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use Illuminate\Pagination\CursorPaginator;
use RefactorCircus\Tarmac\Domains\Document\Http\Requests\DestroyDocumentRequest;
use RefactorCircus\Tarmac\Domains\Document\Http\Requests\IndexDocumentRequest;
use RefactorCircus\Tarmac\Domains\Document\Http\Requests\ShowDocumentRequest;
use RefactorCircus\Tarmac\Domains\Document\Http\Requests\StoreDocumentRequest;
use RefactorCircus\Tarmac\Domains\Document\Resources\DocumentResource;
use Symfony\Component\HttpFoundation\Response;

/**
 * The `@response` types name the payload each request's `persist()` builds,
 * for an OpenAPI document: the first docblock line is the operation's summary.
 */
final class DocumentController
{
    /**
     * List documents.
     *
     * @response AnonymousResourceCollection<CursorPaginator<DocumentResource>>
     */
    public function index(IndexDocumentRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Upload a document: as JSON (`name`, and `content` in base64) or as a multipart `file`.
     *
     * @response JsonResponse<ResourceResponse<DocumentResource>, 201>
     */
    public function store(StoreDocumentRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show a document.
     *
     * @response DocumentResource
     */
    public function show(ShowDocumentRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Delete a document, with everything parsed and extracted from it.
     *
     * @response 204
     */
    public function destroy(DestroyDocumentRequest $request): Response
    {
        return $request->persist();
    }
}
