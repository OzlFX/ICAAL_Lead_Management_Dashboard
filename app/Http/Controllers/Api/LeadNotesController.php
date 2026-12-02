<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ResolvesLeadScope;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveLeadNoteRequest;
use App\Http\Resources\LeadNoteResource;
use App\Services\AuthService;
use App\Services\LeadNoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Notes on a lead (/api/{portal}/leads/{id}/notes), for its details popup.
 * The caller's LeadScope decides which leads and notes; only the installer
 * business may add them, and only a note's author may edit or delete it.
 */
final class LeadNotesController extends Controller
{
    use ResolvesLeadScope;

    public function __construct(
        private readonly LeadNoteService $notes,
        private readonly AuthService $auth,
    ) {
    }

    public function index(Request $request, string $id): AnonymousResourceCollection
    {
        return LeadNoteResource::collection($this->notes->notesFor($this->leadScope($request), (int) $id));
    }

    public function store(SaveLeadNoteRequest $request, string $id): JsonResponse
    {
        return (new LeadNoteResource($this->notes->add($this->leadScope($request), (int) $id, $request->body())))
            ->response()
            ->setStatusCode(201);
    }

    public function update(SaveLeadNoteRequest $request, string $id, string $noteId): LeadNoteResource
    {
        return new LeadNoteResource(
            $this->notes->edit($this->leadScope($request), (int) $id, (int) $noteId, $request->body()),
        );
    }

    public function destroy(Request $request, string $id, string $noteId): Response
    {
        $this->notes->delete($this->leadScope($request), (int) $id, (int) $noteId);

        return response()->noContent();
    }

    protected function authService(): AuthService
    {
        return $this->auth;
    }
}
