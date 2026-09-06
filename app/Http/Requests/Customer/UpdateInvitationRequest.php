<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'template_id' => ['nullable', 'exists:templates,id', 'exists:App\Models\Template,id,status,active'],
            'groom_name' => ['nullable', 'string', 'max:255'],
            'bride_name' => ['nullable', 'string', 'max:255'],
            'groom_nickname' => ['nullable', 'string', 'max:255'],
            'bride_nickname' => ['nullable', 'string', 'max:255'],
            'akad_date' => ['nullable', 'date'],
            'akad_location' => ['nullable', 'string', 'max:1000'],
            'resepsi_date' => ['nullable', 'date'],
            'resepsi_location' => ['nullable', 'string', 'max:1000'],
            'location_map_url' => ['nullable', 'url'],
            'story' => ['nullable', 'string'],
            'music_url' => ['nullable', 'url'],
        ];
    }
}
