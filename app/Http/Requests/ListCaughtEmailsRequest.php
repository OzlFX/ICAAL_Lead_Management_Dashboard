<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\LimitsResults;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The local mail inbox: ?limit= for just the newest few (the Management
 * dashboard's Emails card).
 */
final class ListCaughtEmailsRequest extends FormRequest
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
