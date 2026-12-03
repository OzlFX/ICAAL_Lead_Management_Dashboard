<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The message typed in a lead's popup, sent to the client by email.
 */
final class SendLeadEmailRequest extends FormRequest
{
    public const int MAX_LENGTH = 5000;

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
            'message' => ['required', 'string', 'max:' . self::MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['message.required' => 'Write a message to send.'];
    }

    public function body(): string
    {
        return $this->string('message')->toString();
    }
}
