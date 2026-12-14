<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttributeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['text', 'color'])],
            'options' => $this->route('attribute') ? ['nullable', 'array'] : ['required', 'array', 'min:1'],
            'options.*.id' => ['nullable', 'integer'],
            'options.*.value' => ['required', 'string', 'max:100'],
            'options.*.hex' => ['nullable', 'string', 'max:20'],
        ];
    }
}
