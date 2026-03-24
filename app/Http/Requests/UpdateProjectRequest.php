<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'local_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'hostname' => ['required', 'string', 'max:255'],
            'tunnel_name' => ['nullable', 'string', 'max:255'],
            'auto_start' => ['boolean'],
            'pinned' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
