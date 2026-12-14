<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ContentPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    protected function prepareForValidation(): void
    {
        $title = $this->input('title');
        $slug = $this->route('page')?->slug ?? $this->input('slug');

        $this->merge(['slug' => $slug ?? (is_string($title) ? Str::slug($title) : null)]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('content_pages')->ignore($this->route('page'))],
            'body' => ['required', 'string', 'max:30000'],
            'is_published' => ['required', 'boolean'],
            'show_in_footer' => ['required', 'boolean'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:170'],
        ];
    }
}
