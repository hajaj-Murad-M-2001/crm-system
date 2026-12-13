<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'value' => ['sometimes', 'numeric', 'min:0', 'max:9999999999.99'],
            'expected_close_date' => ['nullable', 'date'],
            'company_id' => [
                'required',
                Rule::exists('companies', 'id')->where('user_id', $userId),
            ],
            'contact_id' => [
                'nullable',
                Rule::exists('contacts', 'id')->where('user_id', $userId),
            ],
        ];
    }
}