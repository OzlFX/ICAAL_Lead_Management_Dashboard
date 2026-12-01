<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Auth\AuthSession;
use App\Auth\LeadScope;
use App\Enums\PortalType;
use App\Http\Controllers\Controller;
use App\Http\Requests\SendLeadEmailRequest;
use App\Http\Resources\LeadResource;
use App\Services\AuthService;
use App\Services\EnquiryService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use InvalidArgumentException;

/**
 * The Leads page API, registered once per portal (/api/{portal}/leads). The
 * signed-in user's LeadScope decides, on the server, which enquiries are
 * returned and which ones they may email: Management sees all, an installer
 * business sees its type's.
 */
final class LeadsController extends Controller
{
    public function __construct(
        private readonly EnquiryService $enquiries,
        private readonly AuthService $auth,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $scope = $this->scope($request);
        $replyTo = $this->enquiries->replyTo($scope, $this->session());

        return LeadResource::collection($this->enquiries->leadsFor($scope))->additional(['meta' => [
            'seesEverything' => $scope->seesEverything(),
            'business' => $scope->business?->getName(),
            'homeImprovement' => $scope->homeImprovement()?->getName(),
            // Where clients' replies to emails sent from this page go.
            'replyTo' => ['email' => $replyTo->email, 'name' => $replyTo->name],
        ]]);
    }

    public function email(SendLeadEmailRequest $request, string $id): JsonResponse
    {
        $enquiry = $this->enquiries->emailLead($this->scope($request), $this->session(), (int) $id, $request->body());

        return new JsonResponse(['message' => "Your email was sent to {$enquiry->getName()}."]);
    }

    private function scope(Request $request): LeadScope
    {
        $slug = (string) $request->route('portal');

        return $this->auth->leadScope(
            PortalType::fromSlug($slug) ?? throw new InvalidArgumentException("Unknown portal \"{$slug}\"."),
        );
    }

    private function session(): AuthSession
    {
        return $this->auth->currentSession() ?? throw new AuthenticationException();
    }
}
