<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ComposerRemoveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'package' => ['required', 'string', 'min:1', 'regex:/^[a-z0-9][a-z0-9_-]*(\/[a-z0-9][a-z0-9_-]*)?$/i'],
        ];
    }

    public function messages(): array
    {
        return [
            'package.required' => 'Package name is required.',
            'package.regex' => 'Package name must be a valid composer package name (e.g., vendor/package).',
        ];
    }
}
