<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\Ability;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListSentEmailsRequest;
use App\Http\Resources\LeadEmailResource;
use App\Services\AuthService;
use App\Services\LeadEmailLogService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Emails the installer's own business sent to leads' customers
 * (/api/installer/business/emails, the dashboard's Sent Emails card).
 * There's no business id in the URL: always the signed-in user's own
 * business, behind "view-own-business".
 */
final class BusinessEmailsController extends Controller
{
    public function __construct(
        private readonly LeadEmailLogService $emails,
        private readonly AuthService $auth,
    ) {
    }

    /**
     * Newest first; ?limit=10 for just the newest few.
     */
    public function index(ListSentEmailsRequest $request): AnonymousResourceCollection
    {
        return LeadEmailResource::collection(
            $this->emails->sentBy($this->auth->ownBusiness(Ability::ViewOwnBusiness), $request->limit()),
        );
    }
}
