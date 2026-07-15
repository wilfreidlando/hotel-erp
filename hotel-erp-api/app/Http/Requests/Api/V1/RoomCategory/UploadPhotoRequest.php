<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\RoomCategory;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for uploading a room category photo.
 */
final class UploadPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'photo' => ['required', 'file', 'image', 'max:10240'], // 10 MB
            'display_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
