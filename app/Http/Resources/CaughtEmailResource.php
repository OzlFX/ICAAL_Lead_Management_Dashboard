<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Entities\CaughtEmail;
use App\Http\Resources\Concerns\FormatsDates;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read CaughtEmail $resource
 */
final class CaughtEmailResource extends JsonResource
{
    use FormatsDates;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->getId(),
            'from' => [
                'email' => $this->resource->getFromAddress(),
                'name' => $this->resource->getFromName(),
            ],
            'replyTo' => $this->resource->getReplyToAddress() === null ? null : [
                'email' => $this->resource->getReplyToAddress(),
                'name' => $this->resource->getReplyToName(),
            ],
            'to' => $this->resource->getRecipients(),
            'subject' => $this->resource->getSubject(),
            'textBody' => $this->resource->getTextBody(),
            'htmlBody' => $this->resource->getHtmlBody(),
            'caughtAt' => $this->formatDate($this->resource->getCreatedAt()),
        ];
    }
}
