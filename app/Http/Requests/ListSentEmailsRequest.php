<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\LimitsResults;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The business's sent emails: ?limit= for just the newest few (the
 * dashboard's Sent Emails card).
 */
final class ListSentEmailsRequest extends FormRequest
{
    use LimitsResults;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }
}
