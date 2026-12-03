<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\LimitsResults;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The Users list's query string, both used by the dashboard's Users card:
 * ?limit= for just the first few, and ?others=1 to leave out the signed-in
 * manager's own account. Either only shortens the list the manager's
 * UserManagementScope allows.
 */
final class ListUsersRequest extends FormRequest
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
        return [
            'others' => ['sometimes', 'boolean'],
        ];
    }

    public function othersOnly(): bool
    {
        return $this->boolean('others');
    }
}
