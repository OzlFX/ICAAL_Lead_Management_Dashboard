<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListCaughtEmailsRequest;
use App\Http\Resources\CaughtEmailResource;
use App\Services\MailInboxService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Local mail catcher inbox.
 */
final class CaughtEmailsController extends Controller
{
    public function __construct(private readonly MailInboxService $inbox)
    {
    }

    /**
     * The newest emails (?limit= for just a few, up to 50).
     */
    public function index(ListCaughtEmailsRequest $request): AnonymousResourceCollection
    {
        return CaughtEmailResource::collection($this->inbox->latest($request->limit()));
    }

    public function show(int $id): CaughtEmailResource
    {
        return new CaughtEmailResource($this->inbox->getEmail($id));
    }

    public function destroyAll(): Response
    {
        $this->inbox->clear();

        return response()->noContent();
    }
}
