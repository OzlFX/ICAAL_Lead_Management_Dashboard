<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\ProfileService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use LogicException;

/**
 * A profile picture: JPG, PNG or WebP, up to 2 MB. The type is checked from
 * the file's contents, not its name.
 */
final class UploadAvatarRequest extends FormRequest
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
            'avatar' => [
                'required',
                'file',
                'mimes:' . implode(',', array_keys(ProfileService::AVATAR_TYPES)) . ',jpeg',
                'max:' . ProfileService::MAX_AVATAR_KILOBYTES,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'avatar.required' => 'Choose a picture to upload.',
            'avatar.mimes' => 'The picture must be a JPG, PNG or WebP image.',
            'avatar.max' => 'The picture must be 2 MB or smaller.',
        ];
    }

    public function avatar(): UploadedFile
    {
        $file = $this->file('avatar');

        return $file instanceof UploadedFile ? $file : throw new LogicException('Validated.');
    }
}
