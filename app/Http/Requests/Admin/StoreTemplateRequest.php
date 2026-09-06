<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:templates,slug'],
            'component_slug' => ['nullable', 'string', 'max:255'],
            'thumbnail' => ['nullable', 'image', 'max:5120'],
            'preview_url' => ['nullable', 'url'],
            'category' => ['nullable', 'string', 'max:255'],
            'is_premium' => ['required', 'boolean'],
            'price' => ['nullable', 'numeric', 'min:0', 'required_if:is_premium,true'],
            'status' => ['required', 'in:active,inactive'],
        ];
    }
}
