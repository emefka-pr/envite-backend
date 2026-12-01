<?php

namespace App\Http\Requests\Customer;

use App\Rules\MusicUrl;
use Illuminate\Foundation\Http\FormRequest;

class UpdateInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Drop account rows the customer left completely blank, so an empty row in
     * the dashboard does not trigger "required" errors for its sibling fields.
     */
    protected function prepareForValidation(): void
    {
        $accounts = $this->input('gift_accounts');

        if (! is_array($accounts)) {
            return;
        }

        $accounts = array_values(array_filter($accounts, function ($account) {
            if (! is_array($account)) {
                return false;
            }

            foreach (['label', 'bank_name', 'account_number', 'account_holder'] as $field) {
                $value = $account[$field] ?? null;

                if (is_string($value) && trim($value) !== '') {
                    return true;
                }
            }

            return false;
        }));

        $accounts = array_map(function ($account) {
            $account['type'] = $account['type'] ?? 'bank';

            return $account;
        }, $accounts);

        $this->merge(['gift_accounts' => $accounts]);
    }

    public function rules(): array
    {
        return [
            'template_id' => ['nullable', 'exists:templates,id', 'exists:App\Models\Template,id,status,active'],
            'groom_name' => ['nullable', 'string', 'max:255'],
            'bride_name' => ['nullable', 'string', 'max:255'],
            'groom_nickname' => ['nullable', 'string', 'max:255'],
            'bride_nickname' => ['nullable', 'string', 'max:255'],
            'groom_parents' => ['nullable', 'string', 'max:255'],
            'bride_parents' => ['nullable', 'string', 'max:255'],
            'venue_name' => ['nullable', 'string', 'max:255'],
            'akad_date' => ['nullable', 'date'],
            'akad_location' => ['nullable', 'string', 'max:1000'],
            'resepsi_date' => ['nullable', 'date'],
            'resepsi_location' => ['nullable', 'string', 'max:1000'],
            'location_map_url' => ['nullable', 'url'],
            'story' => ['nullable', 'string'],
            'music_url' => ['nullable', 'url', new MusicUrl],
            'timezone' => ['nullable', 'in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura'],
            'whatsapp_template' => ['nullable', 'string', 'max:1000'],
            'expired_at' => ['nullable', 'date', 'after_or_equal:today'],
            'gift_accounts' => ['nullable', 'array', 'max:4'],
            'gift_accounts.*.type' => ['nullable', 'in:bank,ewallet'],
            'gift_accounts.*.label' => ['nullable', 'string', 'max:100'],
            'gift_accounts.*.bank_name' => ['required', 'string', 'max:100'],
            'gift_accounts.*.account_number' => ['required', 'string', 'max:50'],
            'gift_accounts.*.account_holder' => ['required', 'string', 'max:255'],
            'gift_address' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
