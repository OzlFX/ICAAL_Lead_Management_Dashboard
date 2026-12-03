<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitEnquiryRequest;
use App\Http\Resources\HomeImprovementResource;
use App\Services\EnquiryService;
use App\Services\HomeImprovementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The public enquiry form's API: no sign-in needed. Submissions are
 * rate-limited per IP address ("throttle:enquiries").
 *
 * Nothing about stored enquiries is ever returned here; they are only
 * readable as leads, by signed-in users, through LeadScope.
 */
final class EnquiriesController extends Controller
{
    public function __construct(
        private readonly EnquiryService $enquiries,
        private readonly HomeImprovementService $homeImprovements,
    ) {
    }

    /**
     * The dropdown's options.
     */
    public function options(): AnonymousResourceCollection
    {
        return HomeImprovementResource::collection($this->homeImprovements->all());
    }

    /**
     * A submission caught by the honeypot gets the same answer, so the bot
     * can't tell, but nothing is stored.
     */
    public function store(SubmitEnquiryRequest $request): JsonResponse
    {
        if (! $request->isTrapped()) {
            $this->enquiries->submit($request->details());
        }

        return new JsonResponse(
            ['message' => "Thank you. We've received your enquiry and will be in touch soon."],
            JsonResponse::HTTP_CREATED,
        );
    }
}
