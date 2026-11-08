<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UploadGalleryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gallery' => ['required', 'array', 'max:12'],
            'gallery.*' => ['required', 'image', 'max:5120'],
        ];
    }
}
