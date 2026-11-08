<?php

namespace App\Http\Requests\Customer;

use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class ImportGuestsRequest extends FormRequest
{
    public const MAX_ROWS = 500;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Turn the pasted blob into `rows[]` so validation operates on structured
     * data. Each line is `Nama` or `Nama, Telepon`.
     */
    protected function prepareForValidation(): void
    {
        $raw = (string) $this->input('names', '');

        $rows = collect(preg_split('/\r\n|\r|\n/', $raw) ?: [])
            ->map(function (string $line) {
                $parts = explode(',', $line, 2);
                $name = trim($parts[0] ?? '');
                $phone = isset($parts[1]) ? PhoneNumber::normalize($parts[1]) : null;

                return ['name' => $name, 'phone' => $phone];
            })
            ->filter(fn (array $row) => $row['name'] !== '')
            ->values()
            ->all();

        $this->merge(['rows' => $rows]);
    }

    public function rules(): array
    {
        return [
            'names' => ['required', 'string'],
            'rows' => ['array', 'max:'.self::MAX_ROWS],
            'rows.*.name' => ['required', 'string', 'max:255'],
            'rows.*.phone' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'names.required' => 'Tempelkan daftar nama tamu terlebih dahulu.',
            'rows.max' => 'Maksimal '.self::MAX_ROWS.' nama per impor.',
        ];
    }
}
