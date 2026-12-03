<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\LimitsResults;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The Installers page's businesses: ?limit= for just the first few by name
 * (the Management dashboard's Installers card).
 */
final class ListBusinessesRequest extends FormRequest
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
