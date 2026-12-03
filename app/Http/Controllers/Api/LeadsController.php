<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Auth\AuthSession;
use App\Entities\Business;
use App\Enums\LeadStatusType;
use App\Http\Controllers\Concerns\ResolvesLeadScope;
use App\Http\Controllers\Controller;
use App\Http\Requests\AllocateLeadRequest;
use App\Http\Requests\ListLeadsRequest;
use App\Http\Requests\SaveLeadRequest;
use App\Http\Requests\SendLeadEmailRequest;
use App\Http\Requests\UpdateLeadStatusRequest;
use App\Http\Resources\HomeImprovementResource;
use App\Http\Resources\LeadHistoryEntryResource;
use App\Http\Resources\LeadResource;
use App\Services\AuthService;
use App\Services\BusinessService;
use App\Services\EnquiryService;
use App\Services\HomeImprovementService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * The Leads page API, registered once per portal (/api/{portal}/leads). The
 * signed-in user's LeadScope decides, on the server, which enquiries are
 * returned, emailed, allocated and moved on: Management sees all and can
 * add, edit, delete, assign or reject them; an installer business sees the
 * leads allocated to it and can set them to In Progress, Won or Lost.
 */
final class LeadsController extends Controller
{
    use ResolvesLeadScope;

    public function __construct(
        private readonly EnquiryService $enquiries,
        private readonly BusinessService $businesses,
        private readonly HomeImprovementService $homeImprovements,
        private readonly AuthService $auth,
    ) {
    }

    /**
     * ?limit=5 returns only the newest few (the dashboard's Leads card);
     * ?status=won and ?source=form/site only the leads with that status or
     * source (within the scope).
     */
    public function index(ListLeadsRequest $request): AnonymousResourceCollection
    {
        $scope = $this->leadScope($request);
        $sender = $this->enquiries->senderAddress($scope, $this->session());

        return LeadResource::collection($this->enquiries->leadsFor($scope, $request->limit(), $request->filters()))
            ->additional(['meta' => [
                // The status filter's options: every status.
                'statusFilters' => array_map(
                    static fn (LeadStatusType $s): array => ['slug' => $s->slug(), 'label' => $s->label()],
                    LeadStatusType::cases(),
                ),
                // The Source filter's options: only sources among the leads
                // this user may see.
                'sourceFilters' => $this->enquiries->sourcesFor($scope),
                'seesEverything' => $scope->seesEverything(),
                'business' => $scope->business?->getName(),
                // The address emails sent from this page come from (and replies go to).
                'sender' => ['email' => $sender->email, 'name' => $sender->name],
                // The Assign button and its business list: Management only.
                'canAllocate' => $scope->canAllocate,
                'businesses' => $scope->canAllocate ? array_map(
                    static fn (Business $b): array => [
                        'id' => $b->getId(),
                        'name' => $b->getName(),
                        'type' => $b->getType()->getName(),
                    ],
                    $this->businesses->listBusinesses(),
                ) : [],
                // The statuses this user may set (Management: Rejected;
                // installer business: In Progress, Won, Lost), and those they
                // may not move a lead out of (installers: Rejected).
                'canUpdateStatus' => $scope->canUpdateStatus(),
                'statusChoices' => array_map(
                    static fn (LeadStatusType $s): array => ['slug' => $s->slug(), 'label' => $s->label()],
                    $scope->statusChoices,
                ),
                // The Add lead, Edit and Delete buttons, and the popup's
                // home improvements: Management.
                'canManageLeads' => $scope->canManage,
                'homeImprovements' => $scope->canManage
                    ? HomeImprovementResource::collection($this->homeImprovements->all())
                    : [],
                // The Add note button: the installer business.
                'canAddNotes' => $scope->canAddNotes,
                'lockedStatuses' => $scope->canUpdateStatus() ? array_map(
                    static fn (LeadStatusType $s): string => $s->slug(),
                    $scope->lockedStatuses(),
                ) : [],
            ]]);
    }

    /**
     * Management's "Add lead", optionally assigned to a business at once.
     */
    public function store(SaveLeadRequest $request): JsonResponse
    {
        $lead = $this->enquiries->createLead($this->leadScope($request), $request->details(), $request->businessId());

        return (new LeadResource($lead))->response()->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    /**
     * Management's "Edit": contact details, home improvement, source and
     * message. Assigning stays with allocate().
     */
    public function update(SaveLeadRequest $request, string $id): LeadResource
    {
        return new LeadResource($this->enquiries->updateLead($this->leadScope($request), (int) $id, $request->details()));
    }

    /**
     * Management's "Delete": the lead is gone for good.
     */
    public function destroy(Request $request, string $id): Response
    {
        $this->enquiries->deleteLead($this->leadScope($request), (int) $id);

        return response()->noContent();
    }

    public function email(SendLeadEmailRequest $request, string $id): JsonResponse
    {
        $enquiry = $this->enquiries->emailLead($this->leadScope($request), $this->session(), (int) $id, $request->body());

        return new JsonResponse(['message' => "Your email was sent to {$enquiry->getCustomer()->getName()}."]);
    }

    public function allocate(AllocateLeadRequest $request, string $id): LeadResource
    {
        return new LeadResource($this->enquiries->allocate($this->leadScope($request), (int) $id, $request->businessId()));
    }

    /**
     * The lead's status history for its details popup, oldest first.
     */
    public function history(Request $request, string $id): AnonymousResourceCollection
    {
        return LeadHistoryEntryResource::collection($this->enquiries->historyFor($this->leadScope($request), (int) $id));
    }

    public function updateStatus(UpdateLeadStatusRequest $request, string $id): LeadResource
    {
        return new LeadResource($this->enquiries->changeStatus($this->leadScope($request), (int) $id, $request->status()));
    }

    protected function authService(): AuthService
    {
        return $this->auth;
    }

    private function session(): AuthSession
    {
        return $this->auth->currentSession() ?? throw new AuthenticationException();
    }
}
