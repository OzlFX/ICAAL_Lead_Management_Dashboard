<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Auth\LeadEmailEntry;
use App\Http\Resources\Concerns\FormatsDates;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An email sent to a lead's customer (the dashboard's Sent Emails card).
 *
 * @property LeadEmailEntry $resource
 */
final class LeadEmailResource extends JsonResource
{
    use FormatsDates;

    /**
     * @return array{
     *     id: int|null,
     *     leadId: int|null,
     *     to: array{email: string, name: string|null},
     *     from: array{email: string, name: string|null},
     *     subject: string,
     *     message: string,
     *     sentBy: string,
     *     sentAt: string|null
     * }
     */
    public function toArray(Request $request): array
    {
        $email = $this->resource->email;

        return [
            'id' => $email->getId(),
            'leadId' => $email->getEnquiry()->getId(),
            'to' => ['email' => $email->getToAddress(), 'name' => $email->getToName()],
            'from' => ['email' => $email->getFromAddress(), 'name' => $email->getFromName()],
            'subject' => $email->getSubject(),
            'message' => $email->getMessage(),
            'sentBy' => $this->resource->sentBy,
            'sentAt' => $this->formatDate($email->getCreatedAt()),
        ];
    }
}
