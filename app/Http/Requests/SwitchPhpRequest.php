<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class SwitchPhpRequest extends FormRequest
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
            'version' => ['required', 'regex:/^\d+\.\d+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'version.required' => 'PHP version is required.',
            'version.regex' => 'PHP version must be in format X.Y (e.g., 8.3).',
        ];
    }
}
