<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\BusinessDetails;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Add business / Edit business. Every field is required. typeId (a home
 * improvement) is checked against the table by BusinessService.
 */
final class SaveBusinessRequest extends FormRequest
{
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
            'businessName' => ['required', 'string', 'max:255'],
            'primaryContactName' => ['required', 'string', 'max:255'],
            'primaryContactEmail' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:2000'],
            'postcode' => ['required', 'string', 'max:255'],
            'typeId' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'businessName' => 'business name',
            'primaryContactName' => 'primary contact name',
            'primaryContactEmail' => 'primary contact email',
            'typeId' => 'type',
        ];
    }

    public function details(): BusinessDetails
    {
        return new BusinessDetails(
            name: $this->string('businessName')->toString(),
            primaryContactName: $this->string('primaryContactName')->toString(),
            primaryContactEmail: $this->string('primaryContactEmail')->toString(),
            phone: $this->string('phone')->toString(),
            address: $this->string('address')->toString(),
            postcode: $this->string('postcode')->toString(),
            typeId: $this->integer('typeId'),
        );
    }
}
