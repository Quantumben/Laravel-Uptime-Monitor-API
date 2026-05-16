<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMonitorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('url')) {
            $this->merge([
                'url' => rtrim(trim($this->url), '/'),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'url' => [
                'required',
                'string',
                'url',
                'max:2048',
                'starts_with:http://,https://',
                Rule::unique('monitors', 'url'),
            ],

            'check_interval' => [
                'sometimes',
                'integer',
                'min:1',
                'max:60',
            ],

            'threshold' => [
                'sometimes',
                'integer',
                'min:1',
            ],
        ];
    }
}